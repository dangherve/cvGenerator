<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
use Cv\Applications;
$root=sys_get_temp_dir().'/cv-app-test-'.bin2hex(random_bytes(5));
mkdir($root.'/config',0700,true);
mkdir($root.'/var',0700,true);
try {
    file_put_contents($root.'/config/local.php', "<?php return ['applications'=>['primary'=>'json','backends'=>['json'=>['enabled'=>true],'sqlite'=>['enabled'=>true]]]];");
    $store=new Applications($root);
    $input=['company'=>'Example','position'=>'Developer','state'=>['profile'=>'standard','lang'=>'fr']];
    $created=$store->save('owner',$input,'%PDF-test');
    assert($created['revision']===1);
    assert($created['pendingCopies']===[]);
    assert(count($store->list('owner'))===1);
    assert($store->pdf($created['id'],'owner')==='%PDF-test');
    $input['id']=$created['id'];
    $input['revision']=1;
    $input['status']='sent';
    $updated=$store->save('owner',$input,'%PDF-test2');
    assert($updated['revision']===2);
    try {$store->save('owner',$input,'%PDF-test3'); throw new Exception('Expected revision conflict');}
    catch (RuntimeException $e) {assert(str_contains($e->getMessage(),'Conflit'));}
    $store->delete($created['id'],'owner',2);
    assert(count($store->list('owner'))===0);
    echo "Application storage smoke test OK\n";
} finally {
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $entry) {$entry->isDir()?rmdir($entry->getPathname()):unlink($entry->getPathname());}
    rmdir($root);
}
