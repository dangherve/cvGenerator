<?php
declare(strict_types=1);
/** Validate imported private CV catalogs and profile references. */
require_once __DIR__.'/../src/bootstrap.php';
use Cv\Repository;
$root = dirname(__DIR__);
$repo = new Repository($root);
if ($repo->usesExampleData()) {
    fwrite(STDERR, "No private catalog installed: provide data/catalog/fr.json and en.json, plus config/profiles/*.json.\n");
    exit(1);
}
$issues = [];
$catalogs = [];
foreach (['fr', 'en'] as $language) {
    try {
        $entries = $repo->catalog($language);
        if (!$entries) throw new RuntimeException('Catalog empty');
        foreach ($entries as $id => $entry) {
            if (!is_array($entry) || !isset($entry['title']) || !is_string($entry['title'])
                || !isset($entry['bullets']) || !is_array($entry['bullets'])
                || !array_key_exists('details', $entry)) {
                $issues[] = "Invalid entry structure: $language/$id";
            }
        }
        $catalogs[$language] = $entries;
        echo "$language: ", count($entries), " records\n";
    } catch (Throwable $e) {
        $issues[] = "Unable to read $language catalog.";
    }
}
$profiles = $repo->profiles();
foreach ($profiles as $id => $labels) {
    try {
        $profile = $repo->profile($id);
        foreach (['fr', 'en'] as $language) {
            $sections = $profile['languages'][$language]['sections'] ?? null;
            if (!is_array($sections)) {
                $issues[] = "Missing sections: $id/$language";
                continue;
            }
            foreach ($sections as $section) {
                if (!is_array($section) ||
                    !in_array($section['type'] ?? null, ['skills','work','two_columns','flight'], true) ||
                    !is_array($section['items'] ?? null)) {
                    $issues[] = "Invalid section: $id/$language";
                    continue;
                }
                foreach ($section['items'] as $itemId) {
                    if (!is_string($itemId) || !isset($catalogs[$language][$itemId])) {
                        $issues[] = "Missing catalog entry: $id/$language";
                    }
                }
            }
        }
    } catch (Throwable $e) {
        $issues[] = "Unable to validate profile: $id";
    }
}
echo count($profiles), " profiles checked\n";
if ($issues) {
    foreach ($issues as $message) fwrite(STDERR, $message."\n");
    exit(1);
}
echo "Private CV catalogs and profile references are consistent.\n";
