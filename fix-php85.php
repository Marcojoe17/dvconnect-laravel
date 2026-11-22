<?php
/** Run from your Laravel project directory: php path/to/fix-php85.php */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this fix from the command line.');
}

$path = getcwd().DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'database.php';
if (! is_file(getcwd().DIRECTORY_SEPARATOR.'artisan') || ! is_file($path)) {
    fwrite(STDERR, "Run this command from the dvconnect-app folder containing artisan and config/database.php.\n");
    exit(1);
}
$original = file_get_contents($path);
if ($original === false) {
    fwrite(STDERR, "Could not read config/database.php. No files changed.\n");
    exit(1);
}
// Match only unqualified PDO references. Existing \\PDO compatibility fallbacks stay intact.
$pattern = '~(?<![\x5c\w:])PDO::MYSQL_ATTR_SSL_CA\b~i';
$replacement = '(PHP_VERSION_ID >= 80500 ? \\Pdo\\Mysql::ATTR_SSL_CA : \\PDO::MYSQL_ATTR_SSL_CA)';
$updated = preg_replace_callback($pattern, static fn () => $replacement, $original, -1, $count);
if ($updated === null) {
    fwrite(STDERR, "Could not prepare the patch. No files changed.\n");
    exit(1);
}
if ($count === 0) {
    echo "No old unqualified PDO SSL constants found. No files changed.\n";
    echo "Clear Laravel's cache and restart the server if a warning is still visible.\n";
    exit(0);
}
try {
    token_get_all($updated, TOKEN_PARSE);
} catch (ParseError $error) {
    fwrite(STDERR, "The patched file did not pass PHP syntax validation. No files changed.\n");
    exit(1);
}
$backup = $path.'.before-php85-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.bak';
if (! copy($path, $backup)) {
    fwrite(STDERR, "Could not create a backup. No files changed.\n");
    exit(1);
}
$temp = $path.'.php85-'.bin2hex(random_bytes(3)).'.tmp';
if (file_put_contents($temp, $updated, LOCK_EX) !== strlen($updated)) {
    @unlink($temp);
    fwrite(STDERR, "Could not write the updated file. Original configuration is unchanged.\n");
    exit(1);
}
@chmod($temp, fileperms($path) & 0777);
if (! rename($temp, $path)) {
    @unlink($temp);
    fwrite(STDERR, "Could not replace the configuration. Original is unchanged; backup: $backup\n");
    exit(1);
}
echo "Updated $count old PDO SSL constant reference(s).\nBackup: $backup\n";
echo "Next: php artisan optimize:clear, then restart php artisan serve --no-reload.\n";
