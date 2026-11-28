<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('disenos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); 
            $table->string('imagen');
            
            
            $table->foreignId('categoria_id')
                ->constrained('categorias')
                ->onDelete('cascade');

            // Relación opcional con temporadas
            $table->foreignId('temporada_id')
                ->nullable()
                ->constrained('temporadas')
                ->nullOnDelete();

            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disenos');
    }
};
