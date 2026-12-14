<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    // Término de búsqueda opcional (?q=) compartido por los listados.
    protected function searchTerm(Request $request): ?string
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        return trim((string) $request->query('q')) ?: null;
    }
}
