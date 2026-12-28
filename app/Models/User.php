<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property string $timezone
 * @property UserRole $role
 * @property string|null $editorial_identity
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'editorial_identity', 'privacy_key', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    public const MFA_SESSION_KEY = 'auth.two_factor_proof';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $attributes = [
        'role' => UserRole::Student->value,
        'locale' => 'pt_BR',
        'timezone' => 'America/Sao_Paulo',
        'account_status' => 'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'two_factor_confirmed_at' => 'immutable_datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    public function canSignIn(): bool
    {
        return $this->isActive() && (! config('questions.public_preview') || $this->role === UserRole::Student);
    }

    public function canStudy(): bool
    {
        return $this->canSignIn() && (config('questions.preview_papers') || $this->hasVerifiedEmail());
    }

    public function canResetPassword(): bool
    {
        return $this->canSignIn() && $this->hasVerifiedEmail();
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
                DB::table('password_reset_tokens')->whereIn('email', [$user->getRawOriginal('email'), $user->email])->delete();
            }
        });
    }

    public function studyPeriodEnd(string $through): CarbonImmutable
    {
        return CarbonImmutable::parse($through, $this->timezone)->addDay()->startOfDay()->utc();
    }

    public function sendPasswordResetNotification($token): void
    {
        DB::afterCommit(fn () => parent::sendPasswordResetNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        if (! config('questions.preview_papers')) {
            DB::afterCommit(fn () => parent::sendEmailVerificationNotification());
        }
    }

    public function twoFactorProof(): ?string
    {
        return $this->two_factor_confirmed_at !== null && is_string($this->two_factor_secret)
            ? hash('sha256', $this->id.':'.$this->two_factor_secret)
            : null;
    }
}
