<x-layout :title="__('Simulado')" :back="$back" :back-label="$back === route('exam.index') ? __('Voltar aos simulados') : null" mode="study">
    @vite(['resources/js/exam-timer.js', 'resources/js/study-math.js'])
    <div data-study-room><livewire:exam-room :public-id="$publicId" :activity-title="$activityTitle" :question-position="request()->integer('questao')" /></div>
</x-layout>
