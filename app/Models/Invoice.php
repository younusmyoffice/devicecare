<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property-read Model|null $invoiceable
 * @property int $taxable_amount
 * @property int $cgst
 * @property int $sgst
 * @property int $igst
 * @property int $total
 * @property Carbon $issued_at
 */
class Invoice extends Model
{
    protected $fillable = [
        'number', 'invoiceable_type', 'invoiceable_id', 'customer_name', 'customer_gstin', 'state',
        'taxable_amount', 'cgst', 'sgst', 'igst', 'total', 'pdf_path', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'taxable_amount' => 'integer', 'cgst' => 'integer', 'sgst' => 'integer',
            'igst' => 'integer', 'total' => 'integer', 'issued_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function invoiceable(): MorphTo
    {
        return $this->morphTo();
    }
}
