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