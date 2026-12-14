<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What the person agreed to, when, and which wording version. */
class ConsentRecord extends Model
{
    public const COOKIE = 'cookie';

    public const MARKETING = 'marketing';

    protected $fillable = ['user_id', 'subject_key', 'value', 'version', 'ip'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
