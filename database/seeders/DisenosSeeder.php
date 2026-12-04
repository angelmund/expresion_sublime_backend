<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DisenosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $origenBase = database_path('seeders/assets/disenos');

        if (! File::exists($origenBase)) {
            $this->command->warn("No existe la carpeta: {$origenBase}");
            return;
        }

        // Ajusta las claves al nombre de tus subcarpetas y los valores al nombre o ID real en `categorias`
        $mapaCategorias = [
            'tazas'   => DB::table('categorias')->where('nombre', 'like', '%Taza%')->value('id'),
            'termos'  => DB::table('categorias')->where('nombre', 'like', '%Termo%')->value('id'),
            'laminas' => DB::table('categorias')->where('nombre', 'like', '%Lámina%')->orWhere('nombre', 'like', '%Lamina%')->value('id'),
        ];

        $temporadasPorSlug = DB::table('temporadas')->pluck('id', 'slug');
        $extensionesValidas = ['png', 'jpg', 'jpeg', 'webp'];
        $archivos = File::allFiles($origenBase);
        $procesados = 0;

        foreach ($archivos as $archivo) {
            $ext = strtolower($archivo->getExtension());
            if (! in_array($ext, $extensionesValidas, true)) {
                continue;
            }

            // Ruta relativa dentro de assets/disenos, ej: "tazas/navidad/taza-reno-01.png"
            $relativa = str_replace('\\', '/', Str::after($archivo->getPathname(), $origenBase . DIRECTORY_SEPARATOR));
            $partes = explode('/', $relativa);

            if (count($partes) < 2) {
                $this->command->warn("Omitido (falta carpeta de categoría): {$relativa}");
                continue;
            }

            $carpetaCategoria = strtolower($partes[0]);
            $categoriaId = $mapaCategorias[$carpetaCategoria] ?? null;

            if (! $categoriaId) {
                $this->command->warn("Categoría no encontrada para '{$carpetaCategoria}' en: {$relativa}");
                continue;
            }

            // Si hay subcarpeta de temporada (ej. "navidad") y no es "general", buscamos su ID
            $carpetaTemporada = count($partes) >= 3 ? Str::slug($partes[1]) : null;
            $temporadaId = ($carpetaTemporada && $carpetaTemporada !== 'general')
                ? ($temporadasPorSlug[$carpetaTemporada] ?? null)
                : null;

            // Copiamos la imagen al disco público de Laravel (storage/app/public/disenos/...)
            $rutaDestinoStorage = 'disenos/' . $relativa;
            Storage::disk('public')->put($rutaDestinoStorage, File::get($archivo->getPathname()));

            $nombreLimpio = Str::of($archivo->getFilenameWithoutExtension())
                ->replace(['-', '_'], ' ')
                ->title()
                ->toString();

            DB::table('disenos')->updateOrInsert(
                ['imagen' => $rutaDestinoStorage],
                [
                    'nombre'       => $nombreLimpio,
                    'categoria_id' => $categoriaId,
                    'temporada_id' => $temporadaId,
                    'activo'       => true,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]
            );

            $procesados++;
        }

        $this->command->info("Diseños sincronizados en storage y BD: {$procesados}");
    }
}