# Matriz de autorización y privacidad verificada

Se contrastaron el catálogo de permisos (`docs/requirements/matriz-permisos.md`), guardas de rutas y casos de uso, y pruebas de integración. Los resultados son técnicos y sintéticos; no constituyen aprobación institucional del modelo.

| Perfil | Recursos permitidos observados | Denegaciones/privacidad comprobadas | Evidencia |
|---|---|---|---|
| Trabajador | Sus solicitudes, comunicaciones y solución; descarga de adjuntos de su caso | Solicitud/adjunto ajeno no revela contenido; sesión revocada tras desactivación/reset | `WorkerRequestFlowTest`, `SessionRevocationTest`, prueba HTTP tras restauración (adjunto propio 200; anónimo y otro usuario 404) |
| Practicante CSI | Tareas asignadas y archivos del ámbito de tarea, actividad propia | No consulta tareas/expedientes ajenos; validación y registro requieren supervisor/estado autorizado | `PdoTaskRepositoryTest`, `CsiOperationalFlowTest`, `ResponsableCsiFlowTest`, capturas autenticadas |
| Locador CSI / técnico | Solicitudes con asignación activa, atención y permisos individuales explícitos | Reasignado pierde acceso; reportes devuelven 403 sin `report.personal`; permisos no se heredan de administración | `TechnicianFlowTest`, `PdoAssignedRequestRepositoryTest`, `CsiOperationalFlowTest`, Edge 403 esperado |
| Responsable CSI | Supervisión y acciones conforme al catálogo CSI; asignación, transferencias, permisos e informes autorizados | Las acciones mutables exigen CSRF y permiso; se preservan actor, asignación y auditoría; no se usa cuenta administradora genérica | `CsiManagementFlowTest`, `CsiOperationalFlowTest`, `ResponsableCsiFlowTest`, `SessionRevocationTest` |

## Comprobaciones transversales

- Inicio de sesión y cierre/revocación, cambio inicial/restablecimiento, cuenta desactivada y cambio de rol.
- Concesión/revocación de permisos y efecto en petición posterior; eventos del historial de permisos.
- IDOR en solicitudes, adjuntos, tareas, informes y notificaciones mediante denegación `403`/`404` sin cuerpo privado.
- Notas internas no expuestas al trabajador; seguimiento del trabajador no altera por sí solo estado/prioridad.
- Enlaces y notificaciones se reorientan según asignación vigente; el técnico anterior no conserva expediente.
- Exportaciones respetan permiso de informe y rango máximo aplicado por servidor.

La evidencia exhaustiva de los escenarios E01–E26 se conserva en la matriz de integración de Fase 5; la Fase 6 ejecutó nuevamente la suite completa sobre una base limpia.
