<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PrivatiseRepairFiles extends Command
{
    protected $signature = 'repairs:private-files {--apply : Move verified files after a backup}';

    protected $description = 'Inventory legacy public repair photos and invoices, optionally migrate to the private disk';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $paths = array_merge($public->allFiles('invoices'), $public->allFiles('repairs'));
        $this->info(count($paths).' public files found.');
        if (! $this->option('apply')) {
            return self::SUCCESS;
        }
        foreach ($paths as $path) {
            if (! preg_match('~^(invoices/[\w-]+\.pdf|repairs/[\w-]+/[\w-]+\.(jpg|png|jpeg|webp))$~iD', $path)) {
                $this->error('Unrecognised file. Review remaining files manually.');

                return self::FAILURE;
            }
            if (! $private->exists($path)) {
                $stream = $public->readStream($path);
                if (! $stream || ! $private->put($path, $stream)) {
                    return self::FAILURE;
                }
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
            if (! hash_equals(hash_file('sha256', $public->path($path)), hash_file('sha256', $private->path($path)))) {
                $this->error('File hash mismatch. The public copy has been retained.');

                return self::FAILURE;
            }
            if (str_starts_with($path, 'repairs/')) {
                $row = DB::table('repair_jobs')->where('code', explode('/', $path)[1])->first(['id', 'photos']);
                if ($row && $row->photos) {
                    $photos = json_decode($row->photos, true, 512, JSON_THROW_ON_ERROR);
                    foreach ($photos as &$photo) {
                        if (is_string($photo) && str_ends_with($photo, '/'.$path)) {
                            $photo = $path;
                        }
                    }
                    unset($photo);
                    DB::table('repair_jobs')->where('id', $row->id)->update(['photos' => json_encode($photos)]);
                }
            }
            if (! $public->delete($path)) {
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
