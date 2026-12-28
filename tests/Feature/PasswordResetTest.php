<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;

uses(RefreshDatabase::class);

it('revoga duas sessões e o acesso lembrado após redefinir a senha', function (): void {
    config(['session.driver' => 'database']);
    $user = User::factory()->create(['password' => 'senha-de-teste-anterior']);
    $remember = $user->remember_token;
    $newRequest = function (): void {
        auth()->forgetGuards();
        Session::forgetDrivers();
        $this->app->forgetInstance('session.store');
    };
    $sessions = [];
    for ($i = 0; $i < 2; $i++) {
        $newRequest();
        $login = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'senha-de-teste-anterior']);
        $login->assertRedirect(route('account'));
        $sessions[] = $login->getCookie(config('session.cookie'))->getValue();
    }
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(2);
    $newRequest();
    $this->post(route('password.update'), [
        'email' => $user->email, 'token' => Password::broker()->createToken($user),
        'password' => 'senha-de-teste-nova', 'password_confirmation' => 'senha-de-teste-nova',
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    expect($user->refresh()->remember_token)->not->toBe($remember);
    foreach ($sessions as $id) {
        $newRequest();
        $this->withCookie(config('session.cookie'), $id)->get(route('study.history'))->assertRedirect(route('login'));
    }
    $newRequest();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'senha-de-teste-nova'])->assertRedirect(route('study.history'));
    $this->get(route('study.history'))->assertOk();
});

it('exige autorização explícita e titularidade confirmada para recuperar a senha na prévia', function (): void {
    Notification::fake();
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'mail.default' => 'smtp']);
    $pending = User::factory()->unverified()->create();
    $verified = User::factory()->create();
    $this->get(route('password.request'))->assertNotFound();
    $this->post(route('password.email'), ['email' => $verified->email])->assertNotFound();
    config(['questions.preview_password_reset' => true]);
    foreach ([$pending->email, 'ausente@example.test'] as $email) {
        $this->post(route('password.email'), ['email' => $email])->assertSessionHas('status', __('passwords.sent'));
    }
    Notification::assertNothingSent();
    $this->post(route('password.update'), [
        'email' => $pending->email, 'token' => Password::broker()->createToken($pending),
        'password' => 'senha-de-teste-nova', 'password_confirmation' => 'senha-de-teste-nova',
    ])->assertSessionHasErrors('email');
    $this->post(route('password.email'), ['email' => $verified->email])->assertSessionHas('status', __('passwords.sent'));
    Notification::assertSentTo($verified, ResetPassword::class);
    $oldEmail = $verified->email;
    $verified->update(['email' => 'novo@example.test']);
    expect($verified->hasVerifiedEmail())->toBeFalse();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $oldEmail]);
    config(['mail.default' => 'array']);
    $this->get(route('password.request'))->assertNotFound();
});

it('redefine a senha e invalida o token após o uso', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'recuperacao@example.test']);

    $this->from(route('password.request'))->post(route('password.email'), ['email' => 'RECUPERACAO@EXAMPLE.TEST'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'));

    $notification = Notification::sent($user, ResetPassword::class)->sole();

    $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
        ->assertOk()->assertSeeText('Redefinir senha');

    $data = [
        'token' => $notification->token,
        'email' => $user->email,
        'password' => 'uma-nova-senha-longa',
        'password_confirmation' => 'uma-nova-senha-longa',
    ];

    $this->post(route('password.update'), $data)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login', absolute: false));

    expect(Hash::check($data['password'], $user->refresh()->password))->toBeTrue();
    $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
});

it('responde da mesma forma para um e-mail desconhecido', function () {
    Notification::fake();

    $this->from(route('password.request'))->post(route('password.email'), ['email' => 'ausente@example.test'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertNothingSent();
});
