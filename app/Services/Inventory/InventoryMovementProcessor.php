<?php

namespace App\Services\Inventory;

use App\Models\AuditLog;
use App\Models\Resource;
use App\Models\ResourceMovement;
use App\Models\ResourceWithdrawal;
use App\Models\Supply;
use App\Models\SupplyMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryMovementProcessor
{
    public function process(
        string $inventory,
        string $type,
        array $items,
        int $userId,
        ?string $ipAddress = null
    ): array {
        if (!in_array($inventory, ['supply', 'resource'], true)) {
            throw ValidationException::withMessages([
                'inventory' => 'El inventario indicado no es válido.',
            ]);
        }

        if (!in_array($type, ['add', 'remove'], true)) {
            throw ValidationException::withMessages([
                'type' => 'El tipo de movimiento no es válido.',
            ]);
        }

        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'El lote no contiene productos.',
            ]);
        }

        $validatedItems = [];

        foreach ($items as $item) {
            if (
                !isset($item['id'], $item['quantity']) ||
                filter_var($item['id'], FILTER_VALIDATE_INT) === false ||
                (int) $item['id'] < 1 ||
                filter_var($item['quantity'], FILTER_VALIDATE_INT) === false ||
                (int) $item['quantity'] < 1
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Cada producto debe tener un identificador y una cantidad válida.',
                ]);
            }

            $validatedItems[] = [
                'id' => (int) $item['id'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        $ids = collect($validatedItems)->pluck('id');

        if ($ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'items' => 'No se puede repetir un producto dentro del mismo lote.',
            ]);
        }

        if ($inventory === 'resource' && $type === 'remove') {
            return $this->withdrawResources(
                $validatedItems,
                $userId,
                $ipAddress
            );
        }

        return DB::transaction(function () use (
            $inventory,
            $type,
            $validatedItems,
            $userId,
            $ipAddress,
            $ids
        ) {
            $model = $inventory === 'supply'
                ? Supply::class
                : Resource::class;

            $products = $model::query()
                ->whereIn('id', $ids->all())
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Uno o más productos no existen o están inactivos.',
                ]);
            }

            foreach ($validatedItems as $item) {
                $product = $products->get($item['id']);

                if (
                    $type === 'remove' &&
                    $item['quantity'] > (int) $product->quantity
                ) {
                    $name = $this->productName($product, $inventory);

                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente para {$name}. Disponible: {$product->quantity}. Solicitado: {$item['quantity']}.",
                    ]);
                }
            }

            foreach ($validatedItems as $item) {
                $product = $products->get($item['id']);
                $quantity = $item['quantity'];
                $oldQuantity = (int) $product->quantity;

                $newQuantity = $type === 'add'
                    ? $oldQuantity + $quantity
                    : $oldQuantity - $quantity;

                $product->quantity = $newQuantity;
                $product->updated_by = $userId;

                if ($inventory === 'supply' && $type === 'add') {
                    $product->last_critical_alert_at = null;
                    $product->last_out_alert_at = null;
                }

                $product->save();

                if ($inventory === 'supply') {
                    SupplyMovement::create([
                        'supply_id' => $product->id,
                        'user_id' => $userId,
                        'type' => $type,
                        'quantity' => $quantity,
                        'old_quantity' => $oldQuantity,
                        'new_quantity' => $newQuantity,
                    ]);
                } else {
                    ResourceMovement::create([
                        'resource_id' => $product->id,
                        'user_id' => $userId,
                        'type' => $type,
                        'quantity' => $quantity,
                        'old_quantity' => $oldQuantity,
                        'new_quantity' => $newQuantity,
                    ]);
                }
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => $inventory === 'supply'
                    ? ($type === 'add'
                        ? 'SCANNER_STOCK_AGREGADO'
                        : 'SCANNER_STOCK_DESCONTADO')
                    : ($type === 'add'
                        ? 'RECURSO_SCANNER_STOCK_AGREGADO'
                        : 'RECURSO_SCANNER_STOCK_DESCONTADO'),
                'description' => sprintf(
                    'Movimiento mediante escáner (%s). Inventario: %s. Productos: %d. Unidades: %d.',
                    $type === 'add' ? 'ingreso' : 'retiro',
                    $inventory,
                    count($validatedItems),
                    collect($validatedItems)->sum('quantity')
                ),
                'ip_address' => $ipAddress,
            ]);

            return [
                'success' => true,
                'message' => 'Movimiento guardado correctamente.',
            ];
        });
    }

    private function withdrawResources(
        array $items,
        int $userId,
        ?string $ipAddress
    ): array {
        return DB::transaction(function () use ($items, $userId, $ipAddress) {
            $ids = collect($items)->pluck('id');

            $resources = Resource::query()
                ->whereIn('id', $ids->all())
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($resources->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Uno o más recursos no existen o están inactivos.',
                ]);
            }

            foreach ($items as $item) {
                $resource = $resources->get($item['id']);

                if ($item['quantity'] > (int) $resource->quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente para {$resource->name}. Disponible: {$resource->quantity}. Solicitado: {$item['quantity']}.",
                    ]);
                }
            }

            $withdrawal = ResourceWithdrawal::create([
                'withdrawn_by' => $userId,
                'withdrawn_at' => now(),
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                $resource = $resources->get($item['id']);
                $quantity = $item['quantity'];
                $oldQuantity = (int) $resource->quantity;
                $newQuantity = $oldQuantity - $quantity;

                $resource->update([
                    'quantity' => $newQuantity,
                    'updated_by' => $userId,
                ]);

                ResourceMovement::create([
                    'resource_id' => $resource->id,
                    'user_id' => $userId,
                    'withdrawal_id' => $withdrawal->id,
                    'type' => 'remove',
                    'quantity' => $quantity,
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $newQuantity,
                ]);
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'RECURSOS_RETIRO',
                'description' => sprintf(
                    'Retiro de Recursos TI #%d. Productos: %d. Unidades: %d. Pendiente de asignación.',
                    $withdrawal->id,
                    count($items),
                    collect($items)->sum('quantity')
                ),
                'ip_address' => $ipAddress,
            ]);

            return [
                'success' => true,
                'message' => 'Retiro de Recursos TI registrado y pendiente de asignación.',
                'withdrawal_id' => $withdrawal->id,
            ];
        });
    }

    private function productName($product, string $inventory): string
    {
        return $inventory === 'supply'
            ? (string) $product->supply_type
            : (string) $product->name;
    }
}
