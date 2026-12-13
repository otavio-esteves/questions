<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestActor extends Model
{
    public $timestamps = false;

    protected $hidden = ['secret_hash'];

    protected $casts = ['expires_at' => 'immutable_datetime'];
}
