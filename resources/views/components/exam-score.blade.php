@props(['counts', 'title' => null])
@php
    $valid = $counts['total'] - $counts['invalid'];
    $stats = [__('Incorretas') => $counts['incorrect'], __('Em branco') => $counts['blank']];
    if ($counts['invalid']) {
        $stats[__('Inválidas')] = $counts['invalid'];
    }
@endphp
<x-study-score
    :title="$title"
    :correct="$counts['correct']"
    :total="$valid"
    :stats="$stats"
    :detail="$valid > 0 ? number_format($counts['correct'] / $valid * 100, 1, ',', '.').'%' : __('Nota indisponível')"
/>
