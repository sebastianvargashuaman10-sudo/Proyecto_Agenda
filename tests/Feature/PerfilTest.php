<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_usuario_puede_actualizar_su_perfil(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->patchJson('/api/perfil', [
                'name' => 'María Prueba',
                'timezone' => 'America/Bogota',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nombre', 'María Prueba')
            ->assertJsonPath('nombre', 'María Prueba');

        $this->assertDatabaseHas('users', [
            'id' => $usuario->id,
            'name' => 'María Prueba',
            'timezone' => 'America/Bogota',
        ]);
    }

    public function test_no_se_acepta_una_zona_horaria_no_configurada(): void
    {
        $this->actingAs(User::factory()->create())
            ->patchJson('/api/perfil', [
                'name' => 'María Prueba',
                'timezone' => 'Zona/Inexistente',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('timezone');
    }

    public function test_un_usuario_puede_cambiar_el_tema_y_los_avisos(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->patchJson('/api/perfil/tema', ['theme' => 'dark'])
            ->assertOk();

        $this->patchJson('/api/perfil/avisos', ['activo' => true])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $usuario->id,
            'theme' => 'dark',
            'avisos_navegador' => true,
        ]);
    }
}
