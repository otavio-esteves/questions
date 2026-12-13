@php
    $context = request()->query();
    $activityTitle = \App\Study\StudyPaths::title($context);
@endphp
<x-layout :title="__('Treino')" :back="\App\Study\StudyPaths::back($context)" mode="study">
    @vite('resources/js/study-math.js')
    <x-study-entrance :session-id="$publicId" :title="$activityTitle ?? __('Treino')" />
    <div data-study-room><livewire:practice-session :public-id="$publicId" :activity-title="$activityTitle" /></div>
</x-layout>
