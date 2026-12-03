<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Validation\ValidationException;

class ClaveFirmaPolicy
{
    public function assertDoesNotContainPersonalData(
        string $clave,
        ?DateTimeInterface $fechaNacimiento,
        ?string $dni,
        ?string $legajo,
    ): void {
        $clave = $this->soloDigitos($clave);
        $identificadores = [$dni, $legajo];

        foreach ($identificadores as $identificador) {
            $digitos = $this->soloDigitos((string) $identificador);
            if (strlen($digitos) >= 3
                && (str_contains($digitos, $clave) || str_contains($clave, $digitos))) {
                $this->rechazar();
            }
        }

        if ($fechaNacimiento === null) {
            return;
        }

        foreach (['Ymd', 'dmY', 'mdY', 'ymd', 'dmy', 'mdy'] as $formato) {
            $digitos = $fechaNacimiento->format($formato);
            if (str_contains($digitos, $clave) || str_contains($clave, $digitos)) {
                $this->rechazar();
            }
        }
    }

    private function soloDigitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }

    private function rechazar(): never
    {
        throw ValidationException::withMessages([
            'clave_firma' => 'La clave de firma no puede coincidir con ni incluir datos de tu fecha de nacimiento, DNI o número de legajo.',
        ]);
    }
}
