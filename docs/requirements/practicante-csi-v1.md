# Requisitos funcionales — Practicante CSI V1

**Fase:** V2, Fase 3. **Base:** `1dfece87752518a70e2f5ef03299cfe31e015eca`. **Estado:** implementación técnica de esta rama; pendiente de validación institucional.
**Origen y límite:** requisitos derivados de la experiencia observada por una practicante de la GRED y de la solicitud de Fase 3. No constituyen una política institucional formal ni una definición general de prácticas preprofesionales.

El panel conserva participaciones técnicas sencillas vinculadas a solicitudes de soporte y facilita la supervisión. No administra asistencia, horas, calendarios, proyectos, informes universitarios ni actividades ajenas a solicitudes.

## Historias y criterios de aceptación

| ID | Requisito | Criterios de aceptación |
|---|---|---|
| RF-P01 | Inicio especializado con tareas pendientes, correcciones, validaciones y actividad reciente. | Los conteos se obtienen de las tareas propias; el estado vacío se explica; cada enlace abre la lista o la participación correspondiente. |
| RF-P02 | Consultar tareas propias, organizadas por estado, con filtros sencillos. | El listado y filtro de estado se limitan al ID autenticado; incluye `returned` como corrección pendiente; el filtro se puede limpiar. |
| RF-P03 | Consultar detalle contextual autorizado. | Muestra solicitud, instrucciones, responsable, estado, fechas persistidas, notas y archivos autorizados; no permite consultar casos ajenos. |
| RF-P04 | Registrar el trabajo propio y enviarlo a validación. | Reutiliza `SubmitTaskWork`; exige una descripción breve, CSRF y estados permitidos; el backend atribuye el envío al practicante autenticado. |
| RF-P05 | Corregir y reenviar tareas devueltas. | Presenta la observación del supervisor y permite reenvío únicamente desde `returned`; se conserva el flujo ordinario. |
| RF-P06 | Consultar historial propio de participaciones. | Enumera cambios y observaciones vinculados a tareas propias, con autor y fecha real de registro; no abre historial de otras solicitudes. |
| RF-P07 | Reutilizar notificaciones, perfil y ayuda existentes. | El layout ofrece notificaciones internas, perfil, salida y ayuda mediante rutas/componentes vigentes; no añade un centro paralelo. |
| RF-P08 | Registrar y validar trabajo verificado por el supervisor cuando se comunicó verbalmente. | Responsable CSI o locador con `request.delegate` puede identificar practicante y solicitud, dejar descripción y registrar la verificación con su identidad y hora reales. El caso debe seguir abierto, la asignación vigente y la supervisión activa. No se registra `submitted_at`; el historial distingue la modalidad y la notificación usa el mecanismo de validación existente. Se rechazan duplicados. |
| RF-P09 | Registrar a varios practicantes en una solicitud con participaciones individuales. | Cada registro conserva un practicante, una nota y un supervisor; dos practicantes pueden participar en el mismo caso. No existe grupo de trabajo ni gestión de equipo de practicantes. |
| RF-P10 | Mantener una experiencia responsive coherente con el Design System. | Utiliza tokens, Inter local y componentes del producto; navegación y formularios responden a 320, 375, 768, 1024, 1280 y 1440 px; foco y texto de estado son perceptibles. |

## Reglas técnicas de autorización

- El practicante solo puede leer y modificar trabajo de sus tareas propias; los adjuntos siguen la comprobación de propietario existente.
- La entrega ordinaria atribuye actor y `submitted_at` al practicante. Una verificación verbal se atribuye al supervisor en `approved_by` y en el historial; `submitted_at` permanece nulo.
- El registro supervisado requiere permiso de delegación vigente, solicitante autenticado activo, solicitud `pending` o `in_progress`, responsable actualmente asignado, practicante activo y relación de supervisión no revocada con el responsable del caso.
- Para el Locador, además, el usuario debe ser el responsable técnico asignado. Responsable CSI opera por su ruta y permiso propios, y solo para un practicante supervisado por quien mantiene la asignación vigente.
- Se conserva la serialización por bloqueo de la fila de solicitud y se rechaza una participación ya existente de ese practicante en ese caso. Sin migraciones: se reutilizan `request_tasks`, `request_history`, notificaciones y el estado `approved`.
- No se cambia el bloqueo que impide resolver solicitudes con tareas pendientes ni se habilita cambio de tareas terminales.

## Límites y validación pendiente

No se afirma aprobación de política institucional, cumplimiento integral WCAG, despliegue productivo ni validación con una muestra de practicantes. La duración de una actividad, asistencia, horas y supervisión formal permanecen fuera del sistema. Consultar decisiones abiertas en [`registro-decisiones-v2.md`](../registro-decisiones-v2.md).
