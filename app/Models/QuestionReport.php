<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $privacy_id
 * @property CarbonImmutable|null $description_expires_at
 */
class QuestionReport extends Model
{
    public const CATEGORIES = ['error', 'ambiguity', 'rights', 'other'];

    protected $hidden = ['reporter_id', 'description', 'resolution', 'resolved_by', 'privacy_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['description_expires_at' => 'immutable_datetime'];
    }

    public function descriptionForTriage(): ?string
    {
        if ($this->description === '' || $this->description_expires_at?->lte(now())) {
            return null;
        }

        return $this->description;
    }

    /** @return BelongsTo<QuestionRevision, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(QuestionRevision::class);
    }
}
