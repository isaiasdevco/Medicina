@extends('adminlte::page')
@section('title', 'Ficha de '.$paciente->nombre_completo)
@section('content_header')
    <nav aria-label="Ruta de navegación">
        <ol class="breadcrumb bg-transparent p-0 mb-2 small">
            <li class="breadcrumb-item"><a href="{{ route('paciente.index') }}">Pacientes</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $paciente->nombre_completo }}</li>
        </ol>
    </nav>
@stop
@section('content')
@include('partials.alerts')
@php
    $proxima = $paciente->citas->where('estado', 'programada')->where('fecha_hora', '>=', now())->sortBy('fecha_hora')->first();
@endphp
<div class="card ficha-cabecera">
    <div class="ficha-titulo">
        @include('partials.avatar', ['paciente' => $paciente, 'size' => 64])
        <div class="flex-grow-1 min-w-0">
            <p class="ficha-expediente num">Expediente {{ str_pad($paciente->id, 4, '0', STR_PAD_LEFT) }}</p>
            <h1 class="ficha-nombre">{{ $paciente->nombre_completo }}</h1>
        </div>
        <div class="d-flex flex-wrap" style="gap: .5rem">
            <a class="btn btn-primary" href="{{ route('cita.create', ['paciente' => $paciente->id]) }}">Programar cita</a>
            <a class="btn btn-light" href="{{ route('paciente.edit', $paciente) }}">Editar</a>
            <a class="btn btn-light" href="{{ route('paciente.pdf', $paciente) }}">Descargar PDF</a>
        </div>
    </div>
    <dl class="ficha-datos">
        <div><dt>Edad</dt><dd class="num">{{ $paciente->edad }} años</dd></div>
        <div><dt>Nacimiento</dt><dd class="num">{{ $paciente->fecha_nacimiento->format('d/m/Y') }}</dd></div>
        <div><dt>Grupo sanguíneo</dt><dd class="num">{{ $paciente->grupo_sanguineo ?: '—' }}</dd></div>
        <div><dt>Teléfono</dt><dd class="num">{{ $paciente->telefono ?: '—' }}</dd></div>
        <div><dt>Alergias</dt><dd>{{ $paciente->alergias ? 'Sí' : 'No registradas' }}</dd></div>
    </dl>
</div>

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Información clínica</h2></div>
            <div class="card-body">
                <dl class="dato-lista mb-0">
                    <dt>Enfermedades</dt>
                    <dd>{{ $paciente->enfermedades }}</dd>
                    <dt>Alergias</dt>
                    <dd>
                        @forelse(array_filter(explode(', ', (string) $paciente->alergias)) as $alergia)
                            <span class="etiqueta-dato etiqueta-alergia">{{ $alergia }}</span>
                        @empty
                            <span class="text-muted">Sin alergias registradas</span>
                        @endforelse
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h2 class="card-title">Historial de citas</h2>
                <span class="ml-auto small text-muted">{{ $paciente->citas->count() }} {{ $paciente->citas->count() === 1 ? 'cita' : 'citas' }}</span>
            </div>
            @if($paciente->citas->isEmpty())
                <div class="empty-state">
                    <p class="mb-2">Este paciente todavía no tiene citas.</p>
                    <a class="btn btn-sm btn-light" href="{{ route('cita.create', ['paciente' => $paciente->id]) }}">Programar la primera</a>
                </div>
            @else
                <ol class="linea-tiempo">
                    @foreach($paciente->citas as $cita)
                        <li class="linea-tiempo-item estado-borde-{{ $cita->estado }}">
                            <div class="d-flex flex-wrap align-items-center" style="gap: .5rem">
                                <strong class="text-dark num">{{ $cita->fecha_hora->format('d/m/Y H:i') }}</strong>
                                @include('partials.estado-cita')
                                <a class="ml-auto small" href="{{ route('cita.edit', $cita) }}">Editar</a>
                            </div>
                            <div>{{ $cita->motivo }} <span class="text-muted">· {{ $cita->medico->nombre }}</span></div>
                            @if($cita->notas)<p class="nota mb-0">{{ $cita->notas }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Próxima cita</h2></div>
            <div class="card-body">
                @if($proxima)
                    <p class="proxima-fecha mb-1">{{ $proxima->fecha_hora->translatedFormat('l j \d\e F') }}</p>
                    <p class="mb-1">{{ $proxima->fecha_hora->format('H:i') }} · {{ $proxima->medico->nombre }}</p>
                    <p class="text-muted mb-0">{{ $proxima->motivo }}</p>
                @else
                    <p class="text-muted mb-0">Sin citas programadas.</p>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Médicos asignados</h2></div>
            <ul class="list-group list-group-flush">
                @forelse($paciente->medicos as $medico)
                    <li class="list-group-item">
                        <div class="text-dark">{{ $medico->nombre }}</div>
                        <div class="small text-muted">{{ $medico->especialidad }}</div>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Sin asignación</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="card-body d-flex align-items-center" style="gap: 1rem">
                <img src="{{ route('paciente.qr', $paciente) }}" alt="Código QR que enlaza a la ficha PDF protegida" width="96" height="96">
                <p class="mb-0 text-muted small">El código QR abre la ficha PDF. Solo el personal autorizado con sesión iniciada puede verla.</p>
            </div>
        </div>
    </div>
</div>
@stop
