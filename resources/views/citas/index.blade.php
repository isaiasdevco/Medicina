@extends('adminlte::page')
@section('title', 'Agenda de citas')
@section('content_header')
    <div class="encabezado">
        <div>
            <h1>Agenda de citas</h1>
            <p class="subtitulo">{{ isset($filtros['fecha']) ? 'Citas del '.\Illuminate\Support\Carbon::parse($filtros['fecha'])->translatedFormat('l j \d\e F') : 'Próximas citas desde hoy' }}</p>
        </div>
        <a href="{{ route('cita.create') }}" class="btn btn-primary">Programar cita</a>
    </div>
@stop
@section('content')
@include('partials.alerts')
<form method="GET" action="{{ route('cita.index') }}" class="filtros card card-body">
    <div class="form-row align-items-end">
        <div class="form-group col-sm-6 col-lg-3 mb-lg-0">
            <label for="fecha">Día</label>
            <input type="date" id="fecha" name="fecha" class="form-control" value="{{ $filtros['fecha'] ?? '' }}">
        </div>
        <div class="form-group col-sm-6 col-lg-3 mb-lg-0">
            <label for="estado">Estado</label>
            <select id="estado" name="estado" class="form-control">
                <option value="">Todos</option>
                @foreach(\App\Models\Cita::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(($filtros['estado'] ?? '') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group col-sm-6 col-lg-3 mb-sm-0">
            <label for="medico">Médico</label>
            <select id="medico" name="medico" class="form-control">
                <option value="">Todos</option>
                @foreach($medicos as $medico)
                    <option value="{{ $medico->id }}" @selected((int) ($filtros['medico'] ?? 0) === $medico->id)>{{ $medico->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3 d-flex" style="gap: .5rem">
            <button class="btn btn-primary flex-grow-1" type="submit">Filtrar</button>
            <a class="btn btn-light" href="{{ route('cita.index', ['fecha' => today()->format('Y-m-d')]) }}">Hoy</a>
            @if(array_filter($filtros))<a class="btn btn-light" href="{{ route('cita.index') }}">Limpiar</a>@endif
        </div>
    </div>
</form>

<div class="card">
    @if($citas->isEmpty())
        <div class="empty-state">
            <p class="mb-2">No hay citas para mostrar.</p>
            <a href="{{ route('cita.create') }}" class="btn btn-sm btn-light">Programar cita</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table tabla-compacta tabla-agenda mb-0">
                <thead>
                    <tr><th class="col-hora">Hora</th><th>Paciente</th><th>Motivo</th><th>Médico</th><th>Estado</th><th class="text-right"><span class="sr-only">Acciones</span></th></tr>
                </thead>
                @foreach($citas->groupBy(fn ($cita) => $cita->fecha_hora->format('Y-m-d')) as $dia => $delDia)
                    @php $fechaDia = \Illuminate\Support\Carbon::parse($dia); @endphp
                    <tbody>
                        <tr class="fila-dia">
                            <th colspan="6" scope="rowgroup">
                                <span class="agenda-fecha">{{ ucfirst($fechaDia->translatedFormat('l j \d\e F')) }}</span>
                                @if($fechaDia->isToday())<span class="marca-hoy">Hoy</span>@endif
                                <span class="agenda-total">{{ $delDia->count() }} {{ $delDia->count() === 1 ? 'cita' : 'citas' }}</span>
                            </th>
                        </tr>
                        @foreach($delDia as $cita)
                            <tr class="{{ $cita->estado === 'cancelada' ? 'fila-cancelada' : '' }}">
                                <td class="num">{{ $cita->fecha_hora->format('H:i') }}</td>
                                <td><a class="font-weight-bold" href="{{ route('paciente.show', $cita->paciente) }}">{{ $cita->paciente->nombre_completo }}</a></td>
                                <td>{{ $cita->motivo }}</td>
                                <td class="text-muted">{{ $cita->medico->nombre }}</td>
                                <td>@include('partials.estado-cita')</td>
                                <td>
                                    <div class="acciones">
                                        @if($cita->estado === 'programada')
                                            <form method="POST" action="{{ route('cita.estado', $cita) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="estado" value="atendida">
                                                <button class="btn btn-sm btn-light" type="submit">Marcar atendida</button>
                                            </form>
                                        @endif
                                        <a class="btn btn-sm btn-light" href="{{ route('cita.edit', $cita) }}">Editar</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    @endif
</div>
{{ $citas->links() }}
@stop
