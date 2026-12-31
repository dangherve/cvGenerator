<?php
declare(strict_types=1);
namespace Cv;
final class JobAnalyzer {
    // Lightweight, entirely local matching: no API calls, no invented qualifications.
    private const KEYWORDS = [
        'C++'=>['c++','cpp','c/c++'], 'Python'=>['python'], 'PHP'=>['php'],
        'Linux'=>['linux','debian','ubuntu'], 'DevOps'=>['devops','ci/cd','continuous integration','intégration continue'],
        'Docker'=>['docker'], 'Terraform'=>['terraform'], 'Ansible'=>['ansible'],
        'Cloud / AWS'=>['aws','cloud','infonuagique','ec2'],
        'Avionique'=>['avionics','avionique','aircraft avionics'],
        'Systèmes embarqués'=>['embedded','embarque','firmware'],
        'Temps réel'=>['real-time','real time','temps reel','rtos'],
        'FPGA'=>['fpga'], 'CAN'=>['can bus','can protocol','canopen','modbus',' bus can '],
        'Électronique'=>['electronic','electronique','hardware','materiel'],
        'Drones'=>['drone','uav','rpas','satp'],
        'Vision artificielle'=>['computer vision','vision par ordinateur','opencv','yolo'],
        'ROS'=>['ros2','ros 2','robotics','robotique'],
        'Sécurité'=>['cybersecurity','cybersecurite','security','securite'],
        'DO-178'=>['do-178','do178'],
        'Tests et validation'=>['verification','validation','tests unitaires','unit test'],
        'JavaScript'=>['javascript','typescript','react'],
        'Réseau'=>['networking','reseau','vpn','tcp/ip'],
    ];
    private static function norm(string $str): string {
        $str=strtolower((string)iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$str));
        return preg_replace('/\s+/',' ',$str);
    }
    public function analyze(string $offer, array $catalog): array {
        $offer=self::norm(mb_substr($offer,0,30000));
        $requested=[];
        foreach (self::KEYWORDS as $label=>$synonyms) {
            foreach ($synonyms as $syn) {
                if (str_contains(' '.$offer.' ',self::norm($syn))) { $requested[$label]=$synonyms;break; }
            }
        }
        $rows=[];
        foreach ($catalog as $id=>$item) {
            $text=self::norm(implode(' ',[(string)($item['title']??''),(string)($item['description']??''),implode(' ',(array)($item['bullets']??[])),is_string($item['details']??null)?$item['details']:'']));
            $matched=[];
            foreach ($requested as $label=>$aliases) {
                foreach ($aliases as $alias) {
                    if (str_contains(' '.$text.' ',self::norm($alias))) {$matched[]=$label;break;}
                }
            }
            if (!$matched) continue;
            $rows[]=['id'=>$id,'title'=>trim((string)($item['title']?:$id)), 'score'=>count($matched),'matched'=>$matched];
        }
        usort($rows,static fn($a,$b)=>$b['score']<=>$a['score'] ?: strcmp($a['title'],$b['title']));
        return ['keywords'=>array_keys($requested),'recommendations'=>array_slice($rows,0,12),
            'method'=>'Correspondance locale de mots-clés avec les expériences existantes : pas une analyse par IA.'];
    }
}
