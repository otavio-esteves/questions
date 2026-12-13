<?php

use App\Editorial\Import\CanonicalQuestionJson;
use App\Editorial\Import\ImportRejected;

it('preserva os vetores canônicos distribuídos e detecta colisões por escapes nas chaves', function (): void {
    $vectors = CanonicalQuestionJson::read(__DIR__.'/../../content/fixtures/canonical-vectors.json');

    foreach ($vectors as $vector) {
        expect(CanonicalQuestionJson::encode($vector->value))->toBe($vector->canonical);
    }

    expect(fn () => CanonicalQuestionJson::decode('{"items":[{"a":1,"\u0061":2}]}'))
        ->toThrow(ImportRejected::class, 'chave_json_duplicada');
});

it('rejeita números e entradas JSON fora do perfil', function (string $raw, string $error): void {
    expect(fn () => CanonicalQuestionJson::decode($raw))->toThrow(ImportRejected::class, $error);
})->with([
    ['{"a":1.0}', 'numero_fora_do_perfil'],
    ['{"a":1e0}', 'numero_fora_do_perfil'],
    ['{"a":9007199254740992}', 'numero_fora_do_perfil'],
    ['{"a":"\ud800"}', 'json_invalido'],
    ["\xef\xbb\xbf{}", 'bom_proibido'],
    [str_repeat('[', 33).str_repeat(']', 33), 'profundidade_excede_32'],
    [str_repeat(' ', 20 * 1024 * 1024 + 1), 'arquivo_excede_20_mib'],
]);
