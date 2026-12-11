# Matriz de autorización comprobada

| Perfil | Alcance confirmado por código/pruebas | Evidencia negativa / límite |
|---|---|---|
| Trabajador (`worker`) | Solicitudes propias, sus adjuntos/solución y comunicaciones autorizadas; sus notificaciones y perfil | No puede abrir rutas CSI ni expedientes ajenos (`WorkerRequestFlowTest`, `CsiManagementFlowTest`, `PdoNotificationRepositoryTest`). |
| Responsable CSI (`csi_manager`) | Operaciones globales y revisión de comunicaciones cuando posee el permiso correspondiente; administración sujeta a grants | La cola requiere usuario CSI activo con `request.view_all`; trabajador rechazado por `pendingForManager`. Las operaciones de asignación validan `request.assign`. |
| Locador CSI (`technician`) | Solicitudes asignadas activamente, sus tareas/validaciones y reportes solo con permiso aplicable | La reasignación termina acceso del responsable anterior (`PdoAssignedRequestRepositoryTest`); autoasignación exige `request.self_assign` (`CsiOperationalFlowTest`). |
| Practicante CSI (`intern`) | Solo tareas y evidencias propias ligadas a supervisión vigente | No puede leer tarea/adjunto de otro practicante; no puede aprobar su propia tarea (`PdoTaskRepositoryTest`). |

La autorización se determina en servidor por rol, permiso explícito, propietario, asignación activa, supervisión y estado. La visibilidad visual de una opción no concede acceso. El permiso `report.personal` del técnico en el recorrido visual se concede solo al usuario efímero del fixture; no cambia grants por defecto.
