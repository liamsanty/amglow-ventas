<?php

namespace App\Models;

use App\Services\KardexService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kardex extends Model
{
    protected $guarded = ['id'];

    protected $table = 'kardex';

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nombreTipo(): string
    {
        // El esquema base aún tiene el enum viejo; los tipos nuevos llegan por migración
        /** @var string $tipo */
        $tipo = $this->tipo_transacion;

        return KardexService::NOMBRES[$tipo] ?? $tipo;
    }
}
