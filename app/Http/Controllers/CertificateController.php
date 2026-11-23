<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CertificateController extends Controller
{
    public function verify(string $number): View
    {
        $certificate = Certificate::where('number', strtoupper($number))->first();

        return view('pages.certificates.verify', [
            'certificate' => $certificate,
            'number' => strtoupper($number),
        ]);
    }

    public function download(Certificate $certificate): Response
    {
        abort_unless($certificate->file_path && Storage::disk('public')->exists($certificate->file_path), 404);

        return response()->download(storage_path('app/public/'.$certificate->file_path));
    }
}
