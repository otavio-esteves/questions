from __future__ import annotations
import copy
import hashlib
import json
import shutil
import subprocess
import sys
import unittest
import uuid
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'tooling'))
import validate_content as v
from reference_rules import prompt_projection
from jsonschema import Draft202012Validator

BINARY = json.loads((ROOT / 'content/examples/busca-binaria.json').read_text('utf-8'))
TF = json.loads((ROOT / 'content/examples/certo-errado.json').read_text('utf-8'))
TAX = json.loads((ROOT / 'content/examples/taxonomy.json').read_text('utf-8'))

def get(root, path):
    for key in path:
        root = root[int(key)] if isinstance(root, list) else root[key]
    return root

def mutate(root, operation):
    parent = get(root, operation['path'][:-1])
    key = int(operation['path'][-1]) if isinstance(parent, list) else operation['path'][-1]
    if operation['op'] == 'delete':
        del parent[key]
    elif operation['op'] == 'copy':
        parent[key] = copy.deepcopy(get(root, operation['from']))
    else:
        parent[key] = copy.deepcopy(operation['value'])

class ContractCases(unittest.TestCase):
    pass

for case in json.loads((ROOT / 'content/fixtures/contract-cases.json').read_text('utf-8')):
    def test(self, case=case):
        value = copy.deepcopy(TF if case['base'] == 'tf' else BINARY)
        for operation in case['operations']:
            mutate(value, operation)
        errors = v.validate_batch(value, TAX)
        self.assertEqual(not errors, case['expected_valid'], errors)
    setattr(ContractCases, 'test_' + case['name'], test)

class AdditionalContractTests(unittest.TestCase):
    def test_meta_schemas(self):
        for schema in v.SCHEMAS.values():
            Draft202012Validator.check_schema(schema)
    def test_valid_batch(self):
        self.assertEqual(v.validate_batch([BINARY, TF], TAX), [])
    def test_empty_batch(self):
        self.assertTrue(v.validate_batch([], TAX))
    def test_batch_limit(self):
        self.assertTrue(v.schema_errors([BINARY] * 1001, 'question-batch.schema.json'))
    def test_legacy_rejected(self):
        old = json.loads((ROOT / 'content/fixtures/legacy-busca-binaria.v1.0.json').read_text())
        self.assertTrue(v.validate_batch(old, TAX))
    def test_repeated_identity(self):
        codes = {e['code'] for e in v.validate_batch([BINARY, BINARY], TAX)}
        self.assertIn('duplicate_item', codes)
    def test_option_uuid_cannot_be_reused_in_new_revision(self):
        revised = copy.deepcopy(BINARY)
        revised.update(revision=2, change_kind='substantive')
        self.assertIn('reused_option_id', {e['code'] for e in v.validate_batch([BINARY, revised], TAX)})
    def test_contiguous_revisions(self):
        revised = copy.deepcopy(BINARY)
        revised.update(revision=2, change_kind='substantive')
        for i, option in enumerate(revised['options']):
            option['id'] = str(uuid.uuid5(uuid.NAMESPACE_DNS, 'test-revision-' + str(i)))
        self.assertEqual(v.validate_batch([revised, BINARY], TAX), [])
    def test_gap_in_batch_revisions(self):
        revised = copy.deepcopy(BINARY)
        revised.update(revision=3, change_kind='substantive')
        for i, option in enumerate(revised['options']):
            option['id'] = str(uuid.uuid5(uuid.NAMESPACE_DNS, 'test-gap-' + str(i)))
        self.assertIn('noncontiguous_revisions', {e['code'] for e in v.validate_batch([BINARY, revised], TAX)})
    def test_duplicate_subject(self):
        tax = copy.deepcopy(TAX); tax['subjects'].append(tax['subjects'][0])
        self.assertTrue(v.validate_taxonomy(tax))
    def test_subject_parent_kind(self):
        tax = copy.deepcopy(TAX); tax['subjects'][1]['parent_key'] = 'busca-binaria'
        self.assertTrue(v.validate_taxonomy(tax))
    def test_duplicate_objective(self):
        tax = copy.deepcopy(TAX); tax['objectives'].append(tax['objectives'][0])
        self.assertTrue(v.validate_taxonomy(tax))
    def test_missing_objective_topic(self):
        tax = copy.deepcopy(TAX); tax['objectives'][0]['topic_key'] = 'missing'
        self.assertTrue(v.validate_taxonomy(tax))
    def test_too_few_options(self):
        item = copy.deepcopy(BINARY); item['options'] = item['options'][1:2]
        self.assertTrue(v.validate_batch(item, TAX))
    def test_too_many_options(self):
        item = copy.deepcopy(BINARY); item['options'] += [item['options'][0]] * 3
        self.assertTrue(v.validate_batch(item, TAX))
    def test_prompt_allowlist(self):
        prompt = prompt_projection(BINARY)
        text = json.dumps(prompt)
        for forbidden in ['is_correct', 'correct_option_id', 'explanation_md', 'rights', 'references', 'provenance']:
            self.assertNotIn(forbidden, text)
        self.assertEqual(len(prompt['options']), 4)
    def test_cli_reports_not_published(self):
        result = subprocess.run([sys.executable, str(ROOT/'tooling/validate_content.py'), str(ROOT/'content/examples/lote.json')], capture_output=True, text=True, timeout=20)
        self.assertEqual(result.returncode, 0, result.stderr)
        report = json.loads(result.stdout)
        self.assertFalse(report['publication_authorized'])
        self.assertEqual(len(report['hashes']), 2)
    def test_cli_legacy_nonzero(self):
        result = subprocess.run([sys.executable, str(ROOT/'tooling/validate_content.py'), str(ROOT/'content/fixtures/legacy-busca-binaria.v1.0.json')], capture_output=True, text=True, timeout=20)
        self.assertEqual(result.returncode, 1)
        self.assertFalse(json.loads(result.stdout)['valid_contract_and_local_rules'])

class ParseTests(unittest.TestCase):
    pass

for name, raw in {
    'duplicate_keys': b'{"a":1,"a":2}',
    'nested_duplicate_keys': b'{"a":{"b":1,"b":2}}',
    'float': b'{"a":1.0}',
    'exponent': b'{"a":1e0}',
    'nan': b'{"a":NaN}',
    'infinity': b'{"a":Infinity}',
    'oversized_integer': b'{"a":9007199254740992}',
    'bom': b'\xef\xbb\xbf{}',
    'surrogate': b'{"a":"\\ud800"}',
    'nonascii_key': '{"ação":1}'.encode(),
    'deep': b'['*33 + b'0' + b']'*33,
    'trailing_data': b'{}{}',
}.items():
    def test(self, raw=raw):
        with self.assertRaises((ValueError, UnicodeError)):
            v.parse_json(raw)
    setattr(ParseTests, 'test_reject_' + name, test)

class CanonicalTests(unittest.TestCase):
    def test_array_order_matters(self):
        self.assertNotEqual(v.canonical_hash([1, 2]), v.canonical_hash([2, 1]))
    def test_key_order_does_not_matter(self):
        self.assertEqual(v.canonical_hash({'a':1,'b':2}), v.canonical_hash({'b':2,'a':1}))
    def test_nfc_not_forced(self):
        self.assertNotEqual(v.canonical_hash({'a':'é'}), v.canonical_hash({'a':'e\u0301'}))
    def test_brackets_in_string_not_counted(self):
        self.assertEqual(v.parse_json(json.dumps({'a':'['*100}).encode()), {'a':'['*100})
    def test_object_array_different(self):
        self.assertNotEqual(v.canonical_hash({}), v.canonical_hash([]))
    def test_size_guard(self):
        with self.assertRaisesRegex(ValueError, 'file_too_large'):
            v.parse_json(b' '*(v.MAX_BYTES+1))

for vector in json.loads((ROOT / 'content/fixtures/canonical-vectors.json').read_text('utf-8')):
    def native(self, vector=vector):
        expected = vector['canonical'].encode('utf-8')
        self.assertEqual(v.canonical_bytes(vector['value']), expected)
        self.assertEqual(v.canonical_hash(vector['value']), hashlib.sha256(expected).hexdigest())
    def php(self, vector=vector):
        if not shutil.which('php'):
            self.skipTest('PHP unavailable: cross-language parity NOT RUN')
        run = subprocess.run(['php', str(ROOT/'tooling/canonical.php')], input=json.dumps(vector['value'], ensure_ascii=False), text=True, capture_output=True, timeout=10)
        self.assertEqual(run.returncode, 0, run.stderr)
        result = json.loads(run.stdout)
        self.assertEqual(result['canonical'], vector['canonical'])
        self.assertEqual(result['sha256'], v.canonical_hash(vector['value']))
    setattr(CanonicalTests, 'test_native_' + vector['name'], native)
    setattr(CanonicalTests, 'test_php_' + vector['name'], php)

if __name__ == '__main__': unittest.main()
