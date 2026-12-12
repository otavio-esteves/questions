#!/usr/bin/env python3
"""Local contract checker, not the Laravel importer or a publication gate."""
from __future__ import annotations
import argparse
import hashlib
import json
import re
import sys
import unicodedata
from pathlib import Path
from typing import Any
from urllib.parse import urlsplit
from jsonschema import Draft202012Validator, FormatChecker
from referencing import Registry, Resource

ROOT = Path(__file__).resolve().parents[1]
MAX_BYTES = 20 * 1024 * 1024
MAX_DEPTH = 32
MAX_INT = 2**53 - 1

def _fail_number(token: str) -> Any:
    raise ValueError('float_or_nonfinite_forbidden: ' + token)

def _integer(token: str) -> int:
    value = int(token)
    if abs(value) > MAX_INT:
        raise ValueError('integer_out_of_safe_range')
    return value

def _pairs(pairs: list[tuple[str, Any]]) -> dict[str, Any]:
    result: dict[str, Any] = {}
    for key, value in pairs:
        if key in result:
            raise ValueError('duplicate_json_key: ' + key)
        result[key] = value
    return result

def _depth_guard(text: str) -> None:
    depth = 0
    in_string = False
    escaped = False
    for char in text:
        if in_string:
            if escaped:
                escaped = False
            elif char == '\\':
                escaped = True
            elif char == '"':
                in_string = False
        elif char == '"':
            in_string = True
        elif char in '[{':
            depth += 1
            if depth > MAX_DEPTH:
                raise ValueError('json_too_deep')
        elif char in ']}':
            depth -= 1

def _profile(value: Any, depth: int = 0) -> None:
    if depth > MAX_DEPTH:
        raise ValueError('json_too_deep')
    if value is None or isinstance(value, bool):
        return
    if type(value) is int:
        if abs(value) > MAX_INT:
            raise ValueError('integer_out_of_safe_range')
        return
    if isinstance(value, str):
        try:
            value.encode('utf-8', 'strict')
        except UnicodeEncodeError as exc:
            raise ValueError('invalid_unicode_scalar') from exc
        return
    if isinstance(value, list):
        for item in value:
            _profile(item, depth + 1)
        return
    if isinstance(value, dict):
        for key, item in value.items():
            if not isinstance(key, str) or not key.isascii():
                raise ValueError('non_ascii_or_non_string_key')
            _profile(item, depth + 1)
        return
    raise ValueError('unsupported_canonical_type')

def parse_json(raw: bytes) -> Any:
    if len(raw) > MAX_BYTES:
        raise ValueError('file_too_large')
    if raw.startswith(b'\xef\xbb\xbf'):
        raise ValueError('bom_forbidden')
    text = raw.decode('utf-8', 'strict')
    _depth_guard(text)
    value = json.loads(text, object_pairs_hook=_pairs, parse_float=_fail_number,
                       parse_int=_integer, parse_constant=_fail_number)
    _profile(value)
    return value

def load_json(path: Path) -> Any:
    if path.stat().st_size > MAX_BYTES:
        raise ValueError('file_too_large')
    return parse_json(path.read_bytes())

def canonical_bytes(value: Any) -> bytes:
    _profile(value)
    return json.dumps(value, ensure_ascii=False, allow_nan=False, sort_keys=True,
                      separators=(',', ':')).encode('utf-8')

def canonical_hash(value: Any) -> str:
    return hashlib.sha256(canonical_bytes(value)).hexdigest()

SCHEMAS = {p.name: json.loads(p.read_text('utf-8')) for p in (ROOT / 'content/schema').glob('*.json')}
REGISTRY = Registry().with_resources((schema['$id'], Resource.from_contents(schema)) for schema in SCHEMAS.values())
CHECKER = FormatChecker()

def issue(code: str, path: str, message: str) -> dict[str, str]:
    return {'code': code, 'path': path, 'message': message}

def schema_errors(value: Any, schema_name: str, prefix: str = '$') -> list[dict[str, str]]:
    validator = Draft202012Validator(SCHEMAS[schema_name], registry=REGISTRY, format_checker=CHECKER)
    errors = []
    for error in sorted(validator.iter_errors(value), key=lambda e: str(list(e.absolute_path))):
        path = prefix + ''.join(f'[{x}]' if isinstance(x, int) else '.' + x for x in error.absolute_path)
        errors.append(issue('schema', path, f'Constraint {error.validator} não satisfeita.'))
    return errors

def validate_taxonomy(taxonomy: Any) -> list[dict[str, str]]:
    errors = schema_errors(taxonomy, 'taxonomy.schema.json')
    if errors:
        return errors
    subjects: dict[tuple[str, str], Any] = {}
    for i, subject in enumerate(taxonomy['subjects']):
        key = (subject['kind'], subject['key'])
        if key in subjects:
            errors.append(issue('duplicate_subject', f'$.subjects[{i}]', 'Chave repetida no mesmo tipo.'))
        subjects[key] = subject
    for i, subject in enumerate(taxonomy['subjects']):
        parent_kind = {'discipline': 'area', 'topic': 'discipline'}.get(subject['kind'])
        if parent_kind and (parent_kind, subject['parent_key']) not in subjects:
            errors.append(issue('invalid_parent', f'$.subjects[{i}]', 'Pai inexistente ou de tipo incorreto.'))
    keys: set[str] = set()
    for i, objective in enumerate(taxonomy['objectives']):
        if objective['key'] in keys:
            errors.append(issue('duplicate_objective', f'$.objectives[{i}]', 'Objetivo duplicado.'))
        keys.add(objective['key'])
        if ('topic', objective['topic_key']) not in subjects:
            errors.append(issue('invalid_objective_topic', f'$.objectives[{i}]', 'Tópico do objetivo inexistente.'))
    return errors

def _https(url: str) -> bool:
    if any(c.isspace() or ord(c) < 32 for c in url) or '\\' in url:
        return False
    try:
        parts = urlsplit(url)
        port = parts.port  # Validate the port even though no request is made.
        return parts.scheme == 'https' and bool(parts.hostname) and parts.username is None and parts.password is None
    except ValueError:
        return False

def validate_question(value: Any, taxonomy: Any, prefix: str = '$', *, known_media_ids: set[str] | None = None) -> list[dict[str, str]]:
    errors = schema_errors(value, 'question.schema.json', prefix)
    if errors:
        return errors
    subjects = {(v['kind'], v['key']): v for v in taxonomy['subjects']}
    objectives = {v['key']: v for v in taxonomy['objectives']}
    chain = value['taxonomy']
    area = subjects.get(('area', chain['area']))
    discipline = subjects.get(('discipline', chain['discipline']))
    topic = subjects.get(('topic', chain['topic']))
    if not (area and discipline and topic) or discipline.get('parent_key') != chain['area'] or topic.get('parent_key') != chain['discipline']:
        errors.append(issue('invalid_taxonomy_chain', prefix + '.taxonomy', 'Cadeia área/discipline/topic incompatível.'))
    objective = objectives.get(value['objective_key'])
    if not objective or objective['topic_key'] != chain['topic']:
        errors.append(issue('invalid_objective', prefix + '.objective_key', 'Objetivo inexistente ou não pertence ao tópico.'))
    ids: set[str] = set()
    texts: set[str] = set()
    for i, option in enumerate(value['options']):
        if option['id'] in ids:
            errors.append(issue('duplicate_option_id', f'{prefix}.options[{i}].id', 'UUID de opção duplicado.'))
        ids.add(option['id'])
        text = ' '.join(unicodedata.normalize('NFC', option['text_md']).split()).casefold()
        if text in texts:
            errors.append(issue('duplicate_option_text', f'{prefix}.options[{i}].text_md', 'Texto de opção repetido após normalização simples.'))
        texts.add(text)
    urls = [(prefix + '.source.' + k, v) for k, v in value['source'].items() if k.endswith('_url')]
    urls.extend((f'{prefix}.references[{i}].url', r['url']) for i, r in enumerate(value['references']) if 'url' in r)
    for path, url in urls:
        if not _https(url):
            errors.append(issue('unsafe_reference_url', path, 'URL HTTPS sem credenciais/controles e com host válido é obrigatória.'))
    if value['media_ids']:
        if known_media_ids is None:
            errors.append(issue('media_catalog_required', prefix + '.media_ids', 'Validação exige catálogo autorizado de mídia; CLI de referência não o fornece.'))
        elif not set(value['media_ids']).issubset(known_media_ids):
            errors.append(issue('unknown_media', prefix + '.media_ids', 'Mídia não encontrada no catálogo fornecido.'))
    return errors

def validate_batch(value: Any, taxonomy: Any) -> list[dict[str, str]]:
    try:
        _profile(value)
    except ValueError as exc:
        return [issue('canonical_profile', '$', str(exc))]
    errors = validate_taxonomy(taxonomy)
    if errors:
        return [dict(e, path='taxonomy:' + e['path']) for e in errors]
    errors = schema_errors(value, 'question-batch.schema.json')
    if errors:
        # Expand the union failure into useful field paths without echoing payloads.
        if isinstance(value, dict):
            return schema_errors(value, 'question.schema.json') or errors
        if isinstance(value, list) and 1 <= len(value) <= 1000:
            expanded = [e for i, item in enumerate(value)
                        for e in schema_errors(item, 'question.schema.json', f'$[{i}]')]
            return expanded or errors
        return errors
    items = value if isinstance(value, list) else [value]
    identities: set[tuple[str, int]] = set()
    option_ids: set[str] = set()
    revisions: dict[str, list[int]] = {}
    for i, item in enumerate(items):
        prefix = f'$[{i}]' if isinstance(value, list) else '$'
        errors.extend(validate_question(item, taxonomy, prefix))
        key = (item['id'], item['revision'])
        if key in identities:
            errors.append(issue('duplicate_item', prefix, 'Mesmo UUID/revisão repetido no lote.'))
        identities.add(key)
        revisions.setdefault(item['id'], []).append(item['revision'])
        for option in item['options']:
            if option['id'] in option_ids:
                errors.append(issue('reused_option_id', prefix + '.options', 'UUID de opção já usado por outro item/revisão do lote.'))
            option_ids.add(option['id'])
    for key, nums in revisions.items():
        nums = sorted(set(nums))
        if nums != list(range(nums[0], nums[-1] + 1)):
            errors.append(issue('noncontiguous_revisions', '$', 'Revisões não contíguas no lote para ' + key))
    return errors

def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path', type=Path)
    parser.add_argument('--taxonomy', type=Path, default=ROOT / 'content/examples/taxonomy.json')
    args = parser.parse_args(argv)
    try:
        value = load_json(args.path)
        taxonomy = load_json(args.taxonomy)
        errors = validate_batch(value, taxonomy)
        items = value if isinstance(value, list) else [value]
        report = {'valid_contract_and_local_rules': not errors,
                  'publication_authorized': False,
                  'not_checked': ['database_state', 'rights', 'human_review', 'markdown_sanitization', 'reference_accuracy', 'application_security'],
                  'errors': errors,
                  'hashes': [] if errors else [{'id': v['id'], 'revision': v['revision'], 'algorithm': 'questions-json-v1', 'sha256': canonical_hash(v)} for v in items]}
        print(json.dumps(report, indent=2, ensure_ascii=False))
        return 1 if errors else 0
    except (OSError, ValueError, RecursionError) as exc:
        print(json.dumps({'valid_contract_and_local_rules': False, 'publication_authorized': False,
                          'errors': [issue('parse_or_io', '$', str(exc))]}, ensure_ascii=False))
        return 1

if __name__ == '__main__':
    sys.exit(main())
