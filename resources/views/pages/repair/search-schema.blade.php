@php
    $trail = [
        ['Home', route('home')],
        ['Repair', route('repair.index')],
    ];
    $device = request()->route('category');
    $maker = request()->route('brand');
    $deviceModel = request()->route('model');
    if ($device) {
        $trail[] = [$device->name, route('repair.category', $device)];
    }
    if ($maker) {
        $trail[] = [$maker->name, route('repair.brand', [$device, $maker])];
    }
    if ($deviceModel) {
        $trail[] = [$deviceModel->name, $canonical];
    }
    $items = [];
    foreach ($trail as $index => [$label, $link]) {
        $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $label, 'item' => $link];
    }
    $graph = [
        ['@type' => 'BreadcrumbList', 'itemListElement' => $items],
        [
            '@type' => 'Service',
            'name' => $title,
            'description' => $metaDescription,
            'url' => $canonical,
            'provider' => ['@id' => $businessSchema['@id']],
            'areaServed' => 'Bengaluru',
        ],
    ];
    if ($deviceModel && $repairServices) {
        $graph[1]['hasOfferCatalog'] = [
            '@type' => 'OfferCatalog',
            'name' => $title,
            'itemListElement' => array_map(static fn ($service) => [
                '@type' => 'Offer',
                'itemOffered' => [
                    '@type' => 'Service',
                    'name' => $maker->name.' '.$deviceModel->name.' — '.$service,
                    'serviceType' => $service,
                ],
            ], $repairServices),
        ];
    }
    $repairSchema = ['@context' => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($repairSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
