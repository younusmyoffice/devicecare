<?php

namespace App\Services;

use App\Enums\CertificateType;
use App\Models\Certificate;
use App\Models\ScrapPickup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CertificateService
{
    /**
     * @param  array<int, string>  $serials
     */
    public function issue(Model $certifiable, CertificateType $type, array $serials = [], ?float $weightKg = null): Certificate
    {
        $certificate = Certificate::create([
            'certifiable_type' => $certifiable::class,
            'certifiable_id' => $certifiable->getKey(),
            'type' => $type,
            'number' => $this->nextNumber($type),
            'serials' => $serials,
            'weight_kg' => $weightKg ?? ($certifiable instanceof ScrapPickup ? $certifiable->weight_total : null),
            'issued_at' => now(),
        ]);

        $pdf = Pdf::loadView('pages.pdf.certificate', [
            'certificate' => $certificate,
            'certifiable' => $certifiable,
        ])->setPaper('a4');

        $path = 'certificates/'.$certificate->number.'.pdf';
        Storage::disk('public')->put($path, $pdf->output());

        $certificate->update(['file_path' => $path]);

        app(NotificationService::class)->send('certificate_issued', $certifiable->user ?? null, [
            'number' => $certificate->number,
            'type' => $type->label(),
            'download_url' => Storage::disk('public')->url($path),
            'verify_url' => route('certificates.verify', $certificate->number),
        ], $certifiable->user?->phone ?? $certifiable->customer_phone ?? null);

        return $certificate->fresh();
    }

    protected function nextNumber(CertificateType $type): string
    {
        $prefix = $type === CertificateType::Recycling ? 'CRT-R' : 'CRT-D';
        $suffix = now()->format('y');

        do {
            $number = $prefix.$suffix.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Certificate::where('number', $number)->exists());

        return $number;
    }
}
