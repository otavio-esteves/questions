<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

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
