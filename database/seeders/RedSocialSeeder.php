<?php

namespace Database\Seeders;

use App\Models\RedSocial;
use Illuminate\Database\Seeder;

class RedSocialSeeder extends Seeder
{
    public function run(): void
    {
        $redes = [
            [
                'nombre'   => 'Facebook',
                'slug'     => 'facebook',
                'icono'    => 'facebook',
                'url_base' => 'https://facebook.com/',
                'activo'   => true,
            ],
            [
                'nombre'   => 'Instagram',
                'slug'     => 'instagram',
                'icono'    => 'instagram',
                'url_base' => 'https://instagram.com/',
                'activo'   => true,
            ],
            [
                'nombre'   => 'TikTok',
                'slug'     => 'tiktok',
                'icono'    => 'music-2',
                'url_base' => 'https://tiktok.com/@',
                'activo'   => true,
            ],
            [
                'nombre'   => 'WhatsApp',
                'slug'     => 'whatsapp',
                'icono'    => 'message-circle',
                'url_base' => 'https://wa.me/',
                'activo'   => true,
            ],
            [
                'nombre'   => 'YouTube',
                'slug'     => 'youtube',
                'icono'    => 'youtube',
                'url_base' => 'https://youtube.com/@',
                'activo'   => true,
            ],
        ];

        foreach ($redes as $red) {
            RedSocial::updateOrCreate(
                ['slug' => $red['slug']],
                $red
            );
        }
    }
}