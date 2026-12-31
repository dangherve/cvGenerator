<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
use Cv\Repository;
use Cv\Builder;
use Cv\Renderer;
function check(bool $condition,string $message): void {
    if (!$condition) throw new RuntimeException('Échec : '.$message);
}
$repo=new Repository(dirname(__DIR__));
$builder=new Builder($repo);
check(count($repo->profiles())===6,'6 profils disponibles');
foreach (['fr','en'] as $lang) {
    check(count($repo->catalog($lang))>=3,'catalogue '.$lang);
    foreach (array_keys($repo->profiles()) as $profile) {
        $cv=$builder->build(['profile'=>$profile,'lang'=>$lang]);
        if ($repo->usesExampleData()) check($cv['name']==='Alex Example','identité fictive');
        check(count($cv['sections'])>=3,'sections '.$profile);
        check(str_contains(Renderer::latex($cv),'\\begin{document}'),'LaTeX '.$profile);
        check(str_contains(Renderer::html($cv),'<html'),'HTML '.$profile);
    }
}
$original=$builder->build(['profile'=>'standard','lang'=>'fr']);
$custom=$builder->build(['profile'=>'standard','lang'=>'fr','custom'=>['title'=>'C++ & PHP_100%']]);
check(str_contains(Renderer::latex($custom),'C++ \\& PHP\\_100\\%'),'échappement spéciaux');
check($original===$builder->build(['profile'=>'standard','lang'=>'fr']),'standard non modifié');
echo "Tests fonctionnels réussis : profils FR/EN, standard préservé, HTML/LaTeX, caractères spéciaux.\n";
