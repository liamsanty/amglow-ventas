<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class Caracteristica extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'descripcion', 'estado'];

    /**
     * Nombre único solo entre las marcas o solo entre las categorías
     * (las dos guardan su nombre en esta misma tabla).
     *
     * @param  'marcas'|'categorias'  $tabla
     */
    public static function nombreUnicoEn(string $tabla, ?int $ignorarId = null): Unique
    {
        return Rule::unique('caracteristicas', 'nombre')
            ->where(fn (Builder $q) => $q->whereIn('id', fn (Builder $sub) => $sub->select('caracteristica_id')->from($tabla)))
            ->ignore($ignorarId);
    }

    public function categoria(): HasOne
    {
        return $this->hasOne(Categoria::class);
    }

    public function marca(): HasOne
    {
        return $this->hasOne(Marca::class);
    }

    public function presentacione(): HasOne
    {
        return $this->hasOne(Presentacione::class);
    }
}
