# Implementación Responsable CSI V1 — SISTEMA-GRED

Actúa como ingeniero de software senior, responsable de implementación, seguridad, UX y pruebas. Implementa la especificación aprobada para revisión técnica del Responsable CSI, sin atribuir aprobación institucional a las propuestas provisionales. El prototipo visual ha sido aceptado por la estudiante. No rehagas el proyecto.

## 1. Fuentes obligatorias y precedencia
Lee completos antes de editar:
- `docs/requirements/responsable-csi-v1.md` (RF-R01–R26, RN01–RN13, alcance y pendientes).
- `docs/requirements/matriz-permisos.md`.
- `docs/requirements/matriz-transicion-responsable.md` (R01–R24).
- `docs/design/responsable/especificacion-interfaces.md`.
- `docs/design/responsable/panel_responsable_v1.html`, capturas desktop/móvil y `verificacion-prototipo.txt`.
- Requisitos existentes `docs/requirements/locador-v1.md` e informes `docs/locador-v2-implementacion.md`, `docs/locador-v2-revision-correctiva.md`.

La especificación funcional y las reglas de seguridad prevalecen sobre el prototipo, que es una referencia visual e interactiva con datos ficticios. No traslades su almacenamiento en memoria, nombres, cifras ni registros de ejemplo al producto real. Lee las vistas y casos de uso actuales, migraciones, permisos, consultas, pruebas y herramientas de diseño existentes en `.agents/skills/` cuando sean pertinentes. No inventes políticas oficiales ni amplíes alcance por intuición. Si hay contradicciones, documenta y aplica la alternativa segura y reversible; si bloquea una decisión institucional, deja ese punto pendiente sin bloquear el resto.

## 2. Preparación
- Trabaja en la carpeta local existente GRED-SOPORTE, no reclones. Comprueba `git status`, rama, remotos y HEAD. Base auditada main `c6e4301445fd02757d192486df6bc89270b7cb4e`; si avanzó, inspecciona diferencias y conserva cambios legítimos. No sobrescribas trabajo local. Si hay cambios sin confirmar, identifica su origen y preserva su contenido antes de cambiar de rama.
- Crea `revision/responsable-csi-v1` desde main actualizado (o continúa esa rama si ya existe). No fusiones en main todavía: la integración se autorizará tras revisión.
- Ejecuta baseline PHPUnit y verifica migraciones/compilación en entorno local de desarrollo. Referencia previa: 56 pruebas, 833 aserciones; no presupongas que sigue siendo el mismo resultado.
- Mantén PHP 8.3, PostgreSQL, Tailwind 3.4, HTML/CSS/JS, Docker Compose y arquitectura Domain/Application/Infrastructure/Presentation. Reutiliza casos de uso y componentes; no migres framework, no agregues dependencias pagadas. Migraciones aditivas; conserva registros, identificadores SOL/CSI, enlaces, permisos válidos y comportamiento previo salvo cambios explícitos.
- Crea un control de avance RF/RN/R01–R24 en `docs/responsable-csi-v1-implementacion.md`. Implementa y verifica por incrementos A–E; registra commits coherentes y resultados para permitir reanudación si se interrumpe la sesión. No repitas trabajos terminados.

## 3. Incrementos de implementación

### A — Fundamentos y gestión de solicitudes
RF-R02–R07, R24; R01, R04–R06, R13, R17.
- Corrige el registro por terceros del ingeniero, reutilizando `CreateRequestForOther`. Distingue solicitante, registrador, canal, oficina y autor. Permite clasificar y asignar opcionalmente en una operación coherente; no inventes campos ni autoasignaciones. Evita duplicados al reintentar; valida servidor y CSRF.
- Actualiza bandeja global: clasificación faltante por tipo/categoría/prioridad, sin asignar, orden por prioridad y antigüedad, filtros servidor, paginación, contexto de retorno, datos y evidencias por recurso.
- Expediente: campos V2 y datos desconocidos explícitos; soluciones, historial, tareas, notas, modalidad y código patrimonial. Corrige permisos por recurso y protege adjuntos. No permitas que clasificar o autoasignarse implique acceso global; comprueba asignación vigente dentro de la transacción de mutaciones sensibles para evitar carreras.
- Inspecciona `request.assign` y grants existentes; no amplíes ni revoques silenciosamente autorizaciones previas legítimas. Separa autoasignación de gestión global y documenta los casos de compatibilidad.

### B — Operación y colaboración
RF-R08–R13, R26; R03, R07–R09, R13–R14.
- Separa waiting (impedimento) de submitted (tarea por validar); calcula ambos independientemente. Gestión de impedimentos en Solicitudes, orientación y apoyo técnico del ingeniero sin reasignación ni cambio de autoría; comunicación interna y avisos pertinentes.
- Mis atenciones del ingeniero: reutiliza el flujo técnico del locador respetando las asignaciones propias; conserva bloqueo por tareas abiertas y resolución sin aprobación rutinaria.
- Registro retrospectivo: permiso específico, operación atómica, solución/modalidad obligatorias, fecha efectiva opcional no futura, fecha de registro real. No fabriques inicio ni duración; advierte duplicados potenciales. Aviso al ingeniero. No habilites por defecto al locador.
- Disponibilidad temporal separada de cuenta activa; no GPS, asistencia ni reprogramación automática.
- Autoasignación provisional: capacidad independiente, datos mínimos de solicitudes elegibles sin notas privadas/adjuntos; adquisición atómica; no tomar casos ajenos ni cerrados. Mantén deshabilitada la concesión por defecto hasta autorización específica.
- Sustituye demora fija de 48h como juicio de desempeño por antigüedad/última actividad informativa. No SLA ni sanciones.

### C — Continuidad, equipo y administración
RF-R14–R16, R21–R25; R10–R13, R18–R19, R22.
- Distingue tareas asignadas, enviadas, devueltas, validadas y canceladas. Valida relaciones y responsabilidad; separa mis validaciones de seguimiento global, intervención del ingeniero auditada. No confundir contador de tareas con solicitudes. Consolida administración de supervisiones en Equipo.
- Transferencia y baja: detecta solicitudes, tareas y supervisiones pendientes. No dejes casos huérfanos, no borres entregas y no canceles silenciosamente. Como política provisional, implementa protección conservadora: bloquea reasignación/baja incompatible hasta que exista una decisión explícita válida; prepara opciones de conservar o transferir supervisor elegible o cancelar con motivo, sin activar una política nueva automática antes de validación institucional. Conserva trazabilidad y evita perder trabajo. Prueba revocaciones de supervisión.
- Usuarios: oficina al alta y edición; protege último responsable y cuenta propia. Restablecimiento seguro: credencial temporal o equivalente, cambio obligatorio, revoca sesiones, no revelar contraseña previa ni almacenar secretos en logs. Alta delegada provisional limitada exclusivamente a worker por servidor y permiso independiente; no otorgar automáticamente, no permitir escalamiento ni administración de otros roles.
- Catálogos básicos de oficinas y categorías: altas/edición/desactivación no destructiva, preservar referencias, sin inventar organigrama. Mantén capacidades provisionales controladas por autorización y registra qué queda pendiente de activación/validación.

### D — Actividad, indicadores y reportes
RF-R01, R17–R20; R02, R05, R15–R16.
- Centro de control con contadores y enlaces equivalentes, decisiones por prioridad, carga correcta, impedimentos y validaciones diferenciadas. Sin limitar artificialmente equipo a tres miembros.
- Historial global paginado, filtros servidor por fecha, evento, actor y caso; etiquetas de eventos V2. Mejora explícita del locador RF-R18: historial personal completo paginado y filtrado, incluyendo resúmenes tras reasignación sin acceso al expediente ajeno.
- Reportes: separar cohorte por registro, eventos por fecha y situación actual; no llamar corte histórico a un estado actual. Atribuir actividad al autor real, distinguir casos únicos/eventos, primera resolución/reaperturas, modalidad y tiempos conocidos. No inferir duración retroactiva. Prueba registros creados en octubre y resueltos en noviembre, reaperturas y múltiples participantes. Zona America/Lima y límites/denominadores claros.
- PDF/CSV reales consistentes con filtros y unidades, proteger CSV contra fórmulas, evitar datos internos innecesarios. No inventar formato contractual ni oficial. Mantener autorización en exportación.

### E — Interfaz, integración y verificación
RF-R01–R26 transversal; R20–R24.
- Implementa las siete secciones aprobadas: Centro de control, Solicitudes (impedimentos incluidos), Equipo y tareas, Mis atenciones, Actividad del CSI, Reportes y Administración. Notificaciones y perfil en encabezado. No agregar menú independiente de impedimentos ni pantallas vacías de configuración.
- Graphite & Petroleum / Refined Industrial Tech, tokens y jerarquía del prototipo aprobado. Comparte componentes genéricos del locador, sin cambiar su estética ni duplicar lógica. Menú tablet colapsable y móvil compacto. SVG local, fuentes Inter e IBM Plex Mono con licencias válidas si se incorporan, fallbacks locales. No usar CDN innecesaria ni fuentes de pago. Nombre Centro de Sistemas e Informática; confirmar denominaciones institucionales pendientes. Mantén acciones contextuales, estados vacíos, error/éxito, foco, teclado, contraste y textos no dependientes solo del color.
- No simular funcionalidades con botones inertes ni copiar datos ficticios. Formularios, permisos, filtros y reportes deben funcionar con backend real. Prueba en 375, 768, 1024 y 1440 px con escenarios aislados, incluidas solicitudes esperando y tareas devueltas; evidencia visual de cada módulo y acciones relevantes, sin PII ni datos reales.

## 4. Aceptación y publicación
- Ejecuta pruebas automatizadas tras cada incremento y suite completa final (`docker compose exec -T app composer test` o equivalente del repositorio), `npm.cmd run build:assets`/`npm run build:assets`, lint PHP, migraciones en BD de prueba, `git diff --check`. No migrar una BD de producción ni usar reset de datos reales. Conserva salidas auténticas en `docs/evidencias-responsable-v1/`.
- Agrega pruebas positivas y negativas de roles, permisos/recursos, CSRF, carrera de autoasignación, transferencia, baja, restablecimiento, alta delegada, espera/validaciones, reportes y regresión de RF-L01–L18. No declarar aprobado un escenario sin evidencia. Revisa datos largos, navegación, teclado y contraste; WCAG AA es objetivo, no certificación.
- Informe final `docs/responsable-csi-v1-implementacion.md`: matriz de cada RF-R01–R26 y RN01–RN13, transición R01–R24, regresión locador, estado (implementado y probado / parcial / diferido / bloqueado), archivos y pruebas concretas, decisiones provisionales, migraciones, limitaciones, capturas, comandos y resultados. Señala explícitamente cualquier desviación visual, funcional o de alcance. No declarar aprobación institucional.
- Revisa git diff y excluye credenciales, `.env`, volcados, datos personales y archivos de ejecución. Commits pequeños y verificables; publica `revision/responsable-csi-v1` sin force push y sin fusionar main. Entrega SHA, enlace, estado local/remoto, resumen de pruebas y ruta del informe. Si hay un fallo, corrige o registra el bloqueo real; no informes éxito falso. Si se agota cuota, deja checkpoint con siguiente paso concreto.

Fuera de alcance: agenda formal, GPS, asistencia, rankings, SLA, inventario integral, compras, Patrimonio, AnyDesk integrado, monitoreo o administración de infraestructura, autorregistro público, informes oficiales no confirmados y rediseño de practicante/trabajador. No reabrir ni rediseñar el locador fuera de los cambios explícitos de integración. Comienza por la preparación y el incremento A, continúa por B–E con comprobaciones; no te limites a entregar un plan.
