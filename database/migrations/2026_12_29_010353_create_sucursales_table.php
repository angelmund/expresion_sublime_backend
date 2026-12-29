<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sucursales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('slug', 140)->unique();
            
            // Contacto directo
            $table->string('email', 150)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            
            // Ubicación y mapa
            $table->string('direccion', 255)->nullable();
            $table->string('ciudad', 100)->default('Xalapa');
            $table->string('estado', 100)->default('Veracruz');
            $table->string('codigo_postal', 10)->nullable();
            $table->decimal('lat', 10, 7)->nullable();  // Para el mapa en Contacto.tsx
            $table->decimal('lng', 10, 7)->nullable();
            
            $table->string('horario', 150)->nullable();
            $table->boolean('activo')->default(true);
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sucursales');
    }
};