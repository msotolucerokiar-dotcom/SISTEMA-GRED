# Auditoría Correctiva Final — Panel Responsable CSI V1

**Rama:** `revision/responsable-csi-v1` (base auditada `11e71897878b3e4789cc3c465d5cec8ed7634cd0`)  
**Estado:** Correcciones funcionales, de UI, persistencia, auditoría y pruebas completadas. **No fusionada con `main`** hasta auditoría independiente.  
**Suite PHPUnit final:** `OK (61 tests, 985 assertions)` (PHP 8.3.36, PHPUnit 11.5.57). Evidencia completa en [phpunit-auditoria-2026-11-30.txt](evidencias-responsable-v1/phpunit-auditoria-2026-11-30.txt).  
**Compilación frontend:** `npm.cmd run build:assets` ejecutado sin errores (`app.css` y activos GSAP).  
**Formato de diff:** `git diff --check` sin errores de espacios en blanco.

---

## 1. Correcciones críticas y altas (Correcciones 1–3)

### Corrección 1 (Crítica) — Reasignación y transferencia segura de tareas abiertas
- **Hallazgo:** `PdoManagementRepository::assign()` y `PdoManagementRepository::manage()` cancelaban silenciosamente tareas abiertas cuando se reasignaba una solicitud sin política explícita.
- **Causa:** `cancelOpenTasksForReassignment()` ejecutaba cancelación automática sin exigir una decisión registrada del responsable.
- **Solución:**
  - Se reemplazó por `applyTaskTransferPolicy()` en [PdoManagementRepository.php](../src/Infrastructure/Persistence/PdoManagementRepository.php).
  - La reasignación ordinaria (`assign` / `manage`) cuando existen tareas abiertas (`assigned`, `submitted`, `returned`) **se bloquea** (`HTTP 409`) si no se indica una política explícita (`keep_if_valid`, `transfer_supervisor`, `cancel_with_reason`).
  - `cancel_with_reason` exige `reason` no vacío (`>= 5` caracteres) en servidor y registra el motivo en auditoría/historial.
  - Se actualizó [ManagementRepository.php](../src/Domain/Support/ManagementRepository.php), [AssignRequest.php](../src/Application/Support/AssignRequest.php), [public/index.php](../public/index.php) y [csi-request-detail.php](../src/Presentation/Views/csi-request-detail.php) para mostrar la advertencia de tareas abiertas y seleccionar política explícita en `#asignar-responsable` y `#gestion-combinada`.
- **Pruebas:** `PdoTaskRepositoryTest`, `ResponsableCsiFlowTest::testFinalAuditCorrectionsSafeReassignmentWorkloadAndUiWiring`.

### Corrección 2 (Crítica) — Cálculos de carga de trabajo en equipo y resumen
- **Hallazgo:** `manager-team.php` restaba `$waiting` de `$inProgress` (`$inProgress - $waiting`) y vinculaba `En espera` a `validation=pending`; `manager-workload.php` excluía `waiting` del total activo.
- **Causa:** Confusión entre el estado de solicitud `waiting` (impedimento) y las tareas pendientes de validación (`submitted`).
- **Solución:**
  - En [manager-team.php](../src/Presentation/Views/partials/manager-team.php) se eliminó la resta `$inProgress - $waiting` y se vinculó la columna `En espera` a `status=$waitingStatusId` (`waiting`).
  - En [manager-workload.php](../src/Presentation/Views/partials/manager-workload.php) se incluyó `$waiting` en `$total = $pending + $inProgress + $waiting` y en la barra/leyenda.
- **Pruebas:** `CsiManagementFlowTest`, `ResponsableCsiFlowTest::testFinalAuditCorrectionsSafeReassignmentWorkloadAndUiWiring`.

### Corrección 3 (Alta) — Eliminación de juicio no aprobado de SLA / demora de 48 h
- **Hallazgo:** La interfaz calificaba las solicitudes sin movimiento reciente de 48 h como `"Solicitudes con demora"` o incumplimiento.
- **Causa:** Etiquetado previo sin respaldo normativo institucional en `locador-v1.md` / `responsable-csi-v1.md`.
- **Solución:** Se convirtió en indicador informativo neutral (`"Sin actualización (48 h)"` / `"sin actualización durante 48 horas"`) en [manager-team.php](../src/Presentation/Views/partials/manager-team.php), [manager-workload.php](../src/Presentation/Views/partials/manager-workload.php) y [csi-request-list.php](../src/Presentation/Views/csi-request-list.php).
- **Pruebas:** `CsiManagementFlowTest`, `ResponsableCsiFlowTest::testFinalAuditCorrectionsSafeReassignmentWorkloadAndUiWiring`.

---

## 2. Conexión UI de extremo a extremo (Sección 4)

- **4.1 Autoasignación y disponibilidad propia:** Enlace visible `Tomar solicitudes` (condicionado por `request.self_assign`) en [technician-nav.php](../src/Presentation/Views/partials/technician-nav.php) y formulario de disponibilidad propia en [technician-available.php](../src/Presentation/Views/technician-available.php) conectado a `POST /csi/team/availability` (`return_to=available`).
- **4.2 Registro retrospectivo:** Accesible desde la lista/navegación hacia `/csi/requests/retrospective` (`request.retrospective`).
- **4.3 Alta delegada de trabajador:** Enlace visible `Registrar trabajador` (condicionado por `user.create_worker`) en [technician-nav.php](../src/Presentation/Views/partials/technician-nav.php) hacia `/technician/users/new`, pasando `$user->id` como `createdBy`.
- **4.4 Disponibilidad de equipo en UI:** Formulario inline en [manager-team.php](../src/Presentation/Views/partials/manager-team.php) conectado a `POST /csi/team/availability`.
- **4.5 Transferencia desde expediente:** Selector de política explícita de tareas en [csi-request-detail.php](../src/Presentation/Views/csi-request-detail.php) al reasignar.
- **4.6 Administración completa en `csi-users.php`:** Se habilitaron las pestañas reales `/csi/users?tab=catalog` (alta, edición `operation=update` y activación/desactivación no destructiva de oficinas y categorías) y `/csi/users?tab=audit` (consulta de `user_admin_audit`), además del selector de `Oficina` y formulario `Restablecer acceso` en [csi-users.php](../src/Presentation/Views/csi-users.php).

---

## 3. Trazabilidad de estados, actividad y auditoría administrativa (Sección 5)

- **5.1 Estados de tarea diferenciados:** `returned` se muestra explícitamente como `Devuelta para corrección` con filtro propio y distinción frente a `assigned`, `submitted`, `approved` y `cancelled` en [manager-team.php](../src/Presentation/Views/partials/manager-team.php) y separación entre `Mis validaciones` y `Seguimiento global`.
- **5.2 Historial ampliado:** Se ampliaron etiquetas y descripciones en [manager-follow-up.php](../src/Presentation/Views/partials/manager-follow-up.php) para `quick_started`, `note`, `internal_note`, `support_note`, `wait`, `impediment`, `resume`, `retrospective_resolved`, `self_assigned`, `task_returned`, `task_resubmitted`, `tasks_transferred`, `tasks_kept`, `asset_recorded`, `cancel` y `reopen`.
- **5.3 Auditoría administrativa (`user_admin_audit`):**
  - Nueva migración aditiva [018_responsable_csi_audit_and_continuity.sql](../database/migrations/018_responsable_csi_audit_and_continuity.sql) que añade `users.created_by` (`ON DELETE SET NULL`) y la tabla `user_admin_audit` (`actor_id`, `target_user_id`, `operation`, `result`, `details`, `created_at`) sin almacenar contraseñas.
  - Registro efectivo en [PdoUserAdministrationRepository.php](../src/Infrastructure/Persistence/PdoUserAdministrationRepository.php) (`user_created`, `user_access_updated`, `password_reset`) y en [public/index.php](../public/index.php) (`supervision_granted`, `supervision_revoked`, `area_created`, `area_updated`, `area_toggled`, `category_created`, `category_updated`, `category_toggled`).

---

## 4. Verificación en navegador y limitaciones pendientes

- **Verificación en navegador (`375, 768, 1024, 1440 px`):** Bloqueada en este entorno porque Chrome DevTools MCP devolvió `Could not find DevToolsActivePort for chrome at C:\Users\maizl\AppData\Local\Google\Chrome\User Data\DevToolsActivePort (ENOENT)`. No se modificaron datos reales de producción ni se eludieron controles de autenticación.
- **Pasos para verificación manual:** Iniciar Chrome con depuración remota (`chrome://inspect/#remote-debugging`), iniciar sesión como Responsable CSI en `http://127.0.0.1:8080` y validar `/dashboard`, `/dashboard?section=team`, `/csi/users?tab=catalog`, `/csi/users?tab=audit`, `/csi/requests/{code}` y `/technician/available` en `375`, `768`, `1024` y `1440 px`.
- **Decisiones institucionales pendientes (`P`/`D`):** Confirmación definitiva de políticas de autoasignación (`request.self_assign`), alta delegada (`user.create_worker`), política preferida de transferencia de tareas abiertas y formatos oficiales de reportes.
