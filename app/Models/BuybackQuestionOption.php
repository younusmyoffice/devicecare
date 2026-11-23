<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read BuybackQuestion|null $question
 */
class BuybackQuestionOption extends Model
{
    protected $fillable = ['buyback_question_id', 'label', 'deduction_type', 'deduction_value', 'sort_order'];

    protected function casts(): array
    {
        return ['deduction_value' => 'integer'];
    }

    /** @return BelongsTo<BuybackQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(BuybackQuestion::class, 'buyback_question_id');
    }
}
