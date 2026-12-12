<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array<string, array{key: string, label: string}> $taxonomy_snapshot */
class QuestionRevision extends Model
{
    protected $hidden = ['rights_evidence', 'author_identity', 'explanation_md'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['taxonomy_snapshot' => 'array', 'published_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return HasMany<Option, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class, 'revision_id')->orderBy('position');
    }
}
