<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Temporadas extends Model
{
    protected $fillable = ['nombre', 'slug', 'orden', 'activo'];

    public function disenos()
    {
        return $this->hasMany(Disenos::class, 'temporada_id');
    }
}
