<?php
declare(strict_types=1);
namespace Cv;
use RuntimeException;

final class PdfCompiler {
    public function __construct(private string $root) {}

    /** Compile in the private writable var/ directory, never below document root. */
    public function compile(string $latex): string {
        if (!function_exists('proc_open')) {
            throw new RuntimeException('Le serveur PHP doit autoriser proc_open pour lancer XeLaTeX.');
        }
        $settingsFile = $this->root.'/config/local.php';
        $settings = is_file($settingsFile) ? require $settingsFile : [];
        $settings = is_array($settings) ? $settings : [];
        $xelatex = $settings['xelatex_bin'] ?? getenv('CV_BUILDER_XELATEX_BIN') ?: 'xelatex';
        if (!is_string($xelatex) || $xelatex === '') throw new RuntimeException('Chemin XeLaTeX invalide');

        $scratch = $this->root.'/var/generated';
        if (!is_dir($scratch) && !@mkdir($scratch, 0700, true)) {
            throw new RuntimeException('Dossier var/generated indisponible.');
        }
        $work = $scratch.'/cv-'.bin2hex(random_bytes(8));
        if (!@mkdir($work, 0700)) throw new RuntimeException('Impossible de créer un dossier temporaire privé.');
        try {
            if (!copy($this->root.'/legacy/kyvernitis-resume.cls', $work.'/kyvernitis-resume.cls')) {
                throw new RuntimeException('Classe LaTeX introuvable.');
            }
            if (file_put_contents($work.'/cv.tex', $latex) === false) {
                throw new RuntimeException('Écriture du fichier LaTeX impossible.');
            }
            $command = [$xelatex, '-no-shell-escape', '-interaction=nonstopmode',
                '-halt-on-error', '-file-line-error', 'cv.tex'];
            // A second pass resolves references and hyperlinks when the class needs it.
            for ($pass = 1; $pass <= 2; $pass++) {
                $process = @proc_open($command, [
                    0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w'],
                ], $pipes, $work);
                if (!is_resource($process)) {
                    throw new RuntimeException('Impossible de démarrer XeLaTeX : vérifie son chemin et les permissions PHP.');
                }
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[2]);
                $exit = proc_close($process);
                if ($exit !== 0 || !is_file($work.'/cv.pdf')) {
                    $log = (string)@file_get_contents($work.'/cv.log');
                    throw new RuntimeException("Erreur XeLaTeX :\n".substr($log ?: ($stdout."\n".$stderr), -4000));
                }
            }
            $binary = file_get_contents($work.'/cv.pdf');
            if ($binary === false) throw new RuntimeException('Le PDF compilé est illisible.');
            return $binary;
        } finally {
            foreach (glob($work.'/*') ?: [] as $path) {
                if (is_file($path)) @unlink($path);
            }
            @rmdir($work);
        }
    }
}
