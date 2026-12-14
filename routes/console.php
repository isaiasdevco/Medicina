<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('app:authorize-staff {email} {--revoke}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (! $user) {
        $this->error('No existe una cuenta con ese correo. Regístrela primero.');

        return 1;
    }
    $user->is_staff = ! $this->option('revoke');
    $user->save();
    $this->info($user->is_staff ? 'Acceso clínico autorizado.' : 'Acceso clínico revocado.');

    return 0;
})->purpose('Autorizar o revocar acceso clínico desde una consola de confianza');

Artisan::command('app:demo {--email=demo@medicina.test : Correo de la cuenta de demostración}', function () {
    if (app()->isProduction()) {
        $this->error('Este comando solo está disponible fuera de producción.');

        return 1;
    }
    $email = (string) $this->option('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('El correo indicado no es válido.');

        return 1;
    }

    // Contraseña aleatoria en cada ejecución: nunca queda escrita en el código ni en la base en texto plano.
    $password = Str::password(16, symbols: false);
    $user = User::firstOrNew(['email' => $email]);
    $user->fill(['name' => $user->name ?: 'Personal de demostración', 'password' => $password]);
    $user->is_staff = true;
    $user->save();

    $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

    $this->newLine();
    $this->info('Demostración lista. Datos ficticios cargados y cuenta autorizada.');
    $this->table(['Correo', 'Contraseña'], [[$email, $password]]);
    $this->line('Guarde la contraseña: no se vuelve a mostrar. Ejecute el comando de nuevo para generar otra.');

    return 0;
})->purpose('Crear una cuenta autorizada y datos ficticios para revisar el proyecto en local');
