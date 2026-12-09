<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Services\BulkDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Validates the owner's inventory intake CSV and converts it to the product
 * importer's paise-based format. The default run is a dry run.
 */
class ValidateInventoryIntake extends Command
{
    protected $signature = 'catalog:validate-inventory
        {file? : Owner CSV (defaults to docs/day-one/forms/inventory.csv)}
        {--write : Write the importer CSV to private storage after validation}
        {--import : Import valid rows after validation (use only after owner sign-off)}
        {--dry-run : Validate only (default)}';

    protected $description = 'Validate the owner inventory CSV and dry-run it against the product importer';

    public function handle(BulkDataService $importer): int
    {
        $file = $this->argument('file') ?: base_path('docs/day-one/forms/inventory.csv');

        if (! is_file($file)) {
            $this->error('File not found: '.$file);

            return self::FAILURE;
        }

        $rows = $this->read($file);

        if ($rows === []) {
            $this->error('No data rows found in '.$file);

            return self::FAILURE;
        }

        $errors = [];
        $warnings = [];
        $prepared = [];
        $brands = Brand::query()->pluck('id', 'slug');

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $prefix = [];

            foreach (['sku', 'title', 'slug', 'brand', 'condition', 'grade', 'qty', 'price_inr'] as $column) {
                if (blank($row[$column] ?? null)) {
                    $prefix[] = $column.' is required';
                }
            }

            $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
            $slug = Str::slug((string) ($row['slug'] ?? ''));
            $brand = Str::slug((string) ($row['brand'] ?? ''));
            $condition = Str::of((string) ($row['condition'] ?? ''))->lower()->replace([' ', '-'], '_')->value();
            $grade = Str::of((string) ($row['grade'] ?? ''))->lower()->replace('+', '_plus')->replace(' ', '_')->value();
            $qty = (int) ($row['qty'] ?? 0);
            $price = (float) str_replace([',', '₹'], '', (string) ($row['price_inr'] ?? '0'));
            $mrp = (float) str_replace([',', '₹'], '', (string) ($row['mrp_inr'] ?? '0'));
            $warranty = (int) ($row['warranty_months'] ?? 0);
            $active = in_array(strtolower(trim((string) ($row['is_active'] ?? '0'))), ['1', 'true', 'yes'], true);
            $photos = array_values(array_filter(array_map('trim', preg_split('/[;|]/', (string) ($row['photos'] ?? '')) ?: [])));

            if ($sku !== '' && ! str_starts_with($sku, 'DCL-') && ! str_starts_with($sku, 'SOURCE-')) {
                $warnings[] = "row {$line}: SKU {$sku} does not start with DCL- or SOURCE-";
            }

            if (! in_array($condition, ['refurbished', 'second_hand', 'open_box', 'new'], true)) {
                $prefix[] = 'condition must be refurbished, second_hand, open_box or new';
            }

            if (! in_array($grade, ['a_plus', 'a', 'b', 'c', 'unassessed'], true)) {
                $prefix[] = 'grade must be A+, A, B, C or unassessed';
            }

            if ($qty < 0) {
                $prefix[] = 'qty cannot be negative';
            }

            if ($price <= 0) {
                $prefix[] = 'price_inr must be greater than zero';
            }

            if ($warranty < 0 || $warranty > 60) {
                $prefix[] = 'warranty_months must be between 0 and 60';
            }

            if ($brand !== '' && ! $brands->has($brand)) {
                $prefix[] = 'brand "'.$brand.'" was not found; add the brand first';
            }

            if ($photos === []) {
                $warnings[] = "row {$line}: no photo file names; attach SKU-prefixed photos before publishing";
            }

            foreach ($photos as $photo) {
                if ($sku !== '' && ! str_starts_with(strtoupper(basename($photo)), $sku)) {
                    $warnings[] = "row {$line}: photo {$photo} does not start with the SKU";
                }
            }

            if ($prefix !== []) {
                $errors[] = 'row '.$line.': '.implode('; ', $prefix);

                continue;
            }

            if ($active && $photos === []) {
                $warnings[] = "row {$line}: is_active=1 but no photo file names are recorded";
            }

            $prepared[] = [
                'sku' => $sku,
                'title' => trim((string) $row['title']),
                'slug' => $slug,
                'brand_id' => $brand,
                'device_model_id' => '',
                'condition_type' => $condition,
                'grade' => $grade,
                'cpu' => trim((string) ($row['cpu'] ?? '')),
                'ram' => trim((string) ($row['ram'] ?? '')),
                'storage' => trim((string) ($row['storage'] ?? '')),
                'storage_type' => '',
                'screen_size' => trim((string) ($row['screen_size'] ?? '')),
                'gpu' => '',
                'battery_health' => '',
                'warranty_months' => (string) $warranty,
                'price' => (string) (int) round($price * 100),
                'mrp' => $mrp > 0 ? (string) (int) round($mrp * 100) : '',
                'stock_qty' => (string) $qty,
                'description' => '',
                'photos' => '',
                'is_active' => $active ? '1' : '0',
            ];
        }

        foreach ($warnings as $warning) {
            $this->warn($warning);
        }

        foreach ($errors as $error) {
            $this->error($error);
        }

        if ($errors !== []) {
            $this->error(count($errors).' row(s) failed validation; nothing was imported.');

            return self::FAILURE;
        }

        $result = $importer->import('products', $prepared, ! $this->option('import'));

        foreach ($result['errors'] as $error) {
            $this->error('importer row '.$error['row'].': '.implode('; ', $error['messages']));
        }

        $this->info(sprintf(
            '%d row(s) validated; importer created %d and updated %d%s.',
            count($prepared),
            $result['created'],
            $result['updated'],
            $this->option('import') ? '' : ' in dry run',
        ));

        if ($result['report_path']) {
            $this->line('Importer report: '.Storage::disk('local')->path($result['report_path']));
        }

        if ($this->option('write') || $this->option('import')) {
            $path = 'imports/products-approval-'.now()->format('YmdHis').'.csv';
            Storage::disk('local')->put($path, $this->csv($prepared, $importer->definition('products')['columns']));
            $this->line('Importer CSV: '.Storage::disk('local')->path($path));
        }

        return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<array<string, string>>
     */
    protected function read(string $file): array
    {
        $handle = fopen($file, 'r');

        if (! $handle) {
            return [];
        }

        $header = fgetcsv($handle) ?: [];
        $header = array_map(fn ($value) => Str::snake(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $value))), $header);
        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, fn ($value) => $value !== null && $value !== '')) === 0) {
                continue;
            }

            $row = [];

            foreach ($header as $index => $column) {
                $row[$column] = $line[$index] ?? '';
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  list<string>  $columns
     */
    protected function csv(array $rows, array $columns): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $columns);

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (string $column) => $row[$column] ?? '', $columns));
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }
}
