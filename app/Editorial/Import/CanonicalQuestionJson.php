<?php

namespace App\Editorial\Import;

use JsonException;
use stdClass;

final class CanonicalQuestionJson
{
    public const ALGORITHM = 'questions-json-v1';

    private const MAX_BYTES = 20 * 1024 * 1024;

    private const MAX_INTEGER = 9007199254740991;

    public static function read(string $path): mixed
    {
        if (str_contains($path, '://') || ! is_file($path) || ! is_readable($path)) {
            throw new ImportRejected('arquivo_inacessivel');
        }

        $raw = @file_get_contents($path, length: self::MAX_BYTES + 1);

        if ($raw === false) {
            throw new ImportRejected('arquivo_inacessivel');
        }

        return self::decode($raw);
    }

    public static function decode(string $raw): mixed
    {
        if (strlen($raw) > self::MAX_BYTES) {
            throw new ImportRejected('arquivo_excede_20_mib');
        }

        if (str_starts_with($raw, "\xef\xbb\xbf")) {
            throw new ImportRejected('bom_proibido');
        }

        try {
            // PHP counts the root as level one and stops at the limit.
            $decoded = json_decode($raw, false, 33, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ImportRejected($exception->getCode() === JSON_ERROR_DEPTH ? 'profundidade_excede_32' : 'json_invalido');
        }

        self::checkKeys($raw);
        self::checkNumbers($decoded);

        return $decoded;
    }

    public static function encode(mixed $document): string
    {
        return json_encode(self::sort($document), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_UNESCAPED_SLASHES);
    }

    private static function checkKeys(string $raw): void
    {
        // The grammar has already been checked by json_decode. Only objects and
        // string tokens need inspection to catch keys PHP would silently merge.
        $stack = [];
        $length = strlen($raw);

        for ($offset = 0; $offset < $length;) {
            $offset += strcspn($raw, '"{}[]', $offset);

            if ($offset === $length) {
                break;
            }

            $token = $raw[$offset++];

            if ($token === '{' || $token === '[') {
                $stack[] = [];

                continue;
            }

            if ($token === '}' || $token === ']') {
                array_pop($stack);

                continue;
            }

            $start = $offset - 1;
            do {
                $offset += strcspn($raw, '"\\', $offset);
                $escaped = $raw[$offset++] === '\\';
                $offset += (int) $escaped;
            } while ($escaped);

            $after = $offset + strspn($raw, " \t\r\n", $offset);
            if (($raw[$after] ?? '') !== ':') {
                continue;
            }

            /** @var string $key */
            $key = json_decode(substr($raw, $start, $offset - $start), flags: JSON_THROW_ON_ERROR);
            if (preg_match('/[^\x00-\x7f]/', $key) === 1) {
                throw new ImportRejected('chave_nao_ascii');
            }

            $level = count($stack) - 1;
            if (isset($stack[$level][$key])) {
                throw new ImportRejected('chave_json_duplicada');
            }

            $stack[$level][$key] = true;
        }
    }

    private static function checkNumbers(mixed $value): void
    {
        if (is_float($value)) {
            throw new ImportRejected('numero_fora_do_perfil');
        }

        if (is_int($value) && ($value > self::MAX_INTEGER || $value < -self::MAX_INTEGER)) {
            throw new ImportRejected('numero_fora_do_perfil');
        }

        if (is_array($value) || $value instanceof stdClass) {
            foreach ((array) $value as $child) {
                self::checkNumbers($child);
            }
        }
    }

    private static function sort(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $properties = get_object_vars($value);
            ksort($properties, SORT_STRING);

            return (object) array_map(self::sort(...), $properties);
        }

        return is_array($value) ? array_map(self::sort(...), $value) : $value;
    }
}
