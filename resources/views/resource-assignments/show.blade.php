<x-app-layout>
    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <a href="{{ route('resource-assignments.index') }}"
                       class="inline-flex items-center gap-2 text-sm text-indigo-400 hover:text-indigo-300 mb-3">
                        <i class="bi bi-arrow-left"></i>
                        Volver a asignaciones
                    </a>

                    <h1 class="text-2xl font-bold text-white">
                        Retiro #{{ $withdrawal->id }}
                    </h1>

                    <p class="text-sm text-gray-400 mt-1">
                        Distribución de recursos entre empresas del holding.
                    </p>
                </div>

                <div>
                    @if($withdrawal->status === 'pending')
                        <span class="px-4 py-2 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-800">
                            Pendiente de asignación
                        </span>
                    @elseif($withdrawal->status === 'partial')
                        <span class="px-4 py-2 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">
                            Asignación parcial
                        </span>
                    @else
                        <span class="px-4 py-2 rounded-full text-sm font-semibold bg-green-100 text-green-800">
                            Completamente asignado
                        </span>
                    @endif
                </div>
            </div>

            {{-- Mensajes --}}
            @if(session('success'))
                <div class="mb-5 rounded-lg border border-green-700 bg-green-900/30 text-green-300 px-4 py-3">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-lg border border-red-700 bg-red-900/30 text-red-300 px-4 py-3">
                    <p class="font-semibold mb-2">No se pudo guardar la asignación:</p>
                    <ul class="list-disc list-inside text-sm space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Información del retiro --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">

                <div class="rounded-xl border border-gray-700 bg-gray-800 p-3">
                    <p class="text-sm text-gray-400">Fecha del retiro</p>
                    <p class="text-lg font-semibold text-white mt-2">
                        {{ $withdrawal->withdrawn_at?->format('d/m/Y H:i') ?? 'Sin fecha' }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-700 bg-gray-800 p-3">
                    <p class="text-sm text-gray-400">Retirado por</p>
                    <p class="text-lg font-semibold text-white mt-2">
                        {{ $withdrawal->withdrawer?->name ?? 'Usuario no disponible' }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-700 bg-gray-800 p-3">
                    <p class="text-sm text-gray-400">Asignado por</p>
                    <p class="text-lg font-semibold text-white mt-2">
                        {{ $withdrawal->assigner?->name ?? 'Pendiente' }}
                    </p>
                </div>

            </div>

            {{-- Recursos retirados --}}
            <div class="rounded-xl border border-gray-700 bg-gray-800 overflow-hidden">

                <div class="p-3 border-b border-gray-700">
                    <h2 class="text-lg font-semibold text-white">
                        Recursos retirados
                    </h2>

                    <p class="text-sm text-gray-400 mt-1">
                        Revisa las cantidades y distribuye las unidades disponibles.
                    </p>
                </div>

                <form method="POST"
                      action="{{ route('resource-assignments.store', $withdrawal) }}"
                      id="allocation-form">

                    @csrf

                    <div class="p-3 space-y-3">

                        @foreach($withdrawal->movements as $movement)

                            @php
                                $alreadyAssigned = (int) $movement->allocations->sum('quantity');
                                $remaining = (int) $movement->quantity - $alreadyAssigned;
                            @endphp

                            <div class="rounded-xl border border-gray-700 bg-gray-900/50 overflow-hidden">

                                {{-- Información del recurso --}}
                                <div class="p-3 border-b border-gray-700">
                                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

                                        <div>
                                            <h3 class="text-base font-semibold text-white">
                                                {{ $movement->resource?->name ?? 'Recurso no disponible' }}
                                            </h3>

                                            <p class="text-sm text-gray-400 mt-1">
                                                {{ $movement->resource?->brand ?? '' }}
                                                {{ $movement->resource?->model ?? '' }}
                                            </p>

                                            <p class="text-xs text-gray-500 mt-1">
                                                Movimiento #{{ $movement->id }}
                                            </p>
                                        </div>

                                        <div class="grid grid-cols-3 gap-4 text-center shrink-0">

                                            <div>
                                                <p class="text-xs text-gray-400">Retirado</p>
                                                <p class="text-lg font-bold text-white">
                                                    {{ $movement->quantity }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-400">Asignado</p>
                                                <p class="text-lg font-bold text-green-400">
                                                    {{ $alreadyAssigned }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-400">Pendiente</p>
                                                <p class="text-lg font-bold {{ $remaining > 0 ? 'text-yellow-400' : 'text-gray-400' }}">
                                                    {{ $remaining }}
                                                </p>
                                            </div>

                                        </div>
                                    </div>
                                </div>

                                {{-- Asignaciones existentes --}}
                                @if($movement->allocations->isNotEmpty())
                                    <div class="p-3 border-b border-gray-700">
                                        <h4 class="text-sm font-semibold text-gray-300 mb-3">
                                            Distribución registrada
                                        </h4>

                                        <div class="space-y-2">
                                            @foreach($movement->allocations as $allocation)
                                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-lg bg-gray-800 px-4 py-3">

                                                    <div>
                                                        <p class="text-sm font-medium text-white">
                                                            {{ $allocation->costCenter?->name ?? 'Centro de costo no disponible' }}
                                                        </p>

                                                        <p class="text-xs text-gray-400">
                                                            {{ $allocation->assigner?->name ?? 'Usuario no disponible' }}
                                                            ·
                                                            {{ $allocation->assigned_at?->format('d/m/Y H:i') ?? 'Sin fecha' }}
                                                        </p>
                                                    </div>

                                                    <span class="text-sm font-bold text-green-400">
                                                        {{ $allocation->quantity }} unidades
                                                    </span>

                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Nuevas asignaciones --}}
                                @if($remaining > 0)

                                    <div class="p-3 allocation-section"
                                         data-movement-id="{{ $movement->id }}"
                                         data-remaining="{{ $remaining }}">

                                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                                            <h4 class="text-sm font-semibold text-gray-300">
                                                Nueva distribución
                                            </h4>

                                            <button type="button"
                                                    class="add-allocation-row text-sm text-indigo-400 hover:text-indigo-300 font-medium">
                                                <i class="bi bi-plus-circle mr-1"></i>
                                                Agregar otra empresa
                                            </button>
                                        </div>

                                        <div class="allocation-rows space-y-2"></div>

                                        <template class="allocation-template">
                                            <div class="allocation-row flex flex-nowrap items-end gap-2 rounded-lg border border-gray-700 bg-gray-800 p-2">
                                                <input type="hidden"
                                                    class="movement-input"
                                                    value="{{ $movement->id }}">
                                                {{-- Empresa: ocupa todo el espacio disponible --}}
                                                <div class="flex-1 min-w-0">
                                                    <label class="block text-xs font-medium text-gray-400 mb-1">
                                                        Empresa
                                                    </label>
                                                    <select class="cost-center-input w-full h-10 rounded-lg border border-gray-600 bg-gray-900 text-white text-sm focus:ring-indigo-500 focus:border-indigo-500"
                                                            required>
                                                        <option value="">Seleccionar empresa</option>

                                                        @foreach($costCenters as $center)
                                                            <option value="{{ $center->id }}">
                                                                {{ $center->name }}
                                                                @if($center->code)
                                                                    ({{ $center->code }})
                                                                @endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                {{-- Cantidad: ancho fijo --}}
                                                <div class="flex-none" style="width: 130px;">
                                                    <label class="block text-xs font-medium text-gray-400 mb-1">
                                                        Cantidad
                                                    </label>
                                                    <input type="number"
                                                        class="quantity-input w-full h-10 rounded-lg border border-gray-600 bg-gray-900 text-white text-sm focus:ring-indigo-500 focus:border-indigo-500"
                                                        min="1"
                                                        max="{{ $remaining }}"
                                                        value="1"
                                                        required>
                                                </div>
                                                {{-- Eliminar --}}
                                                <div class="flex-none" style="width: 36px;">
                                                    <button type="button"
                                                            class="remove-allocation-row w-full h-10 flex items-center justify-center rounded-lg text-red-400 hover:bg-red-600/20 transition"
                                                            title="Quitar empresa">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>

                                        <p class="allocation-summary text-xs text-gray-400 mt-2">
                                            Disponible para distribuir: {{ $remaining }} unidades.
                                        </p>

                                    </div>

                                @else

                                    <div class="p-3">
                                        <p class="text-sm text-green-400">
                                            <i class="bi bi-check-circle mr-1"></i>
                                            Este recurso ya está completamente asignado.
                                        </p>
                                    </div>

                                @endif

                            </div>

                        @endforeach

                    </div>

                    {{-- Acciones --}}
                    @if($withdrawal->status !== 'assigned')
                        <div class="p-3 border-t border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                            <p class="text-sm text-gray-400">
                                Puedes distribuir los recursos ahora y completar las cantidades pendientes después.
                            </p>

                            <button type="submit"
                                    id="save-allocations"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold px-6 py-3 transition">
                                <i class="bi bi-save"></i>
                                Guardar asignaciones
                            </button>

                        </div>
                    @endif

                </form>
            </div>

        </div>
    </div>

    {{-- Gestión dinámica de filas --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('allocation-form');
            const sections = document.querySelectorAll('.allocation-section');

            let allocationIndex = 0;

            function updateSection(section) {
                const rows = section.querySelectorAll('.allocation-row');
                const remaining = Number(section.dataset.remaining);

                let total = 0;

                rows.forEach(row => {
                    const quantityInput = row.querySelector('.quantity-input');

                    total += Number(quantityInput.value || 0);
                });

                const available = remaining - total;

                section.querySelector('.allocation-summary').textContent =
                    `Disponible para distribuir: ${remaining} unidades. ` +
                    `Seleccionadas: ${total}. ` +
                    `Restantes: ${available}.`;

                // Actualizar el máximo permitido de cada cantidad
                rows.forEach(row => {
                    const quantityInput = row.querySelector('.quantity-input');
                    const currentQuantity = Number(quantityInput.value || 0);
                    const otherTotal = total - currentQuantity;

                    quantityInput.max = Math.max(1, remaining - otherTotal);
                });

                // Controlar el botón de agregar empresa
                const addButton = section.querySelector('.add-allocation-row');

                const limitReached =
                    available <= 0 ||
                    rows.length >= remaining;

                addButton.disabled = limitReached;

                addButton.classList.toggle('opacity-40', limitReached);
                addButton.classList.toggle('cursor-not-allowed', limitReached);

                addButton.title = limitReached
                    ? 'No quedan unidades disponibles para distribuir.'
                    : 'Agregar otra empresa';

                return available;
            }

            function addRow(section) {
                const template = section.querySelector('.allocation-template');
                const container = section.querySelector('.allocation-rows');

                const fragment = template.content.cloneNode(true);
                const row = fragment.querySelector('.allocation-row');

                const movementId = section.dataset.movementId;

                const movementInput = row.querySelector('.movement-input');
                const centerInput = row.querySelector('.cost-center-input');
                const quantityInput = row.querySelector('.quantity-input');

                movementInput.name = `allocations[${allocationIndex}][movement_id]`;
                movementInput.value = movementId;

                centerInput.name = `allocations[${allocationIndex}][cost_center_id]`;

                quantityInput.name = `allocations[${allocationIndex}][quantity]`;
                quantityInput.value = 1;

                allocationIndex++;

                container.appendChild(fragment);

                updateSection(section);
            }

            sections.forEach(section => {
                addRow(section);
                updateSection(section);

                section.querySelector('.add-allocation-row')
                    .addEventListener('click', () => {
                        const available = updateSection(section);
                        const rows = section.querySelectorAll('.allocation-row');

                        // No agregar si no quedan unidades disponibles
                        // o si ya existe una fila por cada unidad retirada.
                        if (available <= 0 || rows.length >= Number(section.dataset.remaining)) {
                            return;
                        }

                        addRow(section);
                        updateSection(section);
                    });

                section.addEventListener('click', function (event) {
                    const removeButton = event.target.closest('.remove-allocation-row');

                    if (!removeButton) {
                        return;
                    }

                    const rows = section.querySelectorAll('.allocation-row');

                    if (rows.length <= 1) {
                        const row = rows[0];

                        row.querySelector('.cost-center-input').value = '';
                        row.querySelector('.quantity-input').value = 1;
                    } else {
                        removeButton.closest('.allocation-row').remove();
                    }

                    updateSection(section);
                });

                section.addEventListener('input', function (event) {
                    if (event.target.classList.contains('quantity-input')) {
                        updateSection(section);
                    }
                });
            });

            form.addEventListener('submit', function (event) {
                let hasRows = false;
                let valid = true;

                sections.forEach(section => {
                    const rows = section.querySelectorAll('.allocation-row');
                    const remaining = Number(section.dataset.remaining);

                    let total = 0;
                    const selectedCenters = [];

                    rows.forEach(row => {
                        const center = row.querySelector('.cost-center-input');
                        const quantity = row.querySelector('.quantity-input');

                        if (!center.value) {
                            valid = false;
                            center.classList.add('border-red-500');
                        } else {
                            center.classList.remove('border-red-500');
                        }

                        const value = Number(quantity.value);

                        if (!Number.isInteger(value) || value < 1) {
                            valid = false;
                            quantity.classList.add('border-red-500');
                        } else {
                            quantity.classList.remove('border-red-500');
                        }

                        if (center.value) {
                            selectedCenters.push(center.value);
                            total += value;
                            hasRows = true;
                        }
                    });

                    if (new Set(selectedCenters).size !== selectedCenters.length) {
                        valid = false;
                        alert('No puedes repetir una misma empresa para el mismo recurso. Agrupa las cantidades en una sola fila.');
                    }

                    if (total > remaining) {
                        valid = false;
                        alert('La cantidad asignada supera las unidades pendientes de este recurso.');
                    }
                });

                if (!hasRows) {
                    valid = false;
                    alert('Debes seleccionar al menos una empresa y una cantidad.');
                }

                if (!valid) {
                    event.preventDefault();
                }
            });
        });
    </script>
</x-app-layout>
