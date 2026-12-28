<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Session;

uses(RefreshDatabase::class);

it('usa o esquema encaminhado somente pelo proxy confiável e conserva o host da requisição', function (): void {
    config(['trustedproxy.proxies' => ['192.0.2.0/24']]);
    $headers = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'outro.example.test'];
    $url = 'http://questions.example.test/entrar';

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])->get($url, $headers)->assertOk()
        ->assertSee('action="https://questions.example.test/entrar"', false)->assertDontSee('outro.example.test');
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])->get($url, $headers)->assertOk()
        ->assertSee('action="http://questions.example.test/entrar"', false)->assertDontSee('outro.example.test');
});

it('renderiza o formulário de :page em português', function (string $page, string $heading) {
    $this->get(route($page))->assertOk()->assertSeeText($heading);
})->with([
    ['login', 'Entrar'],
    ['register', 'Criar conta'],
    ['password.request', 'Recuperar senha'],
]);

it('cadastra somente uma conta de estudante e envia a verificação', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Estudante de teste',
        'email' => 'ESTUDANTE@EXAMPLE.TEST',
        'password' => 'uma-senha-longa',
        'password_confirmation' => 'uma-senha-longa',
        'role' => 'admin',
        'email_verified_at' => now(),
        'timezone' => 'Asia/Tokyo',
    ])->assertSessionHasNoErrors()->assertRedirect(route('account', absolute: false));

    $user = User::query()->sole();

    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('estudante@example.test')
        ->and($user->role)->toBe(UserRole::Student)
        ->and($user->timezone)->toBe('America/Sao_Paulo')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get(route('account'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertSeeText('Confirme seu e-mail');
});

it('rejeita e-mail duplicado independentemente das maiúsculas', function () {
    User::factory()->create(['email' => 'existente@example.test']);

    $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Outro estudante',
        'email' => 'EXISTENTE@example.test',
        'password' => 'uma-senha-longa',
        'password_confirmation' => 'uma-senha-longa',
    ])->assertRedirect(route('register'))->assertSessionHasErrors('email');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
});

it('valida uma entrada de cadastro que não seja texto', function () {
    $this->postJson(route('register.store'), ['email' => ['estudante@example.test']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'name', 'password'])
        ->assertJsonPath('errors.email.0', 'O campo e-mail deve ser um texto.');
    $this->assertDatabaseEmpty('users');
});

it('rejeita papéis desconhecidos no PostgreSQL', function () {
    $user = User::factory()->create();

    expect(fn () => DB::transaction(fn () => DB::table('users')->where('id', $user->id)->update(['role' => 'superuser'])))
        ->toThrow(QueryException::class);

    expect($user->refresh()->role)->toBe(UserRole::Student);
});

it('entra e sai de uma conta local', function () {
    $user = User::factory()->create(['email' => 'estudante@example.test']);

    $this->post(route('login.store'), [
        'email' => 'ESTUDANTE@EXAMPLE.TEST',
        'password' => 'senha-de-teste',
    ])->assertSessionHasNoErrors()->assertRedirect(route('account', absolute: false));

    $this->assertAuthenticatedAs($user);
    $this->get(route('account'))->assertOk()->assertSeeText('Minha conta');

    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
    $this->get(route('account'))->assertRedirect(route('login'));
});

it('rejeita a senha incorreta e limita sucessivas tentativas', function () {
    $user = User::factory()->create(['email' => 'limite@example.test']);

    for ($index = 0; $index < 5; $index++) {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'uma-senha-incorreta',
        ])->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    }

    $this->post(route('login.store'), [
        'email' => strtoupper($user->email),
        'password' => 'senha-de-teste',
    ])->assertTooManyRequests();

    $this->assertGuest();
});

it('libera a conta de estudante na prévia sem confirmar o e-mail', function (): void {
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'mail.default' => 'array']);
    Notification::fake();
    $this->get(route('home'))->assertOk()->assertSee(route('login'))->assertSee(route('register'));
    $this->get(route('catalog.index'))->assertSeeText('Fazer login')->assertSeeText('Criar conta');
    $this->get(route('login'))->assertOk()->assertDontSee(route('password.request'));
    $this->get(route('register'))->assertOk()->assertSeeText('Use dados fictícios');
    $this->get(route('password.request'))->assertNotFound();

    $credentials = ['email' => 'visitante@example.test', 'password' => 'uma-senha-longa'];
    $this->post(route('register.store'), $credentials + [
        'name' => 'Estudante de teste', 'password_confirmation' => $credentials['password'], 'role' => 'admin',
    ])->assertRedirect(route('account'));
    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::Student)->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertNothingSent();
    $this->get(route('account'))->assertOk()->assertSeeText('Minha conta')->assertSee(route('privacy.index'));
    $this->get(route('verification.notice'))->assertRedirect(route('account'));
    $this->post(route('verification.send'))->assertNotFound();
    foreach (['account.settings', 'study.history', 'study.bookmarks', 'study.errors', 'study.performance', 'review.index'] as $page) {
        $this->get(route($page))->assertOk()->assertSeeText('Meu estudo');
    }
    $this->get(route('editorial.index'))->assertNotFound();
    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
    $this->post(route('login.store'), $credentials)->assertRedirect(route('account'));
    $this->assertAuthenticatedAs($user);
    $this->get(route('study.history'))->assertOk();
    $this->get(route('security.index'))->assertRedirect(route('password.confirm'));
    $this->get(route('privacy.index'))->assertRedirect(route('password.confirm'));
    $this->post(route('password.confirm.store'), ['password' => $credentials['password']])->assertRedirect(route('privacy.index'));
    $this->get(route('privacy.index'))->assertOk()->assertDontSeeText('Solicitar arquivo JSON');
    $this->post(route('privacy.erase'), ['confirmed' => 1])->assertRedirect(route('home'));
    $this->assertGuest();
    $this->assertDatabaseHas('privacy_erasures', ['privacy_key' => $user->privacy_key]);
});

it('limita o login da prévia a estudantes e preserva o prazo de inatividade da conta', function (): void {
    config(['questions.public_preview' => true, 'questions.preview_papers' => true,
        'session.driver' => 'database', 'session.lifetime' => 60]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'senha-de-teste'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $student = User::factory()->unverified()->create(['remember_token' => null]);
    $login = $this->post(route('login.store'), ['email' => $student->email, 'password' => 'senha-de-teste', 'remember' => 1]);
    $login->assertRedirect(route('account'));
    $cookie = $login->getCookie(config('session.cookie'));
    expect($cookie->getExpiresTime())->toBeLessThanOrEqual(now()->addMinutes(61)->timestamp);
    expect($student->refresh()->remember_token)->toBeNull();
    $this->withCookie($cookie->getName(), $cookie->getValue());
    $this->get(route('study.history'))->assertOk();
    DB::table('sessions')->where('id', $cookie->getValue())->update(['last_activity' => now()->subMinutes(61)->timestamp]);
    Session::forgetDrivers();
    $this->app->forgetInstance('session.store');
    auth()->forgetGuards();
    $this->get(route('account'))->assertRedirect(route('login'));
});
