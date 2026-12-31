<?php
declare(strict_types=1);
define('CV_INTERNAL_ENTRY', true);
require __DIR__.'/_bootstrap.php';
use Cv\Repository;
use Cv\Builder;
use Cv\Renderer;
use Cv\PdfCompiler;
use Cv\AiTailor;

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
    if ($_SERVER['REQUEST_METHOD']==='GET') {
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
