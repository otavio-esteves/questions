<?php

namespace App\Livewire;

use App\Actions\Account\UpdateTimezone;
use App\Models\User;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AccountTimezone extends Component
{
    public string $timezone;

    #[Locked]
    public bool $saved = false;

    public function mount(): void
    {
        $this->timezone = $this->studyUser()->timezone;
    }

    public function save(UpdateTimezone $update): void
    {
        $user = $this->studyUser();
        $this->saved = false;

        $update->handle($user, $this->timezone);
        $this->saved = true;
    }

    public function render(): View
    {
        return view('livewire.account-timezone', ['timezones' => DateTimeZone::listIdentifiers()]);
    }

    private function studyUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->canStudy(), 403);

        return $user;
    }
}
