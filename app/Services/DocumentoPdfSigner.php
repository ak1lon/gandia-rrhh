<?php

namespace App\Services;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;
use setasign\Fpdi\FpdiException;
use setasign\Fpdi\Tcpdf\Fpdi;

class DocumentoPdfSigner
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function estampar(
        string $archivoPath,
        string $firmaPath,
        User $usuario,
        array $datos,
        DateTimeInterface $firmadoAt,
    ): string {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);

        try {
            $cantidadPaginas = $pdf->setSourceFile($archivoPath);
            if ($cantidadPaginas < 1) {
                throw ValidationException::withMessages([
                    'archivo' => 'El PDF no contiene páginas para firmar.',
                ]);
            }

            for ($numeroPagina = 1; $numeroPagina <= $cantidadPaginas; $numeroPagina++) {
                $pagina = $pdf->importPage($numeroPagina);
                $tamano = $pdf->getTemplateSize($pagina);
                $pdf->AddPage($tamano['orientation'], [$tamano['width'], $tamano['height']]);
                $pdf->useTemplate($pagina);

                if ($numeroPagina === $cantidadPaginas) {
                    $this->agregarSello($pdf, $tamano, $firmaPath, $usuario, $datos, $firmadoAt);
                }
            }

            return $pdf->Output('', 'S');
        } catch (FpdiException) {
            throw ValidationException::withMessages([
                'archivo' => 'No se pudo procesar el PDF. Verificá que no esté dañado ni protegido.',
            ]);
        }
    }

    /**
     * @param  array{width: float, height: float, orientation: string}  $tamano
     * @param  array<string, mixed>  $datos
     */
    private function agregarSello(
        Fpdi $pdf,
        array $tamano,
        string $firmaPath,
        User $usuario,
        array $datos,
        DateTimeInterface $firmadoAt,
    ): void {
        if ($tamano['width'] < 136 || $tamano['height'] < 58) {
            throw ValidationException::withMessages([
                'archivo' => 'La última página del PDF es demasiado pequeña para agregar el sello de firma.',
            ]);
        }

        $anchoCaja = min(150, $tamano['width'] - 16);
        $altoCaja = 40;
        $x = $tamano['width'] - $anchoCaja - 8;
        $y = $tamano['height'] - $altoCaja - 6;

        $pdf->SetDrawColor(120, 120, 120);
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x, $y, $anchoCaja, $altoCaja, 'DF');

        $pdf->SetTextColor(25, 25, 25);
        $pdf->SetXY($x + 4, $y + 3);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell($anchoCaja - 8, 4, 'CONSTANCIA DE FIRMA ELECTRONICA');

        $anchoTexto = $anchoCaja - 62;
        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->SetXY($x + 4, $y + 8);
        $pdf->Cell($anchoTexto, 4, $datos['conforme']
            ? 'FIRMADO CONFORME'
            : 'FIRMADO EN DISCONFORMIDAD');

        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetXY($x + 4, $y + 13);
        $pdf->Cell(
            $anchoTexto,
            4,
            $this->ajustarTexto($pdf, 'Empleado: '.$usuario->name, $anchoTexto),
        );
        $pdf->SetXY($x + 4, $y + 18);
        $legajo = $usuario->legajo ?: $usuario->leg_numero ?: 'No informado';
        $pdf->Cell($anchoTexto, 4, $this->ajustarTexto($pdf, 'Legajo: '.$legajo, $anchoTexto));
        $pdf->SetXY($x + 4, $y + 23);
        $pdf->Cell($anchoTexto, 4, 'Fecha: '.$firmadoAt->format('d/m/Y H:i'));

        if (! $datos['conforme'] && is_string($datos['codigo_disconformidad'] ?? null)) {
            $pdf->SetXY($x + 4, $y + 28);
            $pdf->Cell(
                $anchoTexto,
                4,
                $this->ajustarTexto($pdf, 'Código: '.$datos['codigo_disconformidad'], $anchoTexto),
            );
        }

        $pdf->Image($firmaPath, $x + $anchoCaja - 55, $y + 8, 48, 18);
        $pdf->SetFont('helvetica', '', 6);
        $pdf->SetXY($x + $anchoCaja - 58, $y + 28);
        $pdf->Cell(54, 4, 'Rubrica registrada', 0, 0, 'C');
    }

    private function ajustarTexto(Fpdi $pdf, string $texto, float $ancho): string
    {
        while ($texto !== '' && $pdf->GetStringWidth($texto) > $ancho) {
            $texto = mb_substr($texto, 0, -1);
        }

        return $texto;
    }
}
