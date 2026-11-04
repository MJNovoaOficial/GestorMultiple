
<x-app-layout>
    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Encabezado --}}
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-white">
                            Asignaciones de Recursos TI
                        </h1>

                        <p class="text-sm text-gray-400 mt-1">
                            Administra la distribución de los recursos retirados entre las empresas del holding.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('resource-assignments.history') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg
                                bg-indigo-600 hover:bg-indigo-700 text-white
                                text-sm font-semibold transition">
                            <i class="bi bi-clock-history"></i>
                            Historial
                        </a>

                        <a href="{{ route('resource-assignments.reports') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg
                                bg-teal-600 hover:bg-teal-700 text-white
                                text-sm font-semibold transition">
                            <i class="bi bi-file-earmark-bar-graph"></i>
                            Informes
                        </a>
                    </div>
                </div>
            </div>

            {{-- Mensajes --}}
            @if(session('success'))
                <div class="mb-5 rounded-lg bg-green-100 border border-green-300 text-green-800 px-4 py-3">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 rounded-lg bg-red-100 border border-red-300 text-red-800 px-4 py-3">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Contadores --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

                <a href="{{ route('resource-assignments.index', ['status' => 'pending']) }}"
                   class="block rounded-xl border p-5 transition hover:shadow-md
                   {{ $status === 'pending' ? 'border-yellow-400 bg-yellow-50 dark:bg-yellow-900/20' : 'border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700' }}">

                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Pendientes
                        </span>
                        <span class="text-yellow-500 text-xl">●</span>
                    </div>

                    <p class="mt-2 text-3xl font-bold text-gray-800 dark:text-gray-100">
                        {{ $counts['pending'] ?? 0 }}
                    </p>
                </a>

                <a href="{{ route('resource-assignments.index', ['status' => 'partial']) }}"
                   class="block rounded-xl border p-5 transition hover:shadow-md
                   {{ $status === 'partial' ? 'border-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700' }}">

                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Parciales
                        </span>
                        <span class="text-blue-500 text-xl">●</span>
                    </div>

                    <p class="mt-2 text-3xl font-bold text-gray-800 dark:text-gray-100">
                        {{ $counts['partial'] ?? 0 }}
                    </p>
                </a>

                <a href="{{ route('resource-assignments.index', ['status' => 'assigned']) }}"
                   class="block rounded-xl border p-5 transition hover:shadow-md
                   {{ $status === 'assigned' ? 'border-green-400 bg-green-50 dark:bg-green-900/20' : 'border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700' }}">

                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Asignados
                        </span>
                        <span class="text-green-500 text-xl">●</span>
                    </div>

                    <p class="mt-2 text-3xl font-bold text-gray-800 dark:text-gray-100">
                        {{ $counts['assigned'] ?? 0 }}
                    </p>
                </a>

            </div>

            {{-- Tabla --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">

                <div class="p-5 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                        <div>
                            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                                Listado de retiros pendientes
                            </h2>

                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                Selecciona un retiro para revisar o completar sus asignaciones.
                            </p>
                        </div>

                        <a href="{{ route('resource-assignments.index') }}"
                           class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">
                            Ver todos
                        </a>

                    </div>
                </div>

                @if($withdrawals->isEmpty())

                    <div class="py-16 text-center">
                        <div class="text-4xl text-gray-300 mb-3">
                            <i class="bi bi-inbox"></i>
                        </div>

                        <p class="text-gray-600 dark:text-gray-300 font-medium">
                            No hay retiros para mostrar.
                        </p>

                        <p class="text-sm text-gray-400 mt-1">
                            Los retiros realizados mediante el escáner aparecerán aquí.
                        </p>
                    </div>

                @else

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">

                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Retiro
                                    </th>

                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Fecha
                                    </th>

                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Retirado por
                                    </th>

                                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Productos
                                    </th>

                                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Unidades
                                    </th>

                                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Estado
                                    </th>

                                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                        Acción
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                                @foreach($withdrawals as $withdrawal)

                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="font-semibold text-gray-800 dark:text-gray-100">
                                                #{{ $withdrawal->id }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                            {{ $withdrawal->withdrawn_at?->format('d/m/Y H:i') ?? 'Sin fecha' }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                            {{ $withdrawal->withdrawer?->name ?? 'Usuario no disponible' }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-700 dark:text-gray-300">
                                            {{ $withdrawal->movements_count }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-semibold text-gray-800 dark:text-gray-100">
                                            {{ $withdrawal->movements_sum_quantity ?? 0 }}
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if($withdrawal->status === 'pending')
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                    Pendiente
                                                </span>
                                            @elseif($withdrawal->status === 'partial')
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                    Parcial
                                                </span>
                                            @else
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Asignado
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <a href="{{ route('resource-assignments.show', $withdrawal) }}"
                                               class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 transition">
                                                <i class="bi bi-eye"></i>
                                                Ver detalle
                                            </a>
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>
                        </table>
                    </div>

                    {{-- Paginación --}}
                    <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                        {{ $withdrawals->links() }}
                    </div>

                @endif

            </div>

        </div>
    </div>
</x-app-layout>
