<?php
declare(strict_types=1);
namespace Cv;
final class Renderer {
    public static function latexEscape(mixed $s): string {
        if (is_array($s)) $s=implode('; ',array_map(static fn($v)=>is_array($v)?implode(' ',array_map('strval',$v)):(string)$v,$s));
        $str=html_entity_decode((string)$s, ENT_QUOTES|ENT_HTML5,'UTF-8');
        // strtr replaces all characters in one pass, so replacement macros do not get escaped twice.
        return strtr($str, ['\\'=>'\\textbackslash{}','&'=>'\\&','%'=>'\\%','$'=>'\\$','#'=>'\\#','_'=>'\\_','{'=>'\\{','}'=>'\\}','~'=>'\\textasciitilde{}','^'=>'\\textasciicircum{}','<'=>'\\textless{}','>'=>'\\textgreater{}']);
    }
    private static function t(mixed $s): string { return self::latexEscape($s); }
    public static function latex(array $cv): string {
        $e=static fn($s)=>self::t($s);
        $out="\\documentclass[{$cv['paper']}]{kyvernitis-resume}\n";
        if ($cv['template']==='compact') $out.="\\geometry{hmargin=1.1cm,vmargin=0.8cm}\n";
        $out.="\\fullname{".$e($cv['name'])."}\n\\jobtitle{".$e($cv['title'])."}\n";
        $out.="\\begin{document}\n\\resumeheader{\n";
        $out.="{\\linkedin{".$e($cv['linkedin'])."}} & {\\email{".$e($cv['email'])."}} \\tabularnewline\n";
        $out.="{\\github{".$e($cv['github'])."}} & {\\gitlab{".$e($cv['gitlab'])."}} \\tabularnewline\n";
        $out.="{\\phone{".$e($cv['phone'])."}} & {\\website{".$e($cv['website'])."}} \\tabularnewline\n}\n";
        if ($cv['summary']) {
            $out.='\\sectiontable{'.$e($cv['summaryTitle'])."}{\n";
            foreach ($cv['summary'] as $line) $out.='\\entry{}{'.$e($line)."}\n";
            $out.="}\n";
        }
        foreach ($cv['sections'] as $section) {
            $type=$section['type'];
            if ($type==='skills') {
                $out.='\\sectiontable{'.$e($section['title'])."}{\n";
                foreach ($section['entries'] as $entry) {
                    $out.='\\entry{'.$e($entry['title']).'}{'.$e($entry['details'])."}\n";
                }
                $out.="}\n";
            } elseif ($type==='two_columns') {
                // Reuse the original two-column LaTeX class command.
                $out.='\\myList{'.$e($section['title'])."}{\n";
                foreach ($section['entries'] as $i=>$entry) {
                    if ((string)$entry['title']!=='') $out.='\\textbf{'.$e($entry['title']).'} ';
                    $out.=$e($entry['details']);
                    $out.= $i % 2 === 0 ? ' & ' : " \\tabularnewline\n";
                }
                if (count($section['entries'])%2) $out.=" \\tabularnewline\n";
                $out.="}\n";
            } elseif ($type==='flight') {
                $out.='\\begin{section}{'.$e($section['title'])."}\n";
                foreach ($section['entries'] as $entry) {
                    $out.='\\textbf{'.$e($entry['title'])."} \\newline\n";
                    foreach ((array)$entry['details'] as $row) {
                        if (!is_array($row)) continue;
                        $out.=$e(implode(' — ',array_map('strval',$row)))."\\newline\n";
                    }
                }
                $out.="\\end{section}\n";
            } else {
                $out.='\\begin{section}{'.$e($section['title'])."}\n";
                foreach ($section['entries'] as $entry) {
                    $bullets=array_values(array_filter((array)$entry['bullets'], static fn($x)=>trim((string)$x)!==''));
                    $env=$bullets ? 'work' : 'work2';
                    $out.='\\begin{'.$env.'}{'.$e($entry['title']).'}{'.$e($entry['place']).'}{'.$e($entry['date']).'}{}{'.$e($entry['description']).'}{'.$e($entry['details'])."}\n";
                    foreach ($bullets as $bullet) $out.='\\item{'.$e($bullet)."}\n";
                    $out.='\\end{'.$env."}\n";
                }
                $out.="\\end{section}\n";
            }
        }
        return $out."\\end{document}\n";
    }
    public static function html(array $cv): string {
        $h=static fn($s):string=>htmlspecialchars(html_entity_decode(is_array($s)?implode(', ',$s):(string)$s, ENT_QUOTES|ENT_HTML5,'UTF-8'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $out='<!doctype html><html lang="'.$h($cv['lang']).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>';
        $out.='*{box-sizing:border-box}body{color:#182333;background:#fff;margin:0;font:13px/1.42 Arial,sans-serif}.page{max-width:850px;margin:auto;padding:25px 31px}h1{font-size:34px;color:#005389;letter-spacing:-1px;margin:0}header{display:flex;justify-content:space-between;align-items:start;gap:18px;margin-bottom:20px}header small{color:#526275}header .contact{text-align:right;line-height:1.8;font-size:11px;white-space:nowrap}header a{color:#005389;text-decoration:none}h2{font-size:15px;text-transform:uppercase;color:#005389;border-bottom:2px solid #005389;padding:4px 0;margin:21px 0 12px}h3{font-size:13px;margin:0;font-weight:700}.date{float:right;font-style:italic;color:#526275}.place{color:#525e6c;font-style:italic}.entry{margin:0 0 13px;break-inside:avoid}.entry p{margin:3px 0}.entry ul{margin:3px 0 5px;padding-left:22px}.skills{display:grid;grid-template-columns:26% 1fr;gap:7px}.summary{margin:5px 0 6px}.twocol{display:grid;grid-template-columns:1fr 1fr;gap:8px}.details{color:#546478;font-size:11px}@media(max-width:550px){header{display:block}header .contact{text-align:left}.skills{grid-template-columns:1fr}.page{padding:15px}}';
        $out.='</style></head><body><main class="page"><header><div><h1>'.$h($cv['name']).'</h1><small>'.$h($cv['title']).'</small></div><div class="contact">'.$h($cv['phone']).' · <a href="mailto:'.$h($cv['email']).'">Email</a><br><a href="https://github.com/'.$h($cv['github']).'">GitHub</a> · <a href="https://linkedin.com/in/'.$h($cv['linkedin']).'">LinkedIn</a><br><a href="https://'.$h($cv['website']).'">'.$h($cv['website']).'</a></div></header>';
        if ($cv['summary']) {
            $out.='<section><h2>'.$h($cv['summaryTitle']).'</h2>';
            foreach ($cv['summary'] as $summary) $out.='<p class="summary">'.$h($summary).'</p>';
            $out.='</section>';
        }
        foreach ($cv['sections'] as $s) {
            $out.='<section><h2>'.$h($s['title']).'</h2>';
            if ($s['type']==='skills') {
                $out.='<div class="skills">';
                foreach ($s['entries'] as $i) $out.='<strong>'.$h($i['title']).'</strong><span>'.$h($i['details']).'</span>';
                $out.='</div>';
            } elseif ($s['type']==='two_columns') {
                $out.='<div class="twocol">';
                foreach ($s['entries'] as $i) $out.='<div><strong>'.$h($i['title']).'</strong> '.$h($i['details']).'</div>';
                $out.='</div>';
            } else {
                foreach ($s['entries'] as $i) {
                    $out.='<article class="entry"><span class="date">'.$h($i['date']).'</span><h3>'.$h($i['title']).'</h3><div class="place">'.$h($i['place']).'</div>';
                    if ($i['description']!=='') $out.='<p>'.$h($i['description']).'</p>';
                    if ($i['bullets']) {
                        $out.='<ul>';
                        foreach ($i['bullets'] as $b) $out.='<li>'.$h($b).'</li>';
                        $out.='</ul>';
                    }
                    if (!empty($i['details'])) $out.='<div class="details">'.$h($i['details']).'</div>';
                    $out.='</article>';
                }
            }
            $out.='</section>';
        }
        return $out.'</main></body></html>';
    }
}
