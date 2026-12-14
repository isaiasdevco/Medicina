@extends('adminlte::auth.login')

@section('auth_header', 'Iniciar sesión')

@section('auth_body')
    @if(config('app.demo'))
        {{-- Acceso directo para quien solo quiere conocer el sistema. --}}
        <div class="acceso-demo">
            <p class="acceso-demo-titulo">¿Quieres conocer el sistema?</p>
            <p class="acceso-demo-texto">Entra con la cuenta de demostración, sin registrarte ni usar comandos. Los datos son ficticios.</p>
            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-play mr-1" aria-hidden="true"></i> Probar con cuenta demo
                </button>
            </form>
        </div>
        <div class="separador-acceso"><span>o inicia sesión con tu cuenta</span></div>
    @endif
    @parent
@stop
