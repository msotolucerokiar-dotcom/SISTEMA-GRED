# Índice documental de SISTEMA-GRED

**Corte documental previo:** commit de Fase 1 `e1a544e15d8c492e8dde0b371b7c017afbe2fd24`. El estado actual de publicación y demostración se documenta en [`evidence/preparacion-demostracion/`](evidence/preparacion-demostracion/README.md); evidencias anteriores conservan sus bases históricas declaradas.<br>
**Regla de uso:** leer este índice con [`AGENTS.md`](../AGENTS.md). La especificación V2 guía la consolidación estratégica; los requisitos especializados y decisiones técnicas explican criterios y comportamiento de perfil. Propuestas y evidencias históricas no significan aprobación institucional.

## Fuentes estratégicas y vigentes para el trabajo V2

| Documento | Autoridad / alcance |
|---|---|
| [`especificacion-maestra-v2.md`](especificacion-maestra-v2.md) | Referencia estratégica recibida para V2, integrada desde el archivo compartido por la usuaria. Se normalizaron los espacios de salto Markdown a `<br>` para que el diff documental no tenga espacios finales; el contenido y las decisiones se conservaron. Declara expresamente que es propuesta de trabajo, no aprobación institucional. |
| [`matriz-trazabilidad-funcional-v2.md`](matriz-trazabilidad-funcional-v2.md) | Trazabilidad individual de HU01–HU16, RF-L01–RF-L18 y RF-R01–RF-R26 con código, pruebas, estado técnico y pendientes al corte. |
| [`product-backlog-reconstruido.md`](product-backlog-reconstruido.md) | Backlog de HU originales y ampliaciones conocidas; las prioridades/sprints históricos se preservan. La distribución futura V2 queda por aprobar. |
| [`registro-decisiones-v2.md`](registro-decisiones-v2.md) | Contradicciones, documentos desactualizados, decisiones técnicas y resoluciones institucionales pendientes. `decisiones.md` conserva la cronología técnica existente. |
| [`hoja-de-ruta-v2.md`](hoja-de-ruta-v2.md) | Fases futuras y puertas de salida; propuesta sin calendario ni priorización aprobada. |
| [`requirements/locador-v1.md`](requirements/locador-v1.md) | Requisitos especializados Locador V1, con criterios explícitamente confirmados/propuestos. Consultar con la matriz de permisos y decisiones abiertas. |
| [`requirements/responsable-csi-v1.md`](requirements/responsable-csi-v1.md) | Requisitos Responsable CSI V1; propuesta especializada con referencias de base anteriores. |
| [`requirements/matriz-permisos.md`](requirements/matriz-permisos.md) | Modelo semántico de permisos, expresamente propuesto. Para permisos reales, verificar catálogo, middleware/rutas y pruebas. |
| [`requirements/matriz-transicion-responsable.md`](requirements/matriz-transicion-responsable.md) | Propuesta de transición y orden de implementación del panel; no representa la planificación realmente aprobada. |
| [`requirements/csi-reporting-metrics.md`](requirements/csi-reporting-metrics.md) | Definiciones técnicas especializadas de fechas, unidades, filtros, exportaciones y límites de datos para reportes CSI. |

## Operación y diseño actual

- [`../README.md`](../README.md): instalación local, perfiles y accesos conocidos al corte.
- [`entrega.md`](entrega.md): procedimientos operativos locales, Docker y respaldos; no acredita despliegue institucional.
- [`design-system.md`](design-system.md): fuente visual normativa y única; resuelve técnicamente DV2-04 sin atribuir los colores a identidad oficial.
- [`design-system-catalog.html`](design-system-catalog.html): galería estática, local y sintética que referencia CSS del producto.
- [`../design-system/csi-soporte-gred-lambayeque/MASTER.md`](../design-system/csi-soporte-gred-lambayeque/MASTER.md) y [`design/locador/`](design/locador/): referencias históricas/secundarias subordinadas a la fuente vigente. [`design/responsable/especificacion-interfaces.md`](design/responsable/especificacion-interfaces.md) conserva los requisitos de presentación específicos del rol.
- [`evidence/v2-phase-2-design-system/`](evidence/v2-phase-2-design-system/README.md): validación de Design System y comparación visual de la Fase 2.
- [`evidence/v2-phase-4-trabajador/`](evidence/v2-phase-4-trabajador/README.md): evidencia técnica y visual sintética del portal del trabajador; no implica aceptación institucional.
- [`notificaciones.md`](notificaciones.md): documentación especializada de avisos internos.
- [`csi-workflow-plan.md`](csi-workflow-plan.md): contexto del modelo de colaboración CSI y tareas.

## Evidencias técnicas conservadas

La auditoría técnica integral más reciente está en [`evidence/v2-phase-6-auditoria/`](evidence/v2-phase-6-auditoria/README.md): seguridad, privacidad, accesibilidad, rendimiento, concurrencia, restauración y regresión; dictamen B con pendientes no bloqueantes y evidencia sintética.

La consolidación final, inventario de ramas, preparación reproducible del entorno sintético y comprobaciones de demostración están en [`evidence/preparacion-demostracion/`](evidence/preparacion-demostracion/README.md). Sus resultados no cierran Fase 7 ni sustituyen aceptación institucional.

| Ruta | Contenido | Alcance / cautela |
|---|---|---|
| [`evidence/phase-5/`](evidence/phase-5/README.md) | Resultados finales del Responsable/Locador, escenarios analíticos, capturas autenticadas, exportaciones y actualización histórica | Corte publicado en `bea0fe81`; accesibilidad básica, no certificación WCAG. No repetir la Fase 5 como parte de esta consolidación. |
| [`evidence/v2-phase-5-integracion/`](evidence/v2-phase-5-integracion/diagnostico-inicial.md) | Auditoría de integración cuatro perfiles V2, E01–E26, pruebas, CSP, visuales autenticados y limitaciones | Distinta de la Fase 5 histórica del Responsable/Locador; evidencia sintética, no aceptación institucional. |
| [`evidence/phase-4/`](evidence/phase-4/README.md) | Evidencias sintéticas de informes/exportaciones y regresión visual | Conservar como evidencia histórica de esa fase. |
| [`evidence/phase-3/`](evidence/phase-3/README.md) | Evidencia visual del Responsable CSI | Conservar; criterios pueden haber evolucionado. |
| [`evidencias-pruebas/`](evidencias-pruebas/README.md) | Evidencias de HU14–HU16, flujos, acceso y móvil | Corte 22/11; no reemplaza evidencia Fase 5 posterior. |
| [`evidencias-responsable-csi-v1/`](evidencias-responsable-csi-v1/responsive-check-2026-12-04.md) | Auditoría y capturas de hitos previos | Histórica; Fase 5 aporta evidencia autenticada más reciente. |
| [`evidencias-sprint-01/`](evidencias-sprint-01/README.md) | Pruebas/capturas de autenticación y primera historia | Referencia histórica; conservar. |

## Documentación histórica, no usar como estado actual sin comparar

- [`cronologia-y-alcance.md`](cronologia-y-alcance.md): cronología documentada hasta 22/11. Los intervalos son commits, no tiempo de trabajo ni aprobación.
- [`sprint-2-plan.md`](sprint-2-plan.md), [`sprint-3-plan.md`](sprint-3-plan.md), [`sprint-4-plan.md`](sprint-4-plan.md), [`sprint-5-plan.md`](sprint-5-plan.md), [`sprint-6-plan.md`](sprint-6-plan.md): planes de entrega histórica, no backlog vigente por sí solos.
- [`locador-v1-implementation.md`](locador-v1-implementation.md), [`locador-v2-implementacion.md`](locador-v2-implementacion.md), [`locador-v2-revision-correctiva.md`](locador-v2-revision-correctiva.md), [`responsable-csi-v1-implementacion.md`](responsable-csi-v1-implementacion.md), [`responsable-csi-v1-auditoria-correctiva.md`](responsable-csi-v1-auditoria-correctiva.md): informes de implementación/cierre con bases y fechas distintas; usar la fecha/base indicadas en cada uno.
- [`product-backlog-reconstruido.md`](product-backlog-reconstruido.md) conserva asignaciones HU y ampliaciones anteriores; no afirmar que sea priorización V2 aprobada.

## Base de código y pruebas

- Código por capas: `src/Domain/`, `src/Application/`, `src/Infrastructure/`, `src/Presentation/`.
- Migraciones versionadas: `database/migrations/`; semillas: `database/seeds/`.
- Suite PHPUnit: `tests/Unit/` y `tests/Integration/`.
- `evidence/phase-5/` es evidencia histórica Responsable/Locador (70 pruebas, 1.730 aserciones). La validación transversal vigente está en `evidence/v2-phase-5-integracion/` y registra su propio resultado reproducible.

## Practicante CSI V1 — Fase 3

- [`requirements/practicante-csi-v1.md`](requirements/practicante-csi-v1.md): RF-P01–RF-P10 y criterios; requisitos derivados de experiencia observada, aún no política institucional formal.
- [`evidence/v2-phase-3-practicante/`](evidence/v2-phase-3-practicante/README.md): configuración aislada, resultados, capturas sintéticas y límites de comprobación de Fase 3.

## Trabajador GRED — Fase 4

- [`requirements/trabajador-gred-v1.md`](requirements/trabajador-gred-v1.md): RF-T01–RF-T15, criterios, reglas y pendientes de aceptación institucional.
- [`evidence/v2-phase-4-trabajador/`](evidence/v2-phase-4-trabajador/README.md): Docker aislado, pruebas, resultados y evidencias visuales sintéticas de autoservicio.
