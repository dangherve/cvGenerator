<?php
declare(strict_types=1);
namespace Cv;
use RuntimeException;
final class Builder {
    public function __construct(private Repository $repository) {}
    public function build(array $options): array {
        $profile=(string)($options['profile'] ?? 'standard');
        $lang=(string)($options['lang'] ?? 'fr');
        $region=(string)($options['region'] ?? 'qc');
        $template=(string)($options['template'] ?? 'original');
        if (!in_array($lang,['fr','en'],true)) throw new RuntimeException('Langue non supportée');
        if (!in_array($region,['qc','ca','fr','au','uk'],true)) throw new RuntimeException('Pays non supporté');
        if (!in_array($template,['original','compact'],true)) throw new RuntimeException('Modèle inconnu');
        $cfg=$this->repository->profile($profile);
        $base=$cfg['languages'][$lang] ?? null;
        if (!is_array($base)) throw new RuntimeException('Profil sans traduction');
        $catalog=$this->repository->catalog($lang);
        $custom=$options['custom'] ?? [];
        if (!is_array($custom)) throw new RuntimeException('Personnalisation invalide');
        // The profile stays immutable; all overrides are applied to a fresh in-memory copy.
        $sections=$base['sections'];
        if (array_key_exists('sections',$custom)) {
            if (!is_array($custom['sections']) || count($custom['sections'])>25) throw new RuntimeException('Sections invalides');
            $sections=[];
            $allowedTypes=['work','skills','two_columns','flight'];
            foreach ($custom['sections'] as $raw) {
                if (!is_array($raw)) continue;
                $type=(string)($raw['type'] ?? 'work');
                if (!in_array($type,$allowedTypes,true)) throw new RuntimeException('Type de section invalide');
                $ids=[];
                foreach (($raw['items'] ?? []) as $id) {
                    if (is_string($id) && isset($catalog[$id]) && !in_array($id,$ids,true)) $ids[]=$id;
                }
                if ($ids) $sections[]=[
                    'id'=>preg_replace('/[^a-zA-Z0-9_-]/','',substr((string)($raw['id']??'custom'),0,40)),
                    'title'=>mb_substr((string)($raw['title']??''),0,140),
                    'type'=>$type, 'items'=>$ids,
                ];
            }
        }
        $overrides=(array)($custom['overrides'] ?? []);
        if (count($overrides)>180) throw new RuntimeException('Modifications invalides');
        foreach ($overrides as $id=>$fields) {
            if (!isset($catalog[$id]) || !is_array($fields)) continue;
            foreach (['title','date','place','description','details'] as $key) {
                if (isset($fields[$key]) && is_string($fields[$key])) {
                    $catalog[$id][$key]=mb_substr($fields[$key],0,4000);
                }
            }
            if (isset($fields['bullets']) && is_array($fields['bullets'])) {
                $catalog[$id]['bullets']=array_map(static fn($x)=>mb_substr((string)$x,0,1500),array_slice($fields['bullets'],0,30));
            }
        }
        $title=(string)($custom['title'] ?? $base['title']);
        $summary=$base['summary'];
        if (isset($custom['summary'])) {
            if (!is_array($custom['summary'])) throw new RuntimeException('Résumé invalide');
            $summary=array_slice(array_map('strval',$custom['summary']),0,12);
        }
        // Allow empty summary: some standard profiles intentionally have no summary.
        $summary=array_values(array_filter(array_map('trim',$summary),static fn($s)=>$s!==''));
        $resultSections=[];
        foreach ($sections as $section) {
            $entries=[];
            foreach ($section['items'] as $id) {
                if (!isset($catalog[$id])) continue;
                $item=$catalog[$id];
                if ($section['type']==='flight' && $item['details']===[]) continue;
                $entries[]=$item;
            }
            if ($entries) $resultSections[]=$section+['entries'=>$entries];
            if ($entries) $resultSections[count($resultSections)-1]['entries']=$entries;
        }
        $identity=$this->repository->identity();
        $phone=(array)($identity['phone'] ?? []);
        return [
            'name'=>(string)($identity['name'] ?? ''),
            'title'=>mb_substr($title,0,200),
            'lang'=>$lang,
            'region'=>$region,
            'template'=>$template,
            'paper'=>in_array($region,['qc','ca'],true)?'letterpaper':'a4paper',
            'phone'=>(string)($phone[$region] ?? ''),
            'email'=>(string)($identity['email'] ?? ''),
            'github'=>(string)($identity['github'] ?? ''),
            'gitlab'=>(string)($identity['gitlab'] ?? ''),
            'linkedin'=>(string)($identity['linkedin'] ?? ''),
            'website'=>(string)($identity['website'] ?? ''),
            'summaryTitle'=>(string)$base['summaryTitle'],
            'summary'=>$summary,
            'sections'=>$resultSections,
            'baseProfile'=>$profile,
        ];
    }
    public function baseState(string $profile, string $lang, string $region='qc', string $template='original'): array {
        $p=$this->repository->profile($profile);
        return [
            'profile'=>$profile, 'lang'=>$lang, 'region'=>$region, 'template'=>$template,
            'custom'=>[
                'title'=>$p['languages'][$lang]['title'],
                'summary'=>$p['languages'][$lang]['summary'],
                'sections'=>$p['languages'][$lang]['sections'],
                'overrides'=>new \stdClass(),
            ],
        ];
    }
}
