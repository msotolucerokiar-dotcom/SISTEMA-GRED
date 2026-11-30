# Revisión correctiva · Locador CSI V2

**Fecha:** 29 de noviembre de 2026 (America/Bogota). **Base:** revisión local posterior a `12e62cb`. **Estado:** lista para revisión visual y funcional; no publicada. La especificación [locador-v1.md](requirements/locador-v1.md) rige el comportamiento y el prototipo V2 orienta la presentación. No se copiaron sus datos de ejemplo.

## Deficiencias comprobadas y correcciones

La revisión encontró iconos Unicode, navegación móvil extensa, estilos ajenos al panel técnico en notificaciones y perfil, formularios del expediente acumulados y bandeja ordenada por fecha en vez de prioridad. Se unificaron las vistas del locador con un shell PHP compartido, navegación lateral y móvil compacta, iconos SVG locales, paleta Graphite & Petroleum, formularios contextuales y tarjetas legibles. La bandeja prioriza los casos urgentes. «Mis atenciones» muestra tarjetas apiladas en móvil y tabla en escritorio. Se integraron expediente, actividad, validaciones, registro por tercero, notificaciones y perfil. Los estilos están acotados a `.tech-app` para no cambiar otros roles.

La auditoría funcional encontró tres brechas: faltaban un catálogo tecnológico adicional, la clasificación por tipo desde la interfaz y la edición del código patrimonial durante una intervención. Se añadió una migración aditiva, clasificación de tipo con permiso y auditoría, y edición del código patrimonial solo por el responsable técnico activo de una solicitud abierta. Los registros SOL y las categorías históricas se conservan.

## Matriz RF-L01 a RF-L18

| RF | Estado | Evidencia / límite |
| --- | --- | --- |
| L01 | Implementado y probado | Bandeja propia, búsqueda, filtros, paginación y prioridad predeterminada; `GetTechnicianWorkspace`, `PdoAssignedRequestRepository`, `CsiOperationalFlowTest`. |
| L02 | Implementado y probado | Registro por tercero separado del solicitante, sin autoasignación; `PdoLocadorActionsTest`. |
| L03 | Implementado y probado | Tipo, categoría y prioridad sujetos a `request.classify`; auditoría de cambio de tipo; `ManagementUseCasesTest`, `PdoLocadorActionsTest`. |
| L04 | Implementado y probado | Inicio con asignación activa e historial; `PdoLocadorActionsTest`. |
| L05 | Implementado y probado | Atención rápida transaccional y notificación única; `PdoLocadorActionsTest`. |
| L06 | Implementado y probado | Avance sin transición de estado; `PdoLocadorActionsTest`. |
| L07 | Implementado y probado | Espera y reanudación con motivo e historial; `PdoLocadorActionsTest`. |
| L08 | Implementado y probado | Impedimento en historial y aviso al responsable; flujo existente y suite de integración. |
| L09 | Implementado y probado | Solución obligatoria y bloqueo por tareas abiertas; `PdoTaskRepositoryTest`. |
| L10 | Implementado y probado | Cancelación por permiso específico, motivo y auditoría; `CsiOperationalFlowTest`, `PdoLocadorActionsTest`. |
| L11 | Implementado y probado | Reapertura por permiso específico, conserva solución previa; `PdoLocadorActionsTest`. |
| L12 | Implementado y probado | Supervisión explícita, delegación, devolución, reenvío y validación; `PdoTaskRepositoryTest`. La regla de tareas al reasignar sigue provisional. |
| L13 | Implementado y probado | Lista y cifra de tareas por validar; `PdoTaskRepositoryTest`. Falta captura con tareas reales aisladas. |
| L14 | Implementado y probado | Actividad personal limitada a eventos propios; `PdoTaskRepositoryTest`. |
| L15 | Implementado y probado | Avisos por destinatario y estado leído/no leído; `PdoLocadorActionsTest`; captura de un aviso real. |
| L16 | Implementado y probado | Código patrimonial opcional al registrar y durante atención autorizada; `PdoLocadorActionsTest`. |
| L17 | Implementado y probado | Expediente, adjuntos, historial y notas internas restringidas; `CsiOperationalFlowTest`, `PdoLocadorActionsTest`. |
| L18 | Implementado y probado | Cuatro métricas con solicitudes y tareas diferenciadas; `CsiOperationalFlowTest`; capturas 375–1440 px. |

## Cambios y pruebas

Archivos centrales: `public/assets/technician-workspace.css`, `technician-forms.css`, `technician-workspace.js`, vistas `technician-*`, parciales `technician-shell-*`, `technician-nav.php`, `technician-icons.php`, `notifications.php`, `profile.php`, `PdoAssignedRequestRepository.php`, `PdoManagementRepository.php`, `public/index.php` y `database/migrations/014_technology_categories.sql`. Las pruebas nuevas se integran en `PdoLocadorActionsTest` y `ManagementUseCasesTest`.

`docker compose exec -T app composer test`: **56 pruebas, 814 aserciones, 0 fallos** con PHPUnit 11.5.57 y PHP 8.3.36. [Salida guardada](evidencias-locador-v2/phpunit-correctivo-2026-11-29.txt). `npm.cmd run build:assets`, `php -l` de las vistas y repositorios modificados, `git diff --check` y `php bin/migrate.php`: correctos.

## Evidencia visual y límites

Las [capturas correctivas](evidencias-locador-v2/capturas-correctivas/) proceden del sitio local autenticado, con los datos existentes y sin ejemplos inventados. Se revisaron 375, 768, 1024 y 1440 px en el panel; a 375 px, expediente, actividad, validaciones, mis atenciones, notificaciones y perfil. No se observó desbordamiento horizontal del documento; se inspeccionaron además tarjetas, bandeja, navegación y formularios. Las capturas muestran solicitudes pendientes y una notificación recibida.

**Limitación de evidencia:** la base local no contiene un conjunto aislado de atenciones en curso, en espera y tareas de practicantes que permita fotografiar todos los estados solicitados sin introducir datos persistentes artificiales. Las transiciones se verificaron con registros temporales que las pruebas de integración eliminan al terminar. Quedan pendientes capturas de esos estados en un entorno de ensayo separado. Esto no equivale a una aprobación institucional del flujo ni de las decisiones provisionales P01–P09.

## Correcciones posteriores a la auditoría (`c4aa1d3`)

1. **Autorización por recurso en `/csi/requests` y `/csi/attachments`:** `request.classify` ya no habilita la bandeja global `/csi/requests`, el acceso a solicitudes ajenas o sin asignar (`/csi/requests/{code}`), ni la descarga global de evidencias (`/csi/attachments/{id}`). Cuando el locador posee únicamente `request.classify`, solo puede consultar y clasificar expedientes con asignación vigente a su cuenta; `/csi/attachments/{id}` queda restringido a `request.view_all`, manteniendo `/technician/attachments/{id}` para las asignaciones propias. El enlace de navegación «Supervisión» solo se muestra con `request.view_all` o `request.assign`.
2. **Atención rápida sin duplicación:** la solución (`solution`) y la modalidad (`mode`) siguen siendo obligatorias dentro de una transacción atómica, mientras que el diagnóstico (`observation`) pasa a ser opcional cuando no aporta detalle técnico adicional.
3. **Atención progresiva con modalidad:** el flujo `/technician/requests/{code}/progress` permite registrar o actualizar `service_mode` (`in_person` / `remote`) sin exigir texto redundante al registrar la solución.
4. **Visibilidad de Validaciones:** el módulo y enlace «Tareas por validar» (`/technician/validations`) y sus acciones se muestran y autorizan únicamente cuando el usuario tiene `request.view_assigned` junto con `request.delegate`, una relación de supervisión activa en `intern_supervision` o tareas pendientes bajo su responsabilidad.
5. **Pendiente para el panel del Responsable CSI (sin rediseño en esta fase):** durante el desarrollo del panel del Responsable CSI se deberá corregir el flujo antiguo de registro por terceros asociado a `POST /requests` para alinearlo con la diferenciación explícita entre solicitante y registrador, canal de origen y sin autoasignación implícita. No se modificó dicho panel en esta intervención.
