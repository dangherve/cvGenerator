<?php
declare(strict_types=1);
// Run by tools/migrate_legacy.php in a separate PHP process.
$lang = $argv[1] ?? 'fr';
$profile = $argv[2] ?? 'standard';
$map = ['standard' => 6, 'devops' => 0, 'embedded' => 1, 'avionics' => 2, 'pilot' => 3, 'uav' => 4];
if (!in_array($lang, ['fr', 'en'], true) || !isset($map[$profile])) { exit(2); }
chdir(__DIR__ . '/../legacy');
error_reporting(E_ERROR | E_PARSE);
require 'outilCV.php';
$location = $lang === 'fr' ? 3 : 2;
$typeCVchoisi = $map[$profile];
$_GET['chrono'] = '1';
require 'config_cv2.php';
$defined = get_defined_vars();
$objectIds = [];
$catalog = [];
foreach ($defined as $varname => $value) {
    if ($value instanceof elementCV) {
        $objectIds[spl_object_id($value)] = $varname;
        $catalog[$varname] = [
            'id' => $varname,
            'title' => (string)($value->titre ?? ''),
            'date' => (string)($value->date ?? ''),
            'dateFull' => (string)($value->dateFull ?? ''),
            'place' => (string)($value->lieu ?? ''),
            'description' => (string)($value->description ?? ''),
            'bullets' => is_array($value->descriptionListe) ? array_values($value->descriptionListe) : [],
            'details' => $value->details ?? '',
        ];
    }
}
$sections = [];
foreach ($listeCv as $idx => $section) {
    if ($section->typeAffichage === 7) { // Flatten group-based, chronological is already used by default.
        foreach ($section->liste as $nested) {
            $sections[] = fromCategory($nested, $objectIds, $idx);
        }
    } else {
        $sections[] = fromCategory($section, $objectIds, $idx);
    }
}
function fromCategory(categorieCV $category, array $objectIds, int $idx): array {
    $entries = [];
    foreach ($category->liste as $value) {
        if ($value instanceof elementCV && isset($objectIds[spl_object_id($value)])) {
            $entries[] = $objectIds[spl_object_id($value)];
        }
    }
    return [
        'id' => preg_replace('/[^a-z0-9_]+/', '_', strtolower((string)$category->categorie)) . '_' . $idx,
        'title' => (string)$category->titreCat,
        'type' => match($category->typeAffichage) {2 => 'skills', 5 => 'flight', 6 => 'two_columns', default => 'work'},
        'items' => $entries,
    ];
}
$output = [
    'catalog' => $catalog,
    'configuration' => [
        'title' => (string)($jobtitle ?? ''),
        'summaryTitle' => (string)($titre_profil ?? ''),
        'summary' => array_values($listeProfil ?? []),
        'sections' => $sections,
    ],
];
echo json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
