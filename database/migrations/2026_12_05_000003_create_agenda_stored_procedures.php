<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Procedimientos almacenados de la agenda. Se llaman desde AgendaController
 * con DB::select('CALL nombre(?, ?)', [...]).
 *
 * Todos reciben el id del usuario, así una persona nunca ve datos de otra.
 * La fecha "efectiva" de un elemento es COALESCE(inicia_en, vence_en):
 * los eventos usan su inicio y las tareas su fecha límite.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! $this->soportaProcedimientos()) {
            return; // p. ej. SQLite en pruebas: no existen procedimientos almacenados
        }

        $this->borrar();

        // 1) Elementos dentro de un rango de fechas [desde, hasta)
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_agenda_rango(
    IN p_user_id BIGINT UNSIGNED,
    IN p_desde   DATETIME,
    IN p_hasta   DATETIME
)
BEGIN
    SELECT *
    FROM agenda_items
    WHERE user_id = p_user_id
      AND COALESCE(inicia_en, vence_en) >= p_desde
      AND COALESCE(inicia_en, vence_en) <  p_hasta
    ORDER BY COALESCE(inicia_en, vence_en), id;
END
SQL);

        // 2) Resumen de la pantalla "Mi día": cuántos hay hoy y el próximo aviso
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_agenda_resumen(
    IN p_user_id BIGINT UNSIGNED,
    IN p_inicio  DATETIME,
    IN p_fin     DATETIME,
    IN p_ahora   DATETIME
)
BEGIN
    SELECT
        (SELECT COUNT(*)
           FROM agenda_items
          WHERE user_id = p_user_id
            AND COALESCE(inicia_en, vence_en) >= p_inicio
            AND COALESCE(inicia_en, vence_en) <  p_fin) AS total_hoy,
        (SELECT titulo
           FROM agenda_items
          WHERE user_id = p_user_id AND completado = 0 AND recordatorio_en >= p_ahora
          ORDER BY recordatorio_en LIMIT 1) AS proximo_titulo,
        (SELECT recordatorio_en
           FROM agenda_items
          WHERE user_id = p_user_id AND completado = 0 AND recordatorio_en >= p_ahora
          ORDER BY recordatorio_en LIMIT 1) AS proximo_recordatorio;
END
SQL);

        // 3) Contadores de tareas (menú lateral y barra de progreso)
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_agenda_contadores(IN p_user_id BIGINT UNSIGNED)
BEGIN
    SELECT
        COUNT(*)                          AS total_tareas,
        COALESCE(SUM(completado = 0), 0)  AS pendientes
    FROM agenda_items
    WHERE user_id = p_user_id AND tipo = 'tarea';
END
SQL);

        // 4) Recordatorios pendientes dentro de una ventana de tiempo
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_agenda_recordatorios(
    IN p_user_id BIGINT UNSIGNED,
    IN p_desde   DATETIME,
    IN p_hasta   DATETIME
)
BEGIN
    SELECT *
    FROM agenda_items
    WHERE user_id = p_user_id
      AND completado = 0
      AND recordatorio_en BETWEEN p_desde AND p_hasta
    ORDER BY recordatorio_en
    LIMIT 50;
END
SQL);

        // 5) Marcar una tarea como completada o pendiente
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_agenda_marcar(
    IN p_user_id    BIGINT UNSIGNED,
    IN p_id         BIGINT UNSIGNED,
    IN p_completado TINYINT,
    IN p_ahora      DATETIME
)
BEGIN
    UPDATE agenda_items
       SET completado    = p_completado,
           completado_en = IF(p_completado = 1, p_ahora, NULL),
           updated_at    = p_ahora
     WHERE id = p_id AND user_id = p_user_id AND tipo = 'tarea';
END
SQL);
    }

    public function down(): void
    {
        if ($this->soportaProcedimientos()) {
            $this->borrar();
        }
    }

    private function soportaProcedimientos(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb']);
    }

    private function borrar(): void
    {
        foreach (['sp_agenda_rango', 'sp_agenda_resumen', 'sp_agenda_contadores', 'sp_agenda_recordatorios', 'sp_agenda_marcar'] as $nombre) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$nombre}");
        }
    }
};
