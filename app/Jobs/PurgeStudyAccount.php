<?php

namespace App\Jobs;

use App\Actions\Privacy\AccountPrivacy;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class PurgeStudyAccount implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $key) {}

    public function handle(AccountPrivacy $privacy): void
    {
        $privacy->erase($this->key);
    }
}
