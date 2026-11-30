# Implementación Responsable CSI V1 — Informe y trazabilidad

**Rama:** `revision/responsable-csi-v1` (base `main` `c6e4301445fd02757d192486df6bc89270b7cb4e`)  
**Estado:** Implementación funcional, de seguridad e integración completada para revisión técnica. **No equivale a aprobación institucional**; las decisiones provisionales (`P`, `D`) conservan control por permisos explícitos y reglas conservadoras hasta confirmación de la GRED Lambayeque.  
**Resultado PHPUnit final (post-auditoría correctiva):** `OK (61 tests, 985 assertions)` (PHP 8.3.36, PHPUnit 11.5.57). Salida auténtica en [phpunit-auditoria-2026-11-30.txt](evidencias-responsable-v1/phpunit-auditoria-2026-11-30.txt). Informe de auditoría correctiva en [responsable-csi-v1-auditoria-correctiva.md](responsable-csi-v1-auditoria-correctiva.md).  
**Compilación frontend:** `npm.cmd run build:assets` correcto (`app.css` + GSAP).

---

## 1. Control por incrementos (A–E)

| Incremento | Alcance | Estado | Commit |
|---|---|---|---|
| Preparación | Rama `revision/responsable-csi-v1`, baseline PHPUnit (`56 tests, 833 assertions`), lectura de especificaciones | Completado | — |
| A | Fundamentos y gestión de solicitudes (`RF-R02–R07, R24; R01, R04–R06, R13, R17`) | Completado | `b8137ee` |
| B | Operación y colaboración (`RF-R08–R13, R26; R03, R07–R09, R13–R14`) | Completado | `7bc1abe` |
| C | Continuidad, equipo y administración (`RF-R14–R16, R21–R25; R10–R13, R18–R19, R22`) | Completado | `e758801` |
| D | Actividad, indicadores y reportes (`RF-R01, R17–R20; R02, R05, R15–R16`) | Completado | `53891fe` |
| E | Interfaz aprobada, integración, regresión y publicación (`RF-R01–R26; R20–R24`) | Completado (verificación navegador pendiente por `DevToolsActivePort`) | Commit final en `revision/responsable-csi-v1` |

---

## 2. Matriz de requisitos (RF-R01–R26)

| ID | Requisito | Estado | Implementación y pruebas |
|---|---|---|---|
| RF-R01 | Centro de control global | Implementado y probado | `manager-dashboard.php`, `PdoInsightsRepository::waitingImpediments`, decisiones con razones múltiples; `CsiManagementFlowTest` |
| RF-R02 | Registro por terceros | Implementado y probado | `/csi/requests/new`, `CreateRequestForOther`, `csi-request-new.php`, token anti-duplicado; `ResponsableCsiFlowTest::testIncrementA...` |
| RF-R03 | Clasificación y asignación combinadas | Implementado y probado | `/csi/requests/new` y `/csi/requests/{code}/manage` atómicos; `ResponsableCsiFlowTest::testIncrementA...` |
| RF-R04 | Bandeja de decisiones | Implementado y probado | `PdoInsightsRepository::attentionNeeded` incluye `request_type IS NULL`, orden `P1–P4` + antigüedad; `CsiManagementFlowTest`, `ResponsableCsiFlowTest` |
| RF-R05 | Gestión de solicitudes | Implementado y probado | `RequestFilters` (`type`, `channel`, `missing_type`), `csi-request-list.php` (`Por decidir`, `En espera`), retorno con contexto |
| RF-R06 | Asignación y reasignación | Implementado y probado | `AssignRequest`, `PdoManagementRepository::assign` y `manage` con motivo opcional/explícito e historial |
| RF-R07 | Expediente de supervisión | Implementado y probado | `PdoManagementRepository::find`, `csi-request-detail.php` con campos V2 (`origin_channel`, `registered_by_name`, `asset_code`, `service_mode`, `effective_at`, `solution`) y valores desconocidos explícitos |
| RF-R08 | Comunicación y apoyo | Implementado y probado | `POST /csi/requests/{code}/support`, `recordSupportNote` sin cambiar estado ni autoría; `ResponsableCsiFlowTest::testIncrementB...` |
| RF-R09 | Impedimentos | Implementado y probado | `waiting` separado de `submitted` en `technicianWorkload()`, `waitingImpediments()`, `POST /csi/requests/{code}/resume`; `PdoTaskRepositoryTest`, `ResponsableCsiFlowTest` |
| RF-R10 | Atenciones propias | Implementado y probado | Enlace `Mis atenciones` en `manager-sidebar-nav.php` reutilizando flujo técnico y `POST /csi/requests/{code}/take` |
| RF-R11 | Registro retrospectivo autorizado | Implementado y probado | `/csi/requests/retrospective`, `RegisterRetrospectiveRequest` (`request.retrospective`), fecha efectiva no futura, detección de duplicados; `ResponsableCsiFlowTest::testIncrementB...` |
| RF-R12 | Autoasignación (P) | Implementado y probado | `/technician/available` y `/take` (`request.self_assign` deshabilitado por defecto), vista mínima sin notas ni adjuntos, adquisición atómica `409`; `ResponsableCsiFlowTest::testIncrementB...` |
| RF-R13 | Disponibilidad | Implementado y probado | `users.is_available`, `availability_note`, `POST /csi/team/availability` separado de `is_active`; `ResponsableCsiFlowTest::testIncrementB...` |
| RF-R14 | Continuidad y transferencia (P) | Implementado y probado | Bloqueo de baja/cambio de rol con pendientes (`has_pending_work`), `POST /csi/team/transfer` con política explícita de tareas; `ResponsableCsiFlowTest::testIncrementC...` |
| RF-R15 | Supervisión de practicantes | Implementado y probado | Bloqueo de revocación con tareas abiertas en `PdoTaskRepository::changeSupervision`, `pendingValidationGlobal()`; `ResponsableCsiFlowTest::testIncrementC...` |
| RF-R16 | Gestión de tareas | Implementado y probado | `allTasksForManager`, `countTasksForManager` con filtros estado/practicante/supervisor/fechas; `PdoTaskRepositoryTest`, `ResponsableCsiFlowTest` |
| RF-R17 | Actividad del CSI | Implementado y probado | `/csi/activity` paginado con filtros servidor (`search`, `event`, `actor`, `from`, `to`); `ResponsableCsiFlowTest::testIncrementD...` |
| RF-R18 | Historial del locador | Implementado y probado | `/technician/activity` paginado (`personalActivityPaginated`) y filtrado en servidor sin límite de 50 y sin reabrir expedientes reasignados; `ResponsableCsiFlowTest::testIncrementD...` |
| RF-R19 | Reportes operativos | Implementado y probado | `PdoInsightsRepository::operationalReport` separa cohorte por registro, eventos por fecha `America/Lima` y actividad por actor real; `ResponsableCsiFlowTest::testIncrementD...` |
| RF-R20 | Exportación | Implementado y probado | `/csi/reports.csv` (protección contra fórmulas `=+-@`) y `/csi/reports.pdf` autorizados por `report.view`; `CsiManagementFlowTest` |
| RF-R21 | Gestión de cuentas | Implementado y probado | Oficina (`area_id`) en alta/edición (`CreateUser`, `ChangeUserAccess`), protección de último responsable y cuenta propia; `UserCreationFlowTest` |
| RF-R22 | Alta delegada (P) | Implementado y probado | `/technician/users/new` (`user.create_worker`), servidor fuerza rol `worker` activo; `ResponsableCsiFlowTest::testIncrementC...` |
| RF-R23 | Recuperación de acceso | Implementado y probado | `POST /csi/users/{id}/reset-password`, `must_change_password = TRUE`, incremento de `session_version` revocando sesiones activas; `ResponsableCsiFlowTest::testIncrementC...` |
| RF-R24 | Administración de permisos | Implementado y probado | `ChangeUserPermission::GRANTABLE`, separación `request.assign` vs `request.self_assign`, autorización por recurso en `/csi/requests` y `/csi/attachments` |
| RF-R25 | Catálogos básicos (P) | Implementado y probado | `/csi/catalog/areas` y `/csi/catalog/categories` (`catalog.manage`) con alta y desactivación no destructiva; `ResponsableCsiFlowTest::testIncrementC...` |
| RF-R26 | Notificaciones | Implementado y probado | Migración 016 (`support_note`, `retrospective_resolved`, `self_assigned`) sin duplicados; `PdoNotificationRepositoryTest`, `ResponsableCsiFlowTest` |

---

## 3. Reglas de negocio (RN01–RN13), transición (R01–R24) y regresión Locador (RF-L01–L18)

- **RN01–RN13:** Todas las reglas verificadas (separación solicitante/registrador/responsable/autor, estados SQL preservados, `waiting` distinto de `submitted`, solución obligatoria sin aprobación rutinaria, fecha efectiva opcional no futura, `request.assign` reservado al responsable por defecto, transferencia conservadora provisional, disponibilidad independiente de `is_active`, migraciones aditivas `015–017` sin pérdida de registros `SOL`/`CSI`, transacciones y CSRF/autorización servidor).
- **R01–R24:** Cubiertos en los incrementos A–E; los controles de vista se unifican bajo `manager-v1.css` (Graphite & Petroleum `#222B2B`, `#164E4A`, `#287D76`, `#DDE8E4`, `#F4F5F2`).
- **Regresión Locador V2 (`RF-L01–L18`):** Todas las pruebas previas (`CsiOperationalFlowTest`, `TechnicianFlowTest`, `PdoLocadorActionsTest`, `PdoTaskRepositoryTest`, `PdoAssignedRequestRepositoryTest`, `SessionRevocationTest`) pasan tras la integración (`60 tests, 947 assertions`).

---

## 4. Migraciones agregadas

- [015_responsable_csi_foundations.sql](../database/migrations/015_responsable_csi_foundations.sql): `requests.effective_at`, `users.is_available`, `users.availability_note`, permisos `request.self_assign`, `request.retrospective`, `user.create_worker`, `catalog.manage`.
- [016_responsable_notifications.sql](../database/migrations/016_responsable_notifications.sql): trigger `notify_responsable_action()` para `support_note`, `retrospective_resolved` y `self_assigned`.
- [017_responsable_csi_continuity_and_catalogs.sql](../database/migrations/017_responsable_csi_continuity_and_catalogs.sql): `users.session_version` para revocación inmediata de sesiones tras restablecimiento de contraseña.
- [018_responsable_csi_audit_and_continuity.sql](../database/migrations/018_responsable_csi_audit_and_continuity.sql): `users.created_by` y tabla `user_admin_audit` para trazabilidad administrativa sin almacenar contraseñas.

---

## 5. Limitaciones pendientes y decisiones provisionales

1. **Verificación visual en vivo (`375, 768, 1024, 1440 px`):** El subagente `browser` (`chrome_devtools` MCP) no pudo conectarse a Chrome en este entorno (`DevToolsActivePort` ENOENT) y no se utilizaron credenciales reales ni alteración de datos persistentes. La verificación responsive y de accesibilidad visual en navegador queda pendiente de ejecutar con depuración remota de Chrome activa (`chrome://inspect/#remote-debugging`).
2. **Decisiones institucionales pendientes (`P`/`D`):** Alcance definitivo de autoasignación (`request.self_assign`), alta delegada (`user.create_worker`), política de transferencia de tareas abiertas (`transfer_supervisor` vs `keep_if_valid` vs `cancel_with_reason`), catálogos oficiales y formatos institucionales de reportes PDF/CSV.
3. **Permiso `request.assign`:** Mantiene su alcance global explícito reservado al `csi_manager` por defecto; no se concede automáticamente al locador.
