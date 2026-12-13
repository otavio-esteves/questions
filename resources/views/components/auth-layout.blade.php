@props(['title'])

<x-layout :title="$title" :back="route('home')" mode="account">
    <section class="screen account-screen reveal" aria-labelledby="form-heading">
        <header class="lead"><h1 id="form-heading">{{ $title }}</h1></header>
        {{ $slot }}
    </section>
</x-layout>
