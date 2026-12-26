<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('serve a página pública em português', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('lang="pt-BR"', false)
        ->assertSeeText('Estude no seu ritmo.')
        ->assertSeeText('Começar a estudar');
});

it('limita a prévia pública ao estudo como visitante', function () {
    config(['questions.public_preview' => true, 'session.lifetime' => 120]);
    $this->get(route('home'))->assertOk()->assertSeeText('questões fictícias')->assertDontSeeText('Criar conta')
        ->assertSee(route('catalog.index').'#catalog-results');
    $this->get(route('catalog.index'))->assertOk()->assertSeeText('Acervo fictício');
    $this->get(route('paper.index'))->assertOk()->assertDontSeeText('Marcar gabarito');
    $this->get('/provas/enem-2025-dia-1')->assertNotFound();
    foreach (['login', 'register', 'editorial.index', 'exam.index', 'account'] as $name) {
        $this->get(route($name))->assertNotFound();
    }
    $this->post(route('register.store'))->assertNotFound();
    expect(config('session.lifetime'))->toBe(120);
});

it('persiste uma conta no PostgreSQL de teste', function () {
    expect(DB::selectOne('select current_database() as name')->name)->toBe('questions_test');

    $user = User::factory()->create();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
});
