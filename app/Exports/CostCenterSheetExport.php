<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Support\Collection;

class CostCenterSheetExport implements
    FromCollection,
    WithHeadings,
    WithTitle,
    WithStyles,
    ShouldAutoSize
{
    protected $costCenterName;
    protected $resources;

    public function __construct($costCenterName, $resources)
    {
        $this->costCenterName = $costCenterName;
        $this->resources = collect($resources);
    }

    public function collection()
    {
        $rows = $this->resources->map(function ($resource) {
            return [
                'resource' => $resource->resource_name,
                'quantity' => (int) $resource->total,
            ];
        });

        $rows->push([
            'resource' => 'TOTAL',
            'quantity' => $this->resources->sum('total'),
        ]);

        return $rows;
    }

    public function headings(): array
    {
        return [
            ['CENTRO DE COSTO: ' . $this->costCenterName],
            [],
            ['Recurso', 'Cantidad'],
        ];
    }

    public function title(): string
    {
        $title = preg_replace('/[\\\\\/?*\[\]:]/', '', $this->costCenterName);

        return mb_substr(trim($title), 0, 31) ?: 'Centro de costo';
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        $sheet->mergeCells('A1:B1');
        
        $sheet->getColumnDimension('A')->setWidth(
            max(35, mb_strlen('CENTRO DE COSTO: ' . $this->costCenterName) * 1.1)
        );

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '1F4E78'],
                ],
            ],
            3 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '4472C4'],
                ],
            ],
            $lastRow => [
                'font' => [
                    'bold' => true,
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'D9EAD3'],
                ],
            ],
        ];
    }
}
