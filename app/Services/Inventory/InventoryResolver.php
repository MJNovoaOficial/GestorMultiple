<?php

namespace App\Services\Inventory;

use App\Models\Resource;
use App\Models\Supply;

class InventoryResolver
{
    /**
     * Busca un código de barras en los inventarios habilitados.
     *
     * Devuelve el tipo y el producto cuando existe una coincidencia.
     * Si el código aparece en ambos inventarios, informa ambigüedad.
     */
    public function resolve(string $barcode): array
    {
        $barcode = trim($barcode);

        if ($barcode === '') {
            return [
                'success' => false,
                'type' => null,
                'product' => null,
                'message' => 'Debes escanear un código de barras.',
            ];
        }

        $supply = Supply::query()
            ->where('barcode', $barcode)
            ->where('is_active', true)
            ->first();

        $resource = Resource::query()
            ->where('barcode', $barcode)
            ->where('is_active', true)
            ->first();

        if ($supply && $resource) {
            return [
                'success' => false,
                'type' => null,
                'product' => null,
                'message' => 'Código ambiguo: existe en Suministros y Recursos TI.',
            ];
        }

        if ($supply) {
            return [
                'success' => true,
                'type' => 'supply',
                'product' => $supply,
                'message' => null,
            ];
        }

        if ($resource) {
            return [
                'success' => true,
                'type' => 'resource',
                'product' => $resource,
                'message' => null,
            ];
        }
        
        return [
            'success' => false,
            'type' => null,
            'product' => null,
            'message' => 'No se encontró ningún producto activo con ese código.',
        ];
    }
}
