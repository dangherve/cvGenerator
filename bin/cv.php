#!/usr/bin/env php
<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
use Cv\Repository;
use Cv\Builder;
use Cv\Renderer;
use Cv\PdfCompiler;

function usage(): void {
    echo <<<'HELP'
Générateur CV - CLI (PHP 8.1+)

  php bin/cv.php --list
  php bin/cv.php --profile=standard --lang=fr --format=pdf --output=cv.pdf
  php bin/cv.php --profile=avionics --lang=en --region=ca --template=compact --format=pdf --output=avionics.pdf
  php bin/cv.php --variant=v_xxx --format=pdf --output=tailored.pdf
  php bin/cv.php --profile=uav --lang=fr --format=html --output=cv.html

Options :
  --profile=standard|devops|embedded|avionics|pilot|uav
  --lang=fr|en          --region=qc|ca|fr|au|uk
  --template=original|compact
  --format=pdf|tex|html|json (default pdf)
  --output=path         --title="Titre personnalisé"
  --variant=ID          Recharge une variante sauvée sur le Web
  --list                Liste profils et variantes
  --help                Cette aide

HELP;
}
try {
    $opts=[];
    foreach (array_slice($argv,1) as $arg) {
        if (!str_starts_with($arg,'--')) throw new RuntimeException('Option inconnue : '.$arg);
        $parts=explode('=',substr($arg,2),2);
        $opts[$parts[0]]=$parts[1]??true;
    }
    if (isset($opts['help'])) { usage();exit(0); }
    $repo=new Repository(dirname(__DIR__));
    if (isset($opts['list'])) {
        echo "Profils :\n";
        foreach ($repo->profiles() as $id=>$name) echo "  $id — {$name['fr']} / {$name['en']}\n";
        echo "\nVariantes :\n";
        foreach ($repo->variants() as $id=>$meta) echo "  $id — {$meta['label']}\n";
        exit(0);
    }
    $allowed=['profile','lang','region','template','format','output','title','variant'];
    foreach ($opts as $key=>$v) if (!in_array($key,$allowed,true)) throw new RuntimeException('Option inconnue : '.$key);
    $options=[
        'profile'=>(string)($opts['profile']??'standard'),
        'lang'=>(string)($opts['lang']??'fr'),
        'region'=>(string)($opts['region']??'qc'),
        'template'=>(string)($opts['template']??'original'),
    ];
    if (isset($opts['variant'])) {
        $saved=$repo->variant((string)$opts['variant']);
        $options=array_replace($options,array_intersect_key($saved, array_flip(['profile','lang','region','template','custom'])));
    }
    foreach (['profile','lang','region','template'] as $key) if (isset($opts[$key])) $options[$key]=(string)$opts[$key];
    if (isset($opts['title'])) $options['custom']['title']=(string)$opts['title'];
    $cv=(new Builder($repo))->build($options);
    $format=(string)($opts['format']??'pdf');
    $body=match($format){
        'json'=>json_encode($cv, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),
        'tex'=>Renderer::latex($cv),
        'html'=>Renderer::html($cv),
        'pdf'=>(new PdfCompiler($repo->root()))->compile(Renderer::latex($cv)),
        default=>throw new RuntimeException('Format inconnu : '.$format),
    };
    if (isset($opts['output'])) {
        $dest=(string)$opts['output'];
        $folder=dirname($dest);
        if (!is_dir($folder)) throw new RuntimeException('Répertoire de sortie absent : '.$folder);
        if (file_put_contents($dest,$body)===false) throw new RuntimeException('Écriture impossible : '.$dest);
        echo "Généré : $dest\n";
    } else {
        if ($format==='pdf') throw new RuntimeException('Un PDF nécessite --output=chemin.pdf');
        echo $body;
    }
} catch (Throwable $e) {
    fwrite(STDERR,"Erreur : ".$e->getMessage()."\n");
    exit(1);
}
