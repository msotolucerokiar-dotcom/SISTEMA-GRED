# Product Backlog reconstruido y alineado a V2 — borrador para validación

**Corte de contraste:** 10 de diciembre de 2026, `main` `bea0fe81f3af1485dbc53929e563a35fe818cac2`. **Estado:** reconstrucción documental, no aprobación del Product Owner ni de la GRED. Las historias HU01–HU16 conservan su prioridad y sprint de origen; no se reasignaron. El código y las evidencias comprueban entregas técnicas, no planificación o aceptación institucional. La matriz de [`trazabilidad V2`](matriz-trazabilidad-funcional-v2.md) contiene cada ID funcional y su estado.

**Nota de aseguramiento:** la auditoría de Fase 6 (base `b34378bbb11e49a6a3b01d76ae1f530ea37f3513`) ejecutó la regresión completa y documentó preparación técnica con dictamen B; no reordena historias ni convierte prioridades históricas en planificación aprobada. Evidencia: [`docs/evidence/v2-phase-6-auditoria/`](evidence/v2-phase-6-auditoria/README.md).

## Historias originales y distribución

| ID | Historia del encargo inicial | Prioridad original | Sprint original | Situación observable al corte |
| --- | --- | --- | --- | --- |
| HU01 | Iniciar y cerrar sesión con credenciales y mensaje claro de error | Alta | 1 | Implementada y probada; se amplió el primer acceso con cambio de contraseña. |
| HU02 | Gestionar roles y permisos; cada usuario accede solo a lo autorizado | Alta | 1 | Implementada y ampliada con alta web, permisos individuales y rol opcional de practicante. |
| HU03 | Registrar solicitud con descripción del problema | Alta | 2 | Implementada y probada. |
| HU04 | Adjuntar evidencias con validación de tipo y tamaño | Alta | 2 | Implementada y probada; archivos privados. |
| HU05 | Generar un código único por solicitud | Alta | 2 | Implementada y probada. |
| HU06 | Consultar solicitudes y estados propios del trabajador | Alta | 2 | Implementada y probada. |
| HU07 | Visualizar todas las solicitudes desde el Responsable CSI | Alta | 3 | Implementada y probada. |
| HU08 | Clasificar por categoría y priorizar solicitudes | Alta | 3 | Implementada y probada. |
| HU09 | Asignar y reasignar solicitudes al personal técnico | Alta | 3 | Implementada y probada; conserva historial. |
| HU10 | Consultar solicitudes asignadas y evidencias como técnico | Alta | 4 | Implementada y probada. |
| HU11 | Actualizar estado: Pendiente, En atención, Solucionada, Cerrada, etc. | Alta | 4 | **Implementada con alcance y política aún por validar:** existen transiciones operativas, espera y acciones autorizadas específicas. La decisión histórica 28 quedó desactualizada respecto a las pruebas posteriores; cierre/cancelación/reapertura no constituyen política institucional aprobada. |
| HU12 | Registrar observaciones y solución como técnico | Alta | 4 | Implementada y probada. |
| HU13 | Consultar la solución registrada como trabajador | Media | 4 | Implementada y probada. |
| HU14 | Consultar historial de acciones por solicitud: quién, qué y cuándo | Media | 5 | Implementada y probada con acceso según rol. |
| HU15 | Buscar y filtrar por estado, fecha, área, categoría y responsable | Media | 5 | Implementada y probada; se añadieron filtros operativos posteriores. |
| HU16 | Reportar solicitudes registradas y atendidas con tablas, gráficos simples y CSV/PDF | Media | 5 | Implementada y probada; indicadores ampliados posteriormente. |

## Backlog V2 posterior al alcance ya implementado

La base `bea0fe81` incluye las ampliaciones históricas de Responsable CSI y Locador CSI. No se vuelven a registrar como tareas de desarrollo. Las fases V2 siguientes son **épicas propuestas**, sin prioridad, esfuerzo ni asignación a sprint hasta validación del Product Owner. Los requisitos funcionales fuente siguen en sus documentos y la matriz traza los 60 IDs HU/RF individualmente.

| Épica V2 | Alcance candidato | Fase propuesta | Estado observable al corte | Prioridad/sprint |
|---|---|---:|---|---|
| V2-E01 · Sistema visual común | Fuente única, tokens semánticos/componentes, tipografía local, catálogo, contraste y coherencia visual por rol; conservar pantallas autenticadas validadas. | 2 | Consolidación técnica completada en `feature/v2-design-system`; build, contraste, 70 pruebas y capturas autenticadas Responsable/Locador en `docs/evidence/v2-phase-2-design-system/`. No equivale a aceptación institucional. | Por priorizar/aprobar; la épica no asigna sprint real. |
| V2-E02 · Experiencia del practicante | Levantar necesidades y criterios; evaluar jornada, tareas, entregas/correcciones, historial y ayuda sin duplicar el módulo existente. | 3 | Implementación técnica y evidencia autenticada integradas en `main` (commit de fase `7deab5532c45b2878cb8ee71485ab3d6e4a153ba`); aceptación institucional de Fase 7 pendiente. | Por priorizar/aprobar. |
| V2-E03 · Autoservicio del trabajador | Validar necesidades de registro y seguimiento móvil; decidir mejoras candidatas sin asumir nuevos campos/reglas. | 4 | Implementación técnica integrada en `main` (commit de fase `28156419d63846c52d37442dfa7d626094c811fc`); evidencia en `docs/evidence/v2-phase-4-trabajador/`. Aceptación institucional de Fase 7 pendiente. | Por priorizar/aprobar. |
| V2-E04 · Integración de perfiles | Validar flujos cruzados, navegación, permisos, comunicaciones y regresión de los cuatro roles. | 5 | Fase 5 V2 completada; matriz E01–E26, regresión y evidencia visual sintética en `docs/evidence/v2-phase-5-integracion/`. Consultar historial Git para su presencia en `main`. | Por priorizar/aprobar; aceptación institucional pendiente. |
| V2-E05 · Auditoría de calidad transversal | Seguridad, privacidad, accesibilidad, responsive, rendimiento, concurrencia, errores y operación con evidencia por criterio. | 6 | Auditoría V2 integral completada técnicamente en `main` (`fbbf05eac10dec18840185ad713313493d125e41`), dictamen B condicionado; no confundirla con Fase 5 histórica de Responsable. | Por priorizar/aprobar; pendientes del dictamen B y aceptación institucional. |
| V2-E06 · Validación institucional | Sesiones de evaluación, observaciones, decisiones y aprobación fechadas. | 7 | Pendiente; no hay actas de aceptación institucional en el repositorio. | Por priorizar/aprobar. |
| V2-E07 · Entrega y operación | Confirmar infraestructura, HTTPS, responsables, capacitación, respaldo, restauración y manuales. | 8 | Guía local existente; no acredita producción ni aceptación de entrega. | Por priorizar/aprobar. |

## Distribución histórica y distribución V2

- La asignación de sprint original de HU01–HU16 se conserva exactamente en la tabla anterior como reconstrucción histórica; se basa en el encargo inicial y los planes de sprint.
- HU02 y HU09–HU12 recibieron ampliaciones (alta web, grants individuales, practicantes, tareas, disponibilidad y transferencias). La correspondencia propuesta se registra en `matriz-trazabilidad-funcional-v2.md`; no se contabiliza como plan real retrospectivo.
- Las épicas V2-E01–E07 se distribuyen por dependencia, no por sprint calendario. El Product Owner debe confirmar prioridades, equipo, fechas y relación de cada requisito con una historia.
- No se crea prioridad numérica ni se interpreta “implementado” como valor aprobado o trabajo futuro automáticamente descartado.

**Sprint 0:** base técnica, Docker, PostgreSQL, migraciones, arquitectura, UI inicial y PHPUnit; sin HU numerada en el backlog inicial. **Sprint 6:** pruebas transversales, correcciones, seguridad, documentación y preparación de entrega; tampoco tenía HU nueva numerada. La secuencia anterior figura en el encargo inicial y coincide con los [planes técnicos](sprint-2-plan.md) y la [cronología de commits](cronologia-y-alcance.md).

## Ampliaciones posteriores que necesitan decisión de backlog

| Cambio observado | Relación probable | Evidencia | Decisión pendiente |
| --- | --- | --- | --- |
| Alta de usuarios desde la web y cambio obligatorio de contraseña inicial | Ampliación de HU01–HU02 | [Resumen Sprint 01](evidencias-sprint-01/resumen-sprint-01.md) | Confirmar si queda dentro de HU01/HU02 o se registra como historia aparte. |
| Permisos individuales del locador, practicante opcional y tareas delegadas con validación | Ampliación de HU02, HU09–HU12 | [Ajuste del modelo CSI](csi-workflow-plan.md) | Confirmar historias, prioridad y sprint atribuido. |
| Notificaciones internas dirigidas | Capacidad adicional sin HU original | Commit `52e2834`; [documentación](notificaciones.md) | Crear o vincular una HU y asignar prioridad. |
| Paneles operativos, alertas de demora, carga de equipo y análisis de reportes | Ampliaciones de HU07, HU15–HU16 | [Cronología](cronologia-y-alcance.md), [decisiones](decisiones.md) | Confirmar alcance y criterios de aceptación. |
| Registro y consulta desde celular | RNF01 y mejora de HU03–HU04 | [Prueba HTTP móvil](evidencias-pruebas/flujo-integral-movil-2026-11-22.md) | Confirmar si requiere HU específica y prueba visual en dispositivo real. |

## Decisiones que impiden llamarlo «versión vigente aprobada»

1. Confirmar que las prioridades **Alta/Media** del encargo inicial siguen vigentes; no hay reordenación posterior fechada en el repositorio.
2. Confirmar si los sprints de las ampliaciones reflejan la planificación real o solo la fecha en que se implementaron. La implementación posterior no cambia por sí misma el sprint original de HU01–HU16.
3. Acordar el criterio de aceptación pendiente de HU11: quién puede cerrar o reabrir una solicitud y qué transiciones se autorizan. La [decisión 28](decisiones.md) deja también pendiente la revisión de RF20 por el supervisor.
4. Confirmar responsables, aprobaciones y fecha de entrada en vigor del backlog. Los commits y planes técnicos no contienen esas actas.

Tras esa validación, este borrador podrá marcarse como backlog vigente y registrar versión, fecha, responsable y cambios aprobados. Hasta entonces, refleja la planificación inicial y el alcance implementado que sí se pueden rastrear.

## Actualización de V2-E02 — Fase 3

En Fase 3, el alcance técnico de RF-P01–RF-P10 se implementó en el commit `7deab5532c45b2878cb8ee71485ab3d6e4a153ba`, ahora integrado en `main`: inicio, tareas propias, registro/corrección, actividad e ingreso supervisado individual. La suite completa pasó con 72 pruebas y 1.777 aserciones; build, tokens y verificación visual autenticada responsive también pasaron en esa fase. El backlog conserva la prioridad y sprint sin asignar, pues no se recibió una planificación de Product Owner. La validación institucional del perfil sigue pendiente; el origen en la experiencia de una practicante no es una política formal.


## Actualización V2-E03 — Fase 4 Trabajador GRED

El commit `28156419d63846c52d37442dfa7d626094c811fc`, desarrollado originalmente en `feature/v2-trabajador-gred` e integrado en `main`, implementa RF-T01–RF-T15: inicio de autoservicio, registro simplificado, impacto orientativo, envío idempotente, listado con búsqueda/estado, detalle público, tres comunicaciones revisables por CSI, notificaciones y verificación responsive. Se reutilizan solicitudes/historial/notificaciones y no se añade migración. Resultados y límites se documentan en `evidence/v2-phase-4-trabajador/`. Esta actualización informa estado técnico y no asigna prioridad, sprint, calendario ni aprobación institucional. La validación por trabajadores/CSI sigue pendiente para Fase 7.
