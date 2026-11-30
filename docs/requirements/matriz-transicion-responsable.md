# Matriz de transición — panel del Responsable CSI

Base: main c6e4301, auditoría estática previa. Estado: propuesta de trabajo; ninguna fila implica implementación nueva. Prioridad C = crítica, A = alta, M = media. Validar cada brecha con la versión local antes de modificar. Conservar pruebas, datos y comportamiento del locador salvo cambio expresamente definido.

| ID | Acción | Cambio / criterio | RF | Prioridad |
|---|---|---|---|---|
| R01 | Corregir | Registrar por terceros en flujo del ingeniero, reutilizando caso de uso existente. | R02 | C |
| R02 | Corregir | Separar waiting, in_progress y submitted; contadores y enlaces coherentes. | R01,R09,R16 | C |
| R03 | Agregar | Vista de impedimentos y coordinación dentro de Solicitudes. | R08,R09 | A |
| R04 | Actualizar | Tipo, categoría y prioridad en clasificación y filtros. | R03,R04,R05 | A |
| R05 | Modificar | Decisiones por gravedad/antigüedad y razones múltiples. | R04 | A |
| R06 | Agregar | Registro, clasificación y asignación combinados opcionalmente. | R02,R03 | A |
| R07 | Integrar | Mis atenciones del ingeniero con flujo técnico reutilizado. | R10 | A |
| R08 | Agregar | Registro retrospectivo autorizado sin duplicar flujo. | R11 | A |
| R09 | Agregar | Fecha efectiva distinta de registro, opcional si desconocida. | R11,R19 | A |
| R10 | Actualizar | Supervisión, estados de tareas y validaciones propias/globales. | R15,R16 | A |
| R11 | Modificar provisional | Transferencia explícita de tareas; eliminar cancelación automática indiscriminada solo tras definir tratamiento seguro. | R14,R15 | A |
| R12 | Agregar | Protección ante baja, cambio de rol y supervisiones pendientes; disponibilidad separada. | R13,R14,R21 | C |
| R13 | Definir | Autoasignación limitada (P), separar de asignación global. | R12,R24 | C |
| R14 | Sustituir | Etiquetas de demora 48h por antigüedad sin actividad, sin atribuir incumplimiento. | R01,R09 | A |
| R15 | Perfeccionar | Historial global y personal con filtros servidor y paginación. | R17,R18 | A |
| R16 | Corregir | Reportes por evento, cohorte y autor; exportaciones coherentes. | R19,R20 | A |
| R17 | Actualizar | Expediente con campos y eventos de Locador V2, instrucciones internas. | R07,R08 | A |
| R18 | Incorporar provisional | Catálogos básicos, desactivación sin pérdida histórica. | R25 | M |
| R19 | Incorporar | Oficina de usuario al crear/editar; alta delegada limitada y recuperación segura. | R21,R22,R23 | A |
| R20 | Sustituir | Identidad anterior por Graphite & Petroleum. | NFR | A |
| R21 | Consolidar | Layout compartido y componentes genéricos, no duplicar lógica. | NFR | A |
| R22 | Quitar de interfaz | Pestañas inoperantes, filtros redundantes de equipo pequeño, acceso duplicado a supervisión. | R01,R15 | M |
| R23 | Incorporar | Tipografías locales licenciadas y SVG consistente. | NFR | M |
| R24 | Verificar | Responsive, accesibilidad, autorización, notificaciones y regresión del locador. | R26,NFR | A |

## Orden de implementación propuesto

A. Fundamentos: registro por terceros, clasificación, expedientes, permisos y migraciones compatibles. B. Operación: disponibilidad, intervención propia, retrospectiva, autoasignación provisional, impedimentos e instrucciones. C. Continuidad y equipo: transferencia, supervisión, tareas, usuarios y recuperación. D. Información: historial paginado, métricas y reportes. E. Interfaz: centro de control, navegación compartida, módulos y estados responsive; pruebas de integración cruzada y evidencia. La especificación prevalece sobre interfaces antiguas. Prototipo y prompt de implementación todavía no forman parte de este paquete.

## Fuera de alcance / diferido

Agenda y reprogramación formal, formatos oficiales de informes, inventario y Patrimonio, compras, activos, mantenimiento autónomo, integración AnyDesk, monitoreo de redes, geolocalización, SLA, autorregistro público y ranking de personal. No eliminar registros históricos ni funciones ya válidas por ocultar elementos de navegación redundantes.
