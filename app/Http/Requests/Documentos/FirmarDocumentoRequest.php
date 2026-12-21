<?php

namespace App\Http\Requests\Documentos;

use Illuminate\Foundation\Http\FormRequest;

class FirmarDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $codigo = $this->input('codigo_disconformidad');
        if (is_string($codigo)) {
            $this->merge([
                'codigo_disconformidad' => trim($codigo),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'clave_firma' => ['required', 'string', 'regex:/^\d{6}$/'],
            'conforme' => ['nullable', 'boolean'],
            'codigo_disconformidad' => [
                'nullable',
                'string',
                'max:80',
            ],
            'rubrica' => ['nullable', 'string', 'max:2000000'],
        ];
    }
}
