<?php

// Run from the selected Hostinger release via a private temporary CLI file.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function requireRelease(bool $ok, string $message): void
{
    if (! $ok) {
        fwrite(STDERR, "Release stopped: $message\n");
        exit(1);
    }
}

function checkArchive(string $path, string $password, ?array $expected, int $encryption = ZipArchive::EM_AES_256): void
{
    $zip = new ZipArchive;
    requireRelease($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) === true, 'invalid ZIP');
    $zip->setPassword($password);
    $tables = [];
    $files = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->statIndex($i);
        if (str_ends_with($entry['name'], '/')) {
            continue;
        }
        requireRelease($entry['encryption_method'] === $encryption, 'unexpected backup encryption');
        $stream = $zip->getStreamIndex($i);
        requireRelease(is_resource($stream), 'backup decryption failed');
        $size = 0;
        $crc = hash_init('crc32b');
        $tail = '';
        while (! feof($stream)) {
            $chunk = fread($stream, 262144);
            requireRelease($chunk !== false && ($chunk !== '' || feof($stream)), 'backup read failed');
            hash_update($crc, $chunk);
            $size += strlen($chunk);
            if ($expected !== null) {
                preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`([^`]+)`/i', $tail.$chunk, $matches);
                $tables += array_flip($matches[1]);
                $tail = substr($chunk, -128);
            }
        }
        fclose($stream);
        requireRelease($size === $entry['size'], 'truncated backup');
        // AES AE-2 uses an authentication tag in place of the CRC.
        if ($entry['crc'] !== 0) {
            requireRelease(hexdec(hash_final($crc)) === $entry['crc'], 'backup CRC mismatch');
        }
        $files++;
    }
    $zip->close();
    requireRelease($files > 0, 'empty backup');
    if ($expected !== null) {
        requireRelease(in_array('migrations', $expected, true) && ! array_diff($expected, array_keys($tables)), 'incomplete SQL dump');
    }
}

if (defined('RELEASE_ARCHIVE_TEST')) {
    return;
}

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
[$script, $target, $mode] = $argv;
$stage = $target === 'staging';
$database = $stage ? '__HOST_ACCOUNT___dcstage' : '__HOST_ACCOUNT___dcprod';
$url = $stage ? 'https://staging.mydeviceservice.com' : 'https://mydeviceservice.com';
requireRelease(in_array($target, ['staging', 'production'], true)
    && rtrim(config('app.url'), '/') === $url
    && DB::connection()->getDatabaseName() === $database
    && DB::selectOne('select database() as db')->db === $database, 'wrong site or database');
requireRelease(app()->environment('staging') && ! config('app.debug') && ! config('app.e2e_mode')
    && config('payments.mode') === 'fake' && config('payments.show_online_links') === false
    && config('payments.payouts.driver') === 'manual', 'payment hold or environment mismatch');
requireRelease(! config('ai.enabled') && config('features.repairs')
    && ! array_diff(array_keys(array_filter(config('features'))), ['repairs']), 'unexpected active features');
requireRelease((bool) config('app.staging_noindex') === $stage
    && (! $stage || config('mail.default') === 'log'), 'indexing or mail settings');
if ($stage) {
    requireRelease($mode === 'check', 'backups are production only');
    exit(0);
}
$disks = config('backup.backup.destination.disks');
$password = config('backup.backup.password');
requireRelease(ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)
    && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, false), 'AES-256 ZIP support required');
requireRelease(is_string($password) && $password !== '' && in_array('local', $disks, true)
    && in_array('s3', $disks, true), 'backup encryption or destinations missing');
if ($mode === 'check') {
    exit(0);
}
requireRelease(in_array($mode, ['db', 'uploads'], true), 'invalid verification mode');
$name = config('backup.backup.name').($mode === 'db' ? '' : '-uploads').'/'.$argv[3];
$path = Storage::disk('local')->path($name);
$expected = null;
if ($mode === 'db') {
    $expected = DB::table('information_schema.tables')
        ->where('table_schema', DB::connection()->getDatabaseName())
        ->where('table_type', 'BASE TABLE')->pluck('table_name')->all();
}
checkArchive($path, $password, $expected);
$hash = hash_file('sha256', $path);
requireRelease(is_string($hash), 'cannot hash archive');
foreach (array_diff($disks, ['local']) as $disk) {
    $stream = Storage::disk($disk)->readStream($name);
    requireRelease(is_resource($stream), 'remote backup unavailable');
    $context = hash_init('sha256');
    hash_update_stream($context, $stream);
    fclose($stream);
    requireRelease(hash_equals($hash, hash_final($context)), 'remote backup checksum mismatch');
}
echo "Verified $name SHA-256 $hash\n";
