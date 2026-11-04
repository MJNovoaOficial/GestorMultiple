<x-app-layout>
    <div
        class="space-y-6"
        x-data="{
            showModal: false,
            modalType: '',
            modalTitle: '',
            modalAction: '',
            resourceName: '',
            name: '',
            brand: '',
            model: '',
            barcode: '',
            serial_number: '',
            minimum_stock: 1,
            quantity: 1,

            openEdit(resource) {
                this.modalType = 'edit';
                this.modalTitle = 'Editar recurso TI';
                this.modalAction = resource.updateUrl;
                this.resourceName = resource.name;
                this.name = resource.name;
                this.brand = resource.brand;
                this.model = resource.model;
                this.barcode = resource.barcode;
                this.serial_number = resource.serial_number ?? '';
                this.minimum_stock = resource.minimum_stock;
                this.showModal = true;
            },

            openMovement(type, title, action, name) {
                this.modalType = type;
                this.modalTitle = title;
                this.modalAction = action;
                this.resourceName = name;
                this.quantity = 1;
                this.showModal = true;
            }
        }"
    >
        {{-- Encabezado --}}
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white">
                    Gestión de Recursos TI
                </h1>
                <p class="mt-2 text-slate-600 dark:text-slate-400">
                    Administra equipos, dispositivos y stock tecnológico.
                </p>
            </div>
            <a
                href="{{ route('resources.create') }}"
                class="inline-flex items-center px-5 py-3 rounded-xl
                       bg-blue-600 hover:bg-blue-700 text-white
                       font-semibold transition whitespace-nowrap"
            >
                Registrar
            </a>
        </div>
        {{-- Buscador --}}
        <div class="bg-white dark:bg-[#111827] border
                    border-slate-200 dark:border-slate-800
                    rounded-2xl p-5">
            <input
                type="text"
                id="globalSearch"
                placeholder="Buscar nombre, marca, modelo o código de barras..."
                class="w-full px-4 py-3 rounded-2xl text-sm
                       border-slate-300 dark:border-slate-700
                       bg-white dark:bg-slate-900
                       text-slate-900 dark:text-white
                       focus:ring-2 focus:ring-blue-500 focus:outline-none"
            >
        </div>
        {{-- Tabla --}}
        <div class="overflow-x-auto overflow-y-auto max-h-[70vh]
            border border-slate-200 dark:border-slate-800">
            <table class="w-full text-sm text-left bg-slate-100 dark:bg-slate-900">
                <thead class="bg-slate-100 dark:bg-slate-900 sticky top-0 z-10">
                    <tr>
                        @foreach ([
                            'Nombre',
                            'Marca',
                            'Modelo',
                            'Código de barras',
                            'N.º de serie',
                            'Cantidad',
                            'Estado',
                            'Acciones'
                        ] as $heading)
                            <th class="px-6 py-4 text-center text-xs font-bold
                                       uppercase tracking-wider text-slate-500
                                       whitespace-nowrap">
                                {{ $heading }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($resources as $resource)
                        @php
                            $statusColor = $resource->quantity <= 0
                                ? 'bg-red-500'
                                : ($resource->quantity <= $resource->minimum_stock
                                    ? 'bg-yellow-500'
                                    : 'bg-green-500');

                            $statusLabel = $resource->quantity <= 0
                                ? 'Sin stock'
                                : ($resource->quantity <= $resource->minimum_stock
                                    ? 'Stock bajo'
                                    : 'Disponible');

                            $resourceData = [
                                'name' => $resource->name,
                                'brand' => $resource->brand,
                                'model' => $resource->model,
                                'barcode' => $resource->barcode,
                                'serial_number' => $resource->serial_number,
                                'minimum_stock' => $resource->minimum_stock,
                                'updateUrl' => route('resources.update', $resource),
                            ];
                        @endphp

                        <tr class="resource-row border-t border-slate-200
                                   dark:border-slate-800 hover:bg-slate-50
                                   dark:hover:bg-slate-900/50 transition">
                            <td class="px-6 py-4 text-center font-medium
                                       text-slate-900 dark:text-white">
                                {{ $resource->name }}
                            </td>

                            <td class="px-6 py-4 text-center text-slate-900 dark:text-white">
                                {{ $resource->brand }}
                            </td>

                            <td class="px-6 py-4 text-center text-slate-900 dark:text-white">
                                {{ $resource->model }}
                            </td>

                            <td class="px-6 py-4 text-center text-slate-900 dark:text-white">
                                {{ $resource->barcode }}
                            </td>

                            <td class="px-6 py-4 text-center text-slate-900 dark:text-white">
                                {{ $resource->serial_number ?: '—' }}
                            </td>

                            <td class="px-6 py-4 text-center font-medium
                                       text-slate-900 dark:text-white">
                                {{ $resource->quantity }}
                            </td>

                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center px-3 py-1
                                             rounded-full text-xs font-semibold
                                             text-white {{ $statusColor }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    {{-- Editar --}}
                                    <button
                                        type="button"
                                        @click='openEdit(@json($resourceData))'
                                        title="Editar recurso"
                                        class="w-11 h-11 rounded-xl flex items-center
                                               justify-center bg-slate-700
                                               hover:bg-slate-800 text-white shadow-md"
                                    >
                                        ✏️
                                    </button>

                                    {{-- Ingresar stock --}}
                                    <button
                                        type="button"
                                        @click="openMovement(
                                            'add',
                                            'Ingresar stock',
                                            '{{ route('resources.add', $resource) }}',
                                            @js($resource->name)
                                        )"
                                        title="Ingresar stock"
                                        class="w-11 h-11 rounded-xl flex items-center
                                               justify-center bg-green-600
                                               hover:bg-green-700 text-white
                                               text-base font-bold shadow-md"
                                    >
                                        ⬆
                                    </button>

                                    {{-- Retirar stock --}}
                                    <button
                                        type="button"
                                        @click="openMovement(
                                            'remove',
                                            'Retirar stock',
                                            '{{ route('resources.remove', $resource) }}',
                                            @js($resource->name)
                                        )"
                                        title="Retirar stock"
                                        class="w-11 h-11 rounded-xl flex items-center
                                               justify-center bg-red-600
                                               hover:bg-red-700 text-white
                                               text-base font-bold shadow-md"
                                    >
                                        ⬇
                                    </button>

                                    {{-- Desactivar --}}
                                    <form
                                        action="{{ route('resources.destroy', $resource) }}"
                                        method="POST"
                                        onsubmit="return confirm('¿Desactivar este recurso TI?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            title="Desactivar recurso"
                                            class="w-11 h-11 rounded-xl flex items-center
                                                   justify-center bg-slate-700
                                                   hover:bg-slate-800 text-white shadow-md"
                                        >
                                            🗑
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center
                                                   text-slate-500 dark:text-slate-400">
                                No hay recursos TI registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Modal de edición y movimientos --}}
        <div
            x-show="showModal"
            x-cloak
            x-transition.opacity
            @keydown.escape.window="showModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center
                   bg-black/60 p-4"
        >
            <div
                @click.outside="showModal = false"
                class="w-full max-w-lg max-h-[90vh] overflow-y-auto
                       rounded-2xl bg-white dark:bg-[#111827]
                       border border-slate-200 dark:border-slate-800 p-6"
            >
                <h2
                    class="text-xl font-bold text-slate-900 dark:text-white"
                    x-text="modalTitle"
                ></h2>

                <p
                    x-show="modalType !== 'edit'"
                    class="mt-2 text-sm text-slate-500 dark:text-slate-400"
                >
                    Recurso: <span x-text="resourceName"></span>
                </p>

                <form
                    :action="modalAction"
                    method="POST"
                    class="mt-6 space-y-4"
                >
                    @csrf

                    <template x-if="modalType === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    {{-- Campos de edición --}}
                    <div x-show="modalType === 'edit'" class="space-y-4">
                        <div>
                            <label class="block mb-2 text-sm font-semibold
                                          text-slate-700 dark:text-slate-300">
                                Nombre del recurso
                            </label>
                            <input
                                type="text"
                                name="name"
                                x-model="name"
                                :required="modalType === 'edit'"
                                maxlength="255"
                                class="w-full rounded-xl border-slate-300
                                       dark:border-slate-700 dark:bg-slate-800
                                       dark:text-white"
                            >
                        </div>

                        <div>
                            <label class="block mb-2 text-sm font-semibold
                                          text-slate-700 dark:text-slate-300">
                                Marca
                            </label>
                            <input
                                type="text"
                                name="brand"
                                x-model="brand"
                                :required="modalType === 'edit'"
                                maxlength="255"
                                class="w-full rounded-xl border-slate-300
                                       dark:border-slate-700 dark:bg-slate-800
                                       dark:text-white"
                            >
                        </div>

                        <div>
                            <label class="block mb-2 text-sm font-semibold
                                          text-slate-700 dark:text-slate-300">
                                Modelo
                            </label>
                            <input
                                type="text"
                                name="model"
                                x-model="model"
                                :required="modalType === 'edit'"
                                maxlength="255"
                                class="w-full rounded-xl border-slate-300
                                       dark:border-slate-700 dark:bg-slate-800
                                       dark:text-white"
                            >
                        </div>

                        <div>
                            <label class="block mb-2 text-sm font-semibold
                                          text-slate-700 dark:text-slate-300">
                                Código de barras
                            </label>
                            <input
                                type="text"
                                name="barcode"
                                x-model="barcode"
                                :required="modalType === 'edit'"
                                maxlength="100"
                                class="w-full rounded-xl border-slate-300
                                       dark:border-slate-700 dark:bg-slate-800
                                       dark:text-white"
                            >
                        </div>

                        <div>
                            <label class="block mb-2 text-sm font-semibold
                                          text-slate-700 dark:text-slate-300">
                                Número de serie
                            </label>
                            <input
                                type="text"
                                name="serial_number"
                                x-model="serial_number"
                                maxlength="255"
                                class="w-full rounded-xl border-slate-300
                                       dark:border-slate-700 dark:bg-slate-800
                                       dark:text-white"
                            >
                        </div>

                        <div>
                            <label class="block mb-2 text-sm font-semibold
                                          text-slate-700 dark:text-slate-300">
                                Stock mínimo
                            </label>
                            <input
                                type="number"
                                name="minimum_stock"
                                x-model="minimum_stock"
                                min="0"
                                :required="modalType === 'edit'"
                                class="w-full rounded-xl border-slate-300
                                       dark:border-slate-700 dark:bg-slate-800
                                       dark:text-white"
                            >
                        </div>
                    </div>

                    {{-- Campo para movimientos --}}
                    <div x-show="modalType === 'add' || modalType === 'remove'">
                        <label class="block mb-2 text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Cantidad
                        </label>
                        <input
                            type="number"
                            name="quantity"
                            x-model="quantity"
                            min="1"
                            required
                            class="w-full rounded-xl border-slate-300
                                   dark:border-slate-700 dark:bg-slate-800
                                   dark:text-white"
                        >
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-4 py-2 rounded-xl border
                                   border-slate-300 dark:border-slate-700
                                   text-slate-700 dark:text-slate-300"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            class="px-5 py-2 rounded-xl text-white font-semibold"
                            :class="{
                                'bg-blue-600 hover:bg-blue-700': modalType === 'edit',
                                'bg-green-600 hover:bg-green-700': modalType === 'add',
                                'bg-red-600 hover:bg-red-700': modalType === 'remove'
                            }"
                            x-text="modalType === 'edit'
                                ? 'Guardar cambios'
                                : 'Confirmar'"
                        ></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Paginación --}}
        <div>
            {{ $resources->links() }}
        </div>
    </div>

    {{-- Buscador de la tabla --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const search = document.getElementById('globalSearch');
            if (!search) return;
            search.addEventListener('input', () => {
                const value = search.value.toLowerCase();

                document.querySelectorAll('.resource-row').forEach(row => {
                    row.style.display = row.innerText.toLowerCase().includes(value)
                        ? ''
                        : 'none';
                });
            });
        });
    </script>
</x-app-layout>
