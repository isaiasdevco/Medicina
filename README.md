# Medicina2025 · Sistema de gestión clínica

[![Pruebas](https://github.com/isaiasdevco/Medicina/actions/workflows/tests.yml/badge.svg)](https://github.com/isaiasdevco/Medicina/actions/workflows/tests.yml)

Es una aplicación web para una clínica pequeña. Permite registrar pacientes y médicos, organizar las citas del día y generar la ficha de cada paciente en PDF.

La hice como proyecto académico para practicar desarrollo web con **Laravel**. Quería algo más completo que un CRUD básico: relaciones entre tablas, validaciones, control de acceso y pruebas automáticas.

![Panel principal](docs/images/panel.jpg)

## ¿Qué se puede hacer?

- **Ver el día de un vistazo:** el panel muestra las citas de hoy, los totales y un gráfico con la actividad de los últimos meses.
- **Gestionar pacientes:** registrar, buscar, editar y eliminar pacientes. Cada uno tiene su ficha con edad, grupo sanguíneo, teléfono, alergias e historial de citas.
- **Programar citas:** elegir paciente, médico y hora. Una cita se marca como atendida o cancelada, y se le pueden añadir notas de la consulta.
- **Gestionar médicos:** con su especialidad. Un paciente puede tener varios médicos.
- **Descargar documentos:** la ficha en PDF, un código QR y el listado de pacientes en un archivo para Excel (CSV).
- **Subir una foto:** desde un archivo o con la cámara.

| Agenda de citas | Ficha del paciente |
| --- | --- |
| ![Agenda de citas](docs/images/agenda.jpg) | ![Ficha del paciente](docs/images/ficha.jpg) |

## Cómo probarlo

Necesitas **PHP 8.2 o superior**, **Composer** y **Node.js**. En Windows puedes seguir la [guía con XAMPP](docs/XAMPP.md).

```bash
git clone https://github.com/isaiasdevco/Medicina.git
cd Medicina
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan adminlte:install --only=assets --force
npm run build
php artisan serve
```

Si `php artisan migrate` pregunta si quieres crear la base de datos SQLite, responde `yes`. El comando de `adminlte` copia los estilos de la plantilla, que no se guardan en el repositorio.

Abre `http://localhost:8000` y pulsa **«Probar con cuenta demo»**. Entras directamente al sistema, sin registrarte, y se cargan pacientes, médicos y citas de ejemplo. Todos los datos son inventados.

> Si quieres usar tu propia cuenta: regístrate y luego autorízala con `php artisan app:authorize-staff tu-correo@ejemplo.com`. Por seguridad, una cuenta nueva no puede ver datos de pacientes hasta que alguien la autoriza.

## Tecnologías

- **Backend:** PHP con Laravel 12 y base de datos SQLite.
- **Interfaz:** plantillas Blade con AdminLTE (Bootstrap).
- **Documentos:** DomPDF para los PDF y Simple QrCode para los códigos QR.
- **Pruebas:** PHPUnit para la lógica y Playwright para probar en el navegador.

## Detalles que cuidé

- **Validaciones:** no se puede dar una cita en una fecha pasada, ni dos citas al mismo médico a la misma hora.
- **Datos relacionados:** no se puede borrar un médico que todavía tiene pacientes o citas. Al borrar un paciente se eliminan también sus citas y su foto.
- **Acceso:** solo el personal autorizado ve la información clínica. Las fotos y los PDF no son públicos aunque alguien tenga el enlace.
- **Idioma:** toda la interfaz y los mensajes de error están en español.
- **Pruebas:** el proyecto tiene más de 100 pruebas automáticas. Se ejecutan con:

```bash
php artisan test
```

## Más información

La [guía de instalación](docs/INSTALACION.md) explica la configuración con más detalle, las pruebas en el navegador y cómo actualizar una instalación existente.

El botón de cuenta demo se controla con `APP_DEMO` en el archivo `.env`. Está activado para que el proyecto sea fácil de revisar. Si algún día se usara con datos reales, habría que ponerlo en `false`.
