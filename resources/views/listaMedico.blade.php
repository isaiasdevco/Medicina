@extends('adminlte::page')
@section('title', 'Médicos')
@section('content_header')<h1>Médicos</h1>@stop
@section('content')
@include('partials.alerts')
<div class="d-flex flex-wrap align-items-center mb-3 toolbar">
    <a href="{{ route('medico.create') }}" class="btn btn-primary">Registrar médico</a>
    @include('partials.search', ['action' => route('medico.index'), 'label' => 'Buscar por nombre o especialidad', 'busqueda' => $busqueda])
</div>
@if($busqueda)
    <p class="text-muted">{{ $medicos->total() }} {{ $medicos->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $busqueda }}».</p>
@endif
<div class="card">
<div class="table-responsive">
<table class="table table-hover mb-0">
    <thead><tr><th class="col-hora">Código</th><th>Nombre y apellido</th><th>Especialidad</th><th>Pacientes asignados</th><th class="text-right">Acciones</th></tr></thead>
    <tbody>
    @forelse($medicos as $medico)
        <tr>
            <td class="num text-muted">{{ str_pad($medico->id, 4, '0', STR_PAD_LEFT) }}</td>
            <th scope="row" class="text-dark">{{ $medico->nombre }}</th>
            <td>{{ $medico->especialidad }}</td>
            <td>
                @if($medico->pacientes_count > 0)
                    <a href="{{ route('paciente.index', ['q' => $medico->nombre]) }}">{{ $medico->pacientes_count }} {{ $medico->pacientes_count === 1 ? 'paciente' : 'pacientes' }}</a>
                @else
                    <span class="text-muted">Ninguno</span>
                @endif
            </td>
            <td><div class="acciones">
                <a class="btn btn-sm btn-light" href="{{ route('medico.edit', $medico) }}">Editar</a>
                <form method="POST" action="{{ route('medico.delete', $medico) }}" onsubmit="return confirm('¿Eliminar este médico?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit" @disabled($medico->pacientes_count > 0) @if($medico->pacientes_count > 0) title="Reasigne sus pacientes antes de eliminarlo" @endif>Eliminar</button>
                </form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty-state">
            <p class="mb-0">{{ $busqueda ? 'No hay médicos que coincidan con la búsqueda.' : 'No hay médicos registrados.' }}</p>
        </td></tr>
    @endforelse
    </tbody>
</table>
</div>
</div>
{{ $medicos->links() }}
@stop
