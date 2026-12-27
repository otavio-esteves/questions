<?php

namespace App\Models;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Study\StudyPaths;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

class StudySession extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['filters' => 'array', 'expires_at' => 'immutable_datetime', 'started_at' => 'immutable_datetime'];

    public function catalogUrl(): ?string
    {
        if (! isset($this->filters['catalog'])) {
            return null;
        }
        $anchor = isset($this->filters['catalog_question']) ? 'question-'.$this->filters['catalog_question'] : 'catalog-results';

        return route('catalog.index', $this->filters['catalog']).'#'.$anchor;
    }

    public function returnUrl(string $default): string
    {
        $catalog = $this->catalogUrl();
        if ($catalog !== null) {
            return $catalog;
        }
        $context = StudyPaths::navigation($this->filters);
        unset($context['edition_identity']);
        if (isset($this->filters['exam'])) {
            $selection = Arr::only($this->filters, ['exam', 'exam_day', 'language', 'paper_type', 'organization', 'year']);

            return route($context === [] ? 'paper.edition' : 'study.activity', $context + $selection);
        }

        return StudyPaths::back($context, $default);
    }

    public function description(): string
    {
        $filters = $this->filters;
        $title = StudyPaths::scopeTitle($filters) ?? match ($this->mode) {
            'exam' => __('Simulado misto'),
            'practice' => $this->item_count === 1 ? $this->getAttribute('current_label') : __('Treino misto'),
            default => $this->getAttribute('current_label'),
        };
        $parts = [$title];
        if (isset($filters['year']) && ! str_contains((string) $title, (string) $filters['year'])) {
            $parts[] = $filters['year'];
        }
        if (isset($filters['organization']) && ! str_contains((string) $title, (string) $filters['organization'])) {
            $parts[] = $filters['organization'];
        }
        $parts[] = $filters['role'] ?? null;
        $parts[] = $filters['q'] ?? null;
        if (isset($filters['paper_type'])) {
            $parts[] = __('Caderno tipo :type', ['type' => $filters['paper_type']]);
        }
        if (isset($filters['exam_day'])) {
            $parts[] = __(':dayº dia', ['day' => $filters['exam_day']]);
        }
        if (isset($filters['language'])) {
            $parts[] = __(ListEligibleQuestions::ENEM_LANGUAGES[$filters['language']] ?? '');
        }
        $number = $filters['number'] ?? $this->getAttribute('current_number');
        if (! isset($filters['number']) && ($filters['paper_type'] ?? null) === 2 && $number !== null) {
            $index = array_search((int) $number, ListEligibleQuestions::TYPE_TWO_ORDER[$filters['exam'] ?? ''] ?? [], true);
            $number = $index === false ? null : $index + 1;
        }
        if ($this->item_count === 1 && $number !== null) {
            $parts[] = __('Questão :number', ['number' => $number]);
        } elseif ($this->item_count === 1) {
            $parts[] = __('Sessão :code', ['code' => substr($this->public_id, 0, 8)]);
        }

        return implode(' · ', array_filter($parts));
    }

    /** @return HasMany<SessionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SessionItem::class, 'session_id');
    }
}
