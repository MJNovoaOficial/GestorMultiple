<?php

namespace App\Http\Controllers;

use App\Services\Inventory\InventoryResolver;
use App\Services\Inventory\InventoryMovementProcessor;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class InventoryScannerController extends Controller
{
    public function findByBarcode(
        Request $request,
        InventoryResolver $resolver
    ) {
        $validated = $request->validate([
            'barcode' => 'required|string|max:100',
        ]);

        $result = $resolver->resolve($validated['barcode']);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        $product = $result['product'];
        $inventory = $result['type'];

        if ($inventory === 'supply') {
            $data = [
                'id' => $product->id,
                'inventory' => 'supply',
                'name' => $product->supply_type,
                'brand' => $product->brand,
                'model' => $product->printer_model,
                'quantity' => (int) $product->quantity,
                'barcode' => $product->barcode,
            ];
        } else {
            $data = [
                'id' => $product->id,
                'inventory' => 'resource',
                'name' => $product->name,
                'brand' => $product->brand,
                'model' => $product->model,
                'quantity' => (int) $product->quantity,
                'barcode' => $product->barcode,
            ];
        }

        return response()->json([
            'success' => true,
            'product' => $data,
        ]);
    }

    public function processMovement(
        Request $request,
        InventoryMovementProcessor $processor
    ) {
        $validated = $request->validate([
            'inventory' => 'required|in:supply,resource',
            'type' => 'required|in:add,remove',
            'items' => 'required|array|min:1|max:500',
            'items.*.id' => 'required|integer|min:1|distinct',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            $result = $processor->process(
                $validated['inventory'],
                $validated['type'],
                $validated['items'],
                (int) $request->user()->id,
                $request->ip()
            );

            return response()->json($result);
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => collect($exception->errors())->flatten()->first()
                    ?? 'No se pudo procesar el movimiento.',
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al guardar el movimiento.',
            ], 500);
        }
    }
}
