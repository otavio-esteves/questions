<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    /** @return HasMany<QuestionRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(QuestionRevision::class);
    }
}
