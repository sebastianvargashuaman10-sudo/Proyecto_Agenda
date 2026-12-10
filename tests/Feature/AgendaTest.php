<?php

namespace Tests\Feature;

use App\Models\AgendaItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pruebas de la agenda. Necesitan MySQL/MariaDB porque la lectura usa
 * procedimientos almacenados. Configura una base de pruebas (ver INSTALACION.md).
 */
class AgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            $this->markTestSkipped('Estas pruebas requieren MySQL/MariaDB (procedimientos almacenados).');
        }
    }

    private function tarea(array $extra = []): array
    {
        return array_merge([
            'tipo' => 'tarea', 'titulo' => 'Comprar pan', 'descripcion' => null,
            'categoria' => 'personal', 'prioridad' => 'normal',
            'inicia_en' => null, 'termina_en' => null, 'vence_en' => '2026-12-10T18:00', 'recordatorio_en' => null,
        ], $extra);
    }

    public function test_un_visitante_no_accede_a_la_agenda(): void
    {
        $this->getJson('/api/hoy')->assertUnauthorized();
        $this->get('/hoy')->assertRedirect('/login');
    }

    public function test_se_puede_crear_una_tarea(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->postJson('/api/agenda', $this->tarea())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.item.titulo', 'Comprar pan')
            ->assertJsonPath('item.titulo', 'Comprar pan')
            ->assertJsonPath('item.vence_en', '2026-12-10T18:00')
            ->assertJsonPath('contadores.pendientes', 1);

        $this->assertDatabaseHas('agenda_items', ['user_id' => $usuario->id, 'titulo' => 'Comprar pan']);
    }

    public function test_un_evento_exige_fecha_de_inicio(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/agenda', $this->tarea(['tipo' => 'evento', 'vence_en' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('inicia_en');
    }

    public function test_el_fin_no_puede_ser_anterior_al_inicio(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/agenda', $this->tarea([
                'tipo' => 'evento', 'vence_en' => null,
                'inicia_en' => '2026-12-10T10:00', 'termina_en' => '2026-12-10T09:00',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('termina_en');
    }

    public function test_no_se_pueden_editar_ni_borrar_elementos_de_otra_persona(): void
    {
        $dueno = User::factory()->create();
        $intruso = User::factory()->create();
        $item = $dueno->agendaItems()->create($this->tarea(['vence_en' => '2026-12-10 18:00:00']));

        $this->actingAs($intruso)->putJson("/api/agenda/{$item->id}", $this->tarea(['titulo' => 'Hackeado']))->assertNotFound();
        $this->actingAs($intruso)->deleteJson("/api/agenda/{$item->id}")->assertNotFound();
        $this->actingAs($intruso)->patchJson("/api/agenda/{$item->id}/completar", ['completado' => true])->assertNotFound();

        $this->assertDatabaseHas('agenda_items', ['id' => $item->id, 'titulo' => 'Comprar pan']);
    }

    public function test_completar_una_tarea_usa_el_procedimiento_y_actualiza_contadores(): void
    {
        $usuario = User::factory()->create();
        $item = $usuario->agendaItems()->create($this->tarea(['vence_en' => '2026-12-10 18:00:00']));

        $this->actingAs($usuario)->patchJson("/api/agenda/{$item->id}/completar", ['completado' => true])
            ->assertOk()
            ->assertJsonPath('item.completado', true)
            ->assertJsonPath('contadores.pendientes', 0);

        $this->actingAs($usuario)->patchJson("/api/agenda/{$item->id}/completar", ['completado' => false])
            ->assertJsonPath('item.completado', false)
            ->assertJsonPath('contadores.pendientes', 1);
    }

    public function test_el_rango_del_calendario_solo_devuelve_lo_propio_y_lo_que_cae_dentro(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();

        $usuario->agendaItems()->create($this->tarea(['titulo' => 'Dentro', 'vence_en' => '2026-12-10 09:00:00']));
        $usuario->agendaItems()->create($this->tarea(['titulo' => 'Fuera', 'vence_en' => '2027-02-01 09:00:00']));
        $otro->agendaItems()->create($this->tarea(['titulo' => 'Ajeno', 'vence_en' => '2026-12-10 09:00:00']));

        $respuesta = $this->actingAs($usuario)->getJson('/api/agenda?desde=2026-12-01&hasta=2026-12-31')->assertOk();

        $titulos = collect($respuesta->json('items'))->pluck('titulo')->all();
        $this->assertSame(['Dentro'], $titulos);
    }

    public function test_el_modelo_formatea_fechas_para_el_navegador(): void
    {
        $fila = AgendaItem::paraJson([
            'id' => 1, 'tipo' => 'evento', 'titulo' => 'X', 'categoria' => 'personal', 'prioridad' => 'normal',
            'inicia_en' => '2026-12-05 14:30:00', 'completado' => 0,
        ]);

        $this->assertSame('2026-12-05T14:30', $fila['inicia_en']);
        $this->assertSame('2026-12-05T14:30', $fila['fecha']);
        $this->assertNull($fila['vence_en']);
        $this->assertFalse($fila['completado']);
    }
}
