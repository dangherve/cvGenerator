<?php
declare(strict_types=1);

use Cv\PdfCompiler;

require_once __DIR__.'/../src/bootstrap.php';

function checkTemp(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException('FAIL: '.$message);
}

if (!function_exists('proc_open')) {
    echo "SKIP: proc_open is unavailable.\n";
    exit(0);
}

$root = sys_get_temp_dir().'/cv-pdf-test-'.bin2hex(random_bytes(8));
checkTemp(@mkdir($root, 0700), 'Create fixture directory');
$marker = $root.'/compile-path.txt';
$originalBin = getenv('CV_BUILDER_XELATEX_BIN');
$originalMarker = getenv('CV_TEST_TMP_MARKER');
try {
    checkTemp(@mkdir($root.'/legacy',0700), 'Create class fixture directory');
    checkTemp(@mkdir($root.'/config',0700), 'Create config fixture directory');
    // var/ deliberately does not exist: generation must work without it.
    checkTemp(file_put_contents($root.'/legacy/kyvernitis-resume.cls', '% fake class') !== false,
        'Write test class file');
    $fakeXelatex = $root.'/fake-xelatex';
    $fakeScript = "#!/bin/sh\n".'printf "%s" "$PWD" > "$CV_TEST_TMP_MARKER"'."\n".
        "printf '%%PDF-1.4\\nmock\\n' > cv.pdf\n";
    checkTemp(file_put_contents($fakeXelatex, $fakeScript) !== false && chmod($fakeXelatex,0700),
        'Create fake XeLaTeX executable');
    putenv('CV_BUILDER_XELATEX_BIN='.$fakeXelatex);
    putenv('CV_TEST_TMP_MARKER='.$marker);
    $pdf = (new PdfCompiler($root))->compile("\\begin{document}mock\\end{document}\n");
    checkTemp(str_starts_with($pdf, '%PDF-1.4'), 'Compiler returns generated PDF');
    $workPath = trim((string)file_get_contents($marker));
    $tempRoot = realpath(sys_get_temp_dir());
    checkTemp($tempRoot !== false && str_starts_with($workPath, $tempRoot.'/cv-'),
        'Build runs in system temp, not repository var/generated');
    checkTemp(!file_exists($workPath), 'Temporary directory removed after compilation');
    checkTemp(!file_exists($root.'/var'), 'Build does not create or modify repository var');
    echo "PDF temporary compilation test passed.\n";
} finally {
    if ($originalBin === false) putenv('CV_BUILDER_XELATEX_BIN');
    else putenv('CV_BUILDER_XELATEX_BIN='.$originalBin);
    if ($originalMarker === false) putenv('CV_TEST_TMP_MARKER');
    else putenv('CV_TEST_TMP_MARKER='.$originalMarker);
    foreach (glob($root.'/*/*') ?: [] as $path) if (is_file($path)) @unlink($path);
    foreach (glob($root.'/*') ?: [] as $path) {
        if (is_file($path)) @unlink($path);
        elseif (is_dir($path)) @rmdir($path);
    }
    @rmdir($root);
}
