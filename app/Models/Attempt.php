<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attempt extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['effective_at' => 'immutable_datetime'];

    /** @return BelongsTo<SessionItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SessionItem::class, 'session_item_id');
    }
}
