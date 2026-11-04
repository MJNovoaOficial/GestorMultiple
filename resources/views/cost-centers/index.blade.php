
<x-app-layout>
    <div class="py-6 px-4 sm:px-6 lg:px-8">

        <div class="max-w-7xl mx-auto space-y-6">

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-white">
                        Empresas / Centros de costo
                    </h1>
                    <p class="text-sm text-gray-400 mt-1">
                        Administra las empresas pertenecientes al holding.
                    </p>
                </div>
            </div>

            {{-- Mensajes --}}
            @if(session('success'))
                <div class="rounded-lg border border-green-600/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-lg border border-red-600/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Formulario de registro --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                <h2 class="text-lg font-semibold text-white mb-4">
                    Registrar empresa
                </h2>

                <form action="{{ route('cost-centers.store') }}" method="POST">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">
                                Nombre de la empresa *
                            </label>

                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                maxlength="150"
                                required
                                placeholder="Ej: Empresa A"
                                class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm focus:ring-indigo-500 focus:border-indigo-500"
                            >
                        </div>

                        <div>
                            <label class="block text-sm text-gray-300 mb-1">
                                Código
                            </label>

                            <input
                                type="text"
                                name="code"
                                value="{{ old('code') }}"
                                maxlength="50"
                                placeholder="Ej: EMP001"
                                class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm focus:ring-indigo-500 focus:border-indigo-500"
                            >
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm text-gray-300 mb-1">
                                Descripción
                            </label>

                            <textarea
                                name="description"
                                rows="2"
                                maxlength="500"
                                placeholder="Descripción opcional de la empresa..."
                                class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm focus:ring-indigo-500 focus:border-indigo-500"
                            >{{ old('description') }}</textarea>
                        </div>

                    </div>

                    <div class="flex justify-end mt-4">
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition"
                        >
                            <i class="bi bi-plus-circle mr-1"></i>
                            Registrar empresa
                        </button>
                    </div>
                </form>
            </div>

            {{-- Listado --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">

                <div class="p-5 border-b border-gray-700">
                    <h2 class="text-lg font-semibold text-white">
                        Empresas registradas
                    </h2>
                    <p class="text-sm text-gray-400 mt-1">
                        Listado de centros de costo del holding.
                    </p>
                </div>

                {{-- Buscador --}}
                <div class="p-4 border-b border-gray-700">
                    <input
                        type="text"
                        id="searchCostCenters"
                        placeholder="Buscar por nombre o código..."
                        class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm focus:ring-indigo-500 focus:border-indigo-500"
                    >
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-900/60 text-gray-400 uppercase text-xs">
                            <tr>
                                <th class="px-5 py-4">Empresa</th>
                                <th class="px-5 py-4">Código</th>
                                <th class="px-5 py-4">Descripción</th>
                                <th class="px-5 py-4 text-center">Estado</th>
                                <th class="px-5 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="costCentersTable" class="divide-y divide-gray-700">
                            @forelse($costCenters as $center)
                                <tr class="cost-center-row hover:bg-gray-700/30 transition">

                                    <td class="px-5 py-4 font-medium text-white">
                                        {{ $center->name }}
                                    </td>

                                    <td class="px-5 py-4 text-gray-300">
                                        {{ $center->code ?: '—' }}
                                    </td>

                                    <td class="px-5 py-4 text-gray-400">
                                        {{ $center->description ?: '—' }}
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        @if($center->is_active)
                                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-green-500/20 text-green-400">
                                                Activa
                                            </span>
                                        @else
                                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-red-500/20 text-red-400">
                                                Inactiva
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex justify-center items-center gap-2">

                                            {{-- Editar --}}
                                            <button
                                                type="button"
                                                onclick="openEditModal(
                                                    {{ $center->id }},
                                                    {{ Js::from($center->name) }},
                                                    {{ Js::from($center->code) }},
                                                    {{ Js::from($center->description) }}
                                                )"
                                                class="h-9 w-9 rounded-lg bg-gray-700 hover:bg-indigo-600 text-white transition"
                                                title="Editar"
                                            >
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            {{-- Desactivar --}}
                                            @if($center->is_active)
                                                <form
                                                    action="{{ route('cost-centers.destroy', $center) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('¿Deseas desactivar esta empresa?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="h-9 w-9 rounded-lg bg-gray-700 hover:bg-red-600 text-white transition"
                                                        title="Desactivar"
                                                    >
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-gray-400">
                                        No hay empresas registradas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-700">
                    {{ $costCenters->links() }}
                </div>

            </div>
        </div>
    </div>

    {{-- Modal de edición --}}
    <div
        id="editCostCenterModal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4"
    >
        <div class="w-full max-w-lg bg-gray-800 border border-gray-700 rounded-xl shadow-xl">

            <div class="flex justify-between items-center p-5 border-b border-gray-700">
                <h3 class="text-lg font-semibold text-white">
                    Editar empresa
                </h3>

                <button
                    type="button"
                    onclick="closeEditModal()"
                    class="text-gray-400 hover:text-white"
                >
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form id="editCostCenterForm" method="POST" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm text-gray-300 mb-1">
                        Nombre *
                    </label>

                    <input
                        type="text"
                        id="editName"
                        name="name"
                        maxlength="150"
                        required
                        class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm"
                    >
                </div>

                <div>
                    <label class="block text-sm text-gray-300 mb-1">
                        Código
                    </label>

                    <input
                        type="text"
                        id="editCode"
                        name="code"
                        maxlength="50"
                        class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm"
                    >
                </div>

                <div>
                    <label class="block text-sm text-gray-300 mb-1">
                        Descripción
                    </label>

                    <textarea
                        id="editDescription"
                        name="description"
                        rows="3"
                        maxlength="500"
                        class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white text-sm"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        onclick="closeEditModal()"
                        class="px-4 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-white text-sm"
                    >
                        Cancelar
                    </button>

                    <button
                        type="submit"
                        class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold"
                    >
                        Guardar cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- JavaScript --}}
    <script>
        function openEditModal(id, name, code, description) {
            const form = document.getElementById('editCostCenterForm');

            form.action = `/cost-centers/${id}`;

            document.getElementById('editName').value = name ?? '';
            document.getElementById('editCode').value = code ?? '';
            document.getElementById('editDescription').value = description ?? '';

            document.getElementById('editCostCenterModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editCostCenterModal').classList.add('hidden');
        }

        document.getElementById('editCostCenterModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeEditModal();
            }
        });

        document.getElementById('searchCostCenters').addEventListener('input', function() {
            const search = this.value.toLowerCase().trim();

            document.querySelectorAll('.cost-center-row').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(search)
                    ? ''
                    : 'none';
            });
        });
    </script>

</x-app-layout>
