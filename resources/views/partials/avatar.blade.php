@php $size = $size ?? 48; @endphp
@if($paciente->url)
    <img src="{{ route('paciente.photo', $paciente) }}" alt="Fotografía de {{ $paciente->nombre_completo }}" class="avatar" width="{{ $size }}" height="{{ $size }}" loading="lazy">
@else
    <span class="avatar avatar-iniciales" style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * .36) }}px" aria-hidden="true">{{ mb_strtoupper(mb_substr($paciente->nombre, 0, 1).mb_substr($paciente->apellido, 0, 1)) }}</span>
@endif
