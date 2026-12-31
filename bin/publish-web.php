#!/usr/bin/env php
<?php
declare(strict_types=1);
/** Deploy only publicly needed files to a PHP-capable document root. */
$options = [];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z-]+)=(.+)$/', $arg, $m)) $options[$m[1]] = $m[2];
}
if (!isset($options['webroot']) || isset($options['help'])) {
    echo "Usage: php bin/publish-web.php --webroot=/home/user/public_html/cv\n";
    exit(isset($options['help']) ? 0 : 1);
}
$root = realpath(dirname(__DIR__));
$destination = $options['webroot'];
if (!is_dir($destination) && !@mkdir($destination, 0755, true)) {
    fwrite(STDERR, "Impossible de créer le dossier public : {$destination}\n");
    exit(1);
}
$destination = realpath($destination);
if ($root === false || $destination === false || $destination === $root) {
    fwrite(STDERR, "Répertoire de déploiement incorrect.\n");
    exit(1);
}
foreach (['index.php','api.php','_bootstrap.php','app.js','style.css'] as $name) {
    if (!@copy($root.'/public/'.$name, $destination.'/'.$name)) {
        fwrite(STDERR, "Échec de copie : {$name}\n");
        exit(1);
    }
}
$settings = "<?php\n// Chemin absolu vers le moteur PHP et les CV (hors document root).\nreturn ['root' => ".var_export($root, true)."];\n";
if (file_put_contents($destination.'/site-config.php', $settings, LOCK_EX) === false) {
    fwrite(STDERR, "Impossible de créer site-config.php\n");
    exit(1);
}
echo "Interface Web publiée dans : {$destination}\n";
echo "Fichiers privés conservés dans : {$root}\n";
echo "Vérifie config/local.php, les droits sur var/variants et HTTPS.\n";
