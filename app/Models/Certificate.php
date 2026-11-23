<?php

namespace App\Models;

use App\Enums\CertificateType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property-read Model|null $certifiable
 * @property CertificateType $type
 * @property array $serials
 * @property Carbon $issued_at
 */
class Certificate extends Model
{
    protected $fillable = ['certifiable_type', 'certifiable_id', 'type', 'number', 'file_path', 'serials', 'weight_kg', 'issued_at'];

    protected function casts(): array
    {
        return [
            'type' => CertificateType::class,
            'serials' => 'array',
            'issued_at' => 'datetime',
            'weight_kg' => 'decimal:2',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function certifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function verifyUrl(): string
    {
        return route('certificates.verify', $this->number);
    }
}
