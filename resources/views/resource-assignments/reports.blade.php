 <x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- =========================================================
             ENCABEZADO
        ========================================================== --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-white">
                    Informes de Recursos TI
                </h1>
                <p class="text-sm text-gray-400 mt-1">
                    Distribución y seguimiento de recursos entre las empresas del holding.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('resource-assignments.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-600 text-gray-300 hover:bg-gray-700 transition">
                    <i class="bi bi-arrow-left"></i>
                    Volver
                </a>
                <a href="{{ route('resource-assignments.reports.pdf', request()->query()) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-red-700/30 text-red-300 hover:bg-red-700/50 transition">
                    <i class="bi bi-file-earmark-pdf"></i>
                    PDF
                </a>                
                <a href="{{ route('resource-assignments.reports.excel', request()->query()) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-green-700 hover:bg-green-600 text-white transition"
                title="Exportar informe a Excel">
                    <i class="bi bi-file-earmark-excel"></i>
                    Excel
                </a>
            </div>
        </div>

        {{-- =========================================================
             FILTROS
        ========================================================== --}}
        <section class="bg-gray-800 border border-gray-700 rounded-xl p-5 mb-8">
            <div class="flex items-center gap-2 mb-5">
                <i class="bi bi-funnel text-blue-400"></i>
                <h2 class="font-semibold text-white">Filtros del informe</h2>
            </div>

            <form method="GET"
                  action="{{ route('resource-assignments.reports') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

                <div>
                    <label for="year" class="block text-sm text-gray-300 mb-2">
                        Año
                    </label>

                    <select name="year"
                            id="year"
                            class="w-full rounded-lg bg-gray-900 border border-gray-600 text-white focus:ring-blue-500 focus:border-blue-500">
                        @for($y = now()->year; $y >= now()->year - 5; $y--)
                            <option value="{{ $y }}" @selected($year == $y)>
                                {{ $y }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="month" class="block text-sm text-gray-300 mb-2">
                        Mes
                    </label>

                    <select name="month"
                            id="month"
                            class="w-full rounded-lg bg-gray-900 border border-gray-600 text-white focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Todos los meses</option>

                        @foreach([
                            1 => 'Enero',
                            2 => 'Febrero',
                            3 => 'Marzo',
                            4 => 'Abril',
                            5 => 'Mayo',
                            6 => 'Junio',
                            7 => 'Julio',
                            8 => 'Agosto',
                            9 => 'Septiembre',
                            10 => 'Octubre',
                            11 => 'Noviembre',
                            12 => 'Diciembre'
                        ] as $number => $name)
                            <option value="{{ $number }}" @selected($month == $number)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="cost_center_id" class="block text-sm text-gray-300 mb-2">
                        Empresa
                    </label>

                    <select name="cost_center_id"
                            id="cost_center_id"
                            class="w-full rounded-lg bg-gray-900 border border-gray-600 text-white focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Todas las empresas</option>

                        @foreach($costCenters as $company)
                            <option value="{{ $company->id }}"
                                @selected($costCenterId == $company->id)>
                                {{ $company->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 inline-flex justify-center items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white transition">
                        <i class="bi bi-search"></i>
                        Aplicar filtros
                    </button>

                    <a href="{{ route('resource-assignments.reports') }}"
                       title="Limpiar filtros"
                       class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-white transition">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>

            <div class="mt-4 pt-4 border-t border-gray-700 flex flex-wrap items-center gap-2 text-xs text-gray-400">
                <i class="bi bi-calendar3"></i>
                <span>Período consultado:</span>
                <span class="text-gray-200 font-medium">
                    {{ $startDate->format('d/m/Y') }} al {{ $endDate->format('d/m/Y') }}
                </span>
            </div>
        </section>

        {{-- =========================================================
             INDICADORES
        ========================================================== --}}
        <section class="mb-8">
            <div class="flex items-center gap-2 mb-4">
                <i class="bi bi-speedometer2 text-blue-400"></i>
                <h2 class="text-lg font-semibold text-white">Resumen general</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

                {{-- Unidades --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-400">Unidades distribuidas</span>
                        <i class="bi bi-box-seam text-blue-400 text-xl"></i>
                    </div>

                    <p class="text-3xl font-bold text-white mt-3">
                        {{ number_format($totalUnits, 0, ',', '.') }}
                    </p>

                    <p class="text-xs text-gray-500 mt-2">
                        Total de unidades asignadas
                    </p>
                </div>

                {{-- Empresas --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-400">Empresas receptoras</span>
                        <i class="bi bi-building text-purple-400 text-xl"></i>
                    </div>

                    <p class="text-3xl font-bold text-white mt-3">
                        {{ number_format($totalCompanies, 0, ',', '.') }}
                    </p>

                    <p class="text-xs text-gray-500 mt-2">
                        Empresas con asignaciones
                    </p>
                </div>

                {{-- Recursos --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-400">Tipos de recursos</span>
                        <i class="bi bi-collection text-green-400 text-xl"></i>
                    </div>

                    <p class="text-3xl font-bold text-white mt-3">
                        {{ number_format($totalResourceTypes, 0, ',', '.') }}
                    </p>

                    <p class="text-xs text-gray-500 mt-2">
                        Recursos diferentes distribuidos
                    </p>
                </div>

                {{-- Pendientes --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-400">Retiros pendientes</span>
                        <i class="bi bi-hourglass-split text-yellow-400 text-xl"></i>
                    </div>

                    <p class="text-3xl font-bold text-white mt-3">
                        {{ number_format($pendingWithdrawals, 0, ',', '.') }}
                    </p>

                    <p class="text-xs text-gray-500 mt-2">
                        Pendientes o parcialmente asignados
                    </p>
                </div>

            </div>
        </section>

        {{-- =========================================================
             GRÁFICOS
        ========================================================== --}}
        <section class="mb-8">
            <div class="flex items-center gap-2 mb-4">
                <i class="bi bi-bar-chart-line text-blue-400"></i>
                <h2 class="text-lg font-semibold text-white">Análisis de distribución</h2>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

                {{-- Distribución por empresa --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <div class="mb-5">
                        <h3 class="font-semibold text-white">
                            Distribución por empresa
                        </h3>
                        <p class="text-sm text-gray-400 mt-1">
                            Cantidad de unidades asignadas a cada empresa.
                        </p>
                    </div>

                    @if($distribution->isEmpty())
                        <div class="h-72 flex flex-col items-center justify-center text-gray-500">
                            <i class="bi bi-bar-chart text-4xl mb-3"></i>
                            <p class="text-sm">No hay datos para mostrar.</p>
                        </div>
                    @else
                        <div class="relative h-72">
                            <canvas id="distributionChart"></canvas>
                        </div>
                    @endif
                </div>

                {{-- Participación por empresa --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <div class="mb-5">
                        <h3 class="font-semibold text-white">
                            Participación por empresa
                        </h3>
                        <p class="text-sm text-gray-400 mt-1">
                            Porcentaje de participación sobre el total distribuido.
                        </p>
                    </div>

                    @if($distribution->isEmpty())
                        <div class="h-72 flex flex-col items-center justify-center text-gray-500">
                            <i class="bi bi-pie-chart text-4xl mb-3"></i>
                            <p class="text-sm">No hay datos para mostrar.</p>
                        </div>
                    @else
                        <div class="relative h-72">
                            <canvas id="participationChart"></canvas>
                        </div>
                    @endif
                </div>

                {{-- Evolución mensual --}}
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5 xl:col-span-2">
                    <div class="mb-5">
                        <h3 class="font-semibold text-white">
                            Evolución mensual
                        </h3>
                        <p class="text-sm text-gray-400 mt-1">
                            Cantidad de unidades distribuidas durante el período seleccionado.
                        </p>
                    </div>

                    @if($monthlyEvolution->isEmpty())
                        <div class="h-72 flex flex-col items-center justify-center text-gray-500">
                            <i class="bi bi-graph-up text-4xl mb-3"></i>
                            <p class="text-sm">No hay datos para mostrar.</p>
                        </div>
                    @else
                        <div class="relative h-72">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    @endif
                </div>

            </div>
        </section>

        {{-- =========================================================
             RANKING DE RECURSOS
        ========================================================== --}}
        <section class="bg-gray-800 border border-gray-700 rounded-xl p-5 mb-8">
            <div class="mb-5">
                <div class="flex items-center gap-2">
                    <i class="bi bi-trophy text-yellow-400"></i>
                    <h2 class="text-lg font-semibold text-white">
                        Recursos más distribuidos
                    </h2>
                </div>

                <p class="text-sm text-gray-400 mt-1">
                    Los 10 recursos con mayor cantidad de unidades asignadas.
                </p>
            </div>

            @if($topResources->isEmpty())
                <div class="py-8 text-center text-gray-500">
                    <i class="bi bi-inbox text-3xl mb-2"></i>
                    <p class="text-sm">No existen recursos asignados en este período.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase text-gray-400 border-b border-gray-700">
                            <tr>
                                <th class="px-4 py-3 w-16">Posición</th>
                                <th class="px-4 py-3">Recurso</th>
                                <th class="px-4 py-3 text-right">Unidades</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($topResources as $index => $resource)
                                <tr class="border-b border-gray-700/70 hover:bg-gray-700/30 transition">
                                    <td class="px-4 py-3 text-gray-400">
                                        {{ $index + 1 }}
                                    </td>

                                    <td class="px-4 py-3 font-medium text-white">
                                        {{ $resource->name }}
                                    </td>

                                    <td class="px-4 py-3 text-right font-semibold">
                                        {{ number_format($resource->total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- =========================================================
             DETALLE DE ASIGNACIONES
        ========================================================== --}}
        <section class="bg-gray-800 border border-gray-700 rounded-xl p-5">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <div class="flex items-center gap-2">
                        <i class="bi bi-list-ul text-blue-400"></i>
                        <h2 class="text-lg font-semibold text-white">
                            Detalle de asignaciones
                        </h2>
                    </div>

                    <p class="text-sm text-gray-400 mt-1">
                        Registro detallado de las asignaciones realizadas.
                    </p>
                </div>

                <span class="text-sm text-gray-400">
                    {{ number_format($assignments->total(), 0, ',', '.') }} registros
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-300">
                    <thead class="text-xs uppercase text-gray-400 border-b border-gray-700">
                        <tr>
                            <th class="px-4 py-3">Fecha de retiro</th>
                            <th class="px-4 py-3">Recurso</th>
                            <th class="px-4 py-3">Empresa</th>
                            <th class="px-4 py-3 text-right">Cantidad</th>
                            <th class="px-4 py-3">Asignado por</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($assignments as $assignment)
                            <tr class="border-b border-gray-700/70 hover:bg-gray-700/30 transition">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $assignment->withdrawn_at
                                        ? \Carbon\Carbon::parse($assignment->withdrawn_at)->format('d/m/Y')
                                        : '—' }}
                                </td>

                                <td class="px-4 py-3 font-medium text-white">
                                    {{ $assignment->resource_name }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $assignment->company_name }}
                                </td>

                                <td class="px-4 py-3 text-right font-semibold">
                                    {{ number_format($assignment->quantity, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $assignment->assigned_by_name ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                                    <i class="bi bi-inbox text-3xl block mb-2"></i>
                                    No existen asignaciones para los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($assignments->hasPages())
                <div class="mt-5 pt-4 border-t border-gray-700">
                    {{ $assignments->links() }}
                </div>
            @endif

        </section>

    </div>

    {{-- =============================================================
         GRÁFICOS - CHART.JS
    ============================================================= --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const chartColors = [
                    '#2979FF', // Azul eléctrico
                    '#D500F9', // Violeta intenso
                    '#00E676', // Verde neón
                    '#FFAB00', // Ámbar
                    '#FF1744', // Rojo vibrante
                    '#00E5FF', // Cian
                    '#F50057', // Rosa intenso
                    '#C6FF00', // Lima
                    '#FF6D00', // Naranja
                    '#651FFF'  // Índigo
                ];

                const chartTextColor = '#D1D5DB';
                const chartGridColor = 'rgba(255,255,255,0.08)';

                const labels = @json($distribution->pluck('name')->values());
                const values = @json($distribution->pluck('total')->values());

                const monthlyLabels = @json($monthlyEvolution->pluck('label')->values());
                const monthlyValues = @json($monthlyEvolution->pluck('total')->values());

                const commonOptions = {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: {
                                color: chartTextColor,
                                padding: 18
                            }
                        },
                        tooltip: {
                            enabled: true,
                            backgroundColor: '#111827',
                            titleColor: '#FFFFFF',
                            bodyColor: '#E5E7EB',
                            borderColor: '#475569',
                            borderWidth: 1,
                            padding: 12,
                            callbacks: {
                                label: function (context) {
                                    const value = Number(context.raw || 0);

                                    return ` ${context.dataset.label}: ${value.toLocaleString('es-CL')}`;
                                }
                            }
                        }
                    }
                };

                const axisOptions = {
                    x: {
                        ticks: {
                            color: chartTextColor
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: chartTextColor,
                            precision: 0
                        },
                        grid: {
                            color: chartGridColor
                        }
                    }
                };

                // Distribución por empresa: gráfico de barras
                const distributionCanvas = document.getElementById('distributionChart');

                if (distributionCanvas) {
                    new Chart(distributionCanvas, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Unidades asignadas',
                                data: values,
                                backgroundColor: chartColors,
                                borderRadius: 6,
                                maxBarThickness: 65
                            }]
                        },
                        options: {
                            ...commonOptions,
                            scales: axisOptions
                        }
                    });
                }

                // Participación por empresa: gráfico circular
                const participationCanvas = document.getElementById('participationChart');

                if (participationCanvas) {
                    new Chart(participationCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: labels,
                            datasets: [{
                                data: values,
                                backgroundColor: chartColors,
                                borderColor: '#1F2937',
                                borderWidth: 3,
                                hoverOffset: 8
                            }]
                        },
                        options: {
                            ...commonOptions,
                            cutout: '60%',
                            plugins: {
                                ...commonOptions.plugins,

                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        color: chartTextColor,
                                        padding: 18
                                    }
                                },

                                tooltip: {
                                    callbacks: {
                                        label: function (context) {
                                            const total = context.dataset.data.reduce(
                                                (sum, value) => sum + Number(value),
                                                0
                                            );

                                            const value = Number(context.raw || 0);
                                            const percentage = total > 0
                                                ? ((value / total) * 100).toFixed(1)
                                                : 0;

                                            return ` ${context.label}: ${value.toLocaleString('es-CL')} unidades (${percentage}%)`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                }

                // Evolución mensual: gráfico de líneas
                const monthlyCanvas = document.getElementById('monthlyChart');

                if (monthlyCanvas) {
                    const ctx = monthlyCanvas.getContext('2d');

                    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                    gradient.addColorStop(0, 'rgba(0, 229, 255, 0.30)');
                    gradient.addColorStop(1, 'rgba(0, 229, 255, 0.01)');

                    new Chart(monthlyCanvas, {
                        type: 'line',
                        data: {
                            labels: monthlyLabels,
                            datasets: [{
                                label: 'Unidades distribuidas',
                                data: monthlyValues,
                                borderColor: '#00E5FF',
                                backgroundColor: gradient,
                                borderWidth: 3,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 6,
                                pointHoverRadius: 9,
                                pointBackgroundColor: '#00E5FF',
                                pointBorderColor: '#FFFFFF',
                                pointBorderWidth: 2
                            }]
                        },
                        options: {
                            ...commonOptions,
                            scales: axisOptions
                        }
                    });
                }

            });
        </script>
    @endpush

</x-app-layout>