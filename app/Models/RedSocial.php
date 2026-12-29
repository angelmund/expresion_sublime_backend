<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RedSocial extends Model
{
    protected $table = 'redes_sociales';

    protected $fillable = [
        'nombre',
        'slug',
        'icono',
        'url_base',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function sucursales(): BelongsToMany
    {
        return $this->belongsToMany(Sucursal::class, 'sucursal_red_social', 'red_social_id', 'sucursal_id')
            ->withPivot(['url', 'handle', 'activo'])
            ->withTimestamps();
    }
}