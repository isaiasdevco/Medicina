@extends('adminlte::page')
@section('title', isset($cita) ? 'Editar cita' : 'Programar cita')
@section('content_header')
    <div class="encabezado">
        <div>
            <h1>{{ isset($cita) ? 'Editar cita' : 'Programar cita' }}</h1>
            <p class="subtitulo">{{ isset($cita) ? 'Actualice los datos, el estado o las notas de atención.' : 'Asigne paciente, médico, fecha y motivo.' }}</p>
        </div>
    </div>
@stop
@section('content')
@php
    $oldText = collect(session()->getOldInput())->map(fn ($value) => is_scalar($value) ? $value : '');
    $pacienteActual = (int) ($oldText['paciente_id'] ?? ($cita->paciente_id ?? ($pacienteElegido->id ?? 0)));
    $medicoActual = (int) ($oldText['medico_id'] ?? ($cita->medico_id ?? 0));
    $fechaActual = $oldText['fecha_hora'] ?? (isset($cita) ? $cita->fecha_hora->format('Y-m-d\TH:i') : '');
@endphp
@include('partials.alerts')
@if($pacientes->isEmpty() || $medicos->isEmpty())
    <div class="aviso mb-3">Para programar una cita necesita al menos un <a href="{{ route('paciente.create') }}">paciente</a> y un <a href="{{ route('medico.create') }}">médico</a>.</div>
@endif
<div class="row"><div class="col-12 col-lg-8">
<form class="card card-body" method="POST" action="{{ isset($cita) ? route('cita.update', $cita) : route('cita.store') }}">
    @csrf
    @isset($cita) @method('PUT') @endisset
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="paciente_id">Paciente</label>
            <select id="paciente_id" name="paciente_id" class="form-control" required>
                <option value="">Seleccione un paciente</option>
                @foreach($pacientes as $paciente)
                    <option value="{{ $paciente->id }}" @selected($pacienteActual === $paciente->id)>{{ $paciente->apellido }}, {{ $paciente->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group col-md-6">
            <label for="medico_id">Médico</label>
            <select id="medico_id" name="medico_id" class="form-control" required>
                <option value="">Seleccione un médico</option>
                @foreach($medicos as $medico)
                    <option value="{{ $medico->id }}" @selected($medicoActual === $medico->id)>{{ $medico->nombre }} — {{ $medico->especialidad }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="fecha_hora">Fecha y hora</label>
            <input type="datetime-local" id="fecha_hora" name="fecha_hora" class="form-control" required value="{{ $fechaActual }}">
        </div>
        @isset($cita)
            <div class="form-group col-md-6">
                <label for="estado">Estado</label>
                <select id="estado" name="estado" class="form-control">
                    @foreach(\App\Models\Cita::ESTADOS as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($oldText['estado'] ?? $cita->estado) === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
        @endisset
    </div>
    <div class="form-group">
        <label for="motivo">Motivo de la consulta</label>
        <input id="motivo" name="motivo" class="form-control" required maxlength="255" value="{{ $oldText['motivo'] ?? ($cita->motivo ?? '') }}">
    </div>
    <div class="form-group">
        <label for="notas">Notas de atención <span class="text-muted font-weight-normal">(opcional)</span></label>
        <textarea id="notas" name="notas" class="form-control" rows="4" maxlength="2000">{{ $oldText['notas'] ?? ($cita->notas ?? '') }}</textarea>
        <small class="form-text text-muted">Diagnóstico, indicaciones o resultado de la consulta.</small>
    </div>
    <div class="d-flex flex-wrap" style="gap: .5rem">
        <button class="btn btn-primary" type="submit" @disabled($pacientes->isEmpty() || $medicos->isEmpty())>{{ isset($cita) ? 'Guardar cambios' : 'Programar cita' }}</button>
        <a href="{{ route('cita.index') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@isset($cita)
    <form method="POST" action="{{ route('cita.delete', $cita) }}" class="mb-4" onsubmit="return confirm('¿Eliminar esta cita? Esta acción no se puede deshacer.')">
        @csrf @method('DELETE')
        <button class="btn btn-link text-danger px-0" type="submit">Eliminar cita</button>
    </form>
@endisset
</div></div>
@stop
