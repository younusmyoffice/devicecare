<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View as ViewResponse;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        return $this->manifestResponse([
            'name' => brand('name'),
            'short_name' => brand('name'),
            'description' => repair_devices_label().' · '.repair_service_modes_label(),
            'start_url' => '/?source=pwa',
            'scope' => '/',
            'id' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => brand('primary_color', '#0F766E'),
            'categories' => feature_enabled('shop') ? ['shopping', 'business'] : ['business'],
            'shortcuts' => array_values(array_filter([
                'repairs' => ['name' => 'Book a repair', 'url' => '/repair/book', 'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']]],
                'shop' => ['name' => 'Shop laptops', 'url' => '/laptops', 'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']]],
                'scrap' => ['name' => 'Scrap rates', 'url' => '/scrap-rates', 'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']]],
            ], 'feature_enabled', ARRAY_FILTER_USE_KEY)),
        ]);
    }

    /**
     * Menus are separate installable apps for the field team: a technician
     * installs the technician panel, an agent installs the agent panel, each
     * with its own start_url and scope.
     */
    public function staffManifest(string $panel): JsonResponse
    {
        $panels = [
            'technician' => [
                'name' => brand('name').' Technician',
                'short_name' => 'MDS Technician',
                'description' => feature_enabled('amc') ? 'Assigned repair jobs, status updates, AMC visits and delivery OTP.' : 'Assigned repair jobs, status updates and delivery OTP.',
                'color' => brand('primary_color', '#0F766E'),
                'start' => '/technician',
            ],
            'agent' => [
                'name' => brand('name').' Pickup Agent',
                'short_name' => 'MDS Agent',
                'description' => 'Assigned collections and status updates.',
                'color' => '#F59E0B',
                'start' => '/agent',
            ],
        ];

        abort_unless(isset($panels[$panel]), 404);

        $config = $panels[$panel];

        return $this->manifestResponse([
            'name' => $config['name'],
            'short_name' => $config['short_name'],
            'description' => $config['description'],
            'start_url' => $config['start'].'?source=pwa',
            'scope' => $config['start'].'/',
            'id' => $config['start'],
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => $config['color'],
            'categories' => ['business', 'productivity'],
            'shortcuts' => [
                ['name' => 'Open panel', 'url' => $config['start'], 'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']]],
            ],
        ]);
    }

    public function offline(): ViewResponse
    {
        return view('pages.offline');
    }

    /** @param array<string, mixed> $body */
    private function manifestResponse(array $body): JsonResponse
    {
        return response()->json(array_merge([
            'lang' => app()->getLocale() === 'hi' ? 'hi-IN' : 'en-IN',
            'dir' => 'ltr',
            'prefer_related_applications' => false,
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], $body), 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
