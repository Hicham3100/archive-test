<?php
/**
 * Test fonctionnel de la corbeille (phase 2bis-bis) — exécution CLI.
 *
 * Usage :
 *   C:\xampp\php\php.exe scripts\test_trash.php
 *
 * Ce script :
 *   1. Crée une ligne de TEST dans tb_documents (marquée TEST-TRASH-PHASE2BIS)
 *   2. La déplace vers la corbeille via Archive_model::move_to_trash()
 *   3. Vérifie que l'entrée trash contient bien l'id d'origine dans data
 *   4. Restaure via Archive_model::restore_from_trash()
 *   5. Vérifie que la ligne est revenue avec le MÊME id (pas un nouvel auto-incrément)
 *   6. Nettoie : supprime la ligne de test et l'entrée trash résiduelle
 *
 * Précaution : prend un dump de secours dans backups/ AVANT de toucher à la base.
 * En production, lancer uniquement sur une base de DEV.
 */

/* ------------------------------------------------------------------
 * 1. BOOTSTRAP CI3 (reprise du bloc chargeur .env de index.php)
 * ------------------------------------------------------------------ */

// Chemin racine du projet (ce script est dans scripts/)
$_root = dirname(__DIR__);

// Chargeur .env (identique à index.php)
$_env_file = $_root . '/.env';
if (file_exists($_env_file)) {
    $lines = file($_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        if (!empty($key)) {
            putenv($key . '=' . trim($value));
        }
    }
}

define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');

if (ENVIRONMENT === 'production') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    error_reporting(-1);
    ini_set('display_errors', 1);
}

// Constantes de chemins
define('FCPATH', $_root . DIRECTORY_SEPARATOR);
define('SELF', 'test_trash');

// Chemins système/application (mêmes valeurs que index.php)
define('BASEPATH', FCPATH . 'system' . DIRECTORY_SEPARATOR);
define('APPPATH', FCPATH . 'application' . DIRECTORY_SEPARATOR);
define('VIEWPATH', APPPATH . 'views' . DIRECTORY_SEPARATOR);

require_once BASEPATH . 'core' . 'CodeIgniter.php';

$CI = &get_instance();
$CI->load->model('Archive_model');

echo "== TEST CORBEILLE (2bis-bis) ==\n";

/* ------------------------------------------------------------------
 * 2. DUMP DE SECOURS AVANT TOUTE MODIFICATION
 * ------------------------------------------------------------------ */
$dump = FCPATH . 'backups' . DIRECTORY_SEPARATOR . 'avant_test_trash_cli_' . date('Ymd_His') . '.sql';
if (!is_dir(FCPATH . 'backups')) {
    mkdir(FCPATH . 'backups', 0755, true);
}
$dump_cmd = 'C:\\xampp\\mysql\\bin\\mysqldump.exe -u root db_archive --result-file=' . escapeshellarg($dump);
$dump_out = shell_exec($dump_cmd . ' 2>&1');
echo 'Dump de secours : ' . $dump . ' (' . (strlen($dump_out) > 0 ? trim($dump_out) : 'ok') . ")\n";

/* ------------------------------------------------------------------
 * 3. INSERTION DE LA LIGNE DE TEST
 * ------------------------------------------------------------------ */
$test_marker = 'TEST-TRASH-PHASE2BIS-' . time();
$max_id = $CI->db->query('SELECT MAX(id) AS m FROM tb_documents')->row()->m;
$expected_id = $max_id + 1; // attendu si pas de collision concurrente

$CI->db->insert('tb_documents', [
    'numero_boite'    => 'TEST-TRASH-2026',
    'emetteur'        => $test_marker,
    'structure_dam'   => 'SRH',
    'created_by'      => 'test_trash_script',
    'created_at'      => date('Y-m-d H:i:s'),
]);
$test_id = (int)$CI->db->insert_id();
echo "Ligne de test créée : id={$test_id} (prévu {$expected_id})\n";

/* ------------------------------------------------------------------
 * 4. PASSAGE EN CORBEILLE (move_to_trash)
 * ------------------------------------------------------------------ */
$ok = $CI->Archive_model->move_to_trash('tb_documents', $test_id, 'test_trash_script');
if (!$ok) {
    echo "ECHEC : move_to_trash a retourné false\n";
    exit(1);
}
$still_in_documents = $CI->db->where('id', $test_id)->get('tb_documents')->row();
$trash_entry = $CI->db->where('record_id', $test_id)->where('table_name', 'tb_documents')
    ->get('trash')->row();
echo "Après move_to_trash : plus dans tb_documents=" . ($still_in_documents ? 'NON' : 'OUI')
    . ", dans trash=" . ($trash_entry ? 'OUI' : 'NON') . "\n";

if (!$trash_entry) {
    echo "ECHEC : entrée trash absente\n";
    exit(1);
}
$trash_data = json_decode($trash_entry->data, true);
if (!isset($trash_data['id']) || (int)$trash_data['id'] !== $test_id) {
    echo "ECHEC : trash.data.id ne contient pas l'id d'origine\n";
    exit(1);
}
echo "trash.data.id = {$trash_data['id']} (id d'origine conservé dans le JSON)\n";

/* ------------------------------------------------------------------
 * 5. RESTAURATION (restore_from_trash) — LE CAS QU'ON TESTE
 * ------------------------------------------------------------------ */
$ok = $CI->Archive_model->restore_from_trash($trash_entry->id);
if (!$ok) {
    echo "ECHEC : restore_from_trash a retourné false\n";
    exit(1);
}
$restored = $CI->db->where('id', $test_id)->get('tb_documents')->row();
$restored_by_marker = $CI->db->where('emetteur', $test_marker)->get('tb_documents')->row();

if ($restored) {
    echo "OK : la ligne est revenue avec son ID d'origine (id={$test_id})\n";
} elseif ($restored_by_marker && (int)$restored_by_marker->id !== $test_id) {
    echo "ALERTE : la ligne est revenue mais avec un NOUVEL id ({$restored_by_marker->id}) "
        . "=> collision, repli auto-incrémenté en jeu (log error attendu)\n";
} else {
    echo "ECHEC : la ligne de test n'est pas revenue dans tb_documents\n";
    exit(1);
}

/* ------------------------------------------------------------------
 * 6. VÉRIFICATION DE LA TRANSACTION (l'entrée trash a-t-elle été purgée ?)
 * ------------------------------------------------------------------ */
$trash_left = $CI->db->where('id', $trash_entry->id)->get('trash')->row();
echo "Entrée trash après restore : " . ($trash_left ? 'ENCORE PRÉSENTE (transaction en échec ?)' : 'purgée (ok)') . "\n";

/* ------------------------------------------------------------------
 * 7. NETTOYAGE — aucune donnée de test ne doit rester
 * ------------------------------------------------------------------ */
$CI->db->where('emetteur', $test_marker)->delete('tb_documents');
$CI->db->where('table_name', 'tb_documents')
    ->like('record_id', (string)$test_id)
    ->delete('trash');
// au cas où la restore a réinséré avec un nouvel id :
$CI->db->where('emetteur', $test_marker)->delete('tb_documents');

$left = $CI->db->where('emetteur', $test_marker)->get('tb_documents')->row();
$trash_left = $CI->db->where('table_name', 'tb_documents')
    ->like('record_id', (string)$test_id)->get('trash')->row();
echo "Nettoyage : ligne de test résiduelle=" . ($left ? 'OUI (ÉCHEC)' : 'non')
    . ", trash résiduelle=" . ($trash_left ? 'OUI (ÉCHEC)' : 'non') . "\n";

echo "FIN — dump de secours : {$dump}\n";
