<?php

// Lists translatable string literals used in public views that are missing from lang/hi.json.
$hi = json_decode(file_get_contents(__DIR__.'/../lang/hi.json'), true);
$missing = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../resources/views'));
foreach ($it as $f) {
    $p = $f->getPathname();
    if (! str_ends_with($p, '.blade.php') || preg_match('#/(pdf|filament|vendor|emails)/#', $p)) {
        continue;
    }
    preg_match_all('/(?:__|@lang|trans)\(\s*(["\'])((?:(?!\1).)+)\1/', file_get_contents($p), $m);
    foreach ($m[2] as $k) {
        $k = stripcslashes($k) === $k ? $k : $k;
        if (! isset($hi[$k]) && ! preg_match('/^[a-z_]+\.[a-z_.]+$/', $k)) {
            $missing[$k] = true;
        }
    }
}
echo json_encode(array_keys($missing), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
