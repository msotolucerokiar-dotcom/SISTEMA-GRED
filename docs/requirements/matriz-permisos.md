# Matriz de permisos propuesta — Responsable CSI y coordinación con locador

Estado: diseño V1 pendiente de validación institucional. Los permisos aquí descritos son capacidades semánticas, no una afirmación de que todos los identificadores técnicos existan. Verificar catálogo, grants y rutas antes de crear permisos o migraciones. No ampliar privilegios por reutilizar rutas de administración.

Leyenda: B = base propuesta; D = delegable explícitamente por responsable; A = solo recurso propio/asignado/relación autorizada; — = no autorizado por esa función; P = provisional. Siempre aplicar condiciones de estado, autorización y auditoría.

| Capacidad | Responsable CSI | Locador | Practicante | Trabajador |
|---|---|---|---|---|
| Registrar solicitud propia | B | Según necesidad/permiso | Según necesidad/permiso | B |
| Registrar por terceros | B | D | — | — |
| Ver solicitudes globales | B | — por defecto | — | — |
| Ver solicitudes propias o asignadas | B | A | Solo contexto de tarea A | Propias A |
| Clasificar tipo/categoría/prioridad | B | D+A | — | — |
| Asignar/reasignar globalmente | B | — por defecto | — | — |
| Consultar bandeja mínima sin asignar y tomar caso | B | D+P | — | — |
| Registrar inicio, avance, espera, solución | A | A | — (solo tarea) | — |
| Registrar atención retrospectiva resuelta | B | D+P en alcance propio | — | — |
| Registrar instrucción o apoyo interno | B | A dentro de sus casos | Solo trabajo delegado | — |
| Cancelar/reabrir con motivo | B según estado | D+A, provisional | — | — |
| Consultar impedimentos globales y coordinar | B | A | — | Solo información pública propia |
| Registrar disponibilidad operativa | B | Según política propia | — | — |
| Transferir responsabilidades | B | — por defecto | — | — |
| Configurar relaciones de supervisión | B | — | — | — |
| Delegar tareas | B según caso | D+A, practicante autorizado | — | — |
| Registrar y reenviar trabajo | — | — | A | — |
| Devolver, validar, cancelar tarea | B según caso y motivo | A, supervisor autorizado y permiso | — | — |
| Historial global y reportes | B | — por defecto | — | — |
| Historial personal | B | A, sin recuperar acceso al expediente ajeno | A | Historial visible de solicitud propia |
| Crear cuentas de trabajadores | B | D+P limitado | — | — |
| Crear cuentas de otros roles | B | — | — | — |
| Cambiar roles, estado y permisos | B, protección último responsable | — | — | — |
| Restablecer acceso de otra cuenta | B, auditado | — por defecto | — | — |
| Gestionar catálogos | B+P | — | — | — |
| Consultar notificaciones | A | A | A | A |

## Separaciones críticas

- `request.classify`: no otorga `request.view_all`; validar asignación vigente al locador.
- `request.assign`: en código previo implica vista global. Reservar por defecto al responsable. Si se diseña delegación global futura, definir acceso separado y explícito. Autoasignación usa capacidad independiente; no acceder al detalle de casos ajenos, notas internas ni adjuntos antes de adquirir el caso.
- Alta delegada: servidor fija rol worker y privilegios mínimos; no confiar en el rol enviado por formulario; no permite cambiar cuentas, permisos, supervisiones ni restablecer credenciales de terceros salvo autorización independiente futura.
- La visibilidad global del ingeniero no lo convierte en autor de las atenciones del locador. Sus instrucciones se registran como eventos propios.
- Supervisión: la relación autorizada y el estado de tarea son condiciones adicionales al permiso. Revocar supervisión exige resolver tareas pendientes; conservar historial.
- Desactivación y recuperación: conservar última cuenta responsable activa; no dejar casos huérfanos; revocar sesiones al restablecer credenciales o retirar acceso. No almacenar credenciales temporales en logs.
- Permisos nuevos sugeridos: nombres definitivos se decidirán al inspeccionar el catálogo; no duplicar los existentes ni concederlos automáticamente a locadores actuales.
