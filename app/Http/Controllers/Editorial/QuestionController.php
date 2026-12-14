<?php

namespace App\Http\Controllers\Editorial;

use App\Actions\Editorial\CreateQuestionRevision;
use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\RestrictQuestionRevision;
use App\Actions\Editorial\SaveQuestionDraft;
use App\Editorial\EditorialMarkdown;
use App\Editorial\EditorialMedia;
use App\Editorial\EditorialRevision;
use App\Enums\UserRole;
use App\Models\LearningObjective;
use App\Models\Option;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class QuestionController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', QuestionRevision::class);

        $actor = $this->actor($request);
        $revisions = QuestionRevision::query()
            ->where('access', 'readable')
            ->whereRelation('question', 'visibility', 'active');

        match ($actor->role) {
            UserRole::Author => $revisions->where('author_id', $actor->id)->where('author_identity', $actor->editorial_identity),
            UserRole::Reviewer => $revisions->where('status', 'in_review'),
            UserRole::Admin => $revisions->where(fn ($query) => $query->whereIn('status', ['approved', 'published'])
                ->orWhere(fn ($own) => $own->where('author_id', $actor->id)->where('author_identity', $actor->editorial_identity))),
            UserRole::Student => abort(403),
        };

        return view('editorial.index', ['revisions' => $revisions->latest('id')->paginate(20, [
            'id', 'stem_md', 'revision_no', 'status', 'validity', 'reference_locator',
        ])]);
    }

    public function create(): View
    {
        Gate::authorize('create', QuestionRevision::class);

        return $this->form();
    }

    public function edit(QuestionRevision $revision): View
    {
        Gate::authorize('update', $revision);
        abort_unless(in_array($revision->status, ['draft', 'rejected', 'approved'], true), 409,
            __('A revisão precisa estar disponível para edição.'));

        return $this->form($revision);
    }

    public function store(Request $request, SaveQuestionDraft $action): RedirectResponse
    {
        $revision = $action->handle($this->actor($request), $request->all());

        return to_route('editorial.show', $revision)->with('status', __('Rascunho salvo.'));
    }

    public function update(Request $request, QuestionRevision $revision, SaveQuestionDraft $action): RedirectResponse
    {
        $action->handle($this->actor($request), $request->all(), $revision);

        return to_route('editorial.show', $revision)->with('status', __('Rascunho salvo.'));
    }

    public function show(QuestionRevision $revision, EditorialMarkdown $markdown): View
    {
        Gate::authorize('view', $revision);
        $images = $revision->media_bindings === [] ? [] : EditorialMedia::ids($revision->media_bindings);
        $availableImages = EditorialMedia::available($images);
        $imageUrl = static fn (string $id): ?string => in_array($id, $availableImages, true) ? route('editorial.media.show', [$revision, $id]) : null;

        return view('editorial.show', [
            'revision' => $revision,
            'isCurrent' => $revision->question->current_revision_id === $revision->id,
            'stem' => $markdown->render($revision->stem_md, $imageUrl),
            'explanation' => $markdown->render($revision->explanation_md, $imageUrl),
            'options' => $revision->options()->get()->map(fn (Option $option) => [
                'text' => $markdown->render($option->text_md, $imageUrl),
                'explanation' => $markdown->render($option->explanation_md, $imageUrl),
                'correct' => $option->is_correct,
            ]),
            'imageRights' => $images === [] ? collect() : DB::table('media_assets')->whereIn('public_id', $images)
                ->get(['public_id', 'attribution', 'license_code', 'rights_evidence']),
            'availableImages' => $availableImages,
            'checklist' => ManageQuestionReview::CHECKLIST,
            'rejection' => $revision->status === 'rejected'
                ? DB::table('revision_reviews')->where('revision_id', $revision->id)->latest('id')->value('reason')
                : null,
        ]);
    }

    public function revise(Request $request, QuestionRevision $revision, CreateQuestionRevision $action): RedirectResponse
    {
        $draft = $action->handle($this->actor($request), $revision);

        return to_route('editorial.edit', $draft)->with('status', __('Nova revisão criada em rascunho.'));
    }

    public function annul(Request $request, QuestionRevision $revision, RestrictQuestionRevision $action): RedirectResponse
    {
        $action->handle($this->actor($request), $revision, $request->input('reason'), false);

        return to_route('editorial.index')->with('status', __('Revisão anulada.'));
    }

    public function withdraw(Request $request, QuestionRevision $revision, RestrictQuestionRevision $action): RedirectResponse
    {
        $action->handle($this->actor($request), $revision, $request->input('reason'), true);

        return to_route('editorial.index')->with('status', __('Questão retirada do acervo.'));
    }

    public function submit(Request $request, QuestionRevision $revision, ManageQuestionReview $action): RedirectResponse
    {
        Gate::authorize('update', $revision);
        $data = $request->validate(['draft_version' => ['required', 'integer', 'min:1']]);
        $action->submit($this->actor($request), $revision, (int) $data['draft_version']);

        return to_route('editorial.show', $revision)->with('status', __('Questão enviada para revisão.'));
    }

    public function review(Request $request, QuestionRevision $revision, ManageQuestionReview $action): RedirectResponse
    {
        $action->decide($this->actor($request), $revision, $request->all());

        return to_route('editorial.index')->with('status', __('Parecer registrado.'));
    }

    public function publish(Request $request, QuestionRevision $revision, PublishQuestionRevision $action): RedirectResponse
    {
        $data = $request->validate(['reviewed_hash' => ['required', 'string', 'size:64']]);
        $actor = $this->actor($request);
        if (QuestionRevision::allowsLocalContent()) {
            $action->direct($actor, $revision, $data['reviewed_hash'], local: true);
        } else {
            $action->handle($actor, $revision, $data['reviewed_hash']);
        }

        return to_route('editorial.show', $revision)->with('status', __('Questão disponível no treino.'));
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }

    private function form(?QuestionRevision $revision = null): View
    {
        $options = $revision?->options()->get() ?? collect();

        return view('editorial.form', [
            'revision' => $revision,
            'options' => $options,
            'correct' => $options->search(fn (Option $option) => $option->is_correct),
            'objectives' => LearningObjective::query()->with('topic.parent.parent')->orderBy('label')->limit(100)->get(),
            'licenses' => EditorialRevision::LICENSES,
        ]);
    }
}
