# Locador CSI V2 · implementación técnica y verificación

**Fecha:** 29 de noviembre de 2026. **Estado:** implementación local para revisión, sin validación institucional y sin publicación a GitHub. La fuente normativa es [locador-v1.md](requirements/locador-v1.md); el HTML V2 solo orienta la presentación. La base local tenía solicitudes SOL previas y se conservaron.

**Resultado ejecutado:** PHPUnit 11.5.57 y PHP 8.3.36: **55 pruebas, 806 aserciones, 0 fallos**. La salida final se conserva en [phpunit-2026-11-29.txt](evidencias-locador-v2/phpunit-2026-11-29.txt). `npm.cmd run build:assets` finalizó correctamente. La primera ejecución detectó una expectativa antigua del texto «Técnico asignado»; se actualizó al texto visible «Responsable de atención asignado» y se repitió la suite.

## Mapa de requisitos

| RF | Implementación y cambio | Archivos principales | Verificación |
| --- | --- | --- | --- |
| RF-L01 | Bandeja propia con búsqueda, estados, orden de prioridad y paginación | `GetTechnicianWorkspace`, `PdoAssignedRequestRepository`, `technician-dashboard.php` | `CsiOperationalFlowTest`, suite HTTP |
| RF-L02 | Registro por tercero con identidad de solicitante y registrador, canal y oficina; sin autoasignación | `CreateRequestForOther`, `PdoRequestRepository`, `technician-request-new.php` | `PdoLocadorActionsTest` |
| RF-L03 | Clasificación y prioridad por permiso existente; códigos internos P1–P4 conservados | `PdoManagementRepository`, migración 008 | `CsiOperationalFlowTest` |
| RF-L04 | Inicio solo con asignación vigente y evento histórico | `PdoAssignedRequestRepository`, `UpdateAssignedRequest` | `PdoTaskRepositoryTest`, `PdoLocadorActionsTest` |
| RF-L05 | Atención rápida transaccional, sin duración inventada | `RecordTechnicianAction`, `PdoAssignedRequestRepository` | `PdoLocadorActionsTest` |
| RF-L06 | Avance opcional sin cambio de estado | `RecordTechnicianAction`, parcial `technician-actions.php` | `PdoLocadorActionsTest` |
| RF-L07 | Espera motivada y reanudación registradas | `PdoAssignedRequestRepository`, migración 011 | `PdoLocadorActionsTest` |
| RF-L08 | Impedimento comunicado mediante historial y aviso al CSI | `PdoAssignedRequestRepository`, migración 011 | suite de transiciones; revisar recepción manual |
| RF-L09 | Resolución con solución, bloqueo por tareas abiertas, aviso e historial | `PdoAssignedRequestRepository`, `PdoTaskRepository` | `PdoTaskRepositoryTest` |
| RF-L10 | Cancelación provisional por permiso y motivo; sin eliminación | `RecordTechnicianAction`, migración 010 | `CsiOperationalFlowTest` verifica rechazo sin permiso |
| RF-L11 | Reapertura provisional por permiso y motivo; conserva soluciones anteriores | `PdoAssignedRequestRepository`, migración 010 | `PdoLocadorActionsTest` |
| RF-L12 | Supervisión explícita, delegación autorizada, devolución, reenvío y validación | migraciones 012–013, `PdoTaskRepository`, `csi-intern-supervision.php` | `PdoTaskRepositoryTest` |
| RF-L13 | Consulta y cifra de tareas por validar según asignación y supervisión vigentes | `PdoTaskRepository`, `technician-validations.php`, `PdoAssignedRequestRepository` | suite; comprobar interfaz con tareas reales |
| RF-L14 | Actividad propia con resumen sin acceso al expediente tras reasignación | `PdoAssignedRequestRepository`, `technician-activity.php` | `PdoTaskRepositoryTest` |
| RF-L15 | Avisos a destinatarios autorizados; enlaces existentes; aviso de devolución | migraciones 006, 011, 013 y parcial de campana | `PdoLocadorActionsTest`, `PdoTaskRepositoryTest`; comprobar interfaz manual |
| RF-L16 | Código patrimonial opcional en registro por tercero | migración 008, `CreateRequestForOther` | `PdoLocadorActionsTest` |
| RF-L17 | Expediente, evidencias y notas internas separadas | `PdoInsightsRepository`, `technician-request-detail.php` | `CsiOperationalFlowTest` |
| RF-L18 | Cuatro métricas conectadas a bandeja y validaciones | `PdoAssignedRequestRepository`, `technician-dashboard.php` | suite HTTP y prueba manual visual |

## Migraciones y límites

008 añade campos de trazabilidad, estado de espera y etiquetas P1–P4, sin renumerar SOL. 009 cambia la etiqueta visible del rol sin cambiar `technician`. 010 añade permisos diferenciados, sin concederlos automáticamente al locador. 011 y 013 agregan avisos. 012 modela supervisión y devolución. Cada archivo es una migración nueva; el ejecutor aplica transacciones. La reasignación aún cancela tareas abiertas según la regla previa (P08). No se implementan cierre formal, SLA, informes contractuales ni inventario.

## Pruebas reproducibles

Desde la raíz: `docker compose exec -T app composer test`, `docker compose exec -T app php -l public/index.php`, `npm run build:assets`.

## Verificación visual y responsive

Se revisó el panel real a 375, 768, 1024 y 1440 px, sin desbordamiento horizontal del documento. También se revisaron a 375 px el expediente, validaciones, actividad, búsqueda sin resultados, texto largo, registro por tercero y supervisión; el registro por tercero se comprobó además a 1440 px. El enlace para saltar al contenido recibió foco por teclado y mostró contorno visible de 3 px. Las capturas están en [capturas](evidencias-locador-v2/capturas/). Se corrigió el ajuste de palabras largas en títulos de solicitudes. El formulario de registro por tercero exige permiso; una cuenta sin él recibe 403. Los datos de las capturas provienen de la base local, no del prototipo. La aprobación institucional sigue pendiente.
