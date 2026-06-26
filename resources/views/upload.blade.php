<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ebonus - Carga de cuadrante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 mb-3">Procesar cuadrante laboral</h1>
                    <p class="text-secondary mb-4">Sube un archivo .xlsx o .xls para calcular horas ordinarias, festivas y no computables.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($processingError))
                        <div class="alert alert-warning">{{ $processingError }}</div>
                    @endif

                    @if (session('processingError'))
                        <div class="alert alert-warning">{{ session('processingError') }}</div>
                    @endif

                    @if (!empty($processingSuccess))
                        <div class="alert alert-success">{{ $processingSuccess }}</div>
                    @endif

                    <div class="alert alert-info">
                        El archivo debe ser un Excel real (.xlsx o .xls) exportado desde Microsoft Excel o desde Google Sheets usando la opción de descarga a Excel. No sirve un HTML renombrado con extensión .xlsx.
                    </div>

                    <form method="POST" action="{{ route('upload.process') }}" enctype="multipart/form-data" class="d-grid gap-3">
                        @csrf
                        <div>
                            <label for="sheet" class="form-label">Archivo de cuadrante</label>
                            <input id="sheet" name="sheet" type="file" accept=".xlsx,.xls" class="form-control" required>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">Procesar archivo</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
