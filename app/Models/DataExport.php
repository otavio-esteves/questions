<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class DataExport extends Model
{
    public $timestamps = false;

    protected $casts = ['expires_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];

    public function file(): string
    {
        return 'data-exports/'.$this->public_id.'.json';
    }
}
