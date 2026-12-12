from __future__ import annotations
from datetime import datetime, timedelta, timezone
from fractions import Fraction
from pathlib import Path
import sys
import unittest

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT/'tooling'))
from reference_rules import Card, apply_review, normalize_generation, deadline_accepts, grade, first_answered_in_period, rebuild_error_entry
T = datetime(2026,12,12,12,0,tzinfo=timezone.utc)
DAY = timedelta(days=1)

class ReviewTests(unittest.TestCase):
    def test_first_correct(self):
        card, reason = apply_review(None, 'correct', T)
        self.assertEqual(card, Card(1,0,T+DAY)); self.assertEqual(reason,'applied')
    def test_first_incorrect(self):
        self.assertEqual(apply_review(None,'incorrect',T)[0],Card(1,0,T+DAY))
    def test_due_exact_promotes(self):
        self.assertEqual(apply_review(Card(1,0,T),'correct',T)[0],Card(1,1,T+3*DAY))
    def test_before_due_does_not_promote(self):
        card=Card(1,2,T+DAY)
        self.assertEqual(apply_review(card,'correct',T)[0],card)
    def test_incorrect_early_resets(self):
        self.assertEqual(apply_review(Card(1,4,T+30*DAY),'incorrect',T)[0],Card(1,0,T+DAY))
    def test_stage_cap(self):
        self.assertEqual(apply_review(Card(1,5,T),'correct',T)[0],Card(1,5,T+60*DAY))
    def test_blank_no_card(self):
        self.assertIsNone(apply_review(None,'blank',T)[0])
    def test_invalid_unchanged(self):
        card=Card(1,3,T)
        self.assertEqual(apply_review(card,'invalid',T)[0],card)
    def test_duplicate_unchanged(self):
        card=Card(1,3,T)
        self.assertEqual(apply_review(card,'incorrect',T,already_processed=True)[0],card)
    def test_suspended_incorrect_preserved(self):
        card=Card(1,4,T,True)
        self.assertEqual(apply_review(card,'incorrect',T),(card,'suspended'))
    def test_stale_generation_unchanged(self):
        card=Card(2,3,T)
        self.assertEqual(apply_review(card,'incorrect',T,current_generation=2,event_generation=1),(card,'stale_generation'))
    def test_new_generation_reset(self):
        card=Card(1,4,T+30*DAY,True)
        self.assertEqual(normalize_generation(card,2,T),Card(2,0,T+DAY,True))
    def test_new_generation_preserves_overdue(self):
        self.assertEqual(normalize_generation(Card(1,4,T-DAY),2,T),Card(2,0,T-DAY))
    def test_generation_no_new_card(self):
        self.assertIsNone(normalize_generation(None,2,T))
    def test_downgrade_rejected(self):
        with self.assertRaises(ValueError): normalize_generation(Card(2,1,T),1,T)
    def test_must_normalize(self):
        with self.assertRaises(ValueError): apply_review(Card(1,2,T),'correct',T,current_generation=2,event_generation=2)
    def test_naive_time_rejected(self):
        with self.assertRaises(ValueError): apply_review(None,'correct',T.replace(tzinfo=None))
    def test_serialized_two_results_promote_once(self):
        first,_=apply_review(Card(1,0,T),'correct',T)
        second,_=apply_review(first,'correct',T+timedelta(seconds=1))
        self.assertEqual(first,second)
    def test_all_intervals(self):
        for stage,days in [(0,3),(1,7),(2,14),(3,30),(4,60),(5,60)]:
            self.assertEqual(apply_review(Card(1,stage,T),'correct',T)[0].due_at,T+days*DAY)
    def test_stage_validation(self):
        with self.assertRaises(ValueError): Card(1,6,T)

class GradeAndDeadlineTests(unittest.TestCase):
    def test_blank_in_denominator(self):
        self.assertEqual(grade(['correct']*6+['incorrect']*2+['blank']*2)['score'],Fraction(3,5))
    def test_corrected_result(self):
        original=['correct']*6+['incorrect']*2+['blank']*2
        self.assertEqual(grade(original,[6])['score'],Fraction(2,3))
        self.assertEqual(original[6],'incorrect')
    def test_all_invalid(self): self.assertIsNone(grade(['invalid']*3)['score'])
    def test_empty_no_score(self): self.assertIsNone(grade([])['score'])
    def test_blank_not_incorrect(self): self.assertEqual(grade(['blank'])['incorrect'],0)
    def test_counts_sum(self):
        g=grade(['correct','incorrect','blank','invalid'])
        self.assertEqual(sum(g[k] for k in ['correct','incorrect','blank','invalid']),g['total'])
    def test_bad_index(self):
        with self.assertRaises(ValueError): grade(['correct'],[1])
    def test_before_deadline(self): self.assertTrue(deadline_accepts(T-timedelta(microseconds=1),T))
    def test_at_deadline(self): self.assertFalse(deadline_accepts(T,T))
    def test_after_deadline(self): self.assertFalse(deadline_accepts(T+timedelta(microseconds=1),T))
    def test_untimed(self): self.assertTrue(deadline_accepts(T,None))

class MetricsAndRebuildTests(unittest.TestCase):
    def row(self,seq,time,outcome='correct',question='q',valid=True,user='u'):
        return dict(sequence=seq,effective_at=time,outcome=outcome,question_id=question,user_id=user,currently_valid=valid)
    def test_first_before_period_excludes_repeat(self):
        rows=[self.row(1,T-DAY),self.row(2,T)]
        self.assertEqual(first_answered_in_period(rows,T,T+DAY),[])
    def test_blank_does_not_become_first(self):
        rows=[self.row(1,T-DAY,'blank'),self.row(2,T,'incorrect')]
        self.assertEqual(first_answered_in_period(rows,T,T+DAY),[rows[1]])
    def test_invalidated_first_uses_next_valid(self):
        rows=[self.row(1,T-DAY,valid=False),self.row(2,T)]
        self.assertEqual(first_answered_in_period(rows,T,T+DAY),[rows[1]])
    def test_exclusive_period_end(self):
        self.assertEqual(first_answered_in_period([self.row(1,T+DAY)],T,T+DAY),[])
    def test_partition_by_user(self):
        rows=[self.row(1,T,user='a'),self.row(1,T,user='b')]
        self.assertEqual(len(first_answered_in_period(rows,T,T+DAY)),2)
    def test_manual_resolution_survives_rebuild(self):
        events=[dict(sequence=1,generation=1,type='attempt',outcome='incorrect'),dict(sequence=2,generation=1,type='resolve')]
        self.assertEqual(rebuild_error_entry(events,1),dict(error_count=1,resolved=True,last_error_sequence=1))
    def test_new_error_reopens(self):
        events=[dict(sequence=1,generation=1,type='attempt',outcome='incorrect'),dict(sequence=2,generation=1,type='resolve'),dict(sequence=3,generation=1,type='attempt',outcome='incorrect')]
        self.assertEqual(rebuild_error_entry(events,1),dict(error_count=2,resolved=False,last_error_sequence=3))
    def test_invalidated_error_disappears(self):
        events=[dict(sequence=1,generation=1,type='attempt',outcome='incorrect',eligible=False),dict(sequence=2,generation=1,type='resolve')]
        self.assertEqual(rebuild_error_entry(events,1)['error_count'],0)
    def test_old_generation_does_not_pollute_errors(self):
        events=[dict(sequence=1,generation=1,type='attempt',outcome='incorrect')]
        self.assertEqual(rebuild_error_entry(events,2)['error_count'],0)
    def test_duplicate_sequence_rejected(self):
        event=dict(sequence=1,generation=1,type='attempt',outcome='incorrect')
        with self.assertRaises(ValueError): rebuild_error_entry([event,event],1)

if __name__=='__main__': unittest.main()
