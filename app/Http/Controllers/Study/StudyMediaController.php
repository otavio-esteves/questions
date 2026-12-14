<?php

namespace App\Http\Controllers\Study;

use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
use App\Http\StudyActorFromRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class StudyMediaController
{
    public function __invoke(string $mode, string $session, int $position, string $scope, string $asset, Request $request, PracticeItem $practice, ExamSession $exam): Response
    {
        $actor = StudyActorFromRequest::resolve($request);
        $explain = $scope === 'explicacao' && $mode === 'treino' && $request->hasValidSignature(false);
        $image = DB::transaction(function () use ($mode, $session, $position, $scope, $asset, $actor, $practice, $exam, $explain): ?Response {
            $page = $mode === 'treino'
                ? $practice->view($actor, $session, $position, $explain)
                : $exam->view($actor, $session, $position, true);
            $allowed = $scope === 'questao' ? ($page['prompt_media'] ?? []) : ($page['feedback_media'] ?? []);

            return in_array($asset, $allowed, true) ? self::image($asset) : null;
        }, 3);

        return $image ?? throw new HttpException(404);
    }

    public static function image(string $asset): ?Response
    {
        if (DB::table('media_assets')->where('public_id', $asset)->lock('FOR SHARE')->first(['public_id']) === null
            || DB::table('media_withdrawals')->where('asset_id', $asset)->exists()) {
            return null;
        }

        $encoded = DB::table('media_assets')->where('public_id', $asset)->selectRaw("encode(body, 'base64') as encoded")->value('encoded');
        $bytes = is_string($encoded) ? base64_decode($encoded, true) : false;

        return is_string($bytes) ? response($bytes, 200, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]) : null;
    }
}
