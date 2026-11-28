<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCompraRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'proveedore_id' => 'required|exists:proveedores,id',
            'comprobante_id' => 'required|exists:comprobantes,id',
            'numero_comprobante' => 'required|unique:compras,numero_comprobante|max:255',
            // Fecha y total los pone CompraService; los precios llegan sin formato ("1500.5")
            'arrayidproducto' => 'required|array|min:1',
            'arrayidproducto.*' => ['required', 'integer', Rule::exists('productos', 'id')->where('estado', 1)],
            'arraycantidad' => 'required|array|size:'.$this->cantidadLineas(),
            'arraycantidad.*' => 'required|integer|min:1|max:1000000',
            'arrayprecioCompra' => 'required|array|size:'.$this->cantidadLineas(),
            'arrayprecioCompra.*' => 'required|numeric|gt:0|max:99999999',
            'arrayprecioVenta' => 'required|array|size:'.$this->cantidadLineas(),
            'arrayprecioVenta.*' => 'required|numeric|gt:0|max:99999999',
        ];
    }

    /**
     * El precio de venta de cada línea debe ser mayor que el de compra (igual que en el formulario).
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $compra = (array) $this->input('arrayprecioCompra', []);
                foreach ((array) $this->input('arrayprecioVenta', []) as $i => $venta) {
                    if (is_numeric($venta) && is_numeric($compra[$i] ?? null) && (float) $venta <= (float) $compra[$i]) {
                        $validator->errors()->add("arrayprecioVenta.{$i}", 'El precio de venta debe ser mayor que el de compra.');
                    }
                }
            },
        ];
    }

    /**
     * Solo los datos de la cabecera de la compra (el detalle se lee aparte).
     *
     * @return array<string, mixed>
     */
    public function datosCompra(): array
    {
        return $this->safe()->only(['proveedore_id', 'comprobante_id', 'numero_comprobante']);
    }

    private function cantidadLineas(): int
    {
        return count((array) $this->input('arrayidproducto', []));
    }
}
