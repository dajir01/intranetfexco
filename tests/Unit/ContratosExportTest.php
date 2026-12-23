<?php

namespace Tests\Unit;

use App\Exports\ContratosExport;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\Feria;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ContratosExportTest extends TestCase
{
    public function test_export_includes_reservation_and_generation_dates_and_contract_status(): void
    {
        $export = (new ReflectionClass(ContratosExport::class))->newInstanceWithoutConstructor();
        $exportReflection = new ReflectionClass($export);

        foreach (['stands', 'pabellones', 'rubros', 'subrubros', 'paises', 'localidades', 'usuarios'] as $propertyName) {
            $exportReflection->getProperty($propertyName)->setValue($export, []);
        }

        $this->assertSame(
            ['Fecha de Reserva', 'Fecha de Generación', 'Estado'],
            array_slice($export->headings(), -3),
        );

        $cases = [
            [1, 0, '2026-12-01', '1900-01-01', ['2026-12-01', '', 'RESERVA']],
            [1, 15, '2026-12-02', '2026-12-03', ['2026-12-02', '2026-12-03', 'CONTRATO GENERADO']],
            [0, 15, '2026-12-04', '2026-12-05', ['2026-12-04', '2026-12-05', 'ANULADO']],
        ];

        foreach ($cases as [$totalStands, $codigoContrato, $fechaReserva, $fechaGeneracion, $expected]) {
            $contrato = new Contrato([
                'total_stands' => $totalStands,
                'codigo_contrato' => $codigoContrato,
                'fecha_creacion_reserva' => $fechaReserva,
                'fecha_realizacion' => $fechaGeneracion,
            ]);
            $contrato->setRelation('empresa', new Empresa);
            $contrato->setRelation('feria', new Feria(['codigo_contrato' => 'F']));

            $row = $export->map($contrato);

            $this->assertCount(count($export->headings()), $row);
            $this->assertSame($expected, array_slice($row, -3));
        }
    }
}
