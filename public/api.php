<?php
declare(strict_types=1);
define('CV_INTERNAL_ENTRY', true);
require __DIR__.'/_bootstrap.php';
use Cv\Repository;
use Cv\Builder;
use Cv\Renderer;
use Cv\PdfCompiler;
use Cv\AiTailor;
use Cv\Applications;

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$repo=new Repository($appRoot);
$builder=new Builder($repo);
function sendJson(mixed $result,int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    exit;
}
try {
    $action=(string)($_GET['action']??'');
    $localFile=$appRoot.'/config/local.php';
    $local=is_file($localFile) ? require $localFile : [];
    $auth=is_array($local['applications']['auth']??null) ? $local['applications']['auth'] : [];
    $authenticated=!empty($_SESSION['cv_account']) && $_SESSION['cv_account']==='owner';
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        if ($action==='auth_status') sendJson(['authenticated'=>$authenticated,'configured'=>!empty($auth['password_hash'])]);
        if (in_array($action,['applications','application','application_pdf'],true)) {
            if (!$authenticated) sendJson(['error'=>'Connexion requise'],401);
            $store=new Applications($appRoot);
            if ($action==='applications') sendJson(['items'=>$store->list('owner')]);
            if ($action==='application') sendJson(['item'=>$store->get((string)($_GET['id']??''),'owner')]);
            $pdf=$store->pdf((string)($_GET['id']??''),'owner');
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="candidature.pdf"');
            header('Content-Length: '.strlen($pdf));
            echo $pdf; exit;
        }
        if ($action==='initial') {
            $lang=(string)($_GET['lang']??'fr');
            $profile=(string)($_GET['profile']??'standard');
            sendJson([
                'profiles'=>$repo->profiles(), 'variants'=>$repo->variants(),
                'state'=>$builder->baseState($profile,$lang),
            ]);
        }
        if ($action==='base') {
            $lang=(string)($_GET['lang']??'fr');
            $profile=(string)($_GET['profile']??'standard');
            $state=$builder->baseState($profile,$lang);
            $builder->build($state);
            sendJson(['state'=>$state]);
        }
        if ($action==='variant') {
            $id=(string)($_GET['id']??'');
            $variant=$repo->variant($id);
            $state=array_intersect_key($variant,array_flip(['profile','lang','region','template','custom']));
            $builder->build($state);
            sendJson(['state'=>$state]);
        }
        throw new RuntimeException('Action inconnue');
    }
    if ($_SERVER['REQUEST_METHOD']!=='POST') throw new RuntimeException('Méthode inconnue');
    $token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
    if (!is_string($token) || !hash_equals((string)($_SESSION['csrf']??''),$token)) {
        sendJson(['error'=>'Session expirée, actualise la page'],403);
    }
    if ((int)($_SERVER['CONTENT_LENGTH']??0)>700000) sendJson(['error'=>'Requête trop volumineuse'],413);
    $payload=json_decode((string)file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
    if ($action==='login') {
        $last=(int)($_SESSION['login_last']??0);
        $attempts=(int)($_SESSION['login_attempts']??0);
        if ($attempts>=5 && $last>time()-300) sendJson(['error'=>'Trop de tentatives, réessaie plus tard'],429);
        $valid=!empty($auth['password_hash']) && is_string($auth['password_hash']) && password_verify((string)($payload['password']??''),$auth['password_hash']);
        if (!$valid) {
            $_SESSION['login_attempts']=$last>time()-300 ? $attempts+1 : 1;
            $_SESSION['login_last']=time();
            sendJson(['error'=>'Identifiants incorrects'],401);
        }
        session_regenerate_id(true);
        $_SESSION['cv_account']='owner';
        $_SESSION['login_attempts']=0;
        sendJson(['authenticated'=>true]);
    }
    if ($action==='logout') { unset($_SESSION['cv_account']); session_regenerate_id(true); sendJson(['authenticated'=>false]); }
    if (in_array($action,['application_save','application_delete'],true)) {
        if (!$authenticated) sendJson(['error'=>'Connexion requise'],401);
        $store=new Applications($appRoot);
        if ($action==='application_delete') {
            $store->delete((string)($payload['id']??''),'owner',(int)($payload['revision']??-1));
            sendJson(['ok'=>true]);
        }
        $input=$payload['application']??null;
        if (!is_array($input)) throw new RuntimeException('Candidature absente');
        $cv=$builder->build($input['state']??[]);
        if (function_exists('set_time_limit')) @set_time_limit(120);
        $pdf=(new PdfCompiler($repo->root()))->compile(Renderer::latex($cv));
        sendJson($store->save('owner',$input,$pdf));
    }
    $state=$payload['state']??null;
    if (!is_array($state)) throw new RuntimeException('Configuration absente');
    if ($action==='tailor') {
        // Basic per-session throttle; protect the site at Apache/Nginx too.
        $last=(int)($_SESSION['last_ai_request']??0);
        if ($last>time()-30) sendJson(['error'=>'Attends 30 secondes entre deux analyses.'],429);
        $_SESSION['last_ai_request']=time();
        $offer=(string)($payload['offer']??'');
        $provider=(string)($payload['provider']??'');
        $draft=(new AiTailor($repo,$builder))->propose($state,$offer,$provider);
        sendJson($draft);
    }
    // AI variants may contain sections/overrides. These are allowed only after
    // the user explicitly accepts the proposed draft in the browser.
    $cv=$builder->build($state); // also validate each saved variant
    if ($action==='save') {
        $id=$repo->saveVariant($state,(string)($payload['name']??''));
        sendJson(['ok'=>true,'id'=>$id,'variants'=>$repo->variants()]);
    }
    if ($action==='json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="cv.json"');
        echo json_encode($cv,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        exit;
    }
    if ($action==='tex') {
        header('Content-Type: application/x-tex; charset=utf-8');
        header('Content-Disposition: attachment; filename="cv.tex"');
        echo Renderer::latex($cv);
        exit;
    }
    if ($action==='pdf') {
        if (function_exists('set_time_limit')) @set_time_limit(120);
        $binary=(new PdfCompiler($repo->root()))->compile(Renderer::latex($cv));
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="cv_'.$cv['baseProfile'].'_'.$cv['lang'].'.pdf"');
        header('Content-Length: '.strlen($binary));
        echo $binary;
        exit;
    }
    throw new RuntimeException('Action inconnue');
} catch (Throwable $e) {
    error_log('cv-builder: '.$e->getMessage());
    sendJson(['error'=>substr($e->getMessage(),0,1500)],400);
}
