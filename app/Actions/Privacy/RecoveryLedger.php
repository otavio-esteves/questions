<?php

namespace App\Actions\Privacy;

use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class RecoveryLedger
{
    private const RECORDS = [
        'erasure' => ['erasure-ledger', 'privacy_key', 'requested_at'],
        'question' => ['withdrawal-ledger', 'question_id', 'withdrawn_at'],
        'media' => ['media-withdrawal-ledger', 'asset_id', 'withdrawn_at'],
        'report' => ['report-redaction-ledger', 'report_id', 'redacted_at'],
    ];

    /** @param key-of<self::RECORDS> $kind */
    public function record(string $kind, string $id, CarbonImmutable $when): void
    {
        DB::table('recovery_ledger')->insertOrIgnore([
            'kind' => $kind, 'subject_id' => $id, 'decided_at' => $when->utc()->format('Y-m-d H:i:s.uP'),
        ]);

        DB::afterCommit(function () use ($kind, $id): void {
            try {
                $this->mirror($kind, $id);
            } catch (Throwable) {
                Log::error('Falha ao guardar registro confirmado de recuperação.', ['kind' => $kind]);
            }
        });
    }

    public function sync(bool $drain = false): int
    {
        $pending = DB::table('recovery_ledger')->whereNull('mirrored_at');
        $due = 'coalesce(retry_at, decided_at)';
        $cutoff = now()->format('Y-m-d H:i:s.uP');
        $failures = 0;
        $last = null;
        do {
            $batch = (clone $pending)->limit(100);
            if ($drain) {
                // A chave permanece estável mesmo quando a falha muda a data da próxima tentativa.
                $batch->where('decided_at', '<=', $cutoff)->orderBy('decided_at');
                if ($last !== null) {
                    $batch->whereRaw('(decided_at, kind, subject_id) > (?, ?, ?)', [
                        $last->decided_at, $last->kind, $last->subject_id,
                    ]);
                }
            } else {
                $batch->whereRaw("$due <= ?", [$cutoff])->orderByRaw($due);
            }
            $rows = $batch->orderBy('kind')->orderBy('subject_id')->get(['kind', 'subject_id', 'decided_at']);
            foreach ($rows as $row) {
                $last = $row;
                try {
                    $this->mirror($row->kind, $row->subject_id);
                } catch (Throwable $error) {
                    $failures++;
                    (clone $pending)->where('kind', $row->kind)->where('subject_id', $row->subject_id)
                        ->update(['retry_at' => now()->addMinutes(5)->format('Y-m-d H:i:s.uP')]);
                    Log::error('Falha ao sincronizar registro de recuperação.', ['kind' => $row->kind, 'exception_type' => $error::class]);
                }
            }
        } while ($drain && $rows->count() === 100);

        return $drain ? $pending->count() : $failures;
    }

    private function mirror(string $kind, string $id): void
    {
        $key = ['kind' => $kind, 'subject_id' => $id];
        $row = DB::table('recovery_ledger')->where($key)->whereNull('mirrored_at')->first(['decided_at']);
        if ($row === null) {
            return;
        }

        [$directory, $idField, $timeField] = self::RECORDS[$kind];
        $disk = Storage::disk('privacy');
        $temporary = 'pending-ledger/'.Str::uuid().'.json';
        try {
            if (! $disk->put($temporary, json_encode([
                'version' => 2, $idField => $id,
                $timeField => CarbonImmutable::parse($row->decided_at)->utc()->format('Y-m-d\TH:i:s.uP'),
            ], JSON_THROW_ON_ERROR)) || ! $disk->move($temporary, "$directory/$id.json")) {
                throw new RuntimeException('Falha ao mover registro de recuperação.');
            }
        } finally {
            $disk->delete($temporary);
        }

        DB::table('recovery_ledger')->where($key)->update(['mirrored_at' => now(), 'retry_at' => null]);
    }

    /** @param key-of<self::RECORDS> $kind
     * @return Generator<string, string>
     */
    public function records(string $kind): Generator
    {
        [$directory, $idField, $timeField] = self::RECORDS[$kind];
        $disk = Storage::disk('privacy');
        foreach ($disk->files($directory) as $file) {
            $id = basename($file, '.json');
            $raw = $disk->get($file);
            if (! Str::isUuid($id) || ! is_string($raw) || strlen($raw) > 1024) {
                throw new RuntimeException('Registro de recuperação inválido.');
            }

            $data = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($data) || ($data['version'] ?? null) !== 2 || ($data[$idField] ?? null) !== $id || ! is_string($data[$timeField] ?? null)) {
                throw new RuntimeException('Registro de recuperação inválido ou anterior à confirmação transacional. Confira a origem antes de restaurar.');
            }

            yield $id => CarbonImmutable::parse($data[$timeField])->utc()->format('Y-m-d H:i:s.uP');
        }
    }
}
