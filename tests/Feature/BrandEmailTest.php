<?php

use App\Models\Setting;

// Owner decision (14 December 2026): one public address, contact@mydeviceservice.com,
// comes from the brand.email setting. No view, class, translation or seeder may carry a
// literal address, so the owner can change it in one place on the server.

function literalEmailFiles(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }

    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

    foreach ($it as $file) {
        $path = $file->getPathname();

        if (! $file->isFile() || in_array($file->getExtension(), ['png', 'jpg', 'jpeg', 'ico', 'webp', 'svg'], true)) {
            continue;
        }

        if (str_contains($path, 'welcome.blade.php')) {
            continue;
        }

        $files[$path] = (string) file_get_contents($path);
    }

    return $files;
}

it('keeps every customer address in the brand settings', function () {
    $roots = [app_path(), resource_path('views'), lang_path(), database_path('seeders')];
    $offenders = [];

    foreach ($roots as $root) {
        foreach (literalEmailFiles($root) as $path => $contents) {
            if (preg_match('/[A-Za-z0-9._%+-]+@mydeviceservice\.com/', $contents, $match)) {
                $offenders[] = str_replace(base_path().'/', '', $path).': '.$match[0];
            }
        }
    }

    expect($offenders)->toBeEmpty();
});

it('defaults the brand email and the production example to contact', function () {
    $config = (string) file_get_contents(config_path('brand.php'));
    $example = (string) file_get_contents(base_path('.env.production.example'));

    expect($config)->toContain("env('BRAND_EMAIL', 'contact@mydeviceservice.com')")
        ->toContain("env('BRAND_SUPPORT_EMAIL', 'contact@mydeviceservice.com')")
        ->and($example)->toContain('BRAND_EMAIL=contact@mydeviceservice.com')
        ->toContain('BRAND_SUPPORT_EMAIL=contact@mydeviceservice.com')
        ->toContain('MAIL_FROM_ADDRESS=contact@mydeviceservice.com');
});

it('renders the shop support address from the setting', function () {
    Setting::set('brand.email', 'shop@example.test', 'brand');
    Setting::set('brand.support_email', 'shop@example.test', 'brand');

    expect(brand('support_email'))->toBe('shop@example.test');
});
