# Hoja de ruta — consolidación V2

**Base funcional:** `main` `bea0fe81f3af1485dbc53929e563a35fe818cac2`.<br>
**Fuente estratégica:** [`especificacion-maestra-v2.md`](especificacion-maestra-v2.md).<br>
**Estado:** propuesta de fases ordenadas por dependencias. No es calendario de sprints ni planificación aprobada por Product Owner.

## Fases restantes

| Fase | Propósito y alcance | Estado en el corte | Puerta de salida |
|---|---|---|---|
| 1. Consolidación documental | Integrar V2, individualizar trazabilidad, actualizar backlog, decisiones, inventario por perfil, AGENTS, índice, roadmap y README; comprobar que el cambio sea documental. | En curso en esta rama; no implementar requisitos. | Archivos trazables, referencias válidas, diff sin archivos funcionales, commit documental local. Publicar en `main` solo con autorización expresa y revisión limpia. |
| 2. Design System | Resolver DV2-04; una fuente visual documentada, tokens y componentes compartidos; evaluar contraste y verificar los paneles existentes. | Pendiente. No reconstruir paneles ya aprobados. | Decisiones visuales documentadas; validación visual/responsive autenticada de Responsable y Locador; regresión sin alterar permisos ni flujos. |
| 3. Experiencia del practicante | Levantar requisitos con personas usuarias; definir límites, navegación, historias y criterios; contrastar con tareas/supervisión existentes; implementar solo brechas aprobadas. | Pendiente; la lógica de tareas ya existe y no debe duplicarse. | Requisitos y backlog aprobados; entrega/corrección, privacidad, historial, supervisión y regresión demostrados. |
| 4. Experiencia del trabajador | Revisar autoservicio móvil, registro, progreso y solución; decidir si oficina predeterminada, impacto o persistencia del problema agregan valor; diseñar y cerrar solo cambios aceptados. | Pendiente; registro, adjuntos y consulta ya existen. | Criterios acordados, pruebas de acceso propio, flujos responsive y lenguaje claro; no abrir acceso a expedientes ajenos. |
| 5. Integración transversal | Verificar continuidad entre los cuatro perfiles, permisos, navegación, asignaciones, tareas, notificaciones, historial y reportes. | Pendiente. Las verificaciones de Fase 5 de Responsable/Locador son evidencia previa conservada, no repetición del alcance completo. | Flujos entre roles, pruebas negativas, conteos/enlaces coherentes, datos sintéticos y matriz de trazabilidad actualizada. |
| 6. Auditoría integral | Revisión de seguridad, privacidad, accesibilidad, responsive, rendimiento, concurrencia, errores, respaldo/restauración y regresión. | Pendiente. | Evidencia por criterio; corrección de hallazgos bloqueantes; límites explícitos; sin afirmar WCAG o producción sin evaluación suficiente. |
| 7. Validación institucional | Recorrer criterios con Responsable CSI, Locador, practicantes y trabajadores; registrar observaciones y decisiones. | Pendiente. | Actas/aceptación fechadas, decisiones institucionales cerradas o asignadas y backlog repriorizado. |
| 8. Entrega y operación | Confirmar despliegue, HTTPS, cuentas, responsable técnico, manuales, capacitación, copias y restauración. | Pendiente; `docs/entrega.md` solo acredita procedimientos locales. | Verificación operativa y aceptación de entrega documentadas; no declarar despliegue si no ocurrió. |

## Dependencias y control de cambios

1. Cerrar la Fase 1 antes de comenzar trabajo de producto V2.
2. Acordar DV2-04 y las decisiones de seguridad/roles antes de rediseñar interfaces o cambiar permisos.
3. No iniciar el desarrollo del practicante ni del trabajador durante la Fase 1. Sus requisitos requieren levantamiento y aprobación, aunque las implementaciones base existan.
4. El Product Owner debe priorizar historias y aprobar su sprint/fase; el orden anterior no asigna prioridad, fecha ni esfuerzo.
5. Cada fase futura debe actualizar [`matriz-trazabilidad-funcional-v2.md`](matriz-trazabilidad-funcional-v2.md), [`product-backlog-reconstruido.md`](product-backlog-reconstruido.md), el registro de decisiones y las evidencias correspondientes.
6. No borrar capturas ni evidencias históricas. Distinguir datos sintéticos, fechas efectivas y fechas de captura. No usar bases persistentes para pruebas destructivas.

## Fuera del roadmap inmediato

Inventario integral, mantenimiento preventivo autónomo, compras/consumibles, integraciones externas, monitoreo directo de infraestructura, aplicación nativa y SLA no aprobados permanecen fuera del alcance inmediato. Reconsiderarlos solo con necesidad documentada, impacto y autorización.
