# Implementación Responsable CSI V1 — Control de avance

**Rama:** `revision/responsable-csi-v1` (base `main` `c6e4301445fd02757d192486df6bc89270b7cb4e`)  
**Estado general:** En implementación por incrementos A–E (pendiente de validación institucional).  
**Baseline PHPUnit:** `OK (56 tests, 833 assertions)` (PHP 8.3.36, PHPUnit 11.5.57).

## Control por incrementos

| Incremento | Alcance | Estado | Notas / commit |
|---|---|---|---|
| Preparación | Rama, baseline PHPUnit, lectura de especificaciones | Completado | Baseline 56/833 OK |
| A | Fundamentos y gestión de solicitudes (`RF-R02–R07, R24; R01, R04–R06, R13, R17`) | Completado | Migración 015, `/csi/requests/new`, `/manage`, filtros `type`/`channel`, expediente V2; 57/57 OK |
| B | Operación y colaboración (`RF-R08–R13, R26; R03, R07–R09, R13–R14`) | Completado | Migración 016, `waiting` separado de `submitted`, `/support`, `/resume`, `/take`, `/retrospective`, `/csi/team/availability`, `/technician/available`; `ResponsableCsiFlowTest` 2/2 (62 assertions) |
| C | Continuidad, equipo y administración (`RF-R14–R16, R21–R25; R10–R13, R18–R19, R22`) | Completado | Migración 017 (`session_version`), bloqueo de baja/revocación con pendientes, `/csi/team/transfer`, `/csi/users/{id}/reset-password`, `/technician/users/new`, `/csi/catalog/*`; 12/12 OK |
| D | Actividad, indicadores y reportes (`RF-R01, R17–R20; R02, R05, R15–R16`) | Completado | Actividad global y personal paginadas/filtradas, cohorte vs flujo por evento y autor real en `PdoInsightsRepository::operationalReport`; 4/4 (112 assertions) |
| E | Interfaz aprobada, integración, verificación responsive y publicación (`RF-R01–R26; R20–R24`) | En progreso | — |

## Matriz de requisitos (RF-R01–R26)

| ID | Requisito | Estado | Evidencia |
|---|---|---|---|
| RF-R01 | Centro de control global | Pendiente (Incremento D/E) | — |
| RF-R02 | Registro por terceros | En progreso (Incremento A) | — |
| RF-R03 | Clasificación y asignación combinadas | En progreso (Incremento A) | — |
| RF-R04 | Bandeja de decisiones | En progreso (Incremento A) | — |
| RF-R05 | Gestión de solicitudes | En progreso (Incremento A) | — |
| RF-R06 | Asignación y reasignación | En progreso (Incremento A) | — |
| RF-R07 | Expediente de supervisión | En progreso (Incremento A) | — |
| RF-R08 | Comunicación y apoyo | Pendiente (Incremento B) | — |
| RF-R09 | Impedimentos | Pendiente (Incremento B) | — |
| RF-R10 | Atenciones propias | Pendiente (Incremento B) | — |
| RF-R11 | Registro retrospectivo autorizado | Pendiente (Incremento B) | — |
| RF-R12 | Autoasignación (P) | Pendiente (Incremento B) | — |
| RF-R13 | Disponibilidad | Pendiente (Incremento B) | — |
| RF-R14 | Continuidad y transferencia (P) | Pendiente (Incremento C) | — |
| RF-R15 | Supervisión de practicantes | Pendiente (Incremento C) | — |
| RF-R16 | Gestión de tareas | Pendiente (Incremento C) | — |
| RF-R17 | Actividad del CSI | Pendiente (Incremento D) | — |
| RF-R18 | Historial del locador | Pendiente (Incremento D) | — |
| RF-R19 | Reportes operativos | Pendiente (Incremento D) | — |
| RF-R20 | Exportación | Pendiente (Incremento D) | — |
| RF-R21 | Gestión de cuentas | Pendiente (Incremento C) | — |
| RF-R22 | Alta delegada (P) | Pendiente (Incremento C) | — |
| RF-R23 | Recuperación de acceso | Pendiente (Incremento C) | — |
| RF-R24 | Administración de permisos | En progreso (Incremento A/C) | — |
| RF-R25 | Catálogos básicos (P) | Pendiente (Incremento C) | — |
| RF-R26 | Notificaciones | Pendiente (Incremento B/E) | — |
