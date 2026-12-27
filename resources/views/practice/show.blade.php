<x-layout :title="__('Treino')" :back="$back" :back-label="$back === route('practice.index') ? __('Voltar às sessões') : null" mode="study">
    @vite('resources/js/study-math.js')
    <div data-study-room><livewire:practice-session :public-id="$publicId" :activity-title="$activityTitle" :catalog-url="$catalogUrl" :question-position="request()->integer('questao')" /></div>
</x-layout>
