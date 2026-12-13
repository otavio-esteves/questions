<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

it('confirma o autenticador Fortify e exige código de recuperação no próximo login', function (): void {
    $password = 'uma-senha-ficticia-longa';
    config(['questions.editorial_mfa_in_tests' => true]);
    $user = User::factory()->create([
        'password' => $password, 'role' => UserRole::Author, 'editorial_identity' => (string) Str::uuid(),
    ]);
    $this->actingAs($user)->get(route('security.index'))->assertRedirect(route('password.confirm'));
    $this->withSession(['auth.password_confirmed_at' => time()])->post(route('two-factor.enable'))->assertRedirect();
    $user->refresh();
    expect($user->two_factor_confirmed_at)->toBeNull()->and($user->two_factor_secret)->not->toBeNull();
    $secret = decrypt($user->two_factor_secret);
    $code = (new Google2FA)->getCurrentOtp($secret);
    $this->post(route('two-factor.confirm'), ['code' => $code])->assertRedirect();
    expect($user->fresh()->two_factor_confirmed_at)->not->toBeNull();
    $this->get(route('editorial.index'))->assertOk();
    $this->withSession([User::MFA_SESSION_KEY => null])->get(route('editorial.index'))->assertRedirect(route('security.index'));

    $recovery = $user->fresh()->recoveryCodes()[0];
    $this->post(route('logout'))->assertRedirect();
    $this->post(route('login'), ['email' => $user->email, 'password' => $password])->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
    $this->get(route('two-factor.login'))->assertOk()->assertSeeText('Verificação em duas etapas');
    $this->post(route('two-factor.login.store'), ['recovery_code' => $recovery])->assertRedirect(route('account'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->recoveryCodes())->not->toContain($recovery);
    $this->get(route('editorial.index'))->assertOk();
});

it('não permite entrar em conta com exclusão pendente', function (): void {
    $password = 'uma-senha-ficticia-longa';
    $user = User::factory()->create(['password' => $password, 'account_status' => 'deletion_pending']);
    $this->post(route('login'), ['email' => $user->email, 'password' => $password])->assertSessionHasErrors('email');
    $this->assertGuest();
});
