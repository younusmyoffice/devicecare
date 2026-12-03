<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/** Customer-only view of the users table used by the CRM resource. */
class Customer extends User
{
    protected $table = 'users';

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope('customer', fn (Builder $query) => $query->customers());
    }

    public function getForeignKey(): string
    {
        return 'user_id';
    }

    public function getMorphClass(): string
    {
        return User::class;
    }
}
