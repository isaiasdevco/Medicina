<?php

namespace App\Http\Controllers;

use App\Models\Paciente;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Acceso con un clic a la cuenta de demostración, para revisar el sistema sin usar la terminal.
 * Solo existe cuando APP_DEMO=true; la cuenta trabaja con datos ficticios compartidos.
 */
class DemoController extends Controller
{
    public const EMAIL = 'demo@medicina.test';

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('app.demo'), 404);

        $user = User::firstOrNew(['email' => self::EMAIL]);
        if (! $user->exists) {
            // La contraseña es aleatoria y nadie la conoce: a esta cuenta solo se entra con el botón.
            $user->fill(['name' => 'Cuenta de demostración', 'password' => Str::password(32)]);
        }
        $user->is_staff = true;
        $user->save();

        if (Paciente::doesntExist()) {
            Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Si venía de una página protegida (por ejemplo, la agenda), vuelve a ella.
        return redirect()->intended(route('home'))->with('success', 'Bienvenido a la demostración. Todos los datos son ficticios.');
    }

    public static function esDemo(?User $user): bool
    {
        return $user !== null && $user->email === self::EMAIL;
    }
}
