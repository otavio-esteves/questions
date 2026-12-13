<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionReport extends Model
{
    public const CATEGORIES = ['error', 'ambiguity', 'rights', 'other'];

    protected $hidden = ['reporter_id', 'description', 'resolution', 'resolved_by'];

    /** @return BelongsTo<QuestionRevision, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(QuestionRevision::class);
    }
}
