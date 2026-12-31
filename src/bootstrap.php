<?php
declare(strict_types=1);
spl_autoload_register(static function(string $class): void {
    if (str_starts_with($class, 'Cv\\')) {
        $file = __DIR__ . '/' . substr($class, 3) . '.php';
        if (is_file($file)) require $file;
    }
});
// Some minimal PHP installations omit mbstring but include iconv.
if (!function_exists('mb_substr')) {
    function mb_substr(string $str, int $start, ?int $length = null): string {
        return iconv_substr($str, $start, $length ?? iconv_strlen($str,'UTF-8'), 'UTF-8') ?: '';
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $str): int { return iconv_strlen($str,'UTF-8'); }
}
