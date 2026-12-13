<?php

namespace App\Http\Controllers\Editorial;

use App\Actions\Editorial\RestrictEditorialMedia;
use App\Actions\Editorial\StoreEditorialMedia;
use App\Editorial\EditorialMedia;
use App\Editorial\EditorialRevision;
use App\Http\Controllers\Study\StudyMediaController;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class EditorialMediaController
{
    public function create(Request $request): View
    {
        $actor = $request->user();
        $this->authorize($actor);

        return view('editorial.media', [
            'licenses' => array_diff(EditorialRevision::LICENSES, ['pending']),
            'assets' => DB::table('media_assets')->where('owner_identity', $actor->editorial_identity)
                ->select('public_id', 'attribution')->latest('created_at')->paginate(20),
        ]);
    }

    public function store(Request $request, StoreEditorialMedia $store): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $id = $store->handle($actor, $request->all());

        return to_route('editorial.media.create')->with('asset', $id);
    }

    public function show(QuestionRevision $revision, string $asset): Response
    {
        $image = DB::transaction(function () use ($revision, $asset): ?Response {
            $revision = EditorialRevision::lock($revision);
            Gate::authorize('view', $revision);
            if ($revision->media_bindings === [] || ! in_array($asset, EditorialMedia::ids($revision->media_bindings), true)) {
                return null;
            }

            return StudyMediaController::image($asset);
        }, 3);

        return $image ?? throw new HttpException(404);
    }

    public function withdraw(QuestionRevision $revision, string $asset, Request $request, RestrictEditorialMedia $restrict): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('view', $revision);
        abort_unless($revision->media_bindings !== [] && in_array($asset, EditorialMedia::ids($revision->media_bindings), true), 404);
        $restrict->handle($actor, $asset, $request->input('reason'));

        return to_route('editorial.show', $revision)->with('status', __('Imagem retirada de todas as questões em que era usada.'));
    }

    /** @phpstan-assert User $actor */
    private function authorize(mixed $actor): void
    {
        abort_unless($actor instanceof User, 403);
        $gate = Gate::forUser($actor);
        abort_unless($gate->check('create', QuestionRevision::class) || $gate->check('import', QuestionRevision::class), 403);
    }
}
