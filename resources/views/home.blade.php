@extends('adminlte::page')
@section('title', 'Panel principal')
@section('content_header')
    <div class="encabezado">
        <div>
            <h1>Panel principal</h1>
            <p class="subtitulo">{{ ucfirst(now()->translatedFormat('l, j \d\e F \d\e Y')) }}</p>
        </div>
        @can('access-clinic')
            <div class="d-flex flex-wrap" style="gap: .5rem">
                <a class="btn btn-light" href="{{ route('paciente.create') }}">Registrar paciente</a>
                <a class="btn btn-primary" href="{{ route('cita.create') }}">Programar cita</a>
            </div>
        @endcan
    </div>
@stop
@section('content')
@can('access-clinic')
@include('partials.alerts')
<div class="card resumen">
    @foreach([
        ['Pacientes registrados', $resumen['pacientes'], $conAlergias.' con alergias', route('paciente.index')],
        ['Citas de hoy', $resumen['citasHoy'], 'Programadas para hoy', route('cita.index', ['fecha' => today()->format('Y-m-d')])],
        ['Próximos 7 días', $resumen['proximaSemana'], 'Citas programadas', route('cita.index')],
        ['Médicos', $resumen['medicos'], $especialidades->count().' especialidades', route('medico.index')],
    ] as [$texto, $valor, $detalle, $enlace])
        <a href="{{ $enlace }}" class="resumen-celda">
            <span class="etiqueta">{{ $texto }}</span>
            <span class="valor num">{{ $valor }}</span>
            <span class="detalle">{{ $detalle }}</span>
        </a>
    @endforeach
</div>

<div class="row">
    <div class="col-12 col-xl-8">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h2 class="card-title">Agenda de hoy</h2>
                <a class="ml-auto small" href="{{ route('cita.index') }}">Ver agenda completa</a>
            </div>
            @if($agendaHoy->isEmpty())
                <div class="empty-state">
                    <p class="mb-2">No hay citas para hoy.</p>
                    <a class="btn btn-sm btn-light" href="{{ route('cita.create') }}">Programar cita</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table tabla-compacta mb-0">
                        <thead><tr><th class="col-hora">Hora</th><th>Paciente</th><th class="d-none d-md-table-cell">Motivo</th><th class="d-none d-md-table-cell">Médico</th><th>Estado</th></tr></thead>
                        <tbody>
                            @foreach($agendaHoy as $cita)
                                <tr>
                                    <td class="num">{{ $cita->fecha_hora->format('H:i') }}</td>
                                    <td><a class="font-weight-bold" href="{{ route('paciente.show', $cita->paciente) }}">{{ $cita->paciente->nombre_completo }}</a></td>
                                    <td class="d-none d-md-table-cell">{{ $cita->motivo }}</td>
                                    <td class="d-none d-md-table-cell text-muted">{{ $cita->medico->nombre }}</td>
                                    <td>@include('partials.estado-cita')</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h2 class="card-title">Actividad de citas</h2>
                <p class="leyenda ml-auto mb-0"><span class="muestra muestra-atendidas"></span>Atendidas <span class="muestra muestra-total ml-3"></span>Total</p>
            </div>
            <div class="card-body">
                @php $maxMes = max(1, $actividad->max('total')); @endphp
                <div class="grafico-columnas" role="img" aria-label="Citas por mes en los últimos seis meses">
                    @foreach($actividad as $mes)
                        <div class="columna">
                            <span class="columna-valor num">{{ $mes['total'] }}</span>
                            <div class="columna-barra" style="height: {{ max(2, round($mes['total'] / $maxMes * 100)) }}%">
                                <span class="columna-atendidas" style="height: {{ $mes['total'] ? round($mes['atendidas'] / $mes['total'] * 100) : 0 }}%"></span>
                            </div>
                            <span class="columna-etiqueta">{{ $mes['etiqueta'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h2 class="card-title">Últimos pacientes registrados</h2>
                <a class="ml-auto small" href="{{ route('paciente.index') }}">Ver listado</a>
            </div>
            @if($recientes->isEmpty())
                <div class="empty-state">Todavía no hay pacientes. <a href="{{ route('paciente.create') }}">Registre el primero</a>.</div>
            @else
                <div class="table-responsive">
                    <table class="table tabla-compacta mb-0">
                        <thead><tr><th class="col-hora">Código</th><th>Paciente</th><th>Edad</th><th class="d-none d-md-table-cell">Enfermedades</th><th class="d-none d-sm-table-cell text-right">Registro</th></tr></thead>
                        <tbody>
                            @foreach($recientes as $paciente)
                                <tr>
                                    <td class="num text-muted">{{ str_pad($paciente->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td><a class="font-weight-bold" href="{{ route('paciente.show', $paciente) }}">{{ $paciente->nombre_completo }}</a></td>
                                    <td class="num">{{ $paciente->edad }}</td>
                                    <td class="d-none d-md-table-cell text-truncate" style="max-width: 16rem">{{ $paciente->enfermedades }}</td>
                                    <td class="d-none d-sm-table-cell num text-muted text-right">{{ $paciente->created_at?->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Pacientes por edad</h2></div>
            <div class="card-body">
                @php $maxEdad = max(1, $edades->max()); @endphp
                @foreach($edades as $rango => $cantidad)
                    <div class="fila-barra">
                        <span class="fila-texto">{{ $rango }}</span>
                        <div class="barra"><span style="width: {{ round($cantidad / $maxEdad * 100) }}%"></span></div>
                        <span class="fila-valor num">{{ $cantidad }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Médicos por especialidad</h2></div>
            <div class="card-body">
                @php $maximo = max(1, $especialidades->max('medicos') ?? 1); @endphp
                @forelse($especialidades as $fila)
                    <div class="fila-barra">
                        <span class="fila-texto text-truncate">{{ $fila->especialidad }}</span>
                        <div class="barra barra-secundaria"><span style="width: {{ round($fila->medicos / $maximo * 100) }}%"></span></div>
                        <span class="fila-valor num">{{ $fila->medicos }}</span>
                    </div>
                @empty
                    <p class="text-muted mb-0">Sin médicos registrados. <a href="{{ route('medico.create') }}">Registrar médico</a>.</p>
                @endforelse
            </div>
        </div>

        @if($sinMedico > 0)
            <div class="aviso aviso-alerta mb-3"><strong>{{ $sinMedico }}</strong> {{ $sinMedico === 1 ? 'paciente no tiene' : 'pacientes no tienen' }} médico asignado.</div>
        @endif
        @if(\App\Http\Controllers\DemoController::esDemo(auth()->user()))
            <div class="aviso mb-3"><strong>Estás usando la cuenta de demostración.</strong> Puedes crear, editar y eliminar datos libremente: son ficticios y otras personas también pueden verlos.</div>
        @else
            <div class="aviso mb-3">La información de pacientes es confidencial. Utilice únicamente datos ficticios en esta demostración.</div>
        @endif
    </div>
</div>
@else
<div class="card card-body text-center py-5">
    <img src="{{ asset('images/logo.svg') }}" alt="" width="64" height="64" class="mx-auto mb-3">
    <h2 class="h4">Cuenta pendiente de autorización</h2>
    <p class="text-muted mb-0" role="status">Su cuenta está registrada y pendiente de autorización. El responsable del sistema debe habilitar su acceso clínico.</p>
    @if(app()->environment('local'))
        {{-- Solo en instalaciones locales: indica a quien instaló el proyecto cómo autorizar esta cuenta. --}}
        <div class="instrucciones-locales text-left mx-auto mt-4">
            <p class="font-weight-bold text-dark mb-1">¿Instaló el proyecto en esta computadora?</p>
            <p class="mb-2">Autorice esta cuenta ejecutando en la carpeta del proyecto:</p>
            <pre class="mb-2"><code>php artisan app:authorize-staff {{ auth()->user()->email }}</code></pre>
            <p class="mb-0 small text-muted">Luego recargue esta página. Este aviso solo aparece con <code>APP_ENV=local</code>.</p>
        </div>
    @endif
</div>
@endcan
@stop
