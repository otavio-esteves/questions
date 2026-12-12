<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LearningObjective extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Subject, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'topic_id');
    }

    /** @return array{area: array{key: string, label: string}, discipline: array{key: string, label: string}, topic: array{key: string, label: string}, objective: array{key: string, label: string}} */
    public function snapshot(): array
    {
        $topic = $this->topic;
        $discipline = $topic?->parent;
        $area = $discipline?->parent;

        if ($topic === null || $discipline === null || $area === null) {
            throw new LogicException('Objetivo com hierarquia incompleta.');
        }

        return [
            'area' => ['key' => $area->slug, 'label' => $area->label],
            'discipline' => ['key' => $discipline->slug, 'label' => $discipline->label],
            'topic' => ['key' => $topic->slug, 'label' => $topic->label],
            'objective' => ['key' => $this->key, 'label' => $this->label],
        ];
    }
}
