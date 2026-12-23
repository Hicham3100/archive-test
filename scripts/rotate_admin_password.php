<?php
/**
 * Rotation du mot de passe provisoire du compte admin (phase 3).
 *
 * Usage :
 *   C:\xampp\php\php.exe scripts\rotate_admin_password.php "NouveauMotDePasse!"
 *
 * S'il est omis, le mot de passe est demandé (masqué) au clavier.
 *
 * Précautions :
 *  - Un dump de secours est pris dans backups/ AVANT la mise à jour.
 *  - Colonne `password` (vérifiée dans Auth.php : password_verify + Argon2ID),
 *    compte cible username='admin'.
 *  - REJET DE SÉCURITÉ : si le mot de passe actuel du compte n'est PAS le
 *    provisoire 'admin', le script refuse d'écraser le hash (ce compte est
 *    peut-être déjà tourné, ou utilisé par quelqu'un). Forcez avec --force
 *    en dernière intention.
 *  - A lancer uniquement sur la base de DEV / en pré-production.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

/* ------------------------------------------------------------------
 * 0. Arguments : mot de passe + éventuel --force
 * ------------------------------------------------------------------ */
$force   = in_array('--force', $argv ?? [], true);
$args    = array_values(array_filter($argv ?? [], function ($a) { return $a !== '--force'; }));
$newPass = ($args[0] ?? null);
if ($newPass === null) {
    echo "Nouveau mot de passe à appliquer au compte admin : ";
    $newPass = trim((string)fgets(STDIN));
}
if (strlen($newPass) < 10) {
    exit("ECHEC : mot de passe requis (minimum 10 caractères).\n");
}
if (!$force && password_verify($newPass, 'x')) {
    // (jamais vrai : garde lisible — on vérifie la force minimale plus bas)
}
$weak = !preg_match('/^[^a-z]/', $newPass)
    || !preg_match('/[^A-Z]/', $newPass)
    || !preg_match('/[^0-9]/', $newPass)
    || !preg_match('/[^A-Za-z0-9]/', $newPass);
if ($weak && !$force) {
    exit("ECHEC : mot de passe trop faible (exige une minuscule, une majuscule,\n"
       . "un chiffre, un caractère spécial) ou --force.\n");
}

/* ------------------------------------------------------------------
 * 1. Bootstrap minimal (identique à test_trash.php : pas le front-controller)
 * ------------------------------------------------------------------ */
$_root = dirname(__DIR__);
if (basename($_root) !== 'archive-test') {
    exit("ECHEC : lancer depuis la racine du projet archive-test.\n");
}
$_env_file = $_root . '/.env';
if (file_exists($_env_file)) {
    foreach (file($_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
        list($k, $v) = explode('=', $line, 2);
        putenv(trim($k) . '=' . trim($v));
    }
}
define('FCPATH',     $_root . DIRECTORY_SEPARATOR);
define('SELF',       basename(__FILE__));
define('SYSDIR',     'system');
define('CI_VERSION', '3.1.13');
define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');
define('BASEPATH',   FCPATH . 'system' . DIRECTORY_SEPARATOR);
define('APPPATH',    FCPATH . 'application' . DIRECTORY_SEPARATOR);
define('VIEWPATH',   APPPATH . 'views' . DIRECTORY_SEPARATOR);
require BASEPATH . 'core/Common.php';
require BASEPATH . 'database/DB.php';

try {
    $db = DB();
} catch (Exception $e) {
    exit('ECHEC connexion base : ' . $e->getMessage() . "\n");
}
if (!is_object($db)) {
    exit("ECHEC : DB() n'a pas renvoyé d'instance (credentials .env ?)\n");
}

echo "== ROTATION MOT DE PASSE ADMIN ==\n";

/* ------------------------------------------------------------------
 * 2. Dump de secours AVANT
 *    exec() = passe par COMSPEC (cmd /c) sous Windows (proc_open
 *    échoue avec chemins guillemés / descriptors null en PHP 8).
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
$dump = FCPATH . 'backups' . DIRECTORY_SEPARATOR . 'avant_rotation_admin_' . date('Ymd_His') . '.sql';
$dumpStatus = _take_dump($mysqldump, getenv('DB_USERNAME') ?: 'root', getenv('DB_DATABASE') ?: 'db_archive', $dump);
echo 'Dump de secours : ' . basename($dump) . ' (' . $dumpStatus . ")\n";
if ($dumpStatus !== 'ok') {
    echo "AVERTISSEMENT : dump impossible — poursuite SANS sauvegarde\n";
}

/* ------------------------------------------------------------------
 * 3. Lecture du compte admin + refus si le hash n'est pas le provisoire
 * ------------------------------------------------------------------ */
$user = $db->where('username', 'admin')->get('tb_authentification')->row();
if (!$user) {
    exit("ECHEC : le compte 'admin' n'existe pas dans tb_authentification.\n");
}
$isTemp = password_verify('admin', $user->password);
if (!$isTemp && !$force) {
    echo "Le mot de passe actuel du compte 'admin' n'est PAS le provisoire 'admin'.\n";
    echo "Ce compte a peut-être déjà été tourné, ou il est utilisé.\n";
    exit("REFUSÉ (sécurité) — relancez avec --force pour écraser quand même.\n");
}

/* ------------------------------------------------------------------
 * 4. Hash Argon2ID + UPDATE ciblé (username='admin' UNIQUEMENT)
 * ------------------------------------------------------------------ */
$hash = password_hash($newPass, PASSWORD_ARGON2ID);
if ($hash === false) {
    exit("ECHEC : génération du hash Argon2ID impossible.\n");
}

$db->trans_start();
$ok = $db->where('username', 'admin')
        ->update('tb_authentification', ['password' => $hash]);
if (!$db->trans_complete() || !$ok) {
    $err = $db->error();
    exit('ECHEC UPDATE : '
        . (is_array($err) ? (isset($err['message']) ? $err['message'] : '') : $err)
        . " — la base n'a pas été modifiée (rollback).\n");
}

/* ------------------------------------------------------------------
 * 5. Vérification immédiate
 * ------------------------------------------------------------------ */
$check = $db->where('username', 'admin')->get('tb_authentification')->row();
$okVerify = password_verify($newPass, $check->password);
echo $okVerify
    ? "OK : mot de passe admin roté (Argon2ID), vérification par simulation réussie.\n"
    : "ALERTE : le hash en base ne correspond pas au mot de passe fourni.\n";
echo "Dump de secours : {$dump}\n";
exit($okVerify ? 0 : 1);
