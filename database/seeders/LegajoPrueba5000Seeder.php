<?php

namespace Database\Seeders;

use App\Models\Legajo;
use Illuminate\Database\Seeder;

class LegajoPrueba5000Seeder extends Seeder
{
    public function run(): void
    {
        $personas = [
            5000 => ['Fernández', 'Santiago Nicolás', '1993-04-10', 1, 'Av. San Martín', '150', '5870', 'Villa Dolores', '+54 9 3544 65-5000', '2023-02-01'],
            5001 => ['González', 'Camila Belén', '1996-08-22', 2, 'Belgrano', '240', '5870', 'Villa Dolores', '+54 9 3544 65-5001', '2023-03-15'],
            5002 => ['Rodríguez', 'Mateo Agustín', '1991-11-03', 1, 'Rivadavia', '315', '5000', 'Córdoba', '+54 9 351 650-5002', '2022-06-10'],
            5003 => ['López', 'Julieta Rocío', '1998-01-17', 2, 'Sarmiento', '420', '5000', 'Córdoba', '+54 9 351 650-5003', '2023-05-02'],
            5004 => ['Martínez', 'Facundo Ezequiel', '1989-07-29', 1, 'Mitre', '530', '5885', 'Mina Clavero', '+54 9 3544 65-5004', '2021-09-01'],
            5005 => ['García', 'Micaela Soledad', '1995-03-14', 2, 'Colón', '610', '5870', 'Villa Dolores', '+54 9 3544 65-5005', '2022-11-20'],
            5006 => ['Sánchez', 'Ignacio Gabriel', '1992-12-05', 1, 'Independencia', '745', '5000', 'Córdoba', '+54 9 351 650-5006', '2023-01-09'],
            5007 => ['Pérez', 'Antonella Victoria', '1999-05-26', 2, 'Libertad', '860', '5000', 'Córdoba', '+54 9 351 650-5007', '2024-01-15'],
            5008 => ['Gómez', 'Sebastián Alejandro', '1987-09-18', 1, 'Urquiza', '910', '5891', 'Villa Cura Brochero', '+54 9 3544 65-5008', '2020-08-12'],
            5009 => ['Díaz', 'Luciana Celeste', '1994-06-08', 2, 'Moreno', '1025', '5870', 'Villa Dolores', '+54 9 3544 65-5009', '2023-04-10'],
            5010 => ['Torres', 'Maximiliano David', '1990-02-19', 1, '25 de Mayo', '1140', '5870', 'Villa Dolores', '+54 9 3544 65-5010', '2021-10-04'],
            5011 => ['Álvarez', 'Sofía Macarena', '1997-10-31', 2, '9 de Julio', '1205', '5000', 'Córdoba', '+54 9 351 650-5011', '2023-07-03'],
            5012 => ['Romero', 'Joaquín Emiliano', '1993-08-11', 1, 'Chacabuco', '332', '5885', 'Mina Clavero', '+54 9 3544 65-5012', '2022-03-14'],
            5013 => ['Ruiz', 'Carolina Beatriz', '1988-04-23', 2, 'Alvear', '418', '5870', 'Villa Dolores', '+54 9 3544 65-5013', '2019-11-18'],
            5014 => ['Suárez', 'Leandro Martín', '1995-01-07', 1, 'Dean Funes', '509', '5000', 'Córdoba', '+54 9 351 650-5014', '2023-08-01'],
            5015 => ['Molina', 'Natalia Guadalupe', '1992-07-15', 2, 'Pueyrredón', '624', '5870', 'Villa Dolores', '+54 9 3544 65-5015', '2022-04-25'],
            5016 => ['Castro', 'Franco Emanuel', '1996-11-28', 1, 'Vélez Sársfield', '790', '5000', 'Córdoba', '+54 9 351 650-5016', '2023-09-11'],
            5017 => ['Ortiz', 'Yamila Ayelén', '1998-09-02', 2, 'Lavalle', '215', '5891', 'Villa Cura Brochero', '+54 9 3544 65-5017', '2024-02-05'],
            5018 => ['Silva', 'Gonzalo Hernán', '1986-12-16', 1, 'Maipú', '388', '5870', 'Villa Dolores', '+54 9 3544 65-5018', '2020-03-02'],
            5019 => ['Núñez', 'Brenda Daiana', '1997-03-27', 2, 'Av. España', '472', '5000', 'Córdoba', '+54 9 351 650-5019', '2023-10-16'],
            5020 => ['Medina', 'Rodrigo Benjamín', '2000-06-13', 1, 'Av. Colón', '1350', '5000', 'Córdoba', '+54 9 351 650-5020', '2024-03-04'],
        ];

        $codigosCargoSeccion = [
            ['CAJ', 'VEN'],
            ['REP', 'DEP'],
            ['CAR', 'CAR'],
            ['ADM', 'ADM'],
            ['MAN', 'MAN'],
            ['SUP', 'VEN'],
        ];

        foreach ($personas as $numero => [$apellido, $nombre, $fecnac, $sexo, $domic, $puerta, $codpos, $locali, $celular, $fecing]) {
            $indice = $numero - 5000;
            [$carCodigo, $secCodigo] = $codigosCargoSeccion[$indice % count($codigosCargoSeccion)];
            $dni = sprintf('45%06d', $numero);
            $cuil = $this->calcularCuil($dni, $sexo);

            Legajo::updateOrCreate(
                ['leg_numero' => $numero],
                [
                    'car_codigo' => $carCodigo,
                    'sec_codigo' => $secCodigo,
                    'leg_apellido' => $apellido,
                    'leg_nombre' => ucfirst($nombre),
                    'leg_tipodoc' => 1,
                    'leg_numdoc' => $dni,
                    'leg_cuil' => $cuil,
                    'leg_fecnac' => $fecnac,
                    'leg_sexo' => $sexo,
                    'leg_domic' => $domic,
                    'leg_puerta' => $puerta,
                    'leg_codpos' => $codpos,
                    'leg_locali' => $locali,
                    'leg_prvdom' => 'X',
                    'leg_prvtra' => 'X',
                    'Leg_celular' => $celular,
                    'Leg_mail' => null,
                    'leg_fecing' => $fecing,
                    'leg_fecegr' => null,
                ]
            );
        }
    }

    private function calcularCuil(string $dni, int $sexo): string
    {
        $prefijo = $sexo === 2 ? '27' : '20';
        $pesos = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

        $base = $prefijo . str_pad($dni, 8, '0', STR_PAD_LEFT);
        $suma = 0;
        for ($i = 0; $i < 10; $i++) {
            $suma += ((int) $base[$i]) * $pesos[$i];
        }

        $resto = $suma % 11;
        if ($resto === 0) {
            return $base . '0';
        }

        if ($resto === 1) {
            $base = '23' . str_pad($dni, 8, '0', STR_PAD_LEFT);
            $digito = $sexo === 2 ? '4' : '9';

            return $base . $digito;
        }

        return $base . (string) (11 - $resto);
    }
}
