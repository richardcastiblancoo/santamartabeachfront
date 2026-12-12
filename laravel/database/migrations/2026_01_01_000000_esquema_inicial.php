<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Esquema de la web tal como ya existe (database/schema.sql).
 *
 * Usa CREATE TABLE IF NOT EXISTS: en una base de datos con datos reales
 * no borra ni cambia nada, solo crea las tablas que falten. Así Laravel
 * puede trabajar con la misma base de datos que el sitio actual.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sql = (string) file_get_contents(database_path('schema.sql'));
        $sql = preg_replace('~/\*M?!.*?\*/;?~s', '', $sql) ?? $sql; // comentarios de mysqldump

        Schema::disableForeignKeyConstraints();
        foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql)))) as $sentencia) {
            if (stripos($sentencia, 'CREATE TABLE') !== false) {
                DB::unprepared($sentencia);
            }
        }
        Schema::enableForeignKeyConstraints();

        // Columnas añadidas después (bases de datos antiguas)
        Schema::table('usuarios', function ($table) {
            if (! Schema::hasColumn('usuarios', 'reset_token_hash')) {
                $table->char('reset_token_hash', 64)->nullable();
            }
            if (! Schema::hasColumn('usuarios', 'reset_token_expires_at')) {
                $table->dateTime('reset_token_expires_at')->nullable();
            }
        });
    }

    /** Nunca borra tablas con datos reales. */
    public function down(): void
    {
        //
    }
};
