<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Una sola tabla guarda tareas y eventos (columna "tipo"), igual que el
 * sistema original. Las fechas son DATETIME "de pared": se guardan tal como
 * las escribe la persona (sin convertir zonas horarias), lo que simplifica todo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('tipo', ['tarea', 'evento']);
            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->string('categoria', 30)->default('personal');
            $table->enum('prioridad', ['baja', 'normal', 'alta'])->default('normal');
            $table->dateTime('inicia_en')->nullable();      // eventos
            $table->dateTime('termina_en')->nullable();     // eventos
            $table->dateTime('vence_en')->nullable();       // tareas
            $table->dateTime('recordatorio_en')->nullable();
            $table->boolean('completado')->default(false);
            $table->dateTime('completado_en')->nullable();
            $table->timestamps();

            // Índices para que las consultas por usuario y fecha sean rápidas
            $table->index(['user_id', 'inicia_en']);
            $table->index(['user_id', 'vence_en']);
            $table->index(['user_id', 'recordatorio_en']);
        });

        // Reglas de integridad a nivel de base de datos (solo MySQL 8 / MariaDB 10.2+)
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE agenda_items ADD CONSTRAINT chk_evento_tiene_inicio CHECK (tipo <> 'evento' OR inicia_en IS NOT NULL)");
            DB::statement('ALTER TABLE agenda_items ADD CONSTRAINT chk_fin_despues_de_inicio CHECK (termina_en IS NULL OR inicia_en IS NULL OR termina_en >= inicia_en)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_items');
    }
};
