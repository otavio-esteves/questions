<?php

namespace App\Editorial\Import;

use LogicException;
use Normalizer;
use Opis\JsonSchema\CompliantValidator;
use stdClass;

/**
 * @phpstan-type Alternative object{id: string, text_md: string, explanation_md: string, is_correct: bool, truth_value?: bool}
 * @phpstan-type Reference object{title: string, locator: string, kind: string, url?: string, accessed_on?: string}
 * @phpstan-type QuestionDocument object{id: string, revision: int, type: string, locale: string, stem_md: string, explanation_md: string, feedback_kind?: string, objective: string, objective_key: string, taxonomy: object{area: string, discipline: string, topic: string}, difficulty: string, change_kind: string, options: list<Alternative>, source: object{kind: string, exam?: string, organizer?: string, year?: int, role?: string, source_url?: string, official_key_url?: string, number?: string}, rights: object{license: string, evidence: string, attribution: string}, references: non-empty-list<Reference>, media_ids: list<string>, provenance: object{method: string, notes: string, created_on: string}}
 * @phpstan-type Entry array{document: QuestionDocument, hash: string, path: string}
 */
final class QuestionBatch
{
    /** @return non-empty-list<Entry> */
    public static function read(string $path): array
    {
        $document = CanonicalQuestionJson::read($path);
        $validator = new CompliantValidator;

        foreach (['question', 'question-batch', 'taxonomy'] as $name) {
            $raw = file_get_contents(base_path("content/schema/{$name}.schema.json"));
            if ($raw === false || ! $validator->resolver()->registerRaw($raw)) {
                throw new LogicException('Schema local de importação indisponível.');
            }
        }

        if (! $document instanceof stdClass && (! is_array($document) || count($document) < 1 || count($document) > 1000)) {
            throw new ImportRejected('lote_exige_1_a_1000_questoes');
        }

        $items = is_array($document) ? $document : [$document];
        $entries = [];
        $identities = [];
        $optionIds = [];

        foreach ($items as $index => $item) {
            $prefix = is_array($document) ? '$['.$index.']' : '$';
            $error = $validator->validate($item, 'urn:questions:content:question:1.1')->error();
            if ($error !== null) {
                $field = $prefix;
                foreach ($error->data()->fullPath() as $part) {
                    if (is_int($part)) {
                        $field .= '['.$part.']';
                    } elseif (preg_match('/^[a-z_]+$/D', $part) === 1) {
                        $field .= '.'.$part;
                    }
                }
                throw new ImportRejected('schema_'.$error->keyword(), $field);
            }

            /** @var QuestionDocument $item */
            if (isset($item->feedback_kind) && $item->source->kind !== 'official_exam') {
                throw new ImportRejected('formato_de_correcao_exige_fonte_oficial', $prefix.'.feedback_kind', $item->id);
            }
            $encoded = CanonicalQuestionJson::encode($item);
            if (self::containsNullByte($item)) {
                throw new ImportRejected('controle_nulo_incompativel_com_banco', $prefix, $item->id);
            }

            $identity = $item->id.':'.$item->revision;
            if (isset($identities[$identity])) {
                throw new ImportRejected('revisao_repetida_no_lote', $prefix, $item->id);
            }
            $identities[$identity] = true;

            $texts = [];
            foreach ($item->options as $number => $option) {
                if (isset($optionIds[$option->id])) {
                    throw new ImportRejected('uuid_de_opcao_reutilizado', $prefix.".options.{$number}.id", $item->id);
                }

                $text = self::normalized($option->text_md);
                if (isset($texts[$text])) {
                    throw new ImportRejected('texto_de_opcao_repetido', $prefix.".options.{$number}.text_md", $item->id);
                }
                $optionIds[$option->id] = true;
                $texts[$text] = true;
            }

            foreach ((array) $item->source as $field => $value) {
                if (str_ends_with((string) $field, '_url') && ! self::https($value)) {
                    throw new ImportRejected('url_https_invalida', $prefix.'.source.'.$field, $item->id);
                }
            }

            foreach ($item->references as $number => $reference) {
                if (isset($reference->url) && ! self::https($reference->url)) {
                    throw new ImportRejected('url_https_invalida', $prefix.".references.{$number}.url", $item->id);
                }
            }

            $entries[] = ['document' => $item, 'hash' => hash('sha256', $encoded), 'path' => $prefix];
        }

        usort($entries, fn (array $left, array $right): int => [$left['document']->id, $left['document']->revision] <=> [$right['document']->id, $right['document']->revision]);

        $previous = [];
        foreach ($entries as $entry) {
            $item = $entry['document'];
            if (isset($previous[$item->id]) && $item->revision !== $previous[$item->id] + 1) {
                throw new ImportRejected('sequencia_de_revisao_invalida', $entry['path'].'.revision', $item->id);
            }
            $previous[$item->id] = $item->revision;
        }

        return $entries;
    }

    public static function normalized(string $value): string
    {
        $normalized = Normalizer::normalize($value);
        $compact = preg_replace('/\s+/u', ' ', $normalized === false ? $value : $normalized);

        return mb_convert_case(trim($compact ?? $value), MB_CASE_FOLD, 'UTF-8');
    }

    private static function https(mixed $url): bool
    {
        if (! is_string($url) || preg_match('/[\s\x00-\x1f\\\\]/u', $url) !== 0) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts) && ($parts['scheme'] ?? null) === 'https' && filled($parts['host'] ?? null)
            && ! array_key_exists('user', $parts) && ! array_key_exists('pass', $parts);
    }

    private static function containsNullByte(mixed $value): bool
    {
        if (is_string($value)) {
            return str_contains($value, "\0");
        }

        if (is_array($value) || $value instanceof stdClass) {
            foreach ((array) $value as $child) {
                if (self::containsNullByte($child)) {
                    return true;
                }
            }
        }

        return false;
    }
}
