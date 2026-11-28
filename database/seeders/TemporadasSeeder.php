<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TemporadasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $temporadas = [
            [
                'nombre' => 'Día de San Valentín',
                'slug' => '14-de-febrero',
                'descripcion' => 'Diseños románticos, de amistad y detalles para parejas en febrero.',
                'orden' => 1,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Día del Niño',
                'slug' => 'dia-del-nino',
                'descripcion' => 'Diseños coloridos, divertidos y temáticos para celebrar a los más pequeños.',
                'orden' => 2,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Día de las Madres',
                'slug' => 'dia-de-las-madres',
                'descripcion' => 'Regalos personalizados y dedicatorias especiales para mamá.',
                'orden' => 3,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Día del Maestro',
                'slug' => 'dia-del-maestro',
                'descripcion' => 'Detalles prácticos y conmemorativos para docentes y profesores.',
                'orden' => 4,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Día del Padre',
                'slug' => 'dia-del-padre',
                'descripcion' => 'Opciones prácticas, divertidas y conmemorativas para papá.',
                'orden' => 5,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Regreso a Clases',
                'slug' => 'regreso-a-clases',
                'descripcion' => 'Termos, tazas y artículos personalizados para estudiantes y ciclo escolar.',
                'orden' => 6,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Baby Shower y Revelación',
                'slug' => 'baby-shower',
                'descripcion' => 'Diseños tiernos y recuerdos para baby shower o revelación de género.',
                'orden' => 7,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Bautizos y Primera Comunión',
                'slug' => 'bautizos',
                'descripcion' => 'Recuerdos y detalles conmemorativos para bautizos y celebraciones religiosas.',
                'orden' => 8,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Cumpleaños y Festejos',
                'slug' => 'cumpleanos',
                'descripcion' => 'Diseños festivos, frases y temáticas para celebrar cumpleaños.',
                'orden' => 9,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Bodas y Aniversarios',
                'slug' => 'bodas-y-aniversarios',
                'descripcion' => 'Detalles, recuerdos y regalos especiales para bodas y aniversarios.',
                'orden' => 10,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Graduaciones',
                'slug' => 'graduaciones',
                'descripcion' => 'Detalles y recuerdos para celebrar el cierre de etapas escolares y universitarias.',
                'orden' => 11,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Independencia de México',
                'slug' => 'independencia-de-mexico',
                'descripcion' => 'Temática patria y tricolor para las fiestas de septiembre.',
                'orden' => 12,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Día de Muertos',
                'slug' => 'dia-de-muertos',
                'descripcion' => 'Calaveras, cempasúchil y tradición mexicana para la temporada de otoño.',
                'orden' => 13,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Revolución Mexicana',
                'slug' => 'revolucion-mexicana',
                'descripcion' => 'Diseños alusivos al 20 de noviembre y eventos escolares conmemorativos.',
                'orden' => 14,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Navidad',
                'slug' => 'navidad',
                'descripcion' => 'Temporada navideña con motivos festivos, regalos y detalles de invierno.',
                'orden' => 15,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Fin de Año y Año Nuevo',
                'slug' => 'fin-de-ano',
                'descripcion' => 'Celebraciones de cierre de año, propósitos y brindis de Año Nuevo.',
                'orden' => 16,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nombre' => 'Empresarial y Eventos',
                'slug' => 'empresarial-y-eventos',
                'descripcion' => 'Artículos promocionales, regalos corporativos y pedidos para negocios o eventos.',
                'orden' => 17,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('temporadas')->upsert(
            $temporadas,
            ['slug'],
            ['nombre', 'descripcion', 'orden', 'activo', 'updated_at']
        );
    }
}