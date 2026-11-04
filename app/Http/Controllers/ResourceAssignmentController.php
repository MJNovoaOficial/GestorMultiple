<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CostCenter;
use App\Models\ResourceAllocation;
use App\Models\ResourceMovement;
use App\Models\ResourceWithdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ResourceAssignmentsExport;
use Maatwebsite\Excel\Facades\Excel;

class ResourceAssignmentController extends Controller
{
    /**
     * Bandeja de retiros pendientes y parciales.
     */
    public function index()
    {
        // Contadores de asignaciones pendientes y parciales.
        $counts = ResourceWithdrawal::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->whereIn('status', ['pending', 'partial'])
            ->groupBy('status')
            ->pluck('total', 'status');

        $withdrawals = ResourceWithdrawal::query()
            ->whereIn('status', ['pending', 'partial'])
            ->with('withdrawer')
            ->withCount('movements')
            ->withSum('movements', 'quantity')
            ->orderByDesc('withdrawn_at')
            ->paginate(15);

        $status = null;

        return view('resource-assignments.index', compact(
            'withdrawals',
            'counts',
            'status'
        ));
    }
    /**
     * Historial completo de retiros de Recursos TI.
     */
    public function history()
    {
        $withdrawals = ResourceWithdrawal::query()
            ->with('withdrawer', 'assigner')
            ->withCount('movements')
            ->withSum('movements', 'quantity')
            ->orderByDesc('withdrawn_at')
            ->paginate(20);

        return view('resource-assignments.history', compact(
            'withdrawals'
        ));
    }
    /**
     * Detalle de un retiro y sus recursos.
     */
    public function show(ResourceWithdrawal $withdrawal)
    {
        $withdrawal->load([
            'withdrawer',
            'assigner',
            'movements.resource',
            'movements.allocations.costCenter',
            'movements.allocations.assigner',
        ]);

        $costCenters = CostCenter::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('resource-assignments.show', compact(
            'withdrawal',
            'costCenters'
        ));
    }

    public function reports(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . (now()->year + 1)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'cost_center_id' => ['nullable', 'integer', 'exists:cost_centers,id'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = $validated['month'] ?? null;
        $costCenterId = $validated['cost_center_id'] ?? null;

        // Definir período del informe
        $startDate = now()->setDate($year, $month ?? 1, 1)->startOfDay();

        $endDate = $month
            ? $startDate->copy()->endOfMonth()->endOfDay()
            : $startDate->copy()->endOfYear()->endOfDay();

        /*
        |--------------------------------------------------------------------------
        | Consulta base de asignaciones
        |--------------------------------------------------------------------------
        */

        $baseQuery = function () use ($startDate, $endDate, $costCenterId) {
            $query = DB::table('resource_allocations as ra')
                ->join('resource_movements as rm', 'rm.id', '=', 'ra.resource_movement_id')
                ->join('resource_withdrawals as rw', 'rw.id', '=', 'rm.withdrawal_id')
                ->join('resources as r', 'r.id', '=', 'rm.resource_id')
                ->join('cost_centers as cc', 'cc.id', '=', 'ra.cost_center_id')
                ->whereBetween('rw.withdrawn_at', [$startDate, $endDate]);

            if ($costCenterId) {
                $query->where('cc.id', $costCenterId);
            }

            return $query;
        };

        /*
        |--------------------------------------------------------------------------
        | Indicadores
        |--------------------------------------------------------------------------
        */

        $totalUnits = $baseQuery()->sum('ra.quantity');

        $totalCompanies = $baseQuery()
            ->distinct()
            ->count('ra.cost_center_id');

        $totalResourceTypes = $baseQuery()
            ->distinct()
            ->count('rm.resource_id');

        // Retiros pendientes o parciales dentro del período.
        // Este indicador no se filtra por empresa porque todavía
        // pueden existir retiros sin asignaciones.
        $pendingWithdrawals = ResourceWithdrawal::query()
            ->whereBetween('withdrawn_at', [$startDate, $endDate])
            ->whereIn('status', ['pending', 'partial'])
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Distribución por empresa
        |--------------------------------------------------------------------------
        */

        $distribution = $baseQuery()
            ->select('cc.id', 'cc.name')
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupBy('cc.id', 'cc.name')
            ->orderByDesc('total')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Evolución mensual
        |--------------------------------------------------------------------------
        */

        $monthlyData = $baseQuery()
            ->selectRaw('YEAR(rw.withdrawn_at) AS year')
            ->selectRaw('MONTH(rw.withdrawn_at) AS month')
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupByRaw('YEAR(rw.withdrawn_at), MONTH(rw.withdrawn_at)')
            ->orderByRaw('YEAR(rw.withdrawn_at), MONTH(rw.withdrawn_at)')
            ->get();

        $monthNames = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        $monthlyEvolution = $monthlyData->map(function ($item) use ($monthNames) {
            return [
                'label' => $monthNames[(int) $item->month],
                'month' => (int) $item->month,
                'total' => (int) $item->total,
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Recursos más distribuidos
        |--------------------------------------------------------------------------
        */

        $topResources = $baseQuery()
            ->select('r.id', 'r.name')
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupBy('r.id', 'r.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Detalle de asignaciones
        |--------------------------------------------------------------------------
        */

        $assignments = $baseQuery()
            ->select([
                'ra.id',
                'ra.quantity',
                'ra.assigned_at',
                'cc.name as company_name',
                'r.name as resource_name',
                'u.name as assigned_by_name',
                'rw.withdrawn_at',
            ])
            ->leftJoin('users as u', 'u.id', '=', 'ra.assigned_by')
            ->orderByDesc('rw.withdrawn_at')
            ->orderByDesc('ra.id')
            ->paginate(20)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Empresas disponibles para el filtro
        |--------------------------------------------------------------------------
        */

        $costCenters = CostCenter::query()
            ->orderBy('name')
            ->get();

        return view('resource-assignments.reports', compact(
            'year',
            'month',
            'costCenterId',
            'startDate',
            'endDate',
            'totalUnits',
            'totalCompanies',
            'totalResourceTypes',
            'pendingWithdrawals',
            'distribution',
            'monthlyEvolution',
            'topResources',
            'assignments',
            'costCenters'
        ));
    }

    /**
     * Asigna cantidades de un retiro a uno o varios centros de costo.
     *
     * Formato esperado:
     * allocations: [
     *     [
     *         movement_id => 10,
     *         cost_center_id => 2,
     *         quantity => 3,
     *     ],
     * ]
     */
    public function store(Request $request, ResourceWithdrawal $withdrawal)
    {
        $validated = $request->validate([
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.movement_id' => [
                'required',
                'integer',
                'min:1',
            ],
            'allocations.*.cost_center_id' => [
                'required',
                'integer',
                'min:1',
            ],
            'allocations.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        DB::transaction(function () use ($validated, $withdrawal, $request) {

            // Bloqueamos el retiro para evitar asignaciones simultáneas.
            $withdrawal = ResourceWithdrawal::query()
                ->whereKey($withdrawal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($withdrawal->status === 'assigned') {
                throw ValidationException::withMessages([
                    'allocations' => 'Este retiro ya está completamente asignado.',
                ]);
            }

            $requestedAllocations = collect($validated['allocations']);

            // Validar que los centros de costo existan y estén activos.
            $costCenterIds = $requestedAllocations
                ->pluck('cost_center_id')
                ->unique();

            $activeCostCenters = CostCenter::query()
                ->whereIn('id', $costCenterIds)
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

            if ($activeCostCenters->count() !== $costCenterIds->count()) {
                throw ValidationException::withMessages([
                    'allocations' => 'Uno o más centros de costo no existen o están inactivos.',
                ]);
            }

            // Bloquear los movimientos pertenecientes al retiro.
            $movements = ResourceMovement::query()
                ->where('withdrawal_id', $withdrawal->id)
                ->where('type', 'remove')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($movements->isEmpty()) {
                throw ValidationException::withMessages([
                    'allocations' => 'Este retiro no contiene movimientos asignables.',
                ]);
            }

            // Comprobar que todos los movimientos enviados pertenecen al retiro.
            foreach ($requestedAllocations as $allocation) {
                if (!$movements->has((int) $allocation['movement_id'])) {
                    throw ValidationException::withMessages([
                        'allocations' => 'Se intentó asignar un recurso que no pertenece a este retiro.',
                    ]);
                }
            }

            // Comprobar cantidades existentes + nuevas por movimiento.
            $requestedByMovement = $requestedAllocations
                ->groupBy(fn ($item) => (int) $item['movement_id']);

            foreach ($requestedByMovement as $movementId => $allocations) {
                $movement = $movements->get((int) $movementId);

                $alreadyAssigned = (int) ResourceAllocation::query()
                    ->where('resource_movement_id', $movement->id)
                    ->sum('quantity');

                $newQuantity = (int) $allocations->sum('quantity');

                if (($alreadyAssigned + $newQuantity) > (int) $movement->quantity) {
                    $resourceName = $movement->resource?->name
                        ?? "Movimiento #{$movement->id}";

                    throw ValidationException::withMessages([
                        'allocations' => "La cantidad asignada para {$resourceName} supera las unidades retiradas. Retiradas: {$movement->quantity}. Ya asignadas: {$alreadyAssigned}. Intentas asignar: {$newQuantity}.",
                    ]);
                }
            }

            // Guardar las asignaciones. No se modifica el stock.
            foreach ($requestedAllocations as $allocation) {
                ResourceAllocation::create([
                    'resource_movement_id' => (int) $allocation['movement_id'],
                    'cost_center_id' => (int) $allocation['cost_center_id'],
                    'quantity' => (int) $allocation['quantity'],
                    'assigned_by' => $request->user()->id,
                    'assigned_at' => now(),
                ]);
            }

            // Determinar si el retiro quedó pendiente, parcial o completo.
            $totalMovements = $movements->count();
            $fullyAssignedMovements = 0;
            $hasAnyAllocation = false;

            foreach ($movements as $movement) {
                $assignedQuantity = (int) ResourceAllocation::query()
                    ->where('resource_movement_id', $movement->id)
                    ->sum('quantity');

                if ($assignedQuantity > 0) {
                    $hasAnyAllocation = true;
                }

                if ($assignedQuantity === (int) $movement->quantity) {
                    $fullyAssignedMovements++;
                }
            }

            $allAssigned = $fullyAssignedMovements === $totalMovements;

            $withdrawal->status = $allAssigned
                ? 'assigned'
                : ($hasAnyAllocation ? 'partial' : 'pending');

            if ($allAssigned) {
                $withdrawal->assigned_by = $request->user()->id;
                $withdrawal->assigned_at = now();
            }

            $withdrawal->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'RECURSOS_ASIGNACION',
                'description' => sprintf(
                    'Asignación de recursos del retiro #%d. Registros de asignación: %d. Unidades distribuidas: %d. Estado: %s.',
                    $withdrawal->id,
                    $requestedAllocations->count(),
                    $requestedAllocations->sum('quantity'),
                    $withdrawal->status
                ),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('resource-assignments.show', $withdrawal->id)
            ->with('success', 'Las asignaciones se guardaron correctamente.');
    }

    public function exportPdf(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . (now()->year + 1)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'cost_center_id' => ['nullable', 'integer', 'exists:cost_centers,id'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = $validated['month'] ?? null;
        $costCenterId = $validated['cost_center_id'] ?? null;

        // Definir período del informe
        $startDate = now()->setDate($year, $month ?? 1, 1)->startOfDay();

        $endDate = $month
            ? $startDate->copy()->endOfMonth()->endOfDay()
            : $startDate->copy()->endOfYear()->endOfDay();

        /*
        |--------------------------------------------------------------------------
        | Consulta base de asignaciones
        |--------------------------------------------------------------------------
        */

        $baseQuery = function () use ($startDate, $endDate, $costCenterId) {
            $query = DB::table('resource_allocations as ra')
                ->join('resource_movements as rm', 'rm.id', '=', 'ra.resource_movement_id')
                ->join('resource_withdrawals as rw', 'rw.id', '=', 'rm.withdrawal_id')
                ->join('resources as r', 'r.id', '=', 'rm.resource_id')
                ->join('cost_centers as cc', 'cc.id', '=', 'ra.cost_center_id')
                ->whereBetween('rw.withdrawn_at', [$startDate, $endDate]);

            if ($costCenterId) {
                $query->where('cc.id', $costCenterId);
            }

            return $query;
        };

        /*
        |--------------------------------------------------------------------------
        | Indicadores
        |--------------------------------------------------------------------------
        */

        $totalUnits = $baseQuery()->sum('ra.quantity');

        $totalCompanies = $baseQuery()
            ->distinct()
            ->count('ra.cost_center_id');

        $totalResourceTypes = $baseQuery()
            ->distinct()
            ->count('rm.resource_id');

        $pendingWithdrawals = ResourceWithdrawal::query()
            ->whereBetween('withdrawn_at', [$startDate, $endDate])
            ->whereIn('status', ['pending', 'partial'])
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Distribución por empresa
        |--------------------------------------------------------------------------
        */

        $distribution = $baseQuery()
            ->select('cc.id', 'cc.name')
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupBy('cc.id', 'cc.name')
            ->orderByDesc('total')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Evolución mensual
        |--------------------------------------------------------------------------
        */

        $monthlyData = $baseQuery()
            ->selectRaw('YEAR(rw.withdrawn_at) AS year')
            ->selectRaw('MONTH(rw.withdrawn_at) AS month')
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupByRaw('YEAR(rw.withdrawn_at), MONTH(rw.withdrawn_at)')
            ->orderByRaw('YEAR(rw.withdrawn_at), MONTH(rw.withdrawn_at)')
            ->get();

        $monthNames = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        $monthlyEvolution = $monthlyData->map(function ($item) use ($monthNames) {
            return [
                'label' => $monthNames[(int) $item->month],
                'month' => (int) $item->month,
                'total' => (int) $item->total,
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Recursos más distribuidos
        |--------------------------------------------------------------------------
        */

        $topResources = $baseQuery()
            ->select('r.id', 'r.name')
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupBy('r.id', 'r.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Detalle completo de asignaciones
        |--------------------------------------------------------------------------
        */

        $assignments = $baseQuery()
            ->select([
                'ra.id',
                'ra.quantity',
                'ra.assigned_at',
                'cc.name as company_name',
                'r.name as resource_name',
                'u.name as assigned_by_name',
                'rw.withdrawn_at',
            ])
            ->leftJoin('users as u', 'u.id', '=', 'ra.assigned_by')
            ->orderByDesc('rw.withdrawn_at')
            ->orderByDesc('ra.id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Detalle de recursos por empresa
        |--------------------------------------------------------------------------
        */

        $companyDetails = $baseQuery()
            ->select([
                'cc.id as company_id',
                'cc.name as company_name',
                'r.name as resource_name',
            ])
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupBy('cc.id', 'cc.name', 'r.id', 'r.name')
            ->orderBy('cc.name')
            ->orderBy('r.name')
            ->get()
            ->groupBy('company_id');
        
        /*
        |--------------------------------------------------------------------------
        | Nombre de la empresa seleccionada
        |--------------------------------------------------------------------------
        */

        $companyName = $costCenterId
            ? CostCenter::find($costCenterId)?->name
            : 'Todas las empresas';

        /*
        |--------------------------------------------------------------------------
        | Generar PDF
        |--------------------------------------------------------------------------
        */

        $pdf = Pdf::loadView('resource-assignments.pdf', compact(
            'year',
            'month',
            'monthNames',
            'costCenterId',
            'companyName',
            'companyDetails',
            'startDate',
            'endDate',
            'totalUnits',
            'totalCompanies',
            'totalResourceTypes',
            'pendingWithdrawals',
            'distribution',
            'monthlyEvolution',
            'topResources',
            'assignments'
        ));

        $pdf->setPaper('letter', 'landscape');

        return $pdf->stream(
            'informe-recursos-ti-' . $year . ($month ? '-' . str_pad($month, 2, '0', STR_PAD_LEFT) : '') . '.pdf'
        );
    }

    
    public function exportExcel(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . (now()->year + 1)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'cost_center_id' => ['nullable', 'integer', 'exists:cost_centers,id'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = $validated['month'] ?? null;
        $costCenterId = $validated['cost_center_id'] ?? null;

        // Definir período del informe
        $startDate = now()->setDate($year, $month ?? 1, 1)->startOfDay();

        $endDate = $month
            ? $startDate->copy()->endOfMonth()->endOfDay()
            : $startDate->copy()->endOfYear()->endOfDay();

        // Consultar recursos distribuidos por centro de costo
        $resources = DB::table('resource_allocations as ra')
            ->join('resource_movements as rm', 'rm.id', '=', 'ra.resource_movement_id')
            ->join('resource_withdrawals as rw', 'rw.id', '=', 'rm.withdrawal_id')
            ->join('resources as r', 'r.id', '=', 'rm.resource_id')
            ->join('cost_centers as cc', 'cc.id', '=', 'ra.cost_center_id')
            ->whereBetween('rw.withdrawn_at', [$startDate, $endDate])
            ->when($costCenterId, function ($query) use ($costCenterId) {
                $query->where('cc.id', $costCenterId);
            })
            ->select([
                'cc.id as company_id',
                'cc.name as company_name',
                'r.id as resource_id',
                'r.name as resource_name',
            ])
            ->selectRaw('SUM(ra.quantity) AS total')
            ->groupBy(
                'cc.id',
                'cc.name',
                'r.id',
                'r.name'
            )
            ->orderBy('cc.name')
            ->orderBy('r.name')
            ->get();

        // Agrupar los recursos para generar una hoja por centro de costo
        $costCenters = $resources
            ->groupBy('company_id')
            ->map(function ($items) {
                return (object) [
                    'company_name' => $items->first()->company_name,
                    'resources' => $items->values(),
                ];
            })
            ->values();

        if ($costCenters->isEmpty()) {
            return back()->with('error', 'No existen recursos distribuidos para los filtros seleccionados.');
        }

        // Nombre del archivo
        $fileName = 'Informe_Recursos_TI_' . $year;

        if ($month) {
            $fileName .= '_' . str_pad($month, 2, '0', STR_PAD_LEFT);
        }

        $fileName .= '.xlsx';

        return Excel::download(
            new ResourceAssignmentsExport($costCenters),
            $fileName
        );
    }

}
