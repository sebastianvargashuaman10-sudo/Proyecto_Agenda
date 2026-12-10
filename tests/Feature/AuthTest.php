<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_identidad_visual_muestra_el_nombre_memento(): void
    {
        $this->get('/login')->assertOk()->assertSee('Memento')->assertDontSee('Ritmo');
    }

    public function test_las_pantallas_de_acceso_cargan(): void
    {
        foreach (['/login', '/registro', '/olvide-contrasena'] as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_registro_crea_la_cuenta_y_abre_la_agenda(): void
    {
        $this->post('/registro', [
            'name' => 'Ana Prueba', 'email' => 'ana@ejemplo.com',
            'password' => 'Clave12345', 'password_confirmation' => 'Clave12345',
        ])->assertRedirect(route('hoy'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ana@ejemplo.com', 'timezone' => 'America/Lima', 'theme' => 'light']);
    }

    public function test_la_contrasena_debe_tener_letras_y_numeros(): void
    {
        $this->post('/registro', [
            'name' => 'Ana', 'email' => 'ana@ejemplo.com',
            'password' => 'sololetras', 'password_confirmation' => 'sololetras',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        User::factory()->create(['email' => 'luis@ejemplo.com', 'password' => 'Clave12345']);

        $this->post('/login', ['email' => 'luis@ejemplo.com', 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'luis@ejemplo.com', 'password' => 'Clave12345'])
            ->assertRedirect(route('hoy'));
        $this->assertAuthenticated();
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
