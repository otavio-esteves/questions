@php
    $context = request()->query();
    $activityTitle = \App\Study\StudyPaths::title($context);
@endphp
<x-layout :title="__('Simulado')" :back="\App\Study\StudyPaths::back($context, 'exam.index')" mode="study">
    @vite(['resources/js/exam-timer.js', 'resources/js/study-math.js'])
    <x-study-entrance :session-id="$publicId" :title="$activityTitle ?? __('Simulado')" />
    <div data-study-room><livewire:exam-room :public-id="$publicId" :activity-title="$activityTitle" /></div>
</x-layout>
