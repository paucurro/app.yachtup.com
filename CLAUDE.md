Proyecto: Partes de trabajo para reparación náutica

App web para una empresa de reparación de barcos. Los técnicos ven sus trabajos en el móvil y rellenan el parte en el barco. La oficina planifica en un calendario general. Hay una pantalla táctil fija en el taller, solo lectura. Idioma de la interfaz y del código de negocio visible: español (España). Zona horaria: Europe/Madrid.

Stack (no cambiar sin preguntar)
Laravel 13 (PHP 8.3 o superior), base de datos MySQL 8 (en local puede usarse SQLite para tests).
Inertia 3 + Vue 3.5 (Composition API, <script setup>), TypeScript, Vite.
Tailwind CSS 4 + shadcn-vue (reka-ui). Iconos Lucide.
Autenticación con Laravel Fortify (la del starter kit oficial de Vue).
Tests con Pest. Formato con Laravel Pint. Lint del front con ESLint.
PWA con vite-plugin-pwa (solo en la fase 3 para el modo sin conexión).
Fechas con dayjs en español. PDF con dompdf. Firma con signature_pad.
Instalar Laravel Boost (servidor MCP de Laravel) para que consultes la documentación de la versión exacta.
Reglas de diseño y usabilidad
Móvil primero para las pantallas del técnico; escritorio primero para las de oficina.
Objetivos táctiles de 44 px como mínimo. Una columna en móvil. Barra de acciones fija abajo en el parte.
Estilo moderno y sobrio: mucho aire, tipografía clara (Inter o Geist), esquinas redondeadas, modo claro y oscuro, buen contraste (se usa al sol en el puerto).
Estados con color y texto (nunca solo color). Estados de carga con esqueletos, errores claros en español.
Formularios con validación en servidor (Form Requests) y mensajes en español, y validación inmediata en cliente.
Nada de lógica de negocio en los componentes Vue: va en acciones o servicios de Laravel.
Convenciones de código
Un controlador fino por recurso, lógica en clases Actions o Services, validación en FormRequest, salida con Resource.
Enums de PHP para estados. Políticas (Policy) para permisos por rol.
Migraciones pequeñas y reversibles. Seeders con datos de ejemplo realistas (puertos, barcos, técnicos).
Cada funcionalidad nueva lleva test Pest (feature) antes de darla por terminada.
Commits pequeños en español con el formato fase-N: qué se hizo.
No añadas dependencias nuevas sin explicar por qué en una línea.
Roles
admin: todo, incluida la configuración.
oficina: clientes, barcos, trabajos, calendario, ausencias, facturación.
tecnico: solo sus trabajos y sus partes; calendario en lectura.
Pantalla fija: ruta pública /pantalla/{token}, solo lectura, sin login, token revocable.
Modelo de datos (propuesta inicial, se puede afinar con justificación)
users: nombre, email, rol, color (para el calendario), activo.
vehicles: nombre, matrícula, tipo.
ports: nombre, localidad, notas.
absence_types: nombre, color, blocks_assignment (bool).
absences: user_id, absence_type_id, desde, hasta, medio_dia (bool), notas.
clients: nombre/razón social, NIF, teléfono, email, dirección, factusol_code (único, para reimportar sin duplicar).
client_contacts: client_id, nombre, cargo, teléfono, email.
boats: client_id, nombre, modelo, matrícula, port_id, pantalán, amarre, tech_sheet (JSON opcional: litros de aceite, filtros, tipos de material).
job_types: nombre, color, mode (fields o free_text), fields_schema (JSON con campos: texto, número, selector, casilla; obligatorio o no).
jobs: client_id, boat_id, job_type_id, título, descripción, estado, estado_facturación, importe_facturado (opcional).
job_assignments: job_id, user_id, fecha, hora_inicio y hora_fin opcionales. Un trabajo con varios técnicos y varios días son varias filas.
reports (parte): job_id, user_id, fecha, estado (borrador, enviado, firmado), answers (JSON según el tipo de trabajo), texto_libre, firma (ruta PNG), firmado_por, pdf (ruta).
report_time_entries: report_id, tipo (desplazamiento, parada_compra, parada_comida, trabajo_in_situ), inicio, fin, vehicle_id, es_conductor.
report_materials: report_id, cantidad, descripción, origen (previsto o nuevo). Máximo 10 líneas por origen.
attachments: relación polimórfica (job o report), disco, ruta, nombre, tipo MIME, tamaño.
display_screens: nombre, token, config (vistas, segundos de rotación), activa.
Reglas de negocio
Estados del trabajo: pendiente, planificado, en curso, terminado, facturado, cobrado. Solo se avanza o se retrocede un paso desde oficina.
Al asignar un técnico a un día: si tiene una ausencia que se solapa, avisar; si el tipo de ausencia tiene blocks_assignment, bloquear (el admin puede forzar con un motivo registrado).
En un tramo de tipo desplazamiento son obligatorios vehicle_id y es_conductor.
Un parte solo puede tener un tramo abierto a la vez. Pulsar el siguiente botón cierra el anterior con la hora actual.
Las horas se pueden corregir después, pero queda registro de quién y cuándo.
Un parte firmado queda bloqueado; solo oficina puede reabrirlo.
Importación de clientes desde Excel/CSV exportado de Factusol: previsualización, mapeo de columnas, alta o actualización por factusol_code, informe de filas con error.
Fotos: reducir a 1600 px en el navegador antes de subir; permitir varias a la vez.

Decisiones tomadas (fase 0, 2026-12-17)
Base de datos: MariaDB 10.6 (Laragon), base db_yachtup_app. Los tests usan db_yachtup_app_test en MariaDB (el PHP local no tiene pdo_sqlite). No usar funciones exclusivas de MySQL 8.
Autenticación: solo login y recuperación de contraseña por email. Sin registro público, sin verificación de email, sin 2FA ni passkeys. Las cuentas las crea el admin. Un usuario inactivo no puede entrar y se le cierra la sesión si lo desactivan. Nadie borra su propia cuenta.
Tablas y columnas en inglés (users.name, ports.locality, vehicles.plate…). Los valores de los enums de negocio en español (roles admin, oficina, tecnico).
Interfaz en castellano (por defecto), inglés y alemán, con cambio de idioma al momento sin recargar. El idioma se guarda en users.locale; para invitados, sesión y luego navegador. El contenido que escriben los usuarios se guarda tal cual, sin traducir.
Traducciones: claves en inglés al estilo Laravel (__('Jobs'), $t('Jobs') en Vue). Textos propios en lang/ui/{es,de,en}.json; los del framework (validación, auth, contraseñas) en lang/ de laravel-lang (lang:update). Toda clave nueva va en es y de (hay un test que lo comprueba). Vue recibe el diccionario como prop compartida "once" por idioma.
Permisos por zona con Gates (access-office, access-admin, access-technician-area) en las rutas; el menú se construye en App\Services\NavigationBuilder con las mismas Gates. Permisos por modelo con Policies.
Rutas de negocio en español (/inicio, /trabajos, /calendario, /pantalla/{token}); nombres de ruta en inglés (jobs.index).
Lint del front: el starter kit trae Vite+ (npm run check = Oxlint + formato) en lugar de ESLint; se mantiene.
Tipografía Inter servida desde el propio build (plugin de fuentes de laravel-vite-plugin), necesario para el modo sin conexión.
Zonas táctiles: botones, inputs y selects crecen a 44 px con la variante pointer-coarse.
Trabajos: tablas work_orders (modelo WorkOrder) y work_order_assignments, porque la tabla jobs es de la cola de Laravel.
Usuarios de prueba (contraseña "password"): admin@yachtup.test, oficina@yachtup.test, tecnico@yachtup.test, lukas.becker@yachtup.test (alemán), james.walker@yachtup.test (inglés), miquel.oliver@yachtup.test (inactivo).

Decisiones tomadas (fase 1, 2026-12-18)
Fases: 3 en total. Fase 1: configuración, clientes y barcos, importación de Factusol, trabajos con planificación por días, ausencias, calendario y pantalla fija. Fase 2: Mis trabajos y parte (los tipos de trabajo ya se hicieron en la fase 1). Fase 3: facturación, modo sin conexión e informes de horas con Excel.
Puertos los gestiona oficina; la configuración (vehículos, tipos de ausencia, tipos de trabajo, pantallas) es solo del admin.
Trabajo: barco obligatorio y del mismo cliente. Código T-AAAA-NNNN con contador por año. Solo se borra si está pendiente y sin partes.
Estados: un solo campo status (pendiente, planificado, en_curso, terminado, facturado, cobrado) más los datos de factura y cobro; sin columna de estado de facturación. Automático y registrado: pendiente → planificado al asignar el primer técnico, planificado → en curso al abrir el primer parte. El resto, a mano desde oficina y de un paso.
Un técnico puede tener varios trabajos el mismo día; si las horas se solapan, aviso sin bloqueo.
Partes: uno por asignación (trabajo, técnico y día). Si un técnico va a tres barcos en un día, hace tres partes.
Calendario: filas con los técnicos activos. En la vista de día se ordenan por la hora de inicio de su primera asignación (sin hora, al final; empate por nombre); en semana, dos semanas y mes, por nombre. El técnico ve el calendario general en solo lectura.
Ausencias: las registra oficina o admin; el técnico ve las suyas. Al registrar una ausencia que pisa asignaciones, la app muestra los trabajos afectados y ayuda a reasignarlos o aplazarlos.
Festivos: tabla de festivos con los nacionales y los de Baleares de 2027, comprobados en el BOE y el BOIB. Se ven en el calendario y asignar en festivo avisa sin bloquear.
Importación de Factusol: solo XLSX (no CSV), solo clientes; los clientes que no vienen en el archivo no se tocan.
Pantalla fija: selector Día / Semana / Mes arriba, como Google Calendar, con Hoy y flechas; tras un rato sin tocarla vuelve a la vista por defecto. Muestra barco y puerto, no teléfonos ni importes.
Adjuntos: disco privado, máximo 20 MB por archivo, imágenes y PDF.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:

- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
    - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.

- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>

Fase 1 cerrada (2026-12-18)
Ausencia de medio día: nunca bloquea, solo avisa (la otra mitad se puede trabajar). Dos ausencias del mismo técnico no pueden pisarse. Un tipo de ausencia en uso no se puede borrar.
Planificación: se asigna desde la ficha del trabajo (varios técnicos, de una fecha a otra, saltando fines de semana si se quiere, máximo 62 días) o desde una celda del calendario. Los avisos se ven en vivo antes de guardar. Forzar una ausencia que bloquea: solo admin, con motivo (queda en la asignación con quién lo forzó). Un trabajo terminado, facturado o cobrado ya no se planifica.
Calendario: la semana empieza en lunes en todos los idiomas. En el móvil abre en la vista de día. Oficina ve el tipo de ausencia; el técnico ve el suyo y "Ausente" en los demás; la pantalla fija solo "Ausente".
Pantalla fija: columnas default_view e idle_seconds en lugar del JSON config (se validan mejor). Se refresca cada minuto.
Importación de Factusol: la fila de títulos se busca por sus nombres (el XLSX trae líneas de cabecera). Las filas sin código (contactos del listado extendido) se omiten. Una celda vacía nunca borra un dato. Si un email o teléfono trae varios valores, se guarda el primero. Dependencia: openspout/openspout (lee y escribe XLSX en streaming; también para el Excel de horas).

Decisiones tomadas (fase 2, 2026-12-18)
PDF del parte firmado: se genera y se guarda siempre. Al firmar, una casilla (marcada si el cliente tiene email) lo envía al email del cliente.
Materiales previstos en el trabajo (work_order_materials, máximo 10). El parte confirma los previstos usados (con la cantidad real) y añade nuevos; máximo 10 de cada origen.
Adjuntos en tabla polimórfica (trabajo o parte), disco privado, servidos por la app con permiso: oficina todo; técnico los de trabajos en los que está planificado y las fotos de sus partes.
Mis trabajos: hoy, próximos 14 días y partes por terminar (días pasados sin parte o en borrador, últimos 60 días). El parte se abre desde el día planificado y solo si el trabajo sigue abierto. Una asignación con parte ya no se mueve ni se borra; un trabajo con partes no se borra.
Estados del parte: borrador → enviado (sin firma) o firmado. El técnico edita solo el borrador; la oficina corrige (horas, materiales…) hasta que se firma. Firmar valida lo mismo que enviar: campos obligatorios, texto en tipos de texto libre, al menos un tramo y ninguno en marcha. Reabrir (oficina) vuelve a borrador y quita firma y PDF; el registro guarda quién había firmado.
Tramos: los botones solo funcionan el día del parte; el móvil manda la hora en que se pulsó (sirve para el modo sin conexión). Los tramos a mano empiezan el día del parte, no terminan en el futuro y no se solapan. Altas, correcciones y borrados a mano quedan en report_logs con antes y después.
El parte trabaja con su propia copia: los cambios van como JSON (fetch con la cookie XSRF) y la respuesta es el parte completo. Respuestas, texto y materiales se guardan solos un momento después de cada cambio.
PDF en el idioma por defecto (va al cliente). Email al cliente en cola, con el PDF adjunto. Dependencias: barryvdh/laravel-dompdf y signature_pad.

Decisiones tomadas (fase 3, 2026-12-18)
Facturación: columnas invoice_number, invoiced_on, invoiced_amount (opcional) y paid_on en work_orders. Pasar a facturado pide número y fecha; a cobrado, fecha de cobro (no anterior a la factura ni futura). Retroceder conserva los datos. Página /facturacion con pestañas Por facturar, Por cobrar y Cobrados, horas de los partes y aviso de partes sin firmar.
Informe de horas (/informes/horas, oficina): por técnico o por trabajo, mes actual por defecto, máximo un año. Solo cuentan tramos cerrados, por fecha del parte. Excel con hoja Resumen y hoja Tramos (OpenSpout).
Modo sin conexión: vite-plugin-pwa (Workbox). El service worker y el manifiesto se sirven desde la raíz (/sw.js, /manifest.webmanifest) con PwaController; la caché guarda el build, las páginas y visitas Inertia ya abiertas (red primero) y los adjuntos. En el parte, los botones de tramos y el guardado automático se guardan en localStorage sin cobertura y se envían en orden al volver; fotos, enviar y firmar necesitan conexión. Al cerrar sesión se borran cachés y cola.
