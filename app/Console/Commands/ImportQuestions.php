<?php

namespace App\Console\Commands;

use App\Actions\Editorial\ImportQuestionBatch;
use App\Editorial\Import\CanonicalQuestionJson;
use App\Editorial\Import\ImportRejected;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ImportQuestions extends Command
{
    protected $signature = 'questions:import {path : Arquivo JSON local} {--actor= : ID do administrador}
        {--dry-run : Validar sem gravações} {--publish : Publicar as revisões elegíveis}
        {--draft : Guardar como rascunho, inclusive no ambiente local}';

    protected $description = 'Valida e importa questões no formato 1.1';

    public function handle(ImportQuestionBatch $action): int
    {
        $actor = filter_var($this->option('actor'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $path = $this->argument('path');
        $dryRun = $this->option('dry-run') === true;
        $local = QuestionRevision::allowsLocalContent();
        $publish = $this->option('draft') !== true && ($local || $this->option('publish') === true);

        try {
            if ($this->option('draft') === true && $this->option('publish') === true) {
                throw new ImportRejected('opcoes_de_publicacao_incompativeis', 'publication');
            }
            if ($actor === false || ($user = User::query()->find($actor)) === null) {
                throw new ImportRejected('ator_explicito_invalido', 'actor');
            }

            $report = $action->handle($user, $path, $dryRun, $publish, $publish && $local);
            $this->line(json_encode([
                'dry_run' => $dryRun, 'algorithm' => CanonicalQuestionJson::ALGORITHM,
                'publication_authorized' => $publish && ! $local && ! $dryRun, 'questions' => $report,
            ], JSON_THROW_ON_ERROR));
        } catch (ImportRejected $error) {
            $this->failure($error->codeName, $error->field, $error->questionId);

            return self::FAILURE;
        } catch (AuthorizationException) {
            $this->failure('ator_sem_permissao', 'actor');

            return self::FAILURE;
        } catch (ValidationException|HttpException) {
            $this->failure('publicacao_recusada', 'publication');

            return self::FAILURE;
        } catch (QueryException $error) {
            // Exceptions from database writes may include the SQL bindings.
            $this->failure($error->getCode() === '23505' ? 'conflito_de_unicidade' : 'erro_no_banco', '$');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function failure(string $code, string $field, ?string $id = null): void
    {
        $this->line(json_encode([
            'publication_authorized' => false,
            'errors' => [['code' => $code, 'field' => $field, 'id' => $id]],
        ], JSON_THROW_ON_ERROR));
    }
}
