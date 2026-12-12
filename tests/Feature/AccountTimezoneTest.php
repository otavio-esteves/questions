<?php

use App\Livewire\AccountTimezone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('atualiza o fuso horário da própria conta com Livewire', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Livewire::actingAs($user)->test(AccountTimezone::class)
        ->assertSet('timezone', 'America/Sao_Paulo')
        ->set('timezone', 'America/Manaus')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Fuso horário salvo.');

    expect($user->refresh()->timezone)->toBe('America/Manaus')
        ->and($other->refresh()->timezone)->toBe('America/Sao_Paulo');
});

it('rejeita um fuso horário inválido', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(AccountTimezone::class)
        ->set('timezone', 'GMT-99')
        ->call('save')
        ->assertHasErrors(['timezone' => 'timezone']);

    expect($user->refresh()->timezone)->toBe('America/Sao_Paulo');
});

it('revalida o acesso quando uma conta deixa de estar verificada', function () {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(AccountTimezone::class)->set('timezone', 'America/Manaus');
    $user->forceFill(['email_verified_at' => null])->save();

    $component->call('save')->assertForbidden();
    expect($user->refresh()->timezone)->toBe('America/Sao_Paulo');
});
