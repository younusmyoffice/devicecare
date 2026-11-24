<?php

/**
 * Every translatable literal used in the public (non-panel, non-PDF) views must
 * have a Hindi entry, and no view may leak escaped slashes ("\/") into the UI.
 */
function publicViewFiles(): array
{
    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
    foreach ($it as $file) {
        $path = $file->getPathname();
        if (str_ends_with($path, '.blade.php') && ! preg_match('#/(pdf|filament|vendor|emails)/#', $path)) {
            $files[] = $path;
        }
    }

    return $files;
}

it('has a Hindi translation for every public UI string', function () {
    $hi = json_decode(file_get_contents(lang_path('hi.json')), true);
    $missing = [];

    foreach (publicViewFiles() as $path) {
        preg_match_all('/(?:__|@lang|trans)\(\s*(["\'])((?:(?!\1).)+)\1/', file_get_contents($path), $m);
        foreach ($m[2] as $key) {
            if (! isset($hi[$key]) && ! preg_match('/^[a-z_]+\.[a-z_.]+$/', $key)) {
                $missing[$key] = basename($path);
            }
        }
    }

    expect($missing)->toBeEmpty();
});

it('never renders escaped slashes in translatable strings', function () {
    $offenders = [];

    foreach (publicViewFiles() as $path) {
        if (preg_match('/__\("[^"]*\\\\\//', file_get_contents($path))) {
            $offenders[] = basename($path);
        }
    }

    expect($offenders)->toBeEmpty();
});
