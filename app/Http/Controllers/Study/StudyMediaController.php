<?php

namespace App\Http\Controllers\Study;

use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
use App\Editorial\EditorialMedia;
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
        $preview = $scope === 'questao' && $request->boolean('preview');
        $image = DB::transaction(function () use ($mode, $session, $position, $scope, $asset, $actor, $practice, $exam, $explain, $preview): ?Response {
            $page = $mode === 'treino'
                ? $practice->view($actor, $session, $position, $explain)
                : $exam->view($actor, $session, $position, true);
            $allowed = $scope === 'questao' ? ($page['prompt_media'] ?? []) : ($page['feedback_media'] ?? []);

            return in_array($asset, $allowed, true) ? self::image($asset, $preview) : null;
        }, 3);

        return $image ?? throw new HttpException(404);
    }

    public static function image(string $asset, bool $preview = false): ?Response
    {
        if (! EditorialMedia::lockAvailable([$asset])) {
            return null;
        }

        $encoded = DB::table('media_assets')->where('public_id', $asset)->selectRaw("encode(body, 'base64') as encoded")->value('encoded');
        $bytes = is_string($encoded) ? base64_decode($encoded, true) : false;

        if (! is_string($bytes)) {
            return null;
        }

        $thumbnail = $preview ? self::thumbnail($bytes) : null;

        return response($thumbnail ?? $bytes, 200, [
            'Content-Type' => $thumbnail === null ? 'image/png' : 'image/webp',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private static function thumbnail(string $bytes): ?string
    {
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return null;
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 720 / $width, 1280 / $height);
        $image = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $width, $height);
        ob_start();
        try {
            $encoded = @imagewebp($image, null, 90) ? ob_get_contents() : false;
        } finally {
            ob_end_clean();
        }

        return is_string($encoded) && $encoded !== '' && strlen($encoded) < strlen($bytes) ? $encoded : null;
    }
}
