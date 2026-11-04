 
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Informe de Recursos TI</title>
        <style>
            @page {
                size: letter landscape;
                margin: 25px;
            }

            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 10px;
                color: #1f2937;
            }

            .header {
                border-bottom: 3px solid #2563eb;
                padding-bottom: 12px;
                margin-bottom: 20px;
            }

            .header h1 {
                font-size: 20px;
                margin: 0 0 5px;
                color: #1e3a8a;
            }

            h1 {
                font-size: 22px;
                margin: 0 0 5px;
                color: #1e3a8a;
            }

            .subtitle {
                color: #64748b;
                font-size: 10px;
            }

            .filters {
                margin-bottom: 20px;
                padding: 10px;
                background: #f1f5f9;
            }

            .cards {
                width: 100%;
                margin-bottom: 20px;
            }

            .card {
                width: 25%;
                padding: 12px;
                background: #eff6ff;
                border: 1px solid #bfdbfe;
            }

            .card strong {
                display: block;
                font-size: 20px;
                color: #1d4ed8;
            }

            h2 {
                font-size: 14px;
                color: #1e3a8a;
                margin-top: 20px;
                border-bottom: 1px solid #cbd5e1;
                padding-bottom: 5px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 10px;
            }

            th {
                background: #1e3a8a;
                color: white;
                padding: 8px;
                text-align: left;
            }

            td {
                padding: 7px;
                border-bottom: 1px solid #e2e8f0;
            }

            .number {
                text-align: right;
            }

            .footer {
                margin-top: 25px;
                padding-top: 8px;
                border-top: 1px solid #cbd5e1;
                color: #64748b;
                font-size: 8px;
                text-align: right;
            }
            .company-title {
                font-size: 17px;
                font-weight: bold;
                color: #1e3a8a;
                background: #eff6ff;
                border-left: 5px solid #2979FF;
                padding: 12px 15px;
                margin-top: 25px;
                margin-bottom: 10px;
            }
        </style>
    </head>
    <body>

        <div class="header">
            <table style="width: 100%; border: none;">
                <tr>
                    <td style="width: 35%; border: none; vertical-align: middle;">
                        <img
                            src="{{ public_path('images/dimak.jpg') }}"
                            style="width: 220px; height: auto;"
                        >
                    </td>

                    <td style="width: 65%; border: none; text-align: right; vertical-align: middle;">
                        <h1>INFORME DE RECURSOS TI</h1>
                        <div class="subtitle">
                            Informe de distribución de recursos
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="filters">
            <strong>Período:</strong>
            {{ $month ? $monthNames[$month] . ' de ' . $year : 'Año ' . $year }}
            <br>
            <strong>Empresa:</strong> {{ $companyName }}
            <br>
            <strong>Generado:</strong> {{ now()->format('d/m/Y H:i') }}
        </div>

        <h2>Distribución por empresa</h2>

        <table>
            <thead>
                <tr>
                    <th>Empresa</th>
                    <th class="number">Unidades asignadas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($distribution as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="number">{{ number_format($item->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">No existen registros para el período seleccionado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h2>Recursos más distribuidos</h2>

        <table>
            <thead>
                <tr>
                    <th>Recurso</th>
                    <th class="number">Cantidad distribuida</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topResources as $resource)
                    <tr>
                        <td>{{ $resource->name }}</td>
                        <td class="number">{{ number_format($resource->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">No existen recursos distribuidos.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h2>Detalle de recursos por empresa</h2>
            @forelse($companyDetails as $companyResources)

                @php
                    $company = $companyResources->first();
                    $companyTotal = $companyResources->sum('total');
                @endphp

                <h3 class="company-title">{{ $company->company_name }}</h3>

                <table>
                    <thead>
                        <tr>
                            <th>Recurso</th>
                            <th class="number">Cantidad entregada</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($companyResources as $resource)
                            <tr>
                                <td>{{ $resource->resource_name }}</td>
                                <td class="number">
                                    {{ number_format($resource->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach

                        <tr>
                            <td><strong>Total de unidades</strong></td>
                            <td class="number">
                                <strong>{{ number_format($companyTotal, 0, ',', '.') }}</strong>
                            </td>
                        </tr>
                    </tbody>
                </table>

            @empty
                <p>No existen recursos distribuidos para el período seleccionado.</p>
            @endforelse
            </tbody>
        </table>

        <div class="footer">
            MultiGestor | Informe generado el {{ now()->format('d/m/Y H:i:s') }}
        </div>

    </body>
</html>