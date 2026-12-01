<?php

namespace App\Http\Requests;

use App\Models\Caracteristica;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMarcaRequest extends FormRequest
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
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        $marca = $this->route('marca');
        $caracteristicaId = $marca->caracteristica->id;

        return [
            'nombre' => ['required', 'max:60', Caracteristica::nombreUnicoEn('marcas', $caracteristicaId)],
            'descripcion' => 'nullable|max:255',
        ];
    }
}
