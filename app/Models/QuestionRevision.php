<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use stdClass;

/**
 * @property array<string, array{key: string, label: string}> $taxonomy_snapshot
 * @property ?object{objective: string, source: stdClass, references: non-empty-list<stdClass>, provenance: stdClass, feedback_kind?: string} $import_metadata
 * @property array{}|array{prompt: list<string>, feedback: list<string>} $media_bindings
 */
class QuestionRevision extends Model
{
    protected $hidden = ['rights_evidence', 'author_identity', 'explanation_md', 'import_metadata', 'media_bindings', 'discipline_label'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['taxonomy_snapshot' => 'array', 'published_at' => 'immutable_datetime', 'import_metadata' => 'object', 'media_bindings' => 'array'];
    }

    public static function allowsLocalContent(): bool
    {
        return app()->environment(['local', 'testing']) && config('questions.local_content') === true;
    }

    public function availableForStudy(): bool
    {
        return $this->license_code !== 'pending' || self::allowsLocalContent();
    }

    public function feedbackKind(): string
    {
        return $this->import_metadata->feedback_kind ?? 'analysis';
    }

    /** @param Builder<QuestionRevision> $query */
    public function scopeEligible(Builder $query): void
    {
        $local = self::allowsLocalContent();

        $query->where('question_revisions.status', 'published')->where('question_revisions.validity', 'valid')->where('question_revisions.access', 'readable')
            ->when(! $local, fn (Builder $revisions) => $revisions->where('question_revisions.license_code', '<>', 'pending'))
            ->when(! $local && config('questions.official_catalog_only'), fn (Builder $revisions) => $revisions->where('question_revisions.origin', 'official_exam'))
            ->whereExists(fn ($questions) => $questions->selectRaw('1')->from('questions')
                ->whereColumn('questions.current_revision_id', 'question_revisions.id')->where('questions.visibility', 'active'));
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
