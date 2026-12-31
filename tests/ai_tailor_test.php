<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
use Cv\Repository;
use Cv\Builder;
use Cv\AiTailor;

$repo=new Repository(dirname(__DIR__));
$tailor=new AiTailor($repo,new Builder($repo));
$state=(new Builder($repo))->baseState('standard','fr');
function fails(callable $test,string $message): void {
    try {$test();} catch (RuntimeException $e) {echo "OK: $message\n";return;}
    throw new RuntimeException("Validation manquante : $message");
}
fails(fn()=> $tailor->propose($state,'short','gemini'),'offre trop courte');
fails(fn()=> $tailor->propose($state,str_repeat('A',20001),'ollama'),'offre trop longue');
fails(fn()=> $tailor->propose($state,str_repeat('A',70),'unknown'),'fournisseur inconnu');
foreach (['gemini','groq','mistral','openrouter'] as $provider) {
    // With missing credentials, each supported provider must fail before network access.
    if (getenv(strtoupper($provider).'_API_KEY') === false) {
        fails(fn()=> $tailor->propose($state,str_repeat('A',70),$provider),'clé absente '.$provider);
    }
}
echo "Validation d'entrée IA réussie. Les appels réseau doivent être testés avec des fournisseurs configurés.\n";
