# Cierre de implementación — Locador V1.0

**Rama:** `feature/locador-complete-v1`

**Base:** `c6e4301`

**Commit anterior de implementación:** `b0cc1b684c4d6e09eb5a5da9f0fc03b3bf18b713`
**Alcance de este cierre:** autoasignación explícita al registrar por un trabajador, corrección de terminología en informes personales, pruebas de autorización/transacción y esta matriz de implementación.

Este documento contrasta `docs/requirements/locador-v1.md` con el prompt de implementación recibido y el alcance de cierre. La especificación funcional prevalece sobre el prototipo. El prototipo contiene datos ficticios que no se copiaron. La revisión funcional y visual del solicitante fue aprobada antes del cierre definitivo.

## Estado por requisito

| ID | Función | Estado | Implementación y evidencia técnica |
| --- | --- | --- | --- |
| RF-L01 | Bandeja asignada, búsqueda, filtros, prioridad y paginación | Existente y conservada | `GetTechnicianWorkspace`, `PdoAssignedRequestRepository`, `technician-request-list.php`; pruebas de repositorio y `TechnicianFlowTest`. Los expedientes se limitan a la asignación activa. |
| RF-L02 | Registro por terceros, canal, solicitante/registrador y oficina | Existente y conservada | `CreateRequestForOther`, `PdoRequestRepository::createForOther`, `technician-request-new.php`; permiso `request.register_for_other`. La opción nueva de autoasignación exige además `request.self_assign_registered`; sin ese permiso o sin marcarla, queda pendiente para el CSI. |
| RF-L03 | Reclasificar tipo, categoría y prioridad | Existente y conservada | Rutas CSI protegidas por `request.classify`; cambios transaccionales con historial y notificación al CSI. |
| RF-L04 | Iniciar atención | Existente y conservada | `UpdateAssignedRequest` valida asignación activa, estado y autorización en servidor; guarda modalidad y evento de inicio. |
| RF-L05 | Atención rápida | Existente y conservada | Acción transaccional `quick`: inicio y solución quedan registrados como eventos separados, requiere solución y modalidad, y bloquea duplicados/tareas abiertas. |
| RF-L06 | Registrar avances | Existente y conservada | Acción `note`; historial del caso sin cambiar estado. |
| RF-L07 | Espera y reanudación | Existente y conservada | Estado real `waiting`, motivo y observación obligatorios, acciones `wait`/`resume`, historial y avisos; no se mezcla con validación de tareas. |
| RF-L08 | Impedimento y comunicación al responsable | Existente y conservada | Acción `impediment`, nota dirigida al CSI y trigger de notificación. No inicia trámites externos. |
| RF-L09 | Registrar solución | Existente y conservada | Solución obligatoria, permiso y asignación activa comprobados en servidor; bloqueada si hay tareas delegadas abiertas o por validar; el trabajador ve la solución de su solicitud. |
| RF-L10 | Cancelar con motivo | Condicionada a permisos institucionales | Permiso individual `request.cancel`, motivo, confirmación, transición terminal e historial; no se otorga por defecto al locador. |
| RF-L11 | Reabrir con motivo | Condicionada a permisos institucionales | Permiso individual `request.reopen`, motivo, conserva soluciones anteriores y requiere asignación vigente. No se otorga por defecto al locador. |
| RF-L12 | Delegar y supervisar tareas de practicantes | Existente y conservada | Supervisión explícita; listar, devolver, volver a entregar, aprobar y cancelar; historial de revisiones; restricciones de acceso a practicantes no supervisados; reasignación cancela tareas abiertas y conserva su historial. |
| RF-L13 | Consultar validaciones | Existente y conservada | `/technician/validations` y `pendingValidationFor`; el contador corresponde a tareas y la ruta verifica relación/permiso. |
| RF-L14 | Actividad propia e historial tras reasignación | Existente y conservada | `/technician/activity` consulta eventos propios. Tras reasignación permite ver el resumen del movimiento, pero no reabre el expediente ni adjuntos. |
| RF-L15 | Notificaciones | Existente y conservada | Buzón y endpoints limitados al usuario autenticado; enlaces pasan por las comprobaciones normales de acceso. |
| RF-L16 | Código patrimonial | Existente y conservada | Campo opcional en registro asistido y expediente; búsqueda por código; no representa inventario ni integra Patrimonio. |
| RF-L17 | Expediente, evidencias del solicitante y visibilidad | Existente y conservada | Expediente técnico, historial, adjuntos privados del solicitante y separación de notas internas; descarga solo con asignación activa. La carga de evidencias por el locador queda fuera por decisión P01 de la especificación. |
| RF-L18 | Resumen operativo | Existente y conservada | Mi jornada distingue pendientes, en atención, en espera y tareas por validar; Mis atenciones conserva el catálogo completo sin duplicar el flujo de detalle. |

### Cierre incorporado en esta revisión

- **Autoasignación explícita en registro asistido:** permiso nuevo/grantable `request.self_assign_registered`; el checkbox solo aparece con ese permiso. Un POST manipulado sin autorización devuelve 403. Solicitud, asignación activa y evento `assigned` se guardan en una sola transacción; el trigger de historial existente conserva las notificaciones. El comportamiento predeterminado sigue siendo “sin asignar”. Prueba añadida: `CsiOperationalFlowTest::testAssistedRegistrationSelfAssignRequiresDelegatedPermission`; la prueba previa de persistencia confirma que el registro ordinario no autoasigna.
- **Informes personales:** la consulta contiene movimientos del propio usuario, no únicamente intervenciones técnicas. La interfaz y el CSV/PDF los identifican como “movimientos/actividad”; mantienen por separado el total de eventos y las solicitudes diferentes. No se incluyen expedientes completos posteriores a reasignaciones.

## Decisiones y límites explícitos

| Tema | Estado de cierre |
| --- | --- |
| Preseleccionar al único locador disponible | **Bloqueado por disponibilidad no representada en esta rama.** “Cuenta activa” no demuestra disponibilidad operativa. La rama `revision/responsable-csi-v1` agrega `users.is_available` y una experiencia para gestionarla; esta rama no presume que los locadores activos estén disponibles ni selecciona uno arbitrariamente. Resolverlo al integrar la gestión de disponibilidad. |
| Evidencias técnicas propias del locador | Fuera de alcance por P01: se consultan las evidencias adjuntas por el trabajador. No se añadió una segunda carga de archivos. |
| Cierre formal, cancelación y reapertura | Condicionados a permisos expresos; el cierre formal fue añadido de modo opt-in para locadores. La política debe confirmarse institucionalmente antes de conceder esos permisos. |
| SLA, vencimientos, reportes contractuales, inventario, mantenimiento programado, WhatsApp automático y aplicación nativa | Fuera del alcance aprobado; no se generaron métricas, integraciones ni datos ficticios. |
| Tipografía | Inter Variable se sirve localmente desde `public/assets/fonts`; el build copia el archivo WOFF2 latino y la licencia OFL 1.1 desde `@fontsource-variable/inter`. |
| WCAG 2.2 AA / responsive | Foco visible, teclado, semántica y reglas responsive comprobados. La vista autenticada se revisó en Chrome a 320, 375, 768, 1024, 1280 y 1440 px; no se produjo desbordamiento horizontal. |

## Migraciones y compatibilidad con Responsable CSI V1

El ejecutor `MigrationRunner` registra el **nombre completo del archivo** en `schema_migrations.filename`, ordena cada directorio lexicográficamente y aplica cada archivo dentro de una transacción. El prefijo numérico no es una clave única.

- `015_locador_completion.sql` y `015_responsable_csi_foundations.sql` tienen nombres distintos y no agregan columnas homónimas. La migración de Responsable agrega `requests.effective_at`, disponibilidad y otros permisos; Locador agrega `request_history.occurred_at`, snapshots y permisos de su flujo.
- La rama Responsable usa `request.self_assign` para tomar casos elegibles de una bandeja general. Locador usa el permiso más restringido `request.self_assign_registered`, exclusivo de la solicitud que el usuario acaba de registrar. No se deben fusionar estos permisos: conceder el segundo no debe habilitar el primero. La migración Locador es independiente e idempotente.
- `request.record_retroactive` y `request.retrospective` son operaciones distintas: registrar un evento/intervención anterior frente a registrar una solicitud ya realizada. No fusionar permisos por similitud nominal.
- `request_history.occurred_at` es la fecha efectiva de un evento; `requests.effective_at` es la fecha efectiva de una solicitud. No duplican el dato ni se deben copiar entre columnas.
- Los triggers Locador y Responsable tienen nombres distintos. En la integración, revisar que ambos sigan activos y que los avisos de una misma acción no se dupliquen.
- La intersección exacta de archivos modificados entre esta rama y `revision/responsable-csi-v1` es: `public/index.php`, `ChangeUserPermission`, `CreateRequestForOther`, `AssignedRequestRepository`, `PdoAssignedRequestRepository`, `PdoInsightsRepository`, `history-action-labels.php`, `technician-nav.php` y `technician-activity.php`. Además, al integrar deberán reconciliarse las áreas relacionadas aunque no estén en esa intersección exacta: `RequestRepository`/`PdoRequestRepository` de Locador con las asignaciones y disponibilidad de Responsable, además de las vistas y controladores relacionados. No se hizo merge. Conservar el gate por asignación activa y el permiso separado.
- Antes de integrar en una base que haya aplicado alguna rama, ejecutar primero un respaldo y revisar `schema_migrations`; no borrar ni renombrar entradas. Aplicar las migraciones faltantes con el runner normal y verificar triggers/constraints en una copia de la base. No se inspeccionó ni modificó una base de producción.

## Comprobaciones reproducibles

Verificación realizada el 1 de diciembre de 2026 en un stack de pruebas aislado de la base local persistente del usuario:

- Docker Engine 29.8.2; contenedores PHP 8.3.37 y PostgreSQL 16.15.
- PHPUnit 11.5.57: **58 pruebas, 864 aserciones, 0 fallas** (`composer test`). Incluye la prueba de autorización/transacción de autoasignación.
- `npm run build:assets`: correcto, incluida la generación de los recursos locales de Inter. npm muestra únicamente su aviso conocido de `caniuse-lite` desactualizado.
- `docker compose config --quiet` en la configuración normal y la de prueba aislada: correcto.
- Lint de PHP sobre `src`, `public`, `tests` y `bin`: sin errores de sintaxis.
- Instalación limpia aplicada a una base PostgreSQL de pruebas nueva. También se simuló el upgrade desde las migraciones 001–014 equivalentes a `main`: se aplicaron `015_locador_completion.sql` y `016_locador_self_assignment.sql`; un registro y su evento de historial insertados antes del upgrade permanecieron después (1 solicitud y 1 evento). El permiso `request.self_assign_registered` quedó registrado.
- Chrome autenticado: rutas de jornada revisadas a 320, 375, 768, 1024, 1280 y 1440 px; sin overflow horizontal. Menú móvil y menú de notificaciones abren; sin errores JavaScript ni respuestas HTTP fallidas.
- La comprobación visual utilizó una cuenta y registros sintéticos en la base aislada. No se añadieron datos personales, capturas ni credenciales al repositorio.

La base persistente del entorno local no se utilizó para ejecutar PHPUnit ni se borró. El stack aislado puede detenerse sin eliminar sus volúmenes.

Desde la raíz del repositorio, con Docker Engine iniciado y un `.env` ya configurado (no sobrescribir uno existente):

```powershell
docker compose up --build -d
docker compose ps
docker compose exec -T app composer migrate
npm ci
npm run build:assets
docker compose exec -T app composer test
```

Acceso y recorrido:

1. Abrir <http://localhost:8080/> e iniciar con una cuenta institucional creada por el Responsable CSI; no hay credenciales demo en esta entrega.
2. Un Responsable CSI con `user.manage_roles` abre `/csi/users`, concede a la cuenta Locador `request.register_for_other` y, solo si la política lo autoriza, `request.self_assign_registered`.
3. El Locador abre `/technician/requests/new`, registra a un trabajador. Sin marcar “Asignarme esta solicitud”, verificar que quede pendiente/sin asignar. Con `request.self_assign_registered`, marcarlo y comprobar que la solicitud aparece en Mis atenciones, que hay una única asignación activa y que el historial/notificación registra la asignación.
4. Revocar `request.self_assign_registered`; comprobar que desaparece la opción y que el POST manipulado devuelve 403. Revocar también `request.register_for_other` y comprobar 403 en la ruta.
5. Para probar informes personales, el Responsable concede `report.personal`; abrir `/technician/reports`, combinar filtros y descargar CSV/PDF. Comparar “movimientos” con “solicitudes diferentes”.
6. En expediente: iniciar atención, registrar avance, esperar y reanudar; probar atención rápida; registrar solución y comprobarla desde la cuenta trabajadora. Repetir con una tarea de practicante abierta para comprobar el bloqueo de solución.
7. Para pruebas de cierre/reapertura/cancelación y fecha retrospectiva, conceder solo el permiso puntual correspondiente; verificar la razón, historial y restricción tras revocación.
8. Ejecutar comprobaciones responsive a 320, 375, 768, 1024, 1280 y 1440 px, además de teclado/foco, vacíos, errores y textos largos.

## Entrega e integración

La rama de trabajo es `feature/locador-complete-v1`. Tras la aprobación del solicitante, se integra en `main` mediante avance rápido cuando sea posible y se publica sin force-push. La rama `revision/responsable-csi-v1` permanece separada; la compatibilidad entre ambas se documenta arriba y no implica integrar todo su alcance.
