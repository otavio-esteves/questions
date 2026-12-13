<?php

namespace App\Http\Controllers\Privacy;

use App\Actions\Privacy\AccountPrivacy;
use App\Models\DataExport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PrivacyController
{
    public function index(Request $request): View
    {
        return view('privacy.index', [
            'exports' => DataExport::query()->where('user_id', $this->user($request)->id)->latest('id')->paginate(10),
        ]);
    }

    public function requestExport(Request $request, AccountPrivacy $privacy): RedirectResponse
    {
        $privacy->requestExport($this->user($request));

        return to_route('privacy.index')->with('status', __('Pedido de exportação recebido.'));
    }

    public function download(DataExport $export, Request $request): StreamedResponse
    {
        abort_unless($export->user_id === $this->user($request)->id && $export->status === 'ready'
            && $export->expires_at->isFuture() && Storage::disk('privacy')->exists($export->file()), 404);

        return Storage::disk('privacy')->download($export->file(), 'questions-dados.json', ['Cache-Control' => 'private, no-store']);
    }

    public function requestErasure(Request $request, AccountPrivacy $privacy): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']]);
        $privacy->requestErasure($this->user($request));
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home')->with('status', __('Pedido de exclusão recebido.'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isActive(), 403);

        return $user;
    }
}
