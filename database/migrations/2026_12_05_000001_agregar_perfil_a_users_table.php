<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Amplía la tabla "users" que trae Laravel:
 *  - password pasa a ser opcional (quien entra solo con Google no tiene contraseña)
 *  - google_id / avatar: datos que vienen de Google
 *  - timezone / theme / avisos_navegador: preferencias del perfil
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('google_id')->nullable()->unique()->after('password');
            $table->string('avatar')->nullable()->after('google_id');
            $table->string('timezone', 60)->default('America/Lima')->after('avatar');
            $table->string('theme', 20)->default('light')->after('timezone');
            $table->boolean('avisos_navegador')->default(false)->after('theme');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'avatar', 'timezone', 'theme', 'avisos_navegador']);
        });
    }
};
