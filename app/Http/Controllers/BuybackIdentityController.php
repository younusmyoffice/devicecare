<?php

namespace App\Http\Controllers;

use App\Models\BuybackRequest;
use App\Services\BuybackIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BuybackIdentityController extends Controller
{
    public function download(BuybackRequest $record)
    {
        Gate::authorize('identity', $record);
        abort_unless($record->id_proof_path && Storage::disk('identity')->exists($record->id_proof_path), 404);

        return Storage::disk('identity')->download($record->id_proof_path, 'identity-proof.'.pathinfo($record->id_proof_path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }

    public function store(BuybackRequest $record, Request $request, BuybackIdentity $identity)
    {
        Gate::authorize('identity', $record);
        $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096']]);
        $identity->put($record, $request->file('proof'));

        return back()->with('status', 'Identity document saved.');
    }
}
