<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestActor extends Model
{
    public const LIFETIME_MINUTES = 7 * 24 * 60;

    public $timestamps = false;

    protected $hidden = ['secret_hash'];

    protected $casts = ['expires_at' => 'immutable_datetime'];
}
