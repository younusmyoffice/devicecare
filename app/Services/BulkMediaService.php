<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Maps uploaded product photos to products by SKU (file name prefix or folder
 * name), converts every image to WebP and records alt text per photo.
 */
class BulkMediaService
{
    /**
     * @param  list<UploadedFile>  $files
     * @return array{imported: int, skipped: list<string>}
     */
    public function import(array $files, ?string $altPrefix = null): array
    {
        $imported = 0;
        $skipped = [];

        foreach ($files as $file) {
            $sku = $this->skuFromFilename($file->getClientOriginalName());
            $product = $sku ? Product::where('sku', $sku)->first() : null;

            if (! $product) {
                $skipped[] = $file->getClientOriginalName().' — no product with SKU '.($sku ?: '(missing)');

                continue;
            }

            $path = $this->storeAsWebp($file, $product, $altPrefix);

            if ($path) {
                $imported++;
            } else {
                $skipped[] = $file->getClientOriginalName().' — unsupported image';
            }
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * Extract a ZIP archive (using the system unzip binary because ext-zip is
     * not compiled into this PHP build) and import every image inside.
     *
     * @return array{imported: int, skipped: list<string>}
     */
    public function importZip(UploadedFile $zip): array
    {
        $dir = storage_path('app/private/media-'.Str::random(8));
        @mkdir($dir, 0775, true);

        $archive = $dir.'/upload.zip';
        $zip->move($dir, 'upload.zip');

        $process = new Process(['unzip', '-o', '-q', $archive, '-d', $dir.'/files']);
        $process->run();

        if (! $process->isSuccessful()) {
            return ['imported' => 0, 'skipped' => ['Could not extract the ZIP archive: '.$process->getErrorOutput()]];
        }

        $files = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir.'/files', \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $relative = str_replace($dir.'/files/', '', $file->getPathname());
                $files[] = new UploadedFile($file->getPathname(), $relative, null, null, true);
            }
        }

        $result = $this->import($files);

        File::deleteDirectory($dir);

        return $result;
    }

    protected function skuFromFilename(string $filename): ?string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $parts = preg_split('/[_\s]+/', $base);

        return $parts[0] !== '' ? strtoupper($parts[0]) : null;
    }

    protected function storeAsWebp(UploadedFile $file, Product $product, ?string $altPrefix): ?string
    {
        $image = match (strtolower($file->getClientOriginalExtension())) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'png' => @imagecreatefrompng($file->getRealPath()),
            'webp' => @imagecreatefromwebp($file->getRealPath()),
            default => null,
        };

        if (! $image) {
            return null;
        }

        $directory = 'products/'.Str::slug($product->sku);
        Storage::disk('public')->makeDirectory($directory);

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'-'.Str::lower(Str::random(5)).'.webp';
        $relative = $directory.'/'.$name;

        ob_start();
        imagewebp($image, null, 82);
        $binary = ob_get_clean();
        imagedestroy($image);

        Storage::disk('public')->put($relative, $binary);

        $photos = $product->photos ?? [];
        $photos[] = $relative;

        $alts = $product->photo_alts ?? [];
        $alts[$relative] = trim(($altPrefix ?: $product->title).' '.(count($photos) > 1 ? 'photo '.count($photos) : ''));

        $product->update(['photos' => $photos, 'photo_alts' => $alts]);

        return $relative;
    }
}
