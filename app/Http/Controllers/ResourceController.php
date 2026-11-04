<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use App\Models\ResourceMovement;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Supply;
use Illuminate\Support\Str;
use App\Services\Inventory\InventoryMovementProcessor;

class ResourceController extends Controller
{
    public function index(Request $request)
    {
        $query = Resource::query()
            ->where('is_active', true);
        if ($request->filter === 'critical') {
            $query->whereColumn('quantity', '<=', 'minimum_stock')
                ->where('quantity', '>', 0);
        }
        if ($request->filter === 'out') {
            $query->where('quantity', '<=', 0);
        }
        $resources = $query
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        return view('resources.index', compact('resources'));
    }

    public function create()
    {
        return view('resources.create');
    }

    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
        ]);

        // Si se ingresó un código, comprobar ambos inventarios.
        $barcode = trim($validated['barcode'] ?? '');

        if ($barcode !== '') {
            $existsInResources = Resource::where('barcode', $barcode)->exists();
            $existsInSupplies = Supply::where('barcode', $barcode)->exists();

            if ($existsInResources || $existsInSupplies) {
                return back()
                    ->withErrors([
                        'barcode' => 'Este código de barras ya está registrado en el inventario.',
                    ])
                    ->withInput();
            }

            $validated['barcode'] = $barcode;
        } else {
            $validated['barcode'] = null;
        }

        DB::transaction(function () use ($validated, $request) {
            $userId = auth()->id();

            // Código temporal para crear el recurso y obtener su ID.
            $barcodeProvided = !empty($validated['barcode']);

            if (!$barcodeProvided) {
                $validated['barcode'] = 'TMP-' . Str::uuid()->toString();
            }

            $validated['created_by'] = $userId;
            $validated['updated_by'] = $userId;

            $resource = Resource::create($validated);

            // Si no se proporcionó código, generar uno interno.
            if (!$barcodeProvided) {
                $number = $resource->id;

                do {
                    $generatedBarcode = 'RT-' . str_pad(
                        (string) $number,
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                    $exists = Resource::where('barcode', $generatedBarcode)->exists()
                        || Supply::where('barcode', $generatedBarcode)->exists();

                    $number++;
                } while ($exists);

                $resource->barcode = $generatedBarcode;
                $resource->save();
            }

            // Mantener el registro del stock inicial.
            if ($resource->quantity > 0) {
                ResourceMovement::create([
                    'resource_id' => $resource->id,
                    'user_id' => $userId,
                    'type' => 'add',
                    'quantity' => $resource->quantity,
                    'old_quantity' => 0,
                    'new_quantity' => $resource->quantity,
                ]);
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'RECURSO_CREADO',
                'description' => 'Se registró el recurso: '
                    . $resource->name
                    . ' (' . $resource->barcode . ').',
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('resources.index')
            ->with('success', 'Recurso TI registrado correctamente.');
    }

    public function edit(Resource $resource)
    {
        return view('resources.edit', compact('resource'));
    }

    public function update(Request $request, Resource $resource)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'barcode' => [
                'required',
                'string',
                'max:100',
                Rule::unique('resources', 'barcode')->ignore($resource->id),
            ],
            'serial_number' => 'nullable|string|max:255',
            'minimum_stock' => 'required|integer|min:0',
        ]);

        $validated['updated_by'] = auth()->id();

        $resource->update($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'RECURSO_ACTUALIZADO',
            'description' => 'Se actualizó el recurso: ' . $resource->name . '.',
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('resources.index')
            ->with('success', 'Recurso TI actualizado correctamente.');
    }

    public function addStock(Request $request, Resource $resource)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($validated, $resource, $request) {
            $locked = Resource::whereKey($resource->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldQuantity = $locked->quantity;
            $newQuantity = $oldQuantity + $validated['quantity'];

            $locked->update([
                'quantity' => $newQuantity,
                'updated_by' => auth()->id(),
            ]);

            ResourceMovement::create([
                'resource_id' => $locked->id,
                'user_id' => auth()->id(),
                'type' => 'add',
                'quantity' => $validated['quantity'],
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'RECURSO_STOCK_AGREGADO',
                'description' => 'Se agregaron '
                    . $validated['quantity']
                    . ' unidades a ' . $locked->name . '.',
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Stock agregado correctamente.');
    }

    
    public function removeStock(Request $request, Resource $resource)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $result = app(InventoryMovementProcessor::class)->process(
            'resource',
            'remove',
            [
                [
                    'id' => $resource->id,
                    'quantity' => (int) $validated['quantity'],
                ],
            ],
            (int) auth()->id(),
            $request->ip()
        );

        return back()->with('success', $result['message']);
    }


    public function destroy(Resource $resource)
    {
        DB::transaction(function () use ($resource) {
            $locked = Resource::whereKey($resource->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldQuantity = $locked->quantity;

            $locked->update([
                'is_active' => false,
                'updated_by' => auth()->id(),
            ]);

            ResourceMovement::create([
                'resource_id' => $locked->id,
                'user_id' => auth()->id(),
                'type' => 'delete',
                'quantity' => 0,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $oldQuantity,
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'RECURSO_DESACTIVADO',
                'description' => 'Se desactivó el recurso: ' . $locked->name . '.',
                'ip_address' => request()->ip(),
            ]);
        });

        return redirect()
            ->route('resources.index')
            ->with('success', 'Recurso TI desactivado correctamente.');
    }
}
