<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class EstatusVenta
 * 
 * @property int $id
 * @property string $nombre
 * @property string|null $color
 * @property bool $activo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|Venta[] $ventas
 *
 * @package App\Models
 */
class Disenos extends Model
{
    protected $fillable = ['nombre', 'imagen', 'categoria_id', 'temporada_id', 'activo'];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function temporada()
    {
        return $this->belongsTo(Temporadas::class);
    }
}
