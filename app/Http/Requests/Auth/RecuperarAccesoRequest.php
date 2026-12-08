<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RecuperarAccesoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'dni' => ['required', 'string', 'regex:/^\d{7,9}$/'],
            'tipo' => ['required', 'in:password,firma'],
            'password' => [
                'required_if:tipo,password',
                'prohibited_unless:tipo,password',
                'string',
                Password::min(8),
                'max:72',
                'confirmed',
            ],
            'clave_firma' => [
                'required_if:tipo,firma',
                'prohibited_unless:tipo,firma',
                'string',
                'regex:/^\d{6}$/',
            ],
            'foto_biometrica' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];
    }
}
