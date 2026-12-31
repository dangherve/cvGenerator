<?php
declare(strict_types=1);
// Rebuild the JSON content source from the untouched PHP CV descriptions.
$root = dirname(__DIR__);
$profiles = ['standard', 'devops', 'embedded', 'avionics', 'pilot', 'uav'];
$labels = [
    'standard' => ['fr'=>'CV standard', 'en'=>'Standard CV'],
    'devops' => ['fr'=>'Informatique / DevOps', 'en'=>'IT / DevOps'],
    'embedded' => ['fr'=>'Systèmes embarqués', 'en'=>'Embedded systems'],
    'avionics' => ['fr'=>'Avionique', 'en'=>'Avionics'],
    'pilot' => ['fr'=>'Pilote', 'en'=>'Pilot'],
    'uav' => ['fr'=>'Drone / UAV', 'en'=>'UAV / Drone'],
];
$all = [];
foreach (['fr','en'] as $lang) {
    $catalog = [];
    foreach ($profiles as $name) {
        $command = [PHP_BINARY, __DIR__ . '/export_one.php', $lang, $name];
        $proc = proc_open($command, [1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, $root);
        if (!is_resource($proc)) { throw new RuntimeException('Cannot start migration'); }
        $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
        if (proc_close($proc) !== 0) { throw new RuntimeException("$name/$lang: $err"); }
        $decoded = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
        $catalog = array_replace($catalog, $decoded['catalog']);
        $all[$name]['id'] = $name;
        $all[$name]['label'] = $labels[$name];
        $all[$name]['languages'][$lang] = $decoded['configuration'];
    }
    file_put_contents($root . '/data/catalog/' . $lang . '.json', json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}
foreach ($all as $name => $config) {
    file_put_contents($root . '/config/profiles/' . $name . '.json', json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}
echo 'Migrated ' . count($all) . " profiles (fr/en).\n";
