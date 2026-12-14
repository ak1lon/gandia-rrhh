<?php

namespace App\Http\Requests\Registro;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarRegistroRequest extends FormRequest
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
            'acepta_declaracion' => ['nullable'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:4', 'max:72'],
            'clave_firma' => ['nullable', 'string', 'max:50'],
            'rubrica' => ['required', 'string', 'max:2000000'],
        ];
    }
}

