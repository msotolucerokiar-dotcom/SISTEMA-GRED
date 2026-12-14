# Hoja de ruta — consolidación V2

**Base funcional histórica del backlog:** `bea0fe81f3af1485dbc53929e563a35fe818cac2`. **Corte publicado V2:** `main` `fbbf05eac10dec18840185ad713313493d125e41`.<br>
**Fuente estratégica:** [`especificacion-maestra-v2.md`](especificacion-maestra-v2.md).<br>
**Estado:** propuesta de fases ordenadas por dependencias. No es calendario de sprints ni planificación aprobada por Product Owner.

## Fases restantes

| Fase | Propósito y alcance | Estado en el corte | Puerta de salida |
|---|---|---|---|
| 1. Consolidación documental | Integrar V2, trazabilidad, backlog, decisiones, inventario, AGENTS, índice, roadmap y README; verificar que el cambio sea documental. | Completada y publicada en `main` en `e1a544e15d8c492e8dde0b371b7c017afbe2fd24`. | Cierre registrado en Git; no se alteró funcionalidad. |
| 2. Design System | Resolver DV2-04; una fuente visual, tokens y patrones compartidos; evaluar contraste y verificar pantallas existentes. | Completada y publicada en `main` en `e56cd50ba43082632995fa2c3da509c66d6ee0bb` (la rama `feature/v2-design-system` es histórica). No se reconstruyeron paneles. | 70 pruebas/1.730 aserciones; build, contraste, catálogo y comparación visual autenticada responsive Responsable/Locador completados. Avisos CSP preexistentes documentados; no se declara auditoría WCAG integral. |
| 3. Experiencia del practicante | Definir límites, navegación, historias y criterios; contrastar con tareas/supervisión existentes; implementar solo brechas aprobadas. | Implementación RF-P01–RF-P10 técnicamente completada y verificada en `main` (commit de fase `7deab5532c45b2878cb8ee71485ab3d6e4a153ba`; rama de trabajo histórica `feature/v2-practicante-csi`). Se reutilizó la lógica existente y no se añadieron migraciones. La validación institucional corresponde a la Fase 7. | Requisitos y backlog aprobados; entrega/corrección, privacidad, historial, supervisión y regresión demostrados. |
| 4. Experiencia del trabajador | Revisar autoservicio móvil, registro, progreso y solución; decidir si oficina predeterminada, impacto o persistencia del problema agregan valor; diseñar y cerrar solo cambios aceptados. | Implementación técnica V2 publicada en `main` mediante el commit `28156419d63846c52d37442dfa7d626094c811fc` (rama de trabajo histórica `feature/v2-trabajador-gred`); evidencia sintética en `evidence/v2-phase-4-trabajador/`. Aceptación institucional pendiente (Fase 7). | Criterios y recorrido técnico documentados; no abrir acceso a expedientes ajenos. Validación con trabajadores reales aún pendiente. |
| 5. Integración transversal | Verificar continuidad entre los cuatro perfiles, permisos, navegación, asignaciones, tareas, notificaciones, historial y reportes. | Implementación técnica integrada en `main` mediante `b34378bbb11e49a6a3b01d76ae1f530ea37f3513` (la rama `feature/v2-integracion-transversal` es histórica); evidencia sintética y limitaciones en `evidence/v2-phase-5-integracion/`. Aceptación institucional pendiente (Fase 7). | Flujos entre roles, pruebas negativas, conteos/enlaces coherentes, datos sintéticos y matriz de trazabilidad actualizada. |
| 6. Auditoría integral | Revisión de seguridad, privacidad, accesibilidad, responsive, rendimiento, concurrencia, errores, respaldo/restauración y regresión. | **Completada técnicamente**, base auditada `b34378bbb11e49a6a3b01d76ae1f530ea37f3513`; dictamen B condicionado. Evidencia sintética en [`evidence/v2-phase-6-auditoria/`](evidence/v2-phase-6-auditoria/README.md). | PHPUnit, privacidad/permisos, concurrencia representativa, restauración utilizable y cuatro perfiles verificados; riesgos y pendientes documentados. No implica aprobación institucional, WCAG, SLA o producción. |
| 7. Validación institucional | Recorrer criterios con Responsable CSI, Locador, practicantes y trabajadores; registrar observaciones y decisiones. | Pendiente. | Actas/aceptación fechadas, decisiones institucionales cerradas o asignadas y backlog repriorizado. |
| 8. Entrega y operación | Confirmar despliegue, HTTPS, cuentas, responsable técnico, manuales, capacitación, copias y restauración. | Pendiente; `docs/entrega.md` solo acredita procedimientos locales. | Verificación operativa y aceptación de entrega documentadas; no declarar despliegue si no ocurrió. |

## Dependencias y control de cambios

1. Fase 1 documental cerrada. La Fase 2 no inicia paneles de nuevos perfiles.
2. DV2-04 queda resuelta como decisión visual de producto; no modifica permisos, rutas, reglas o identidad oficial.
3. Las experiencias de practicante y trabajador están implementadas técnicamente en `main`; su validación institucional sigue pendiente y no representan políticas formales.
4. El Product Owner debe priorizar historias y aprobar su sprint/fase; el orden anterior no asigna prioridad, fecha ni esfuerzo.
5. Cada fase futura debe actualizar [`matriz-trazabilidad-funcional-v2.md`](matriz-trazabilidad-funcional-v2.md), [`product-backlog-reconstruido.md`](product-backlog-reconstruido.md), el registro de decisiones y las evidencias correspondientes.
6. No borrar capturas ni evidencias históricas. Distinguir datos sintéticos, fechas efectivas y fechas de captura. No usar bases persistentes para pruebas destructivas.

## Fuera del roadmap inmediato

Inventario integral, mantenimiento preventivo autónomo, compras/consumibles, integraciones externas, monitoreo directo de infraestructura, aplicación nativa y SLA no aprobados permanecen fuera del alcance inmediato. Reconsiderarlos solo con necesidad documentada, impacto y autorización.


## Actualización de fase — Autoservicio del trabajador

La Fase 4 (V2-E03) se implementó técnicamente en `main` mediante `28156419d63846c52d37442dfa7d626094c811fc`, basada en RF-T01–RF-T15. Reutilizó el modelo de historial y notificaciones sin migración; la evidencia está en `evidence/v2-phase-4-trabajador/`. La integración transversal V2 se registra por separado en `evidence/v2-phase-5-integracion/`; la aceptación institucional de ambas permanece en Fase 7.
