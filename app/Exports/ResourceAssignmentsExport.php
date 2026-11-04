<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ResourceAssignmentsExport implements WithMultipleSheets
{
    protected $costCenters;

    public function __construct($costCenters)
    {
        $this->costCenters = $costCenters;
    }

    public function sheets(): array
    {
        $sheets = [];

        foreach ($this->costCenters as $costCenter) {
            $sheets[] = new CostCenterSheetExport(
                $costCenter->company_name,
                $costCenter->resources
            );
        }

        return $sheets;
    }
}
