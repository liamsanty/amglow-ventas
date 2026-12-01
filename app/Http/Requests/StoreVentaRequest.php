<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVentaRequest extends FormRequest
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
            'numero_comprobante' => 'required|unique:ventas,numero_comprobante|max:255',
            'cliente_id' => 'required|exists:clientes,id',
            'comprobante_id' => 'required|exists:comprobantes,id',
            'metodo_pago' => 'required|in:EFECTIVO,TARJETA,TRANSFERENCIA',
            // Fecha, total, IVA, precios y usuario los pone el servidor (VentaService)
            'arrayidproducto' => 'required|array|min:1',
            'arrayidproducto.*' => ['required', 'integer', Rule::exists('productos', 'id')->where('estado', 1)],
            'arraycantidad' => 'required|array|size:'.count((array) $this->input('arrayidproducto', [])),
            'arraycantidad.*' => 'required|integer|min:1|max:1000000',
            'arraydescuento' => 'nullable|array',
            'arraydescuento.*' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * Solo los datos de la cabecera de la venta (el detalle se lee aparte).
     *
     * @return array<string, mixed>
     */
    public function datosVenta(): array
    {
        return $this->safe()->only(['numero_comprobante', 'cliente_id', 'comprobante_id', 'metodo_pago']);
    }
}
