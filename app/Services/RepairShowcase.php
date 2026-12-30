<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * Builds the public repair landing content (service groups with their real
 * starting prices, devices and brands) from the live catalogue.
 */
class RepairShowcase
{
    /**
     * Service groups shown as cards. Each matches catalogue names by keyword;
     * a group with no active, priced service is left out.
     *
     * @var array<int, array{key: string, title: string, copy: string, match: list<string>, except?: list<string>}>
     */
    public const GROUPS = [
        ['key' => 'screen', 'title' => 'Screen replacement', 'copy' => 'Cracked, flickering, lined or dark display replaced and tested.', 'match' => ['screen', 'display']],
        ['key' => 'battery', 'title' => 'Battery replacement', 'copy' => 'Battery that drains fast, swells or will not charge.', 'match' => ['battery'], 'except' => ['cmos']],
        ['key' => 'keyboard', 'title' => 'Keyboard & touchpad', 'copy' => 'Missing, sticky or dead keys and unresponsive touchpads.', 'match' => ['keyboard', 'touchpad', 'trackpad']],
        ['key' => 'charging', 'title' => 'Charging & power', 'copy' => 'Charging port, DC jack, MagSafe and adapter problems.', 'match' => ['charging', 'adapter', 'power socket', 'smps']],
        ['key' => 'motherboard', 'title' => 'Motherboard & chip-level', 'copy' => 'No power, no display or board faults diagnosed at component level.', 'match' => ['motherboard', 'logic board']],
        ['key' => 'liquid', 'title' => 'Liquid damage', 'copy' => 'Water, tea or coffee spills cleaned and treated as soon as possible.', 'match' => ['liquid']],
        ['key' => 'cooling', 'title' => 'Overheating & fan', 'copy' => 'Dust cleaning, fan service and fresh thermal paste.', 'match' => ['overheating', 'fan']],
        ['key' => 'upgrade', 'title' => 'SSD & RAM upgrade', 'copy' => 'Faster start-up and multitasking with an SSD or more memory.', 'match' => ['ssd', 'ram']],
        ['key' => 'software', 'title' => 'OS, software & virus', 'copy' => 'Windows or macOS installation, setup and malware removal.', 'match' => ['installation', 'virus', 'malware']],
        ['key' => 'data', 'title' => 'Data backup & recovery', 'copy' => 'Best-effort backup and recovery from working or failed drives.', 'match' => ['data backup', 'data recovery']],
        ['key' => 'hinge', 'title' => 'Hinge & body', 'copy' => 'Broken hinges, loose panels and stand repairs.', 'match' => ['hinge']],
        ['key' => 'audio', 'title' => 'Speaker, mic & webcam', 'copy' => 'No sound, crackling speakers, mic or camera not detected.', 'match' => ['speaker', 'webcam', 'mic']],
    ];

    /**
     * @return Collection<int, array{key: string, title: string, copy: string, from: int, image: string}>
     */
    public function serviceGroups(): Collection
    {
        $services = Service::availableForRepair()->get(['name', 'base_price']);

        $groups = [];

        foreach (self::GROUPS as $group) {
            $prices = $services
                ->filter(fn (Service $service) => $this->matches(strtolower($service->name), $group))
                ->map(fn (Service $service) => (int) $service->base_price)
                ->filter(fn (int $price) => $price > 0);

            if ($prices->isEmpty()) {
                continue;
            }

            $groups[] = [
                'key' => $group['key'],
                'title' => $group['title'],
                'copy' => $group['copy'],
                'from' => (int) $prices->min(),
                'image' => '/images/repair/'.$group['key'].'.svg',
            ];
        }

        return collect($groups);
    }

    /**
     * @return Collection<int, DeviceCategory>
     */
    public function categories(): Collection
    {
        return DeviceCategory::repairable()->withCount('models')->get();
    }

    /**
     * Active brands that have at least one model in a repairable category,
     * each with the category its tile links to.
     *
     * @return Collection<int, array{brand: Brand, category: DeviceCategory}>
     */
    public function brands(): Collection
    {
        $categories = $this->categories()->keyBy('id');
        $firstCategory = DeviceModel::query()
            ->where('is_active', true)
            ->whereIn('category_id', $categories->keys())
            ->orderBy('category_id')
            ->get(['brand_id', 'category_id'])
            ->groupBy('brand_id')
            ->map(fn (Collection $models) => (int) $models->sortBy(fn ($model) => $categories[$model->category_id]->sort_order)->first()->category_id);

        $rows = [];

        foreach (Brand::active()->whereIn('id', $firstCategory->keys())->get() as $brand) {
            $category = $categories->get($firstCategory[$brand->id]);

            if ($category instanceof DeviceCategory) {
                $rows[] = ['brand' => $brand, 'category' => $category];
            }
        }

        return collect($rows);
    }

    /**
     * Illustration for any catalogue service: its group's image, with extra
     * keywords for services that are priced outside the landing groups.
     */
    public static function imageFor(string $serviceName): string
    {
        $name = strtolower($serviceName);
        $extra = ['battery' => ['cmos'], 'software' => ['bios', 'firmware', 'password'], 'motherboard' => ['gpu', 'component']];

        foreach (self::GROUPS as $group) {
            foreach (array_merge($group['match'], $extra[$group['key']] ?? []) as $word) {
                if (str_contains($name, $word)) {
                    return '/images/repair/'.$group['key'].'.svg';
                }
            }
        }

        return '/images/repair/diagnosis.svg';
    }

    /**
     * @param  array{match: list<string>, except?: list<string>}  $group
     */
    protected function matches(string $name, array $group): bool
    {
        foreach ($group['except'] ?? [] as $word) {
            if (str_contains($name, $word)) {
                return false;
            }
        }

        foreach ($group['match'] as $word) {
            if (str_contains($name, $word)) {
                return true;
            }
        }

        return false;
    }

    /** @return Collection<int, DeviceModel> */
    public function popularModels(DeviceCategory $category): Collection
    {
        $models = $category->models()->active()->whereHas('brand', fn ($q) => $q->active())->with('brand');
        if ($category->slug !== 'desktop') {
            return $models->take(8)->get();
        }

        // Imported brand IDs differ by installation. Use the desktop catalogue order.
        $catalogue = require database_path('data/repair-catalogue.php');
        $desktop = collect($catalogue['categories'])->firstWhere('slug', 'desktop');
        $rank = collect($desktop['brands'] ?? [])->flatten()->flip();

        return $models->get()->sortBy(fn (DeviceModel $model) => $rank->get($model->name, PHP_INT_MAX))
            ->take(8)->values();
    }
}
