@extends('adminlte::page')
@section('title', 'Pacientes')
@section('content_header')<h1>Pacientes</h1>@stop
@section('content')
@include('partials.alerts')
<div class="d-flex flex-wrap align-items-center mb-3 toolbar">
    <a href="{{ route('paciente.create') }}" class="btn btn-primary">Registrar paciente</a>
    @include('partials.search', ['action' => route('paciente.index'), 'label' => 'Buscar por nombre, enfermedad, alergia o médico', 'busqueda' => $busqueda])
    <a href="{{ route('paciente.export', array_filter(['q' => $busqueda])) }}" class="btn btn-light ml-lg-auto"><i class="fas fa-file-csv mr-1" aria-hidden="true"></i> Exportar CSV</a>
</div>
@if($busqueda)
    <p class="text-muted">{{ $pacientes->total() }} {{ $pacientes->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $busqueda }}».</p>
@endif
<div class="card">
<div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr><th class="col-hora">Código</th><th>Paciente</th><th>Nacimiento</th><th>Alergias</th><th>Enfermedades</th><th>Médicos y especialidades</th><th class="text-right">Acciones</th></tr></thead>
        <tbody>
        @forelse($pacientes as $paciente)
            <tr>
                <td class="num text-muted">{{ str_pad($paciente->id, 4, '0', STR_PAD_LEFT) }}</td>
                <th scope="row" class="font-weight-normal">
                    <div class="d-flex align-items-center">
                        @include('partials.avatar', ['paciente' => $paciente, 'size' => 30])
                        <a class="ml-2 font-weight-bold text-nowrap" href="{{ route('paciente.show', $paciente) }}">{{ $paciente->nombre }} {{ $paciente->apellido }}</a>
                    </div>
                </th>
                <td class="text-nowrap"><span class="num">{{ $paciente->fecha_nacimiento->format('d/m/Y') }}</span><div class="small text-muted">{{ $paciente->edad }} años</div></td>
                <td>
                    @forelse(array_filter(explode(', ', (string) $paciente->alergias)) as $alergia)
                        <span class="etiqueta-dato etiqueta-alergia">{{ $alergia }}</span>
                    @empty
                        <span class="text-muted" title="Sin alergias registradas">—</span>
                    @endforelse
                </td>
                <td>{{ $paciente->enfermedades }}</td>
                <td>@forelse($paciente->medicos as $medico)<div>{{ $medico->nombre }} <span class="text-muted">· {{ $medico->especialidad }}</span></div>@empty Sin asignación @endforelse</td>
                <td>
                    <div class="acciones">
                        <a class="btn btn-sm btn-light" href="{{ route('paciente.show', $paciente) }}">Ver ficha</a>
                        <a class="btn btn-sm btn-light" href="{{ route('paciente.edit', $paciente) }}">Editar</a>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Más acciones para {{ $paciente->nombre }}"><i class="fas fa-ellipsis-h" aria-hidden="true"></i></button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="{{ route('paciente.pdf', $paciente) }}">Descargar PDF</a>
                                <a class="dropdown-item" href="{{ route('paciente.qr', $paciente) }}" target="_blank" rel="noopener noreferrer">Ver código QR</a>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="{{ route('paciente.delete', $paciente) }}" onsubmit="return confirm('¿Eliminar este paciente y su fotografía? Esta acción no se puede deshacer.')">
                                    @csrf @method('DELETE')
                                    <button class="dropdown-item text-danger" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty-state">
                <p class="mb-0">{{ $busqueda ? 'No hay pacientes que coincidan con la búsqueda.' : 'No hay pacientes registrados.' }}</p>
            </td></tr>
        @endforelse
        </tbody>
    </table>
</div>
</div>
{{ $pacientes->links() }}
@stop
@section('js')
    {{-- El menú de acciones se posiciona fijo para que la tabla con desplazamiento no lo recorte. --}}
    <script>$('.acciones [data-toggle="dropdown"]').dropdown({ popperConfig: { positionFixed: true } });</script>
@stop
