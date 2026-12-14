<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha del paciente {{ $paciente->id }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #15202b; margin: 0; }
        .banda { padding: 28px 40px 14px; margin: 0 40px; padding-left: 0; padding-right: 0; border-bottom: 1.5px solid #15202b; }
        .banda .marca { font-size: 14pt; font-weight: bold; color: #15202b; }
        .banda .sub { font-size: 8.5pt; color: #6b7785; }
        .banda .fecha { float: right; font-size: 8.5pt; color: #6b7785; margin-top: 8px; }
        .contenido { padding: 24px 40px 40px; }
        h1 { font-size: 18pt; margin: 0 0 4px; }
        .codigo { color: #6b7c8f; margin: 0 0 18px; }
        .photo { float: right; width: 120px; height: auto; margin: 0 0 12px 20px; border: 1px solid #d3d9df; }
        table.datos { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.datos td { padding: 7px 10px 7px 0; border-bottom: 1px solid #e3eaef; vertical-align: top; }
        table.datos td.etiqueta { width: 32%; color: #6b7785; }
        h2 { font-size: 11.5pt; color: #15202b; border-bottom: 1px solid #d3d9df; padding-bottom: 4px; margin: 20px 0 10px; clear: both; }
        .alergia { display: inline-block; background: #fdf0e9; color: #9a3412; border: 1px solid #f6d5c3; padding: 2px 8px; margin: 0 4px 4px 0; border-radius: 4px; }
        table.medicos { width: 100%; border-collapse: collapse; }
        table.medicos th { text-align: left; background: #f6f7f9; color: #6b7785; font-weight: normal; padding: 7px 10px; font-size: 9.5pt; }
        table.medicos td { padding: 7px 10px; border-bottom: 1px solid #e3eaef; }
        .notice { position: fixed; bottom: 0; left: 0; right: 0; padding: 10px 40px; font-size: 8pt; color: #6b7c8f; border-top: 1px solid #e3eaef; }
    </style>
</head>
<body>
    <div class="banda">
        <span class="fecha">Emitido el {{ now()->format('d/m/Y H:i') }}</span>
        <div class="marca">Medicina</div>
        <div class="sub">Sistema de gestión clínica</div>
    </div>
    <div class="contenido">
        @if($photoDataUri)<img class="photo" src="{{ $photoDataUri }}" alt="Fotografía del paciente">@endif
        <h1>Ficha del paciente</h1>
        <p class="codigo">Código {{ $paciente->id }}</p>
        <table class="datos">
            <tr><td class="etiqueta">Nombre y apellido</td><td>{{ $paciente->nombre }} {{ $paciente->apellido }}</td></tr>
            <tr><td class="etiqueta">Fecha de nacimiento</td><td>{{ $paciente->fecha_nacimiento->format('d/m/Y') }} ({{ $paciente->edad }} años)</td></tr>
            @if($paciente->telefono)<tr><td class="etiqueta">Teléfono</td><td>{{ $paciente->telefono }}</td></tr>@endif
            @if($paciente->grupo_sanguineo)<tr><td class="etiqueta">Grupo sanguíneo</td><td>{{ $paciente->grupo_sanguineo }}</td></tr>@endif
            <tr><td class="etiqueta">Fecha de registro</td><td>{{ $paciente->created_at->format('d/m/Y H:i') }}</td></tr>
        </table>

        <h2>Información clínica</h2>
        <table class="datos">
            <tr><td class="etiqueta">Enfermedades</td><td>{{ $paciente->enfermedades }}</td></tr>
            <tr><td class="etiqueta">Alergias</td><td>
                @forelse(array_filter(explode(', ', (string) $paciente->alergias)) as $alergia)
                    <span class="alergia">{{ $alergia }}</span>
                @empty
                    Sin alergias registradas
                @endforelse
            </td></tr>
        </table>

        <h2>Médicos y especialidades</h2>
        @if($paciente->medicos->isEmpty())
            <p>Sin asignación</p>
        @else
            <table class="medicos">
                <thead><tr><th>Médico</th><th>Especialidad</th></tr></thead>
                <tbody>
                    @foreach($paciente->medicos as $medico)
                        <tr><td>{{ $medico->nombre }}</td><td>{{ $medico->especialidad }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <p class="notice">Documento confidencial. Compártalo únicamente con personas autorizadas.</p>
</body>
</html>
