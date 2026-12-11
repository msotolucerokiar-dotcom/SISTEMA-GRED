# Trabajador GRED — Portal de autoservicio V1

**Origen:** Fase 4 de Especificación Maestra V2, ejecutada en `feature/v2-trabajador-gred` desde `7deab5532c45b2878cb8ee71485ab3d6e4a153ba`. **Estado:** alcance implementado y verificado técnicamente en este corte; las observaciones de contexto y decisiones de diseño siguen pendientes de aceptación institucional. No constituye una política de GRED.

## Requisitos funcionales

| ID | Requisito | Criterio de aceptación | Estado técnico / evidencia |
|---|---|---|---|
| RF-T01 | Inicio de autoservicio con accesos destacados a Solicitar asistencia y Mis solicitudes. | Un trabajador autenticado ve ambas acciones y seguimiento reciente; el panel no muestra herramientas administrativas. | Implementado en `worker-dashboard.php`; `WorkerRequestFlowTest`; capturas sintéticas Fase 4. |
| RF-T02 | Formulario de lenguaje cotidiano, con ejemplo y validación comprensible. | La descripción libre es el dato principal; errores conservan campos ingresados y están asociados con el control. | Implementado en `request-new.php` y `CreateRequest`; prueba unitaria/HTTP. |
| RF-T03 | Área del trabajador activa preseleccionada; se puede elegir otra área activa sin actualizar su perfil. | Sin área activa, se requiere seleccionar una; el servidor valida que el área siga activa. | Implementado en `activeAreaForUser`, controlador y `PdoRequestRepository`; prueba HTTP y de persistencia. |
| RF-T04 | Simplificar asunto y descripción; generar un asunto determinista cuando se omite. | El primer segmento de la descripción genera el asunto dentro del límite existente; no se consulta IA ni servicios externos. | Implementado en `CreateRequest`; pruebas unitarias. |
| RF-T05 | Pregunta opcional sobre si el problema impide continuar trabajando. | La respuesta se conserva como dato orientativo del evento de creación y nunca altera prioridad automáticamente. | Implementado en JSONB de `request_history`; prueba de persistencia; sin migración. |
| RF-T06 | Evidencias opcionales con controles actuales de seguridad. | Se aceptan hasta 3 PDF/JPG/PNG/WebP de máximo 8 MiB; se validan MIME y tamaño en servidor. No se requieren categoría, prioridad, diagnóstico ni código patrimonial. | Se conserva validación de `CreateRequest`/almacenamiento privado; `WorkerRequestFlowTest`. |
| RF-T07 | Confirmación y código de seguimiento; prevenir doble envío/reintento duplicado. | La confirmación muestra el código; el mismo token de envío del mismo trabajador devuelve el caso ya creado y elimina archivos temporales duplicados. | Implementado mediante hash SHA-256 en `created`, bloqueo transaccional de usuario y `DuplicateRequestSubmission`; pruebas unitarias y HTTP. |
| RF-T08 | Consulta de casos propios con estado comprensible, búsqueda/filtro sencillos y paginación. | Búsqueda por código, asunto o descripción; estados permitidos se validan y filtros se conservan al paginar. | Implementado en `ListOwnRequests`, `PdoRequestRepository`, `request-list.php`; pruebas unitarias/HTTP. |
| RF-T09 | Detalle comprensible con descripción, estado, fechas, solución y acontecimientos públicos autorizados. | El detalle y adjuntos solo se consultan por propietario; el historial filtra eventos internos. | Implementado en `GetOwnRequest`, `GetRequestHistory`, `request-detail.php`; pruebas de acceso propio/ajeno y privacidad. |
| RF-T10 | Comunicar necesidad de seguimiento urgente en un caso activo. | Registra autor, fecha, tipo y observación opcional; notifica CSI y técnico asignado sin alterar estado/prioridad. | Implementado como `worker_communication`; prueba de persistencia y notificaciones. |
| RF-T11 | Comunicar que el problema persiste después de una solución. | Solo se admite con solución registrada y estado resuelto/cerrado; no reabre automáticamente el caso. | Implementado y validado por estado/solución en repositorio. |
| RF-T12 | Solicitar cancelación de un caso activo que ya no necesita asistencia. | Registra una comunicación pendiente y la decisión queda a cargo del CSI; no cancela automáticamente. | Implementado como tipo de comunicación distinto; prueba de no mutación de estado. |
| RF-T13 | Reutilizar notificaciones, perfil, recuperación de acceso y ayuda existente. | El shell enlaza notificaciones, perfil, salida y ayuda contextual; recuperación conserva su flujo vigente. | Implementado reutilizando rutas/partials existentes; recorrido autenticado. |
| RF-T14 | Mantener canales directos de comunicación con CSI sin inventar datos de contacto. | El portal indica que los canales habituales de oficina siguen disponibles; no publica teléfono/correo no documentado. | Implementado en ayuda/formulario; inspección textual. |
| RF-T15 | Experiencia accesible, responsive y coherente con Design System. | Controles etiquetados, teclado/foco visible, contraste de tokens revisado, sin desbordamiento horizontal a 320/375/768/1024/1280/1440 px. | Implementado; recorrido automatizado autenticado y cálculo de tokens; no equivale a certificación WCAG ni prueba en dispositivo físico. |

## Reglas y límites funcionales

- Urgencia, persistencia del problema y solicitud de cancelación son comunicaciones, no operaciones administrativas.
- Solo el Responsable CSI con `request.view_all` puede registrar una revisión. La lectura de una notificación no cierra la revisión.
- La identidad, propiedad, estado actual, asignación técnica y permiso se vuelven a comprobar en el backend. Un bloqueo por solicitud serializa duplicados y revisiones concurrentes.
- Las revisiones explican una decisión o próximo paso; la respuesta se hace visible al trabajador. Prioridad, asignación y estado siguen sus operaciones existentes autorizadas.
- Se reutilizan `request_history` y `notifications`; no se crea una tabla, migración o servicio externo.
- Continúa disponible el registro asistido por Responsable CSI y Locador CSI autorizado; las vistas de esos perfiles no se reconstruyen.
- Fuera de alcance: chat, WhatsApp automatizado, aplicación nativa, alta pública, modificación de prioridad/asignación, reapertura/cancelación automática, encuestas, informes personales, inventario y SLA nuevos.

## Pendiente de validación institucional

Validar con trabajadores y CSI la claridad de la pregunta de impacto, textos y categorías de seguimiento, adecuación de la respuesta pública de revisión y canales de ayuda. Hasta entonces, las recomendaciones de UX se consideran decisiones del producto y no normas institucionales.
