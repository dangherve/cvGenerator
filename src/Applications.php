<?php
declare(strict_types=1);
namespace Cv;
use PDO;
use RuntimeException;

/** Private application storage. The configured primary is authoritative;
 * secondary stores are updated after a successful primary write. */
final class Applications {
    private array $config;
    private string $directory;
    public function __construct(private string $root) {
        $local=is_file($root.'/config/local.php') ? require $root.'/config/local.php' : [];
        $this->config=is_array($local['applications']??null) ? $local['applications'] : [];
        $this->directory=$root.'/var/applications';
        $this->ensureDir($this->directory);
    }
    private function ensureDir(string $dir): void {
        if (!is_dir($dir) && !@mkdir($dir,0700,true)) throw new RuntimeException('Dossier privé indisponible');
    }
    private function enabled(): array {
        $enabled=$this->config['backends']??['json'=>['enabled'=>true]];
        $names=[];
        foreach (['json','sqlite','mariadb'] as $name) if (!empty($enabled[$name]['enabled'])) $names[]=$name;
        if (!$names) throw new RuntimeException('Aucun stockage de candidatures activé');
        return $names;
    }
    private function primary(): string {
        $primary=(string)($this->config['primary']??'json');
        if (!in_array($primary,$this->enabled(),true)) throw new RuntimeException('Stockage principal non activé');
        return $primary;
    }
    private function connection(string $backend): PDO {
        if ($backend==='sqlite') {
            $path=$this->directory.'/applications.sqlite';
            $db=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $db->exec('PRAGMA busy_timeout=5000');
        } else {
            $cfg=$this->config['backends']['mariadb']??[];
            $host=(string)($cfg['host']??'127.0.0.1');
            $port=(int)($cfg['port']??3306);
            $database=(string)($cfg['database']??'cv_generator');
            if (!preg_match('/^[a-zA-Z0-9_]+$/',$database)) throw new RuntimeException('Nom de base invalide');
            $db=new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
                (string)($cfg['user']??''),(string)($cfg['password']??''),
                [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
        }
        $payloadType=$backend==='mariadb' ? 'LONGTEXT' : 'TEXT';
        $db->exec('CREATE TABLE IF NOT EXISTS cv_applications (id VARCHAR(40) PRIMARY KEY, owner VARCHAR(100) NOT NULL, payload '.$payloadType.' NOT NULL, revision INTEGER NOT NULL)');
        return $db;
    }
    private function jsonPath(string $id): string {return $this->directory.'/json/'.$id.'.json';}
    private function read(string $backend,string $id): ?array {
        if ($backend==='json') {
            $path=$this->jsonPath($id);
            return is_file($path) ? json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR) : null;
        }
        $stmt=$this->connection($backend)->prepare('SELECT payload FROM cv_applications WHERE id=?');
        $stmt->execute([$id]);
        $payload=$stmt->fetchColumn();
        return $payload===false ? null : json_decode((string)$payload,true,512,JSON_THROW_ON_ERROR);
    }
    private function write(string $backend,array $record): void {
        if ($backend==='json') {
            $this->ensureDir($this->directory.'/json');
            $path=$this->jsonPath($record['id']);
            $tmp=$path.'.'.bin2hex(random_bytes(6)).'.tmp';
            try {
                if (file_put_contents($tmp,json_encode($record,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)===false) throw new RuntimeException('Écriture JSON impossible');
                chmod($tmp,0600);
                if (!rename($tmp,$path)) throw new RuntimeException('Publication JSON impossible');
            } finally {if (is_file($tmp)) unlink($tmp);}
            return;
        }
        $db=$this->connection($backend);
        $payload=json_encode($record,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if ($backend==='sqlite') {
            $sql='INSERT INTO cv_applications (id,owner,payload,revision) VALUES (?,?,?,?) ON CONFLICT(id) DO UPDATE SET owner=excluded.owner,payload=excluded.payload,revision=excluded.revision';
        } else {
            $sql='INSERT INTO cv_applications (id,owner,payload,revision) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE owner=VALUES(owner),payload=VALUES(payload),revision=VALUES(revision)';
        }
        $db->prepare($sql)->execute([$record['id'],$record['owner'],$payload,$record['revision']]);
    }
    private function all(string $backend): array {
        if ($backend==='json') {
            $out=[];
            foreach (glob($this->directory.'/json/*.json')?:[] as $path) {
                $record=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
                if (is_array($record)) $out[]=$record;
            }
            return $out;
        }
        return array_map(static fn($r)=>json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR),
            $this->connection($backend)->query('SELECT payload FROM cv_applications')->fetchAll(PDO::FETCH_ASSOC));
    }
    private function validateId(string $id): void {
        if (!preg_match('/^[a-f0-9]{32}$/',$id)) throw new RuntimeException('Identifiant invalide');
    }
    public function list(string $owner): array {
        $items=array_values(array_filter($this->all($this->primary()),
            static fn($r)=>($r['owner']??null)===$owner && empty($r['deleted'])));
        usort($items,static fn($a,$b)=>strcmp($b['updatedAt'],$a['updatedAt']));
        return array_map(static fn($r)=>array_diff_key($r,['state'=>true]),$items);
    }
    public function get(string $id,string $owner): array {
        $this->validateId($id);
        $record=$this->read($this->primary(),$id);
        if (!$record || $record['owner']!==$owner || !empty($record['deleted'])) throw new RuntimeException('Candidature introuvable');
        return $record;
    }
    public function save(string $owner,array $input,string $pdf): array {
        $id=(string)($input['id']??'');
        $old=null;
        if ($id!=='') $old=$this->get($id,$owner);
        else $id=bin2hex(random_bytes(16));
        if ($old && (int)($input['revision']??-1)!==$old['revision']) throw new RuntimeException('Conflit de révision : recharge la candidature');
        $company=trim((string)($input['company']??''));
        $position=trim((string)($input['position']??''));
        if ($company==='' || $position==='' || mb_strlen($company)>160 || mb_strlen($position)>160) throw new RuntimeException('Entreprise et poste requis (160 caractères maximum)');
        $state=$input['state']??null;
        if (!is_array($state)) throw new RuntimeException('CV absent');
        $record=['id'=>$id,'owner'=>$owner,'company'=>$company,'position'=>$position,
            'status'=>in_array($input['status']??'',['prepared','sent','interview','rejected','accepted'],true)?$input['status']:'prepared',
            'offer'=>mb_substr((string)($input['offer']??''),0,20000),
            'state'=>$state,'revision'=>($old['revision']??0)+1,
            'createdAt'=>$old['createdAt']??date(DATE_ATOM),'updatedAt'=>date(DATE_ATOM),'deleted'=>false];
        $dir=$this->directory.'/documents/'.$id;
        $this->ensureDir($dir);
        $revision=$record['revision'];
        $pdfPath=$dir.'/'.$revision.'.pdf';
        $jsonPath=$dir.'/'.$revision.'.json';
        if (file_put_contents($pdfPath,$pdf,LOCK_EX)===false) throw new RuntimeException('PDF non sauvegardé');
        chmod($pdfPath,0600);
        file_put_contents($jsonPath,json_encode($record,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX);
        chmod($jsonPath,0600);
        $this->write($this->primary(),$record);
        $failed=[];
        foreach ($this->enabled() as $backend) {
            if ($backend===$this->primary()) continue;
            try {$this->write($backend,$record);} catch (\Throwable $e) {
                error_log('cv-applications secondary '.$backend.': '.$e->getMessage());
                $failed[]=$backend;
            }
        }
        return ['id'=>$id,'revision'=>$revision,'pendingCopies'=>$failed];
    }
    public function pdf(string $id,string $owner): string {
        $record=$this->get($id,$owner);
        $path=$this->directory.'/documents/'.$id.'/'.$record['revision'].'.pdf';
        $data=@file_get_contents($path);
        if ($data===false) throw new RuntimeException('PDF archivé indisponible');
        return $data;
    }
    public function delete(string $id,string $owner,int $revision): void {
        $record=$this->get($id,$owner);
        if ($revision!==$record['revision']) throw new RuntimeException('Conflit de révision');
        $record['revision']++;
        $record['updatedAt']=date(DATE_ATOM);
        $record['deleted']=true;
        $this->write($this->primary(),$record);
        foreach ($this->enabled() as $backend) if ($backend!==$this->primary()) {
            try {$this->write($backend,$record);} catch (\Throwable $e) {error_log('cv-applications secondary '.$backend.': '.$e->getMessage());}
        }
    }
}
