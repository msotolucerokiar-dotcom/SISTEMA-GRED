# Responsable del CSI — Especificación funcional V1

Estado: propuesta consolidada para diseño e implementación, pendiente de validación institucional. Base auditada: SISTEMA-GRED, main, c6e4301445fd02757d192486df6bc89270b7cb4e. Esta especificación complementa locador-v1.md; no sustituye los requisitos del locador sin registrar explícitamente el cambio. Fuentes: auditoría estática previa del repositorio y respuestas de la estudiante a las preguntas de requerimientos. Las observaciones no equivalen a políticas oficiales.

## 1. Objetivo y alcance

Centralizar la recepción, distribución, supervisión y documentación de solicitudes de servicios TI del CSI de GRED Lambayeque. El responsable (csi_manager) dirige el servicio y puede atender personalmente casos especializados o cubrir ausencias. El locador (technician, denominación visible Locador) realiza la atención habitual. El practicante colabora bajo supervisión; el trabajador solicita asistencia. La solución debe funcionar con uno o dos locadores sin imponer un límite estructural. La supervisión se orienta a decisiones y excepciones, no a aprobaciones repetitivas ni vigilancia del personal. No se incorpora asistencia, GPS, compras, inventario integral, administración de infraestructura, rankings de desempeño ni SLA no confirmado.

## 2. Evidencia y decisiones

C = necesidad observada o respuesta afirmativa de la estudiante (no aprobación institucional); P = propuesta de diseño pendiente de confirmación; D = decisión diferida. Las respuestas tentativas se marcan P.

| ID pregunta | Evidencia de la respuesta | Decisión |
|---|---|---|
| Q01 | El ingeniero orienta según experiencia. | C: orientación inicial opcional. |
| Q02 | La gravedad parece ser el criterio principal. | P: matriz de impacto y urgencia P1–P4; sin prioridad automática. |
| Q03 | El ingeniero atiende casos que requieren su presencia; cubre ausencia. | C: atención técnica propia. |
| Q04 | Reprogramación desconocida. | D: sin agenda ni calendario en V1; permitir coordinación en notas. |
| Q05 | Locador comunica oficina y actividad. | C: mostrar ubicación de atención declarada, actividad, estado y última actualización; no GPS. |
| Q06 | Ingeniero orienta, coordina o toma conocimiento según caso. | C: gestión de impedimentos con instrucciones internas. |
| Q07 | Puede asistir por AnyDesk. | C: registrar apoyo del ingeniero, modalidad remota cuando proceda; sin integrar AnyDesk. |
| Q08 | No se confirma revisión posterior. | P: reapertura autorizada con motivo; no aprobación rutinaria. |
| Q09 | El ingeniero determina supervisión, que puede ser compartida. | C: relaciones explícitas y revocables; responsable conserva visibilidad. |
| Q10 | Ingeniero interviene a veces; confía en locador. | C: revisión por excepción; P: intervención directa auditada. |
| Q11 | No se ha observado transferencia formal; hubo pendientes al salir un locador. | P: transferencia controlada con historial, sin eliminación de trabajo. |
| Q12 | Distinguir disponibilidad y cuenta. | C: disponibilidad operativa independiente del acceso. |
| Q13 | El ingeniero elabora informes; formato desconocido. | C: reportes operativos; D: formato contractual/institucional oficial. |
| Q14 | Creación por locador autorizado parece práctica; sin certeza. | P: alta delegada limitada a trabajadores; sin autorregistro abierto ni escalamiento de privilegios. |
| Q15 | Oficinas no parecen cambiar frecuentemente. | P: catálogo simple, cambios ocasionales, sin módulo complejo. |
| Q16 | Ingeniero debe restablecer acceso. | C: recuperación administrativa segura. |
| Q17 | Sí a registrar posteriormente una atención resuelta. | C: operación retrospectiva con permiso y aviso. |
| Q18 | Autoasignación posible bajo autorización. | P: permiso separado, acceso mínimo a bandeja elegible. |
| Q19 | No se conoce regla de transferencia de tareas. | P: elección explícita por tarea; preservar trabajo, no cancelar silenciosamente. |
| Q20 | Basta registrar solución y comunicarla. | C: resolución sin aprobación adicional rutinaria. |

## 3. Requisitos funcionales y criterios de aceptación

| ID | Requisito | Aceptación mínima |
|---|---|---|
| RF-R01 | Centro de control global | Indicadores actuales y enlaces con filtros equivalentes; decisiones prioritarias, impedimentos, carga, actividad. Distinguir solicitudes de tareas. |
| RF-R02 | Registro por terceros | Solicitante real, registrador autenticado, canal, oficina, asunto, descripción; código CSI automático y compatibilidad SOL. No atribuir al ingeniero la solicitud ajena. |
| RF-R03 | Clasificación y asignación combinadas | Tipo, categoría, prioridad y responsable opcionales al registrar si se desconocen; guardar cambios autorizados sin exigir pasos independientes. Si falla operación combinada, no dejar resultado incoherente ni duplicar solicitud. |
| RF-R04 | Bandeja de decisiones | Detectar solicitudes abiertas sin tipo, categoría, prioridad o responsable; ordenar por prioridad operativa y antigüedad, permitir ver todas. Mostrar todas las razones pendientes. |
| RF-R05 | Gestión de solicitudes | Búsqueda y paginación servidor; filtros estado, área, responsable, tipo, categoría, prioridad, canal y fechas; conservar contexto al volver. |
| RF-R06 | Asignación y reasignación | Solo personal elegible, activo; mostrar disponibilidad y carga. Conservar responsable anterior, actor, motivo y fecha. No reasignar terminales sin reapertura. |
| RF-R07 | Expediente de supervisión | Mostrar solicitante, registrador, canal, ubicación, clasificación, código patrimonial, modalidad, responsable, impedimentos, soluciones, notas, adjuntos, tareas e historial según autorización. |
| RF-R08 | Comunicación y apoyo | Ingeniero puede registrar instrucción, orientación o apoyo en expediente sin cambiar estado ni asumir automáticamente asignación. Avisar al responsable técnico; separar información interna de visible al trabajador. |
| RF-R09 | Impedimentos | Separar waiting de validación de tareas; ver motivo, fecha, responsable, gestiones y acción siguiente. Registrar coordinación o indicación sin compras ni trámites externos; reanudación autorizada y auditada. |
| RF-R10 | Atenciones propias | Ingeniero puede asignarse y ejecutar flujo rápido/progresivo reutilizando casos de uso; no puede resolver por otro sin atribución explícita y trazabilidad. |
| RF-R11 | Registro retrospectivo autorizado | Crear y registrar una atención ya resuelta de forma atómica con solicitante, oficina, canal, solución, modalidad, autor y fecha efectiva si conocida; fecha de registro automática; avisar al ingeniero. No inventar horas ni simular transiciones anteriores. Revisar duplicados. |
| RF-R12 | Autoasignación (P) | Permiso independiente de request.assign; mostrar únicamente datos necesarios de solicitudes sin asignar elegibles, sin adjuntos ni notas privadas antes de asignarse. Adquisición atómica; una sola asignación vigente. Prohibir tomar casos asignados a otros. |
| RF-R13 | Disponibilidad | Disponible/no disponible temporal no equivale a desactivación; señalar indisponibilidad y permitir cobertura por el ingeniero; no inferir presencia física ni modificar automáticamente asignaciones. |
| RF-R14 | Continuidad y transferencia (P) | Antes de baja o cambio de rol incompatible, detectar pendientes y supervisiones, exigir resolución explícita y destinatario elegible. Conservar historial. Reasignación no cancela silenciosamente tareas. |
| RF-R15 | Supervisión de practicantes | Ingeniero configura relaciones; locador solo supervisa autorizados; ingeniero consulta globalmente y puede intervenir según permisos. Separar acciones propias y seguimiento general. |
| RF-R16 | Gestión de tareas | Distinguir assigned, submitted, returned, approved, cancelled. Contar tareas y solicitudes por separado; filtros, devolución con motivo, validación, trazabilidad; mantener bloqueo de resolución por tareas abiertas. |
| RF-R17 | Actividad del CSI | Historial global paginado, búsqueda y filtros servidor por fecha, evento, actor, solicitud; etiquetas en español para eventos V2, incluyendo impedimentos, reaperturas y devoluciones; distinguir actor y solicitante. |
| RF-R18 | Historial del locador | Quitar límite efectivo de 50 movimientos mediante paginación y filtros del servidor; no ampliar acceso a expedientes reasignados. |
| RF-R19 | Reportes operativos | Separar cohorte de solicitudes recibidas de eventos de atención; recibidas, asignaciones, primeras atenciones, soluciones, reaperturas, carga actual, tareas y contribuciones por actor; filtros, definiciones y fechas America/Lima. |
| RF-R20 | Exportación | PDF y CSV autorizados, consistentes con filtros y unidades; incluir fecha de generación y alcance. Mantener protección CSV y excluir datos internos innecesarios. No afirmar formato institucional aprobado. |
| RF-R21 | Gestión de cuentas | Alta, edición de datos permitidos, rol y estado, oficina; proteger último responsable activo y cuenta propia; auditar cambios sensibles. |
| RF-R22 | Alta delegada (P) | Permiso separado de creación de trabajadores; locador no puede crear responsables, locadores ni practicantes, modificar roles ni conceder permisos mediante este permiso. Ingeniero conserva control. |
| RF-R23 | Recuperación de acceso | Restablecimiento autorizado mediante credencial temporal segura o mecanismo equivalente sin revelar contraseñas anteriores, cambio obligatorio, revocación de sesiones, auditoría sin secretos. |
| RF-R24 | Administración de permisos | Concesión y revocación explícitas, alcance legible, mínimo privilegio, separación de asignación global y autoasignación, comprobación en backend y por recurso. |
| RF-R25 | Catálogos básicos (P) | Oficinas/áreas y categorías con altas, edición controlada y desactivación, sin borrar historia ni duplicar inventario. Oficina predeterminada de trabajador modificable para atención en otra ubicación. |
| RF-R26 | Notificaciones | Avisos al destinatario autorizado por registro retrospectivo, asignación, instrucciones, impedimento, solución, reapertura y tareas pertinentes; evitar duplicados, enlaces autorizados y datos sensibles. |

## 4. Reglas de negocio

- RN01: solicitante, registrador, responsable asignado y autor de evento son dimensiones diferentes.
- RN02: estado de solicitud y asignación son independientes. Registered/sin asignar es una condición operativa, no necesariamente un nuevo estado SQL. Mantener pending, in_progress, waiting, resolved, closed, cancelled; closed queda reservado a política futura, no añadir aprobación obligatoria.
- RN03: clasificación P1–P4 basada en gravedad, impacto y urgencia; criterios iniciales informativos, sin SLA obligatorio. Mantener códigos existentes y compatibilidad histórica. Una prioridad sin definir requiere decisión, no se trata automáticamente como baja.
- RN04: la supervisión no cambia la autoría de una intervención. El ingeniero puede aportar una nota de apoyo técnico sin desplazar al locador.
- RN05: espera por impedimento (waiting) es distinta de tarea enviada (submitted). La ausencia de actividad es un indicador informativo; no equivale a incumplimiento.
- RN06: al resolver, solución obligatoria; diagnóstico opcional si no aporta valor; respetar bloqueo por tareas abiertas. La solución y sus eventos se conservan si se reabre.
- RN07: registro retrospectivo no exige horas ficticias. Fecha efectiva opcional si no se conoce; validar que no sea futura, y distinguir fecha de registro. No calcular métricas de tiempo con datos desconocidos; documentar denominadores.
- RN08: permiso de autoasignación no otorga acceso global. Adquisición atómica y revalidación del estado y elegibilidad. El permiso request.assign global queda reservado al responsable por defecto.
- RN09: propuesta de transferencia: por tarea, conservar supervisor competente o transferir al supervisor autorizado; si no procede, cancelar con motivo explícito, conservar entregas e historial. No transferir automáticamente sin verificar relaciones. Si no hay decisión válida, bloquear reasignación incompatible y orientar al usuario. Política provisional, requiere confirmación.
- RN10: indisponibilidad temporal es informativa y distinta de cuenta desactivada; si se desactiva o cambia un rol, no dejar solicitudes abiertas sin responsable elegible ni tareas sin supervisor válido.
- RN11: las métricas de actividad por persona se atribuyen al autor de cada evento; distinguir casos únicos y eventos; no rankings ni inferencias de desempeño.
- RN12: registros históricos, códigos SOL y permisos existentes válidos se preservan mediante migraciones aditivas. Nunca borrar solicitudes para corregir errores.
- RN13: todos los cambios sensibles requieren autorización por recurso, CSRF, validación servidor, auditoría y transacciones cuando corresponda; no registrar contraseñas, tokens o credenciales de infraestructura.

## 5. Arquitectura de información propuesta

- Centro de control: decisiones pendientes, en espera, en atención, validaciones propias; prioridades e impedimentos que requieren coordinación; carga resumida y actividad reciente. Los contadores no son necesariamente disjuntos.
- Solicitudes: bandeja global y expediente; vistas guardadas/filtros Sin asignar, Por clasificar, En atención, En espera, Solucionadas, etc. Impedimentos como vista dentro de Solicitudes, no menú principal independiente inicialmente (equipo reducido).
- Equipo y tareas: disponibilidad, asignaciones, relaciones de supervisión, tareas por estado, validaciones propias y seguimiento global. Sin limitar artificialmente a tres miembros.
- Mis atenciones: ejecución de casos propios del ingeniero, reutilizando componentes del locador; no duplicar lógica.
- Actividad del CSI: auditoría funcional y búsqueda histórica completa.
- Reportes: resumen, evolución por evento, oficinas/categorías, actividad por integrante y exportación; separar métricas de cohorte y flujo.
- Administración: usuarios, permisos y catálogos básicos; supervisión de practicantes en Equipo, sin duplicar módulo. Notificaciones y perfil en encabezado compartido.

## 6. Requisitos no funcionales y diseño

Refined Industrial Tech + Graphite & Petroleum: grafito #222B2B, petróleo #164E4A, acento #287D76, mineral #DDE8E4, fondo #F4F5F2, superficie #FFFFFF, texto secundario #5C6965, divisores #DCE2DE. Reutilizar componentes del locador cuando sean genéricos; no romper su interfaz. Inter e IBM Plex Mono locales si se incorporan con licencias válidas, Lucide SVG local. Escritorio primero, tablet con navegación colapsable, móvil compacto. Formularios contextuales, foco visible, teclado, contraste WCAG 2.2 AA como objetivo y etiquetas semánticas no dependientes de color. Sin recursos de pago ni migración de framework. PHP 8.3, PostgreSQL, Tailwind/JS y arquitectura por capas existentes. Mantener privacidad de adjuntos, autorización y sesión. Pruebas automatizadas y navegador 375, 768, 1024, 1440 px; escenarios con datos de prueba aislados y sin publicar datos personales.

## 7. Pendientes institucionales (no bloquean prototipo)

- Reprogramación formal y agenda (Q04): diferida.
- Reapertura por revisión posterior y regla de cierre formal (Q08): conservar provisional, sin aprobación rutinaria.
- Formato oficial de informes (Q13): no inventar; informes operativos genéricos.
- Alta delegada de trabajadores (Q14) y catálogos (Q15): confirmar alcance.
- Autoasignación (Q18): confirmar permiso y alcance de vista mínima.
- Transferencia de tareas (Q19): confirmar responsables, estados y excepciones antes de activar nueva regla; probar con asignada, devuelta y enviada a validación.
- Confirmar criterios de gravedad y disponibilidad; evidencias del locador, actividades internas, SLA e inventario mantienen límites de locador-v1.md.

## 8. Validación mínima de integración

Probar registro por ingeniero y aviso al trabajador; registro retrospectivo con/sin fecha; acceso denegado sin permiso y carrera de autoasignación; clasificación incompleta; espera y validaciones independientes; apoyo del ingeniero a una atención ajena sin cambiar autoría; resolución sin aprobación; transferencia con tareas abiertas; baja con solicitudes pendientes; restablecimiento y revocación de sesiones; alta delegada sin escalamiento; reportes de solicitud creada en un mes y solucionada en otro, reapertura y múltiples autores; enlaces/contadores coherentes; historial personal >50 registros; regresión completa de los 18 RF del locador.
