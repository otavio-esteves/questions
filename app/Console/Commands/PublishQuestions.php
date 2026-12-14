<?php

namespace App\Console\Commands;

use App\Actions\Editorial\PublishQuestionRevision;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PublishQuestions extends Command
{
    protected $signature = 'questions:publish {revisions* : IDs das revisões} {--actor= : ID do responsável} {--local : Autorizar uso local com direitos pendentes}';

    protected $description = 'Coloca revisões diretamente no catálogo e no treino';

    public function handle(PublishQuestionRevision $action): int
    {
        $userId = filter_var($this->option('actor'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $user = $userId === false ? null : User::query()->find($userId);
        $ids = array_unique($this->argument('revisions'));
        if ($user === null || count($ids) > 50 || array_any($ids, fn (string $id): bool => ! ctype_digit($id))) {
            $this->error('Informe o responsável e até 50 IDs de revisão válidos.');

            return self::FAILURE;
        }
        $local = $this->option('local') === true;

        try {
            $revisions = QuestionRevision::query()->whereKey($ids)->orderBy('question_id')->orderBy('revision_no')->get();
            if ($revisions->count() !== count($ids)) {
                $this->error('Uma ou mais revisões não existem.');

                return self::FAILURE;
            }
            DB::transaction(function () use ($action, $user, $revisions, $local): void {
                foreach ($revisions as $revision) {
                    $action->direct($user, $revision, $revision->content_hash, $local);
                }
            }, 3);
        } catch (AuthorizationException|ValidationException|HttpException $error) {
            $this->error($error->getMessage() ?: 'As revisões não puderam ser publicadas.');

            return self::FAILURE;
        }

        $this->info($revisions->count().' revisões disponíveis no treino.');

        return self::SUCCESS;
    }
}
