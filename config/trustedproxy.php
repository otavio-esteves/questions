<?php

$proxies = array_values(array_filter(
    array_map(trim(...), explode(',', (string) env('QUESTIONS_TRUSTED_PROXIES', ''))),
    static fn (string $proxy): bool => $proxy !== '',
));

foreach ($proxies as $proxy) {
    $parts = explode('/', $proxy, 2);
    $address = $parts[0];
    $prefix = $parts[1] ?? null;
    $maxPrefix = str_contains($address, ':') ? 128 : 32;

    if (filter_var($address, FILTER_VALIDATE_IP) === false
        || ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix < 1 || (int) $prefix > $maxPrefix))) {
        throw new InvalidArgumentException('Use apenas endereços IP confiáveis ou redes CIDR específicas em QUESTIONS_TRUSTED_PROXIES.');
    }
}

return ['proxies' => $proxies];
