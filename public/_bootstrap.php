<?php
declare(strict_types=1);
if (!defined('CV_INTERNAL_ENTRY')) { http_response_code(404); exit; }
/**
 * Resolves the private application directory for any PHP web server.
 * Default: <project>/public is the web root.
 * Shared hosting: publish these public files under public_html/cv and place
 * the private project alongside public_html; optionally set site-config.php.
 */
$siteFile = __DIR__.'/site-config.php';
$site = is_file($siteFile) ? require $siteFile : [];
$site = is_array($site) ? $site : [];
$envRoot = getenv('CV_BUILDER_ROOT');
$paths = array_filter([
    $site['root'] ?? null,
    is_string($envRoot) && $envRoot !== '' ? $envRoot : null,
    dirname(__DIR__),
    dirname(__DIR__).'/cv_builder',
    dirname(__DIR__).'/cv_builder_private',
    dirname(__DIR__,2).'/cv_builder',
    dirname(__DIR__,2).'/cv_builder_private',
]);
$appRoot = null;
foreach ($paths as $path) {
    if (!is_string($path)) continue;
    $candidate = realpath($path);
    if ($candidate !== false && is_file($candidate.'/src/bootstrap.php') && (is_file($candidate.'/data/catalog/fr.json') || is_file($candidate.'/data/catalog/example/fr.json'))) {
        $appRoot = $candidate;
        break;
    }
}
if ($appRoot === null) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'CV Builder: chemin de l\'application introuvable. Vérifie public/site-config.php.';
    exit;
}
require_once $appRoot.'/src/bootstrap.php';
// Session used only for CSRF protection; authentication is handled by the web server.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>$https,
        'httponly'=>true, 'samesite'=>'Strict']);
    session_start();
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow, noarchive');
