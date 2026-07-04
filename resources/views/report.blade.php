<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ebonus - Resultado</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-4 py-md-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Informe de cuadrante</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('upload.export') }}" class="btn btn-success">Generar Excel</a>
            <a href="{{ route('upload.form') }}" class="btn btn-outline-secondary">Subir otro archivo</a>
        </div>
    </div>

    @if (count($report) === 0)
        <div class="alert alert-info">No se encontraron filas procesables en el archivo.</div>
    @endif

    @foreach ($report as $employee)
        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 mb-3">{{ $employee['employee'] }}</h2>

                <ul class="mb-3">
                    @forelse ($employee['hours_by_role'] as $role => $summary)
                        <li>
                            {{ $role }}
                            (Horas ordinarias {{ number_format($summary['normal_hours'], 1, ',', '.') }}
                            - Horas festivas {{ number_format($summary['festive_hours'], 1, ',', '.') }})
                        </li>
                    @empty
                        <li>Sin horas computables</li>
                    @endforelse
                </ul>

                <p class="mb-1"><strong>Horas Totales:</strong> {{ number_format($employee['total_hours'], 1, ',', '.') }}</p>
                <p class="mb-1"><strong>Dias trabajados:</strong> {{ $employee['worked_days'] ?? 0 }}</p>
                <p class="mb-0 text-secondary small">
                    Total ordinarias {{ number_format($employee['normal_hours'], 1, ',', '.') }}
                    - Total festivas {{ number_format($employee['festive_hours'], 1, ',', '.') }}
                </p>
            </div>
        </section>
    @endforeach
</main>
</body>
</html>
