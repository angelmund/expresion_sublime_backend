<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sucursal extends Model
{
    protected $table = 'sucursales';

    protected $fillable = [
        'nombre',
        'slug',
        'email',
        'telefono',
        'whatsapp',
        'direccion',
        'ciudad',
        'estado',
        'codigo_postal',
        'lat',
        'lng',
        'horario',
        'activo',
    ];

    protected $casts = [
        'lat'          => 'float',
        'lng'          => 'float',
        'activo'       => 'boolean',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'sucursal_id');
    }

    public function redesSociales(): BelongsToMany
    {
        return $this->belongsToMany(RedSocial::class, 'sucursal_red_social', 'sucursal_id', 'red_social_id')
            ->withPivot(['url', 'handle', 'activo'])
            ->withTimestamps();
    }
}