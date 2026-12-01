<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Venta extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class)->withTimestamps()
            ->withPivot('cantidad', 'precio_venta', 'descuento');
    }

    /**
     * Suma de las líneas (cantidad × precio − descuento), sin IVA. Sale de las
     * líneas y no de total − IVA: en las ventas anteriores al arreglo del punto 1
     * el total quedó guardado ×1000 y no cuadra con el detalle.
     *
     * @return Attribute<float, never>
     */
    protected function subtotal(): Attribute
    {
        return Attribute::get(fn () => round((float) DB::table('producto_venta')
            ->where('venta_id', $this->id)
            ->sum(DB::raw('cantidad * precio_venta - descuento')), 2));
    }
}
