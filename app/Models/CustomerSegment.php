<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @property array{city_id?: int|string|null, repair_days?: int|string|null, no_purchase?: bool, tag_id?: int|string|null} $filters */
class CustomerSegment extends Model
{
    protected $fillable = ['name', 'filters'];

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    public function members(): Builder
    {
        $filters = $this->filters ?? [];
        $query = User::customers();
        if (! empty($filters['city_id'])) {
            $query->where('city_id', $filters['city_id']);
        }
        if (! empty($filters['repair_days'])) {
            $query->whereHas('repairJobs', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $filters['repair_days'])));
        }
        if (! empty($filters['no_purchase'])) {
            $query->whereDoesntHave('orders', fn ($q) => $q->where('payment_status', 'paid'));
        }
        if (! empty($filters['tag_id'])) {
            $query->whereIn('id', fn ($q) => $q->select('user_id')->from('customer_tag_user')->where('customer_tag_id', $filters['tag_id']));
        }

        return $query;
    }
}
