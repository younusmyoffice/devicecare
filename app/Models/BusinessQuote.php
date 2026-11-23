<?php

namespace App\Models;

use App\Enums\BusinessQuoteStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property-read User|null $user
 * @property-read City|null $city
 * @property-read Collection<int, Certificate> $certificates
 * @property array $details
 * @property BusinessQuoteStatus $status
 * @property int $quoted_amount
 * @property Carbon $accepted_at
 */
class BusinessQuote extends Model
{
    protected $fillable = [
        'code', 'user_id', 'type', 'company_name', 'gstin', 'contact_name', 'phone', 'email',
        'city_id', 'details', 'attachment_path', 'quoted_amount', 'status', 'notes', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'status' => BusinessQuoteStatus::class,
            'quoted_amount' => 'integer',
            'accepted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return MorphMany<Payment, $this> */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** @return MorphMany<Certificate, $this> */
    public function certificates(): MorphMany
    {
        return $this->morphMany(Certificate::class, 'certifiable');
    }
}
