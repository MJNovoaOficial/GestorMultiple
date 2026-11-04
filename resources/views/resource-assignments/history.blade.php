
<x-app-layout>
    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">

                <div>
                    <a href="{{ route('resource-assignments.index') }}"
                       class="inline-flex items-center text-sm text-indigo-400 hover:text-indigo-300 mb-3">
                        <i class="bi bi-arrow-left mr-2"></i>
                        Volver a asignaciones
                    </a>

                    <h2 class="text-2xl font-bold text-white">
                        Historial de retiros
                    </h2>

                    <p class="text-sm text-gray-400 mt-1">
                        Consulta todos los retiros de Recursos TI realizados.
                    </p>
                </div>

                <div class="rounded-lg border border-gray-700 bg-gray-800 px-4 py-3">
                    <span class="text-sm text-gray-400">Total de retiros</span>
                    <p class="text-2xl font-bold text-white">
                        {{ $withdrawals->total() }}
                    </p>
                </div>

            </div>

            {{-- Tabla --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">

                <div class="p-5 border-b border-gray-700">
                    <h3 class="text-base font-semibold text-white">
                        Todos los movimientos
                    </h3>
                    <p class="text-sm text-gray-400 mt-1">
                        Historial completo de retiros y asignaciones.
                    </p>
                </div>

                @if($withdrawals->isNotEmpty())

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-300">

                            <thead class="text-xs uppercase text-gray-400 bg-gray-900/50">
                                <tr>
                                    <th class="px-5 py-4">Retiro</th>
                                    <th class="px-5 py-4">Fecha</th>
                                    <th class="px-5 py-4">Retirado por</th>
                                    <th class="px-5 py-4 text-center">Productos</th>
                                    <th class="px-5 py-4 text-center">Unidades</th>
                                    <th class="px-5 py-4 text-center">Estado</th>
                                    <th class="px-5 py-4 text-center">Acción</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-700">

                                @foreach($withdrawals as $withdrawal)

                                    <tr class="hover:bg-gray-700/40 transition">

                                        <td class="px-5 py-4 font-semibold text-white">
                                            #{{ $withdrawal->id }}
                                        </td>

                                        <td class="px-5 py-4 whitespace-nowrap">
                                            {{ $withdrawal->withdrawn_at
                                                ? \Carbon\Carbon::parse($withdrawal->withdrawn_at)->format('d/m/Y H:i')
                                                : '—' }}
                                        </td>

                                        <td class="px-5 py-4">
                                            {{ $withdrawal->withdrawer?->name ?? 'Usuario eliminado' }}
                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            {{ $withdrawal->movements_count }}
                                        </td>

                                        <td class="px-5 py-4 text-center font-semibold text-white">
                                            {{ $withdrawal->movements_sum_quantity ?? 0 }}
                                        </td>

                                        <td class="px-5 py-4 text-center">

                                            @if($withdrawal->status === 'pending')
                                                <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                    Pendiente
                                                </span>

                                            @elseif($withdrawal->status === 'partial')
                                                <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                    Parcial
                                                </span>

                                            @else
                                                <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Asignado
                                                </span>
                                            @endif

                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            <a href="{{ route('resource-assignments.show', $withdrawal->id) }}"
                                               class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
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
                    <div class="p-4 border-t border-gray-700">
                        {{ $withdrawals->links() }}
                    </div>

                @else

                    <div class="py-16 text-center">
                        <i class="bi bi-clock-history text-4xl text-gray-500"></i>

                        <p class="text-gray-300 mt-4 font-medium">
                            No hay retiros registrados.
                        </p>

                        <p class="text-sm text-gray-500 mt-1">
                            Los retiros realizados mediante el escáner aparecerán aquí.
                        </p>
                    </div>

                @endif

            </div>

        </div>
    </div>
</x-app-layout>
