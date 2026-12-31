<?php
declare(strict_types=1);
namespace Cv;
use RuntimeException;
final class Repository {
    public function __construct(private string $root) {}
    public function root(): string { return $this->root; }
    public function loadJson(string $path): array {
        if (!is_file($path)) throw new RuntimeException("Fichier absent : $path");
        $data = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new RuntimeException("Fichier JSON incorrect : $path");
        return $data;
    }
    private function profileDirectory(): string {
        $local=$this->root.'/config/profiles';
        return $this->usesExampleData() ? $local.'/example' : $local;
    }
    public function usesExampleData(): bool {
        return !glob($this->root.'/data/catalog/*.json') && !glob($this->root.'/config/profiles/*.json');
    }
    public function identity(): array {
        $file=$this->root.'/config/local.php';
        $settings=is_file($file) ? require $file : [];
        if (is_array($settings) && isset($settings['identity']) && is_array($settings['identity'])) {
            return $settings['identity'];
        }
        if (!$this->usesExampleData()) throw new RuntimeException('Configure identity dans config/local.php pour tes données personnelles.');
        return (require $this->root.'/config/local.example.php')['identity'];
    }
    public function profiles(): array {
        $result=[];
        foreach (glob($this->profileDirectory().'/*.json') as $file) {
            $p=$this->loadJson($file);
            $result[$p['id']]=$p['label'];
        }
        return $result;
    }
    public function profile(string $name): array {
        if (!preg_match('/^[a-z][a-z0-9_-]{0,45}$/', $name)) throw new RuntimeException('Profil invalide');
        return $this->loadJson($this->profileDirectory().'/'.$name.'.json');
    }
    public function catalog(string $lang): array {
        if (!in_array($lang,['fr','en'],true)) throw new RuntimeException('Langue invalide');
        $folder=$this->root.'/data/catalog';
        if ($this->usesExampleData()) $folder.='/example';
        return $this->loadJson($folder.'/'.$lang.'.json');
    }
    public function variants(): array {
        $result=[];
        foreach (glob($this->root.'/var/variants/*.json') as $path) {
            $obj=$this->loadJson($path);
            $result[basename($path,'.json')]=['label'=>$obj['name'] ?? basename($path,'.json'), 'lang'=>$obj['lang'] ?? 'fr'];
        }
        return $result;
    }
    public function variant(string $name): array {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $name)) throw new RuntimeException('Nom de variante invalide');
        return $this->loadJson($this->root.'/var/variants/'.$name.'.json');
    }
    public function saveVariant(array $state, string $label): string {
        $label=trim($label);
        if ($label==='' || mb_strlen($label)>80) throw new RuntimeException('Nom de variante requis (80 caractères maximum)');
        $id='v_'.date('Ymd_His').'_'.bin2hex(random_bytes(3));
        $path=$this->root.'/var/variants/'.$id.'.json';
        $content=['name'=>$label, 'savedAt'=>date(DATE_ATOM)] + $state;
        if (file_put_contents($path, json_encode($content,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),LOCK_EX)===false) {
            throw new RuntimeException('Impossible de sauvegarder la variante');
        }
        return $id;
    }
}
