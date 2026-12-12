<?php
declare(strict_types=1);
/** Hash oracle for ALREADY PARSED/VALIDATED contract documents.
 * This helper does not detect duplicate source JSON keys. It is not an importer.
 */
function normalize(mixed $value, int $depth = 0): mixed {
    if ($depth > 32) throw new InvalidArgumentException('json_too_deep');
    if (is_float($value)) throw new InvalidArgumentException('float_forbidden');
    if (is_int($value) && abs($value) > 9007199254740991) {
        throw new InvalidArgumentException('integer_out_of_safe_range');
    }
    if ($value instanceof stdClass) {
        $properties = get_object_vars($value);
        ksort($properties, SORT_STRING);
        $result = new stdClass();
        foreach ($properties as $key => $child) {
            $key = (string) $key;
            if (preg_match('/[^\x00-\x7f]/', $key)) {
                throw new InvalidArgumentException('non_ascii_key');
            }
            $result->{$key} = normalize($child, $depth + 1);
        }
        return $result;
    }
    if (is_array($value)) return array_map(fn($v) => normalize($v, $depth + 1), $value);
    return $value;
}
try {
    $raw = stream_get_contents(STDIN, 20 * 1024 * 1024 + 1);
    if ($raw === false || strlen($raw) > 20 * 1024 * 1024) throw new InvalidArgumentException('file_too_large');
    $value = json_decode($raw, false, 34, JSON_THROW_ON_ERROR);
    $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS;
    $canonical = json_encode(normalize($value), $flags);
    echo json_encode(['sha256' => hash('sha256', $canonical), 'canonical' => $canonical], $flags), "\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
