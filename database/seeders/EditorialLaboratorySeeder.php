<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;

class EditorialLaboratorySeeder extends Seeder
{
    public const PASSWORD = 'senha-ficticia-do-laboratorio';

    public function run(): void
    {
        if (! app()->environment('testing')) {
            throw new LogicException('Os atores fictícios exigem o banco isolado de testes.');
        }

        DB::transaction(function (): void {
            foreach ([UserRole::Author, UserRole::Reviewer, UserRole::Admin] as $role) {
                DB::table('users')->insertOrIgnore([
                    'name' => ucfirst($role->value).' de teste',
                    'email' => $role->value.'@editorial.example.test',
                    'email_verified_at' => now(),
                    'password' => Hash::make(self::PASSWORD),
                    'role' => $role->value,
                    'editorial_identity' => (string) Str::uuid(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $parent = null;
            $parentKind = null;

            foreach ([
                'area' => ['matematica', 'Matemática'],
                'discipline' => ['aritmetica', 'Aritmética'],
                'topic' => ['divisibilidade', 'Divisibilidade'],
            ] as $kind => [$slug, $label]) {
                DB::table('subjects')->insertOrIgnore([
                    'slug' => $slug, 'label' => $label, 'kind' => $kind,
                    'parent_id' => $parent, 'parent_kind' => $parentKind,
                ]);
                $parent = DB::table('subjects')->where('parent_id', $parent)->where('slug', $slug)->value('id');
                $parentKind = $kind;
            }

            DB::table('learning_objectives')->insertOrIgnore([
                'key' => 'multiplos-de-quatro',
                'label' => 'Reconhecer um múltiplo de quatro.',
                'topic_id' => $parent,
            ]);

            /** @var array{subjects: list<array{kind: string, key: string, label: string, parent_key?: string}>, objectives: list<array{key: string, label: string, topic_key: string}>} $fixtures */
            $fixtures = json_decode((string) file_get_contents(base_path('content/examples/taxonomy.json')), true, flags: JSON_THROW_ON_ERROR);
            $ids = [];
            foreach ($fixtures['subjects'] as $subject) {
                $parentKind = match ($subject['kind']) {
                    'discipline' => 'area',
                    'topic' => 'discipline',
                    default => null,
                };
                $parent = $parentKind === null ? null : $ids[$parentKind][$subject['parent_key'] ?? ''];
                DB::table('subjects')->insertOrIgnore([
                    'slug' => $subject['key'], 'label' => $subject['label'], 'kind' => $subject['kind'],
                    'parent_id' => $parent, 'parent_kind' => $parentKind,
                ]);
                $ids[$subject['kind']][$subject['key']] = DB::table('subjects')
                    ->where('parent_id', $parent)->where('slug', $subject['key'])->value('id');
            }
            foreach ($fixtures['objectives'] as $objective) {
                DB::table('learning_objectives')->insertOrIgnore([
                    'key' => $objective['key'], 'label' => $objective['label'], 'topic_id' => $ids['topic'][$objective['topic_key']],
                ]);
            }
        });
    }
}
