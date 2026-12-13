<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudySession extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['filters' => 'array', 'expires_at' => 'immutable_datetime', 'started_at' => 'immutable_datetime'];

    /** @return HasMany<SessionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SessionItem::class, 'session_id');
    }
}
