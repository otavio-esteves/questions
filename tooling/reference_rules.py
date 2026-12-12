"""Pure specification helpers. Not production scheduling, SQL, authorization or UI."""
from __future__ import annotations
from dataclasses import dataclass, replace
from datetime import datetime, timedelta, timezone
from fractions import Fraction
from typing import Any, Iterable

INTERVALS = (1, 3, 7, 14, 30, 60)

def utc(value: datetime) -> datetime:
    if value.tzinfo is None or value.utcoffset() is None:
        raise ValueError('timezone-aware datetime required')
    return value.astimezone(timezone.utc)

@dataclass(frozen=True)
class Card:
    generation: int
    stage: int
    due_at: datetime
    suspended: bool = False

    def __post_init__(self) -> None:
        if type(self.generation) is not int or self.generation < 1:
            raise ValueError('invalid generation')
        if type(self.stage) is not int or self.stage not in range(6):
            raise ValueError('invalid stage')
        utc(self.due_at)

def normalize_generation(card: Card | None, current_generation: int, published_at: datetime) -> Card | None:
    published_at = utc(published_at)
    if current_generation < 1:
        raise ValueError('invalid generation')
    if card is None:
        return None
    if card.generation > current_generation:
        raise ValueError('cannot downgrade generation')
    if card.generation == current_generation:
        return card
    return Card(current_generation, 0, min(utc(card.due_at), published_at + timedelta(days=1)), card.suspended)

def apply_review(card: Card | None, outcome: str, effective_at: datetime, *,
                 event_generation: int = 1, current_generation: int = 1,
                 already_processed: bool = False) -> tuple[Card | None, str]:
    effective_at = utc(effective_at)
    if outcome not in {'correct', 'incorrect', 'blank', 'invalid'}:
        raise ValueError('invalid outcome; unknown is represented as incorrect')
    if min(event_generation, current_generation) < 1 or event_generation > current_generation:
        raise ValueError('invalid generation')
    if already_processed:
        return card, 'duplicate'
    if outcome in {'blank', 'invalid'}:
        return card, outcome
    if event_generation != current_generation:
        return card, 'stale_generation'
    if card and card.generation != current_generation:
        raise ValueError('normalize the card first')
    if card and card.suspended:
        return card, 'suspended'
    if card is None or outcome == 'incorrect':
        return Card(current_generation, 0, effective_at + timedelta(days=1)), 'applied'
    if effective_at >= utc(card.due_at):
        stage = min(card.stage + 1, 5)
        return Card(current_generation, stage, effective_at + timedelta(days=INTERVALS[stage])), 'applied'
    return card, 'early_correct'

def deadline_accepts(decision_at: datetime, expires_at: datetime | None) -> bool:
    decision_at = utc(decision_at)
    return expires_at is None or decision_at < utc(expires_at)

def grade(outcomes: Iterable[str], invalidated_indices: Iterable[int] = ()) -> dict[str, Any]:
    items = list(outcomes)
    for value in items:
        if value not in {'correct', 'incorrect', 'blank', 'invalid'}:
            raise ValueError('invalid outcome')
    for i in invalidated_indices:
        if type(i) is not int or not 0 <= i < len(items):
            raise ValueError('invalid item index')
        items[i] = 'invalid'
    counts = {key: items.count(key) for key in ('correct', 'incorrect', 'blank', 'invalid')}
    counts['total'] = len(items)
    counts['valid_total'] = len(items) - counts['invalid']
    counts['score'] = Fraction(counts['correct'], counts['valid_total']) if counts['valid_total'] else None
    return counts

def first_answered_in_period(rows: Iterable[dict[str, Any]], start: datetime, end: datetime) -> list[dict[str, Any]]:
    start, end = utc(start), utc(end)
    if start >= end:
        raise ValueError('empty or reversed period')
    first: dict[tuple[Any, Any], dict[str, Any]] = {}
    for row in sorted(rows, key=lambda r: (utc(r['effective_at']), r['sequence'])):
        if row['outcome'] not in {'correct', 'incorrect'} or not row.get('currently_valid', True):
            continue
        first.setdefault((row['user_id'], row['question_id']), row)
    return [row for row in first.values() if start <= utc(row['effective_at']) < end]

def rebuild_error_entry(events: Iterable[dict[str, Any]], generation: int) -> dict[str, Any]:
    """One user's one question's history; manual decisions participate in sequence."""
    count, resolved, last_error = 0, False, None
    seen: set[int] = set()
    for event in sorted(events, key=lambda e: e['sequence']):
        sequence = event['sequence']
        if sequence in seen:
            raise ValueError('duplicate sequence')
        seen.add(sequence)
        if event['generation'] != generation:
            continue
        if event['type'] == 'resolve':
            if count:
                resolved = True
        elif event['type'] == 'attempt':
            if not event.get('eligible', True):
                continue
            if event['outcome'] == 'incorrect':
                count += 1
                resolved = False
                last_error = event['sequence']
            elif event['outcome'] == 'correct' and count:
                resolved = True
        else:
            raise ValueError('unknown event type')
    return {'error_count': count, 'resolved': resolved, 'last_error_sequence': last_error}

def prompt_projection(question: dict[str, Any]) -> dict[str, Any]:
    """Allowlist example only; actual renderer/media endpoints still require Policy."""
    return {'question_id': question['id'], 'revision': question['revision'],
            'type': question['type'], 'stem_md': question['stem_md'],
            'options': [{'id': o['id'], 'text_md': o['text_md']} for o in question['options']]}
