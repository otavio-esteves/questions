<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialRevision;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StoreEditorialMedia
{
    /** @param array<string, mixed> $input */
    public function handle(User $actor, array $input): string
    {
        $this->authorize($actor);
        $data = Validator::make($input, [
            'image' => ['required', 'file', 'max:5120', 'mimetypes:image/png,image/jpeg,image/webp'],
            'license_code' => ['required', Rule::in(array_diff(EditorialRevision::LICENSES, ['pending']))],
            'rights_evidence' => ['required', 'string', 'max:3000'],
            'attribution' => ['required', 'string', 'max:1000'],
        ])->validate();

        /** @var UploadedFile $upload */
        $upload = $data['image'];
        $source = $upload->get();
        if (! is_string($source)) {
            throw ValidationException::withMessages(['image' => __('Não foi possível ler a imagem.')]);
        }
        $image = self::encodeImage($source);
        $id = (string) Str::uuid();
        DB::transaction(function () use ($actor, $id, $image, $data): void {
            $actor = EditorialRevision::lockActor($actor);
            $this->authorize($actor);
            self::insert($id, $actor, $image, $data['license_code'], $data['rights_evidence'], $data['attribution']);
        }, 3);

        return $id;
    }

    /** @return array{body:string,width:int,height:int,sha256:string} */
    public static function encodeImage(string $source): array
    {
        $size = @getimagesizefromstring($source);
        if (strlen($source) > 5 * 1024 * 1024 || $size === false || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || $size[0] < 1 || $size[0] > 4096 || $size[1] < 1 || $size[1] > 4096 || $size[0] * $size[1] > 8_000_000) {
            throw ValidationException::withMessages(['image' => __('Use PNG, JPEG ou WebP com até 4.096 pixels por lado e 8 milhões de pixels.')]);
        }
        $image = @imagecreatefromstring($source);
        if ($image === false) {
            throw ValidationException::withMessages(['image' => __('A imagem está corrompida ou usa um formato incompatível.')]);
        }

        imagesavealpha($image, true);
        ob_start();
        try {
            $encoded = @imagepng($image, null, 4) ? ob_get_contents() : false;
        } finally {
            ob_end_clean();
        }
        if (! is_string($encoded) || $encoded === '' || strlen($encoded) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['image' => __('O PNG processado deve ter até 5 MiB.')]);
        }

        return ['body' => $encoded, 'width' => $size[0], 'height' => $size[1], 'sha256' => hash('sha256', $encoded)];
    }

    /** @param array{body:string,width:int,height:int,sha256:string} $image */
    public static function insert(string $id, User $actor, array $image, string $license, string $evidence, string $credit): void
    {
        DB::insert(<<<'SQL'
            insert into media_assets (public_id, owner_identity, body, width, height, sha256, license_code, rights_evidence, attribution, created_at)
            values (?, ?, decode(?, 'base64'), ?, ?, ?, ?, ?, ?, ?)
            SQL, [
            $id, $actor->editorial_identity, base64_encode($image['body']), $image['width'], $image['height'], $image['sha256'],
            $license, $evidence, $credit, now(),
        ]);
    }

    private function authorize(User $actor): void
    {
        $gate = Gate::forUser($actor);
        abort_unless($gate->check('create', QuestionRevision::class) || $gate->check('import', QuestionRevision::class), 403);
    }
}
