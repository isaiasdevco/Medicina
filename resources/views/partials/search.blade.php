<form method="GET" action="{{ $action }}" class="form-inline flex-grow-1 search-form" role="search">
    <label for="q" class="sr-only">{{ $label }}</label>
    <div class="input-group w-100">
        <input type="search" id="q" name="q" class="form-control" maxlength="100" placeholder="{{ $label }}" value="{{ $busqueda }}">
        <div class="input-group-append">
            <button class="btn btn-light" type="submit"><i class="fas fa-search" aria-hidden="true"></i><span class="sr-only">Buscar</span></button>
            @if($busqueda)
                <a class="btn btn-light" href="{{ $action }}">Limpiar</a>
            @endif
        </div>
    </div>
</form>
