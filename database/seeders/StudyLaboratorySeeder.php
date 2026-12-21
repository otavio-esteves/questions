<?php

namespace Database\Seeders;

use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\SaveQuestionDraft;
use App\Editorial\EditorialRevision;
use App\Enums\UserRole;
use App\Models\LearningObjective;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

final class StudyLaboratorySeeder extends Seeder
{
    public function run(SaveQuestionDraft $drafts, ManageQuestionReview $reviews, PublishQuestionRevision $publication): void
    {
        if (! app()->environment('testing')) {
            throw new LogicException('O acervo fictício exige o banco isolado de testes.');
        }

        $this->call(EditorialLaboratorySeeder::class);
        $email = 'estudante@estudo.example.test';
        if (! User::query()->where('email', $email)->exists()) {
            DB::table('users')->insertOrIgnore([
                'name' => 'Estudante do laboratório', 'email' => $email,
                'password' => Hash::make(EditorialLaboratorySeeder::PASSWORD), 'email_verified_at' => now(),
                'role' => UserRole::Student->value, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $author = User::query()->where('email', 'author@editorial.example.test')->where('role', UserRole::Author)->sole();
        $reviewer = User::query()->where('email', 'reviewer@editorial.example.test')->where('role', UserRole::Reviewer)->sole();
        $admin = User::query()->where('email', 'admin@editorial.example.test')->where('role', UserRole::Admin)->sole();
        $objectives = LearningObjective::query()->whereIn('key', ['multiplos-de-quatro', 'busca-binaria-complexidade'])->pluck('id', 'key');
        $publish = function (array $example, bool $enem = false) use ($author, $reviewer, $admin, $drafts, $reviews, $publication): void {
            DB::transaction(function () use ($example, $enem, $author, $reviewer, $admin, $drafts, $reviews, $publication): void {
                if (QuestionRevision::query()->where('author_id', $author->id)->where('stem_md', $example['stem'])->exists()) {
                    return;
                }

                $draft = $drafts->handle($author, $example + [
                    'difficulty' => 'easy', 'reference_title' => 'Derivação autocontida do laboratório',
                    'reference_locator' => 'Veja o raciocínio apresentado na explicação.',
                    'license_code' => 'CC0-1.0', 'rights_evidence' => 'Fixture original com direitos e parecer simulados em banco descartável.',
                    'attribution' => 'Questions — acervo fictício de teste',
                ]);
                if ($enem) {
                    $draft->forceFill(['origin' => 'official_exam', 'import_metadata' => (object) [
                        'objective' => 'Exercitar divisibilidade.',
                        'source' => (object) ['exam' => 'ENEM 2099', 'kind' => 'official_exam'],
                        'references' => [(object) ['title' => $draft->reference_title, 'locator' => $draft->reference_locator]],
                        'provenance' => (object) ['created_on' => '2026-12-14', 'notes' => 'Edição fictícia do laboratório.'],
                    ]])->save();
                    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
                }
                $reviews->submit($author, $draft, $draft->draft_version);
                $draft->refresh();
                $reviews->decide($reviewer, $draft, [
                    'verdict' => 'approved', 'reviewed_hash' => $draft->content_hash,
                    'checklist' => array_fill_keys(array_keys(ManageQuestionReview::CHECKLIST), true),
                ]);
                $publication->handle($admin, $draft, $draft->content_hash);
            }, 3);
        };

        foreach ($this->pathExamples() as [$taxonomy, $objective, $stem, $explanation, $answers]) {
            $options = [];
            foreach ($answers as [$text, $note]) {
                $options[] = ['text' => $text, 'explanation' => $note];
            }
            $publish([
                'objective_id' => $this->objective($taxonomy, $objective), 'stem' => $stem, 'explanation' => $explanation,
                'options' => $options, 'correct' => 0,
            ]);
        }

        for ($number = 2; $number < 62; $number++) {
            if ($number % 2 === 0) {
                $multiple = 4 * $number;
                $stem = "Qual destes números, a partir de {$multiple}, é divisível por quatro?";
                $explanation = "\${$multiple} = 4 \\times {$number}\$ é divisível por quatro. Somar um ou dois deixa resto um ou dois, respectivamente.";
                $answers = [(string) $multiple, (string) ($multiple + 1), (string) ($multiple + 2)];
                $alternatives = ["{$multiple} é quatro vezes {$number}.", 'A divisão deixa resto um.', 'A divisão deixa resto dois.'];
                $objective = 'multiplos-de-quatro';
            } else {
                $length = 2 * $number;
                $stem = "Uma busca binária examina o elemento central de um vetor ordenado de {$length} itens. Se a chave procurada é menor que o elemento examinado, qual parte ainda pode contê-la?";
                $explanation = 'A ordenação garante que o elemento examinado e todos os que vêm depois dele são maiores que a chave. Só os elementos anteriores ainda podem conter a chave.';
                $answers = ['Os elementos anteriores ao examinado.', 'Os elementos posteriores ao examinado.', 'O próprio elemento examinado.'];
                $alternatives = ['O ordenamento mantém as chaves menores nessa parte.', 'Esses elementos são maiores ou iguais ao examinado.', 'A comparação informa que o elemento examinado é maior.'];
                $objective = 'busca-binaria-complexidade';
            }

            $offset = $number % count($answers);
            $options = [];
            foreach ($answers as $index => $answer) {
                $options[($index + $offset) % count($answers)] = ['text' => $answer, 'explanation' => $alternatives[$index]];
            }
            ksort($options);
            $publish([
                'objective_id' => $objectives[$objective], 'stem' => $stem, 'explanation' => $explanation,
                'options' => $options, 'correct' => $offset,
            ], enem: $number % 2 === 0);
        }
    }

    /** @param array{array{string,string}, array{string,string}, array{string,string}} $taxonomy */
    private function objective(array $taxonomy, string $label): int
    {
        $parent = null;
        $parentKind = null;
        foreach (array_combine(['area', 'discipline', 'topic'], $taxonomy) as $kind => [$slug, $name]) {
            DB::table('subjects')->insertOrIgnore([
                'slug' => $slug, 'label' => $name, 'kind' => $kind, 'parent_id' => $parent, 'parent_kind' => $parentKind,
            ]);
            $parent = DB::table('subjects')->where('parent_id', $parent)->where('slug', $slug)->value('id');
            $parentKind = $kind;
        }

        $key = 'laboratorio-'.$taxonomy[2][0];
        DB::table('learning_objectives')->insertOrIgnore(['key' => $key, 'label' => $label, 'topic_id' => $parent]);

        return LearningObjective::query()->where('key', $key)->sole()->id;
    }

    /** @return list<array{array{array{string,string}, array{string,string}, array{string,string}}, string, string, string, list<array{string,string}>}> */
    private function pathExamples(): array
    {
        return [
            [
                [['ciencias-da-natureza', 'Ciências da natureza'], ['quimica', 'Química'], ['mudancas-de-estado', 'Mudanças de estado']],
                'Identificar a fusão em uma situação cotidiana.',
                'Qual mudança de estado ocorre quando um cubo de gelo derrete?',
                'Na fusão, a água passa do estado sólido para o líquido.',
                [['Fusão', 'O sólido se torna líquido.'], ['Condensação', 'O gás se torna líquido.']],
            ],
            [
                [['raciocinio-logico', 'Raciocínio lógico'], ['logica', 'Lógica'], ['raciocinio-logico', 'Dedução']],
                'Identificar a conclusão garantida por duas premissas.',
                'Toda ficha azul é numerada. A ficha de Ana é azul. O que se pode concluir?',
                'A regra vale para toda ficha azul, incluindo a de Ana.',
                [['A ficha de Ana é numerada.', 'A ficha atende à condição da regra.'], ['Toda ficha numerada é azul.', 'A regra inversa não foi dada.']],
            ],
            [
                [['lingua-portuguesa', 'Língua portuguesa'], ['gramatica', 'Gramática'], ['concordancia', 'Concordância']],
                'Reconhecer a concordância entre o sujeito e o verbo.',
                'Qual frase usa o verbo no plural para concordar com o sujeito?',
                'Na frase “As janelas abriram”, o sujeito e o verbo estão no plural.',
                [['As janelas abriram.', 'O verbo concorda com “as janelas”.'], ['As janelas abriu.', 'O verbo está no singular.']],
            ],
            [
                [['resolucao-de-problemas', 'Resolução de problemas'], ['matematica-pratica', 'Matemática prática'], ['resolucao-de-problemas', 'Repartição']],
                'Calcular uma quantidade por grupos de mesmo tamanho.',
                'Uma turma precisa guardar 24 livros em quatro caixas com a mesma quantidade. Quantos livros vão em cada caixa?',
                'Divida os 24 livros pelo número de caixas. São seis por caixa.',
                [['Seis', 'Quatro caixas de seis totalizam 24 livros.'], ['Oito', 'Quatro caixas de oito totalizariam 32 livros.']],
            ],
            [
                [['computacao', 'Computação'], ['entrevistas-tecnicas', 'Entrevistas técnicas'], ['entrevista-comportamental', 'Entrevista comportamental']],
                'Escolher uma resposta que demonstre contribuição em equipe.',
                'Como você pode demonstrar sua contribuição para resolver um conflito em equipe?',
                'Um caso concreto mostra o que aconteceu, a sua ação e o resultado.',
                [['Contar um caso e descrever sua ação e o resultado.', 'A resposta apresenta evidências da sua contribuição.'], ['Listar qualidades gerais da equipe.', 'A lista não evidencia seu papel no conflito.']],
            ],
            [
                [['design', 'Design'], ['design-de-produto', 'Design de produto'], ['pesquisa-com-usuarios', 'Pesquisa com usuários']],
                'Reconhecer uma pergunta aberta sobre comportamento recente.',
                'Qual pergunta ajuda a entender como alguém agenda consultas hoje?',
                'O relato de uma situação recente ajuda a conhecer o processo que a pessoa usa de fato.',
                [['Como foi a última vez que você agendou uma consulta?', 'A pergunta convida a descrever uma experiência.'], ['Você usaria nosso novo agendador?', 'A pergunta trata de uma hipótese futura.']],
            ],
            [
                [['design', 'Design'], ['design-de-produto', 'Design de produto'], ['acessibilidade', 'Acessibilidade']],
                'Identificar uma forma acessível de comunicar erro.',
                'Qual interface ajuda alguém a corrigir um e-mail digitado sem o domínio?',
                'Uma mensagem junto ao campo identifica o motivo do erro e orienta a correção.',
                [['Mostrar no campo que falta a parte depois do @.', 'A mensagem explica o que corrigir.'], ['Mudar a cor da borda do campo.', 'A cor sozinha não informa o motivo do erro.']],
            ],
        ];
    }
}
