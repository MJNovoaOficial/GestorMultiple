<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CostCenterController extends Controller
{
    public function index()
    {
        $costCenters = CostCenter::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);

        return view('cost-centers.index', compact('costCenters'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('cost_centers', 'code'),
            ],
            'description' => 'nullable|string|max:1000',
        ]);

        CostCenter::create([
            'name' => trim($validated['name']),
            'code' => isset($validated['code'])
                ? trim($validated['code'])
                : null,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('cost-centers.index')
            ->with('success', 'Empresa registrada correctamente.');
    }

    public function update(Request $request, CostCenter $costCenter)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('cost_centers', 'code')
                    ->ignore($costCenter->id),
            ],
            'description' => 'nullable|string|max:1000',
        ]);

        $costCenter->update([
            'name' => trim($validated['name']),
            'code' => isset($validated['code'])
                ? trim($validated['code'])
                : null,
            'description' => $validated['description'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('cost-centers.index')
            ->with('success', 'Empresa actualizada correctamente.');
    }

    public function destroy(CostCenter $costCenter)
    {
        // No eliminamos físicamente la empresa para conservar
        // el historial de asignaciones de recursos.
        $costCenter->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('cost-centers.index')
            ->with('success', 'Empresa desactivada correctamente.');
    }
}
