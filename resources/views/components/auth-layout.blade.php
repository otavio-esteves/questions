@props(['title'])

<x-layout :title="$title">
    <section class="form-panel" aria-labelledby="form-heading">
        <h1 id="form-heading">{{ $title }}</h1>
        {{ $slot }}
    </section>
</x-layout>
