<?php

namespace App\Http\Requests\Registro;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DatosPersonalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'genero' => ['nullable', 'string', 'max:10'],
            'domicilio' => ['nullable', 'string', 'max:255'],
            'localidad' => [
                'required',
                'string',
                'max:60',
                Rule::exists('legajos', 'leg_locali')->where('leg_codpos', $this->input('codigo_postal')),
            ],
            'codigo_postal' => [
                'required',
                'string',
                'max:8',
                Rule::exists('legajos', 'leg_codpos')->where('leg_locali', $this->input('localidad')),
            ],
            'provincia' => ['nullable', 'string', 'max:60'],
            'telefono' => ['required', 'string', 'max:30'],
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d'],
            'email' => ['required', 'email', 'max:150'],
        ];
    }
}
