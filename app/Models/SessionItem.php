<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SessionItem extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['marked' => 'boolean', 'saved_at' => 'immutable_datetime'];

    /** @return BelongsTo<QuestionRevision, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(QuestionRevision::class);
    }

    /** @return HasOne<Attempt, $this> */
    public function attempt(): HasOne
    {
        return $this->hasOne(Attempt::class);
    }
}
