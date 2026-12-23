<?php
/**
 * Test fonctionnel de la corbeille (phase 2bis-bis) — exécution CLI. v5
 *
 * Usage :
 *   C:\xampp\php\php.exe scripts\test_trash.php
 *
 * Scénarios testés :
 *   A) Cas normal  : insert -> move_to_trash -> restore_from_trash
 *                    = la ligne revient avec son ID d'origine
 *   B) Collision   : id d'origine repris par une autre ligne avant le restore
 *                    = repli auto-incrémenté (log error), pas d'échec
 *
 * Le script s'auto-nettoie : aucune donnée de test ne reste en base.
 * Un dump de secours est pris dans backups/ AVANT de toucher à la base.
 * A lancer uniquement sur une base de DEV.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$_root = dirname(__DIR__);
if (basename($_root) !== 'archive-test') {
    exit("ECHEC : lancer depuis la racine du projet archive-test.\n");
}

// Bannière de diagnostic : permet de déceler une copie obsolète du script
// si la sortie montre un md5 / un nombre de lignes différents de l'original.
echo '== test_trash.php v5 — PHP ' . PHP_VERSION
   . ', ' . count(file(__FILE__)) . ' lignes, md5 ' . md5_file(__FILE__) . " ==\n";

/* ------------------------------------------------------------------
 * 1. Charger .env (même parseur qu'index.php)
 * ------------------------------------------------------------------ */
$_env_file = $_root . '/.env';
if (file_exists($_env_file)) {
    foreach (file($_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
        list($k, $v) = explode('=', $line, 2);
        putenv(trim($k) . '=' . trim($v));
    }
}

/* ------------------------------------------------------------------
 * 2. Constantes requises par la couche framework (pas le front-controller)
 * ------------------------------------------------------------------ */
define('FCPATH',     $_root . DIRECTORY_SEPARATOR);
define('SELF',       basename(__FILE__));
define('SYSDIR',     'system');
define('CI_VERSION', '3.1.13');
define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');
define('BASEPATH',   FCPATH . 'system' . DIRECTORY_SEPARATOR);
define('APPPATH',    FCPATH . 'application' . DIRECTORY_SEPARATOR);
define('VIEWPATH',   APPPATH . 'views' . DIRECTORY_SEPARATOR);

// Garde : si une de ces définitions n'a pas passé (fichier tronqué ?),
// on s'arrête avec un message explicite au lieu d'une erreur obscure.
foreach (['FCPATH', 'BASEPATH', 'APPPATH', 'VIEWPATH', 'ENVIRONMENT'] as $_c) {
    if (!defined($_c)) {
        exit("ECHEC bootstrap : la constante {$_c} n'est pas définie après le bloc 2\n"
           . "— le script exécuté est peut-être une version tronquée.\n");
    }
}
unset($_c);

/* ------------------------------------------------------------------
 * 3. Framework : fonctions globales CI + classe parente + couche DB.
 *    (On ne charge PAS system/core/CodeIgniter.php : son exécution
 *     finale lance le routeur HTTP et exit — inadapté au CLI.
 *     CI_Model, lui, est la classe parente du modèle : elle DOIT
 *     être chargée avant le require de Archive_model.php.)
 * ------------------------------------------------------------------ */
if (!is_file(BASEPATH . 'core/Common.php')) {
    exit('ECHEC : ' . BASEPATH . 'core/Common.php introuvable (chemin ' . $_root . ")\n");
}
require BASEPATH . 'core/Common.php';
require BASEPATH . 'core/Model.php';      // définit CI_Model
require BASEPATH . 'database/DB.php';     // définit la fonction DB() et CI_DB

function _dberr($db) {
    $e = $db->error();
    return is_array($e) ? (isset($e['message']) ? $e['message'] : '') : $e;
}

try {
    $db = DB(); // groupe 'default' (config/database.php, credentials via .env)
} catch (Exception $e) {
    exit('ECHEC connexion base : ' . $e->getMessage() . "\n");
}
if (!is_object($db)) {
    exit("ECHEC : DB() n'a pas renvoyé d'instance (credentials .env ?)\n");
}

/* ------------------------------------------------------------------
 * 4. Modèle (chemin ABSOLU via $_root : ne dépend d'aucune constante.
 *    Son $this->db est injecté directement : en CLI il n'y a pas de
 *    singleton CI, et CI_Model::__get() y planterait.)
 * ------------------------------------------------------------------ */
$_modelFile = $_root . '/application/models/Archive_model.php';
if (!is_file($_modelFile)) {
    exit('ECHEC : modèle introuvable : ' . $_modelFile . "\n");
}
require $_modelFile;
$model = new Archive_model();
$model->db = $db;

echo "== CORBEILLE — test fonctionnel (2bis-bis) ==\n";

/* ------------------------------------------------------------------
 * 5. Dump de secours AVANT toute écriture
 *    exec() = passe par COMSPEC (cmd /c) sur Windows. proc_open ne
 *    gère pas les chemins guillemés sous Windows, et un descriptor
 *    null lève un ValueError en PHP 8.
 * ------------------------------------------------------------------ */
function _take_dump(string $mysqldump, string $dbuser, string $dbname, string $dumpPath): string {
    @mkdir(dirname($dumpPath), 0755, true);
    $cmd   = $mysqldump . ' -u ' . $dbuser . ' ' . $dbname
           . ' --result-file=' . $dumpPath . ' 2>&1';
    $lines = [];
    $code  = 0;
    $ok    = false;
    if (function_exists('exec')) {
        @exec($cmd, $lines, $code);
        $ok = ($code === 0) && is_file($dumpPath);
    } elseif (function_exists('shell_exec')) {
        @shell_exec($cmd);
        $ok = is_file($dumpPath);
    }
    $outText = trim(implode(' ', $lines));
    return $ok ? 'ok' : ('ÉCHEC' . ($outText !== '' ? ' — ' . $outText : ' (mysqldump introuvable ?)'));
}

$mysqldump = (stripos(PHP_OS, 'WIN') === 0)
    ? 'C:\\xampp\\mysql\\bin\\mysqldump.exe' : 'mysqldump';
$dump = FCPATH . 'backups' . DIRECTORY_SEPARATOR . 'avant_test_trash_cli_' . date('Ymd_His') . '.sql';
$dumpStatus = _take_dump($mysqldump, getenv('DB_USERNAME') ?: 'root', getenv('DB_DATABASE') ?: 'db_archive', $dump);
echo 'Dump de secours : ' . basename($dump) . ' (' . $dumpStatus . ")\n";
if ($dumpStatus !== 'ok') {
    echo "AVERTISSEMENT : dump impossible — poursuite SANS sauvegarde\n";
}

$marker = 'TEST-TRASH-PHASE2BIS-' . time();
$fail   = function (string $msg) {
    echo "ECHEC : $msg\n";
    exit(1);
};

/* ------------------------------------------------------------------
 * 6. SCÉNARIO A — cas normal : id d'origine restauré
 * ------------------------------------------------------------------ */
echo "\n[Scénario A] insert -> corbeille -> restore\n";
$ok = $db->insert('tb_documents', [
    'numero_boite'    => 'TEST-TRASH-2026',
    'emetteur'        => $marker,
    'destinataire'    => 'TEST-AUCUN',
    'nature_document' => 'Interne',
    'structure_dam'  => 'SRH',
    'created_by'      => 'test_trash_script',
    'created_at'      => date('Y-m-d H:i:s'),
]);
if (!$ok) $fail('insert ligne de test : ' . _dberr($db));
$idA = (int)$db->insert_id();
echo "  Ligne de test créée : id={$idA}\n";

if (!$model->move_to_trash('tb_documents', $idA, 'test_trash_script')) {
    $fail('move_to_trash en échec');
}
$still  = $db->where('id', $idA)->get('tb_documents')->row();
$trashA = $db->where('table_name', 'tb_documents')->where('record_id', $idA)->get('trash')->row();
if ($still || !$trashA) $fail('move_to_trash : état incohérent (ligne encore présente ou trash vide)');
$trashJson = json_decode($trashA->data, true);
if (!isset($trashJson['id']) || (int)$trashJson['id'] !== $idA) {
    $fail('trash.data ne contient pas l\'id d\'origine');
}
echo "  En corbeille : trash.id={$trashA->id}, data.id={$idA}\n";

if (!$model->restore_from_trash($trashA->id)) {
    $fail('restore_from_trash a retourné false (voir application/logs/CI pour la cause)');
}
$back      = $db->where('id', $idA)->get('tb_documents')->row();
$trashLeft = $db->where('id', $trashA->id)->get('trash')->row();
if (!$back)      $fail('la ligne n\'est pas revenue avec son id d\'origine');
if ($trashLeft)  $fail('l\'entrée trash n\'a pas été purgée après le restore');
echo "  OK : ligne revenue avec son id d'origine (id={$idA}), trash purgée\n";

/* ------------------------------------------------------------------
 * 7. SCÉNARIO B — collision : id repris avant le restore -> repli
 * ------------------------------------------------------------------ */
echo "\n[Scénario B] collision de l'id d'origine (repli auto-incrémenté)\n";
if (!$model->move_to_trash('tb_documents', $idA, 'test_trash_script')) {
    $fail('move_to_trash (scénario B) en échec');
}
$trashB = $db->where('table_name', 'tb_documents')->where('record_id', $idA)->get('trash')->row();
if (!$trashB) $fail('scénario B : entrée trash absente');

// L'id $idA est libéré dans tb_documents : on le « reprenons » par une
// écriture indépendante (simulation d'un autre processus qui crée la ligne).
$ok = $db->query(
    "INSERT INTO tb_documents (id, numero_boite, emetteur, destinataire, nature_document,
                               structure_dam, created_by, created_at)
     VALUES (" . $idA . ", 'TEST-TRASH-2026', '" . $db->escape_str('TEST-COLLISION-' . $marker) . "',
             'TEST-AUCUN', 'Interne', 'SRH', 'test_trash_script', '" . date('Y-m-d H:i:s') . "')"
);
if (!$ok) $fail('reprise explicite de l\'id ' . $idA . ' en échec : ' . _dberr($db));
echo "  id={$idA} repris par une ligne TEST-COLLISION\n";

if (!$model->restore_from_trash($trashB->id)) {
    $fail('restore collisionné en échec (attendu : repli auto-incrémenté, pas d\'échec)');
}
$restored   = $db->where('emetteur', $marker)->get('tb_documents')->row();
$taker      = $db->where('id', $idA)->get('tb_documents')->row();
$trashLeftB = $db->where('id', $trashB->id)->get('trash')->row();
if (!$restored)                          $fail('la ligne TEST-TRASH n\'a pas été restaurée (repli)');
if ((int)$restored->id === $idA)         $fail('le repli n\'a pas joué : même id que la ligne reprise');
if (!$taker || (int)$taker->id !== $idA) $fail('la ligne TEST-COLLISION n\'est plus sur son id');
if ($trashLeftB)                         $fail('l\'entrée trash (scénario B) n\'a pas été purgée');
echo "  OK : repli auto-incrémenté — TEST-TRASH revenue avec un NOUVEL id={$restored->id}";
echo ", la ligne reprise garde id={$idA}, trash purgée\n";

/* ------------------------------------------------------------------
 * 8. Nettoyage — aucune donnée de test ne doit rester
 * ------------------------------------------------------------------ */
echo "\n[Nettoyage]\n";
$db->where('emetteur', $marker)->delete('tb_documents');
$db->where('emetteur', 'TEST-COLLISION-' . $marker)->delete('tb_documents');
$db->where('table_name', 'tb_documents')
    ->where('record_id', $idA)
    ->where('data LIKE', '%' . $marker . '%')
    ->delete('trash');
$leftDocs  = $db->like('emetteur', $marker)->get('tb_documents')->num_rows();
$leftTrash = $db->where('table_name', 'tb_documents')->where('record_id', $idA)->get('trash')->num_rows();
echo "  tb_documents résiduelles : {$leftDocs} | entrées trash résiduelles : {$leftTrash}\n";
if ($leftDocs > 0 || $leftTrash > 0) {
    exit("ATTENTION : du résidu reste en base (marqueur {$marker}) — nettoyer à la main\n");
}

echo "\n== FIN — les 2 scénarios sont OK, la base est propre ==\n";
echo "Dump de secours : {$dump}\n";
exit(0);
