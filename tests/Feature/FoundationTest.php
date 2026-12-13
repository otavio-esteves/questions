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

it('persiste uma conta no PostgreSQL de teste', function () {
    expect(DB::selectOne('select current_database() as name')->name)->toBe('questions_test');

    $user = User::factory()->create();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
});
