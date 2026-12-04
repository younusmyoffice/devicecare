<?php

namespace App\Services;

use App\Models\BuybackRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BuybackIdentity
{
    public function put(BuybackRequest $record, UploadedFile $proof): void
    {
        $path = $proof->store((string) $record->id, 'identity');
        try {
            DB::transaction(function () use ($record, $path) {
                $locked = BuybackRequest::lockForUpdate()->findOrFail($record->id);
                $old = $locked->id_proof_path;
                $locked->update(['id_proof_path' => $path]);
                if ($old) {
                    DB::afterCommit(fn () => Storage::disk('identity')->delete($old));
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('identity')->delete($path);
            throw $exception;
        }
    }

    public function erase(BuybackRequest $record): void
    {
        DB::transaction(function () use ($record) {
            $locked = BuybackRequest::lockForUpdate()->find($record->id);
            if ($locked?->id_proof_path) {
                Storage::disk('identity')->delete($locked->id_proof_path);
                $locked->update(['id_proof_path' => null, 'id_proof_type' => null]);
            }
        });
    }
}
