<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BulkDataService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkDataController extends Controller
{
    public function template(string $type, BulkDataService $data): StreamedResponse
    {
        $definition = $data->definition($type);
        $sample = [];

        foreach ($definition['columns'] as $column) {
            $sample[$column] = match ($column) {
                'slug' => 'sample-slug',
                'sku' => 'SKU-SAMPLE-1',
                'name', 'title' => 'Sample',
                'city_id' => 'bengaluru',
                'device_model_id' => 'sample-model',
                'service_id' => 'screen-replacement',
                'category_id' => 'laptop',
                'brand_id' => 'dell',
                'scrap_item_id' => 'iron',
                default => in_array($column, $definition['numeric'] ?? [], true) ? 0 : null,
            };
        }

        return $this->streamCsv($type.'-template.csv', [$definition['columns'], $sample]);
    }

    public function export(string $type, BulkDataService $data): StreamedResponse
    {
        $definition = $data->definition($type);

        return $this->streamCsv($type.'-'.now()->format('Ymd').'.csv', [
            $definition['columns'],
            ...array_map(fn ($row) => array_values($row), $data->exportRows($type)),
        ]);
    }

    public function xlsx(string $type, BulkDataService $data): StreamedResponse
    {
        $definition = $data->definition($type);
        $rows = $data->exportRows($type);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([$definition['columns']], null, 'A1');

        $line = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([array_values($row)], null, 'A'.$line);
            $line++;
        }

        foreach (range('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $type.'-'.now()->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    protected function streamCsv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
