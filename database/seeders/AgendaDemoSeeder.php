<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Crea un usuario de demostración con datos de ejemplo alrededor de HOY.
 *   Correo:      demo@memento.test
 *   Contraseña:  Demo12345
 * Se puede ejecutar varias veces: reinicia los datos de ese usuario.
 */
class AgendaDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('app.demo_seed_enabled')) {
            return;
        }

        $usuario = User::updateOrCreate(
            ['email' => 'demo@memento.test'],
            ['name' => 'Usuario Demo', 'password' => 'Demo12345', 'timezone' => 'America/Lima', 'theme' => 'light']
        );

        $usuario->agendaItems()->delete();

        $hoy = Carbon::now('America/Lima')->startOfDay();
        $f = fn (Carbon $c) => $c->format('Y-m-d H:i:s');

        $elementos = [
            // Eventos
            ['evento', 'Reunión de equipo', 'trabajo', 'alta', $hoy->copy()->setTime(10, 0), $hoy->copy()->setTime(11, 0), null, $hoy->copy()->setTime(9, 45)],
            ['evento', 'Clase de inglés', 'estudio', 'normal', $hoy->copy()->setTime(18, 30), $hoy->copy()->setTime(19, 30), null, null],
            ['evento', 'Cita médica', 'salud', 'alta', $hoy->copy()->addDays(2)->setTime(8, 0), $hoy->copy()->addDays(2)->setTime(9, 0), null, $hoy->copy()->addDays(1)->setTime(20, 0)],
            ['evento', 'Almuerzo familiar', 'familia', 'baja', $hoy->copy()->addDays(5)->setTime(13, 0), $hoy->copy()->addDays(5)->setTime(15, 0), null, null],
            ['evento', 'Entrega del informe', 'trabajo', 'alta', $hoy->copy()->subDays(3)->setTime(16, 0), $hoy->copy()->subDays(3)->setTime(17, 0), null, null],
            // Tareas
            ['tarea', 'Preparar presentación', 'trabajo', 'alta', null, null, $hoy->copy()->setTime(17, 0), $hoy->copy()->setTime(15, 0)],
            ['tarea', 'Comprar víveres', 'personal', 'normal', null, null, $hoy->copy()->addDay()->setTime(19, 0), null],
            ['tarea', 'Estudiar el capítulo 4', 'estudio', 'normal', null, null, $hoy->copy()->addDays(3)->setTime(21, 0), null],
            ['tarea', 'Llamar a la abuela', 'familia', 'baja', null, null, null, null],
            ['tarea', 'Pagar el recibo de internet', 'personal', 'alta', null, null, $hoy->copy()->subDay()->setTime(12, 0), null],
        ];

        foreach ($elementos as [$tipo, $titulo, $categoria, $prioridad, $inicia, $termina, $vence, $recordatorio]) {
            $usuario->agendaItems()->create([
                'tipo'            => $tipo,
                'titulo'          => $titulo,
                'descripcion'     => null,
                'categoria'       => $categoria,
                'prioridad'       => $prioridad,
                'inicia_en'       => $inicia ? $f($inicia) : null,
                'termina_en'      => $termina ? $f($termina) : null,
                'vence_en'        => $vence ? $f($vence) : null,
                'recordatorio_en' => $recordatorio ? $f($recordatorio) : null,
            ]);
        }

        // Una tarea ya completada, para ver cómo se ve
        $usuario->agendaItems()->create([
            'tipo' => 'tarea', 'titulo' => 'Enviar correo al profesor', 'categoria' => 'estudio',
            'prioridad' => 'normal', 'vence_en' => $f($hoy->copy()->subDay()->setTime(10, 0)),
            'completado' => true, 'completado_en' => $f($hoy->copy()->subDay()->setTime(9, 30)),
        ]);
    }
}
