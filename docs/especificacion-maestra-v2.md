# SISTEMA-GRED — Especificación Maestra V2

**Corte de referencia:** 10/12/2026, `main`, commit `bea0fe81f3af1485dbc53929e563a35fe818cac2`.<br>
**Estado:** propuesta consolidada de trabajo; no constituye aprobación institucional.<br>
**Regla de precedencia:** esta especificación coordina el alcance del producto. Los requisitos detallados existentes, decisiones registradas y evidencias se conservan. Cualquier contradicción se documenta y se resuelve explícitamente; no se sustituye una regla implementada por una propuesta sin autorización.

## 1. Producto y alcance

Plataforma web interna del CSI de la Gerencia Regional de Educación de Lambayeque para centralizar solicitudes de soporte, intervenciones técnicas, supervisión, tareas delegadas, historial e informes. Debe formalizar el trabajo sin burocratizarlo. El CSI suele contar con un ingeniero responsable, un locador (ocasionalmente dos) y practicantes. El diseño debe servir a ese equipo reducido, con usuarios de conocimientos tecnológicos variados y recursos limitados.

**V1:** autenticación, cuentas, permisos, solicitudes, asignación, atención, impedimentos, continuidad, tareas vinculadas a solicitudes, notificaciones, auditoría e informes. Código patrimonial opcional para identificar equipos sin integración con Patrimonio.

**Fuera del alcance inmediato:** inventario integral, mantenimiento preventivo programado, actividades internas desvinculadas de solicitudes, consumibles, monitoreo o administración directa de infraestructura, integraciones externas automáticas, aplicación nativa y SLA no confirmados. No retirar funcionalidades existentes para aplicar esta delimitación sin autorización.

## 2. Perfiles y arquitectura de información

| Perfil | Objetivo | Navegación / experiencia |
|---|---|---|
| Responsable CSI | Dirigir, supervisar, decidir y atender personalmente cuando corresponda | Vista general, Solicitudes, Mis atenciones, Equipo CSI, Tareas y validaciones, Informes, Administración (usuarios, permisos, áreas, catálogos, auditoría), Ayuda |
| Locador CSI | Atender con rapidez y documentar resultados | Mi jornada, Mis atenciones, Mi actividad, Tareas por validar, Mis informes, Ayuda y acciones de registro/autoasignación/alta delegada según permisos |
| Practicante CSI | Ejecutar trabajo delegado y corregirlo bajo supervisión | Inicio, Mis tareas y Mi actividad; entregas propias y registro complementario por supervisor verificado; ayuda, perfil y notificaciones comunes. No administra proyectos ni horas. |
| Trabajador GRED | Solicitar asistencia y consultar su progreso sin conocimientos técnicos | Inicio, Nueva solicitud, Mis solicitudes, detalle, notificaciones y guía. Evaluar oficina predeterminada, impacto laboral y comunicación de persistencia del problema antes de añadirlos |

No convertir los cuatro perfiles en variantes de un administrador genérico. Compartir componentes y reglas, diferenciar navegación y jerarquía. El practicante no es un técnico autónomo; el trabajador no accede a expedientes ajenos.

## 3. Reglas de negocio rectoras

- RN-V2-01. Solicitante, registrador, responsable vigente y autor de cada evento son identidades distintas. La supervisión no transfiere la autoría.
- RN-V2-02. Estado y asignación son independientes. Conservar códigos y transiciones existentes (`pending`, `in_progress`, `waiting`, `resolved`, `closed`, `cancelled`). No crear un estado SQL adicional para «sin asignar» o «asignada» sin justificación y aprobación.
- RN-V2-03. El responsable dirige y puede conceder facultades individuales al locador. Informar resultados no exige aprobación manual sistemática. Cierre, cancelación, reapertura y autoasignación respetan las capacidades y condiciones implementadas; la política institucional definitiva debe confirmarse.
- RN-V2-04. Soportar registro asistido por terceros y canal de origen; conservar solicitante real y registrador. Atención rápida para incidencias simples, progresiva con avances opcionales para casos complejos y registro retrospectivo autorizado cuando la operación ya ocurrió. No inventar horas o eventos históricos.
- RN-V2-05. Solución obligatoria al resolver; diagnóstico y notas intermedias según necesidad. No resolver con tareas abiertas cuando la regla de negocio lo impide. Separar notas internas de información autorizada al solicitante.
- RN-V2-06. Espera por impedimento distinta de validación de tareas. Registrar motivo y comunicación; facilitar siguiente acción y coordinación sin atribuir culpas ni automatizar trámites externos.
- RN-V2-07. Clasificación y prioridad consideran gravedad, impacto y urgencia. Mantener prioridades existentes y compatibilidad histórica; no inventar plazos ni imponer una matriz automática no aprobada.
- RN-V2-08. La autoasignación requiere autorización independiente y adquisición atómica; no concede vista global ni acceso previo a notas internas/adjuntos ajenos. La creación delegada de cuentas se limita al rol trabajador.
- RN-V2-09. Disponibilidad operativa, vigencia de relación laboral y acceso de cuenta son conceptos distintos. Preservar historial al desactivar usuarios; proteger último responsable activo y resolver pendientes y supervisiones según las políticas existentes.
- RN-V2-10. Transferencias conservan autoría, asignaciones anteriores y tareas. Aplicar las opciones explícitas de tratamiento de tareas soportadas por el código; no transferir ni cancelar silenciosamente. Lotes atómicos.
- RN-V2-11. El ingeniero configura relaciones de supervisión; el locador solo delega y valida en su ámbito autorizado. El practicante entrega y corrige, no aprueba su propio trabajo. Conservar historial de revisiones y estados existentes.
- RN-V2-12. Adjuntos privados y acceso según propiedad, asignación o relación autorizada. Evidencias del trabajador opcionales; carga de evidencia técnica propia del locador no es requisito V1 vigente.
- RN-V2-13. Las operaciones sensibles deben validarse en servidor por rol, permiso, recurso y estado; no confiar en controles ocultos. Registrar auditoría sin secretos ni datos personales innecesarios.
- RN-V2-14. La resolución y el cierre administrativo son conceptos distintos; conservar transiciones actuales. La reapertura conserva historial y requiere las condiciones autorizadas. Comunicación de persistencia por el trabajador es propuesta, no regla aprobada.
- RN-V2-15. Los cambios de fecha efectiva y de captura, actor y responsable no son intercambiables. Respetar `America/Lima`, unidad de conteo, filtros y límites históricos documentados.

## 4. Matriz semántica de permisos

B = capacidad base dentro del alcance autorizado; D = delegada expresamente y condicionada; A = solo recurso propio/asignado/relación autorizada; — = no atribuida por ese rol. No concede permisos nuevos. Los identificadores, grants y restricciones efectivos se verifican contra el catálogo, el servidor y `docs/requirements/matriz-permisos.md`.

| Capacidad | Responsable | Locador | Practicante | Trabajador |
|---|---|---|---|---|
| Registro y consulta de solicitud propia | B/A | Según permiso | Según permiso | B/A |
| Registro por terceros | B | D | — | — |
| Vista global y asignación a otros | B | — por defecto | — | — |
| Autoasignación y bandeja mínima | B | D | — | — |
| Clasificación y prioridad | B | D+A | — | — |
| Inicio, avance, espera, solución | A | A | — | — |
| Registro retrospectivo | B | D+A según política/ruta | — | — |
| Cierre, cancelación, reapertura | B según estado | D+A | — | — |
| Instrucciones y coordinación | B | A | Solo trabajo delegado | Información visible propia |
| Transferencias, disponibilidad, supervisores | B | Según política propia para disponibilidad | — | — |
| Delegar tareas | B según caso | D+A | — | — |
| Entregar y corregir tarea | — | Según tarea/rol | A | — |
| Revisar, devolver y validar tarea | B según caso | D+A | — | — |
| Historial personal | B/A | A | A según alcance vigente | A visible |
| Informes globales | B | — por defecto | — | — |
| Informes personales | B/A | A según permiso | Por validar | — |
| Crear cuentas de trabajadores | B | D limitada | — | — |
| Administrar cuentas, roles, permisos, catálogos y auditoría | B | — salvo permiso específico separado | — | — |
| Notificaciones | A | A | A | A |

## 5. Flujos integrados

**Solicitud ordinaria:** trabajador registra → CSI clasifica y asigna → técnico autorizado inicia o ejecuta atención rápida → registra solución o impedimento → informa al CSI y al trabajador según visibilidad → cierre autorizado cuando corresponda. No obligar a aprobar manualmente todas las soluciones.

**Solicitud directa/retrospectiva:** CSI registra por tercero → autoasigna o asigna si procede → documenta lo realizado con fecha efectiva conocida y fecha de captura → historial y avisos. Las capacidades específicas pueden diferir por rol; no ampliar rutas durante la fase documental.

**Impedimento:** técnico registra motivo y comunicación → responsable decide, orienta o coordina → reanudación autorizada cuando se resuelve dependencia → solución. No medir espera como incumplimiento de SLA inexistente.

**Practicante:** supervisor autorizado delega tarea vinculada al caso → practicante consulta instrucciones y entrega → supervisor valida o devuelve con observaciones → corrección y reenvío si corresponde. El responsable conserva la capacidad de supervisión de acuerdo con sus permisos.

**Continuidad:** responsable identifica indisponibilidad o salida → revisa casos y tareas → selecciona destinatario elegible y tratamiento explícito → transferencia atómica y auditada → conserva registros anteriores.

## 6. Arquitectura y datos

Conservar monolito modular por capas: Domain (reglas/contratos), Application (casos de uso), Infrastructure (PDO, servicios y almacenamiento), Presentation (HTTP, vistas y assets). PHP 8.3, PostgreSQL 16, HTML/Tailwind/JavaScript, Nginx y Docker Compose; PHPUnit y Git. Versiones exactas según manifiestos/lock. No migrar a frameworks, SPA o microservicios sin necesidad demostrada.

Modelo conceptual: usuarios, roles, permisos y concesiones individuales; áreas, categorías, prioridades y estados; solicitudes, asignaciones, historial, soluciones, adjuntos privados, tareas y supervisiones, notificaciones y auditoría administrativa. El modelo físico se referencia a las migraciones reales; no inventar tablas ni cardinalidades. Mantener migraciones aditivas e idempotencia, transacciones, integridad referencial y compatibilidad histórica. `public/index.php` es candidato a revisión de mantenibilidad incremental, no a reescritura inmediata.

## 7. Design System objetivo

Mantener minimalismo institucional claro, profesional y funcional. Los tokens de Tailwind publicados en `bea0fe8` ya incluyen `#123B70` (azul principal), `#1D5BBF` (interactivo), `#0F766E` (verde petróleo), `#E6F4F1` (superficie verde suave) y `#F5F7FB` (fondo). Usar blanco para superficies, tinta `#17263C`, secundario `#52637A` y borde `#DEE5EE` según los estilos operativos vigentes. El color exacto no se afirma oficial de la GRED. No introducir paletas alternativas ni duplicar tokens; resolver los detalles y sus contrastes en Fase 2.

Inter Variable local; iconografía lineal consistente (Lucide como dirección de diseño, verificar SVG existentes antes de reemplazar); escala de espaciado de 4 px; jerarquías claras, bordes discretos, estados semánticos con texto además del color. Desktop First para perfiles operativos, autoservicio adaptado a celular. Conservar layouts validados de Responsable y Locador. Utilizar gráficos de barras/líneas solo cuando faciliten decisiones. Tablas con filtros, paginación, estados vacíos y scroll local cuando sea necesario. Formularios con etiquetas persistentes, errores explícitos y confirmación de operaciones sensibles. Objetivo WCAG 2.2 AA, no certificación actual. Evaluar 320, 375, 768, 1024, 1280 y 1440 px; no imponer nuevas medidas sin pruebas.

Fuente visual vigente a consolidar: `tailwind.config.js`, `public/assets/manager-v1.css`, `public/assets/technician-v1.css` y CSS fuente. Documentación antigua (`docs/design-system.md` y sistema persistente) contiene referencias de paleta/tipografía anteriores; marcar su vigencia o actualizarla documentalmente, sin tocar CSS en Fase 1. Nombre técnico SISTEMA-GRED; nombre visible actual CSI Soporte/Soporte CSI; CSI Gestión es propuesta pendiente de decisión.

## 8. Informes e indicadores

`docs/requirements/csi-reporting-metrics.md` es la referencia especializada para fórmulas, fechas y alcance. Separar cohorte, eventos, solicitudes únicas, situación actual y autoría. Una reapertura seguida de otra solución puede generar dos resoluciones de una solicitud. Mantener cuatro métricas temporales y sus muestras (recepción–asignación, recepción–inicio, recepción–primera resolución, inicio–primera resolución), límites de snapshots históricos y fechas de sustitución. No inventar datos faltantes ni calcular horas efectivas de trabajo a partir de intervalos concurrentes sin definición aprobada.

Exportaciones PDF/CSV completas según filtros, permisos, fechas y unidad; no limitarlas a la página visible. Conservar paginación PDF, codificación, protección frente a fórmulas CSV y archivos autorizados. Informes personales limitados a actividad propia y contexto permitido. No clasificar automáticamente rendimiento por cantidad de casos ni afirmar formatos contractuales aprobados. Recurrencia por código patrimonial distinta de frecuencia por categoría y de eventos de reapertura.

## 9. Seguridad, calidad y entrega

Conservar autenticación y sesiones, hash seguro de contraseña, primer cambio, revocación, CSRF, escape de salida, consultas parametrizadas, autorización por recurso, archivos privados y auditoría. Verificar acceso negativo, concurrencia, duplicados, manipulación de formularios, revocación, validación de adjuntos y conservación histórica. Pruebas unitarias, integración, flujos HTTP, navegador autenticado, responsive, teclado, contraste y recuperación. No introducir dependencias ni migraciones destructivas. Usar datos sintéticos, ambiente aislado y no publicar secretos.

**Definition of Done:** requisito y alcance claros; implementación y reglas comprobadas; permisos negativos probados; interfaz coherente y accesible dentro del alcance; regresión de otros roles; evidencias reproducibles; documentación actualizada; limitaciones expresas. Una publicación no equivale a aceptación institucional.

**Entrega:** confirmar infraestructura, HTTPS, acceso institucional, cuentas iniciales, responsable de mantenimiento, conservación de información, respaldos de PostgreSQL y adjuntos, restauración aislada, capacitación y prueba con usuarios reales. `docs/entrega.md` contiene procedimientos locales; no afirmar producción desplegada.

## 10. Estado de implementación y trazabilidad inicial

I = implementación identificada en código/documentación y evidencias previas (no aceptación completa); P = parcial o por consolidar; V = decisión/validación pendiente; F = fuera del alcance inmediato. Esta matriz agrupa capacidades; Codex debe ampliarla por ID RF-L01–RF-L18, RF-R01–RF-R26 y HU01–HU16 consultando sus fuentes y código, sin inventar trazas.

| ID | Capacidad | Estado | Referencia principal para contrastar |
|---|---|---|---|
| V2-01 | Arquitectura y persistencia | I | `src/`, `database/`, `docker-compose.yml` |
| V2-02 | Autenticación, cuentas y sesiones | I | `src/Application/Authentication/`, `SessionRevocationTest.php` |
| V2-03 | Permisos delegados y alcance | I | `docs/requirements/matriz-permisos.md`, `CanAccess.php`, `ResponsableCsiFlowTest.php` |
| V2-04 | Solicitudes y adjuntos del trabajador | I | `request-new.php`, `WorkerRequestFlowTest.php` |
| V2-05 | Seguimiento y solución visible | I | `request-detail.php`, `WorkerRequestFlowTest.php` |
| V2-06 | Dirección operativa y bandeja de decisiones | I | `manager-dashboard.php`, `docs/requirements/responsable-csi-v1.md` |
| V2-07 | Asignación, disponibilidad y continuidad | I | `PdoManagementRepository.php`, `ResponsableCsiFlowTest.php` |
| V2-08 | Atención técnica rápida/progresiva | I | `RecordTechnicianAction.php`, `docs/locador-v1-implementation.md` |
| V2-09 | Registro asistido y retrospectivo | I | `CreateRequestForOther.php`, `RegisterRetrospectiveRequest.php`; precisar alcance por rol |
| V2-10 | Historial, código patrimonial y auditoría | I | `PdoAssignedRequestRepository.php`, `PdoInsightsRepository.php` |
| V2-11 | Informes y exportaciones | I | `ReportRequests.php`, `PdfReport.php`, `docs/evidence/phase-5/validation-matrix.md` |
| V2-12 | Tareas, supervisión y validación | I | `PdoTaskRepository.php`, `CsiOperationalFlowTest.php` |
| V2-13 | Notificaciones internas | I | `PdoNotificationRepository.php`, `docs/notificaciones.md` |
| V2-14 | Experiencia especializada del practicante | P | `dashboard.php`, `intern-task-list.php`, `intern-task-detail.php`; requisitos especializados por validar |
| V2-15 | Experiencia especializada del trabajador | P | `worker-dashboard.php`, `request-new.php`, `request-detail.php`; mejoras por validar |
| V2-16 | Design System y componentes globales | P | `tailwind.config.js`, CSS por rol, `docs/design-system.md` |
| V2-17 | Seguridad, accesibilidad y rendimiento integral | P | `docs/evidence/phase-5/accessibility-checks.md`; falta comprobación integral |
| V2-18 | Especificaciones y backlog vigentes | P | `docs/product-backlog-reconstruido.md`, requisitos y decisiones existentes |
| V2-19 | Validación final de los cuatro roles | V | Fase 5 V2 agrega recorridos y regresión técnica de los cuatro perfiles, incluido el flujo autenticado trabajador→CSI→Locador; quedan pendientes aceptación institucional y auditoría integral de Fases 6–7 |
| V2-20 | Validación institucional y despliegue | V | `docs/entrega.md`; sin evidencia de aceptación/producción |
| V2-F01 | Inventario, mantenimiento programado, SLA formal y otras ampliaciones | F | Alcance de esta especificación y decisiones previas |

**Corte histórico documentado:** la Fase 5 del Responsable/Locador publicó 70 pruebas, 1.730 aserciones, 20 escenarios analíticos y 77 capturas. No equivale a certificación completa de WCAG ni validación con usuarios reales.

**Actualización técnica V2 — Fase 5 transversal (11/12/2026):** la evidencia de pruebas, matriz E01–E26, CSP y visualización de cuatro perfiles se conserva en [`evidence/v2-phase-5-integracion/`](evidence/v2-phase-5-integracion/). Esta integración verifica técnicamente continuidades entre los cuatro perfiles; los resultados de la suite final se registran en `test-results.md`. No implica aceptación institucional ni da por ejecutada la Fase 6.

## 11. Decisiones abiertas

- Institucionales: política de cierre/cancelación/reapertura, autorización de facultades delegadas, formato de informes, identidad oficial, procedimiento de alta de cuentas, conservación de datos, infraestructura y responsables de mantenimiento.
- Operativas: reprogramación, concurrencia de atenciones y tratamiento de tareas durante transferencias; validar las políticas existentes antes de introducir cambios. Evidencias técnicas del locador y actividades no vinculadas a solicitudes siguen fuera del alcance inmediato.
- Practicante y trabajador: levantamiento específico, criterios de aceptación y navegación definitiva. Las sugerencias de esta especificación no son autorización automática de desarrollo.

## 12. Roadmap restante y puertas de cierre

1. **Consolidación documental (actual):** especificación V2, matriz por requisito, registro de discrepancias, backlog y directrices de Codex; preservar documentos y evidencias. Solo documentación.
2. **Design System:** una fuente vigente, tokens y componentes coherentes, comparación visual y regresión de los perfiles operativos.
3. **Practicante:** levantar requisitos, contrastar base existente, diseñar e implementar solo brechas aprobadas, probar y publicar.
4. **Trabajador:** levantar requisitos, simplificar autoservicio, validar mejoras, implementar brechas, probar y publicar.
5. **Integración transversal:** autenticación, perfil, notificaciones, ayuda, navegación y flujos entre cuatro roles.
6. **Auditoría integral:** seguridad, accesibilidad, responsive, rendimiento, concurrencia, errores y regresiones; documentar evidencias.
7. **Validación institucional:** pruebas con usuarios, observaciones, decisiones y correcciones autorizadas.
8. **Entrega:** despliegue, restauración, manuales y capacitación; aprobación de entrega.

## 13. Directrices permanentes para Codex (base de AGENTS.md)

- Inspeccionar estado Git, requisitos y código antes de editar. No descartar cambios locales ni usar operaciones destructivas. Trabajar sobre base verificada y cambios acotados.
- Consultar esta especificación, requisitos de Locador/Responsable, matrices de permisos/transición, métricas, decisiones y evidencias. Si discrepan, registrar evidencia y no decidir una regla institucional por iniciativa propia.
- Conservar arquitectura, permisos y funcionalidades existentes. No introducir migraciones, dependencias, rediseños o ampliaciones fuera de la fase autorizada. Reutilizar componentes y respetar fuentes visuales vigentes.
- No afirmar que una prueba fue ejecutada si no lo fue. Distinguir revisión estática, pruebas automatizadas, navegador y aprobación institucional. No usar datos reales, secretos ni adjuntos privados en evidencias.
- Informar archivos modificados, criterios verificados, comandos/resultados reales, límites y riesgos; dejar Git diff limpio y comprobable. Publicar únicamente con autorización y acceso válidos; no force-push.

## 14. Fuentes del corte

- Repositorio: https://github.com/msotolucerokiar-dotcom/SISTEMA-GRED/tree/bea0fe81f3af1485dbc53929e563a35fe818cac2
- `docs/requirements/locador-v1.md`, `docs/requirements/responsable-csi-v1.md`, `docs/requirements/matriz-permisos.md`, `docs/requirements/matriz-transicion-responsable.md`, `docs/requirements/csi-reporting-metrics.md`.
- `docs/locador-v1-implementation.md`, `docs/responsable-csi-v1-implementacion.md`, `docs/evidence/phase-5/`.
- `docs/product-backlog-reconstruido.md`, `docs/decisiones.md`, `docs/design-system.md`, `docs/entrega.md`.
- Levantamiento aportado por la usuaria: especificación inicial de 49 apartados, funciones del locador, 19 preguntas de Locador y 20 preguntas de Responsable. Las observaciones y respuestas tentativas no equivalen a política aprobada.

## Anexo de implementación — Experiencia del Practicante CSI (Fase 3)

La especificación funcional vigente del perfil está en [`requirements/practicante-csi-v1.md`](requirements/practicante-csi-v1.md). La fase entrega Inicio, Mis tareas, Mi actividad y registro supervisado de participaciones vinculadas a casos. Conserva el flujo de entrega y corrección ordinario, los datos reales de fechas y la identidad de cada actor. Esta implementación deriva de la experiencia observada por una practicante de la GRED; no declara política institucional formal. No añade calendarios, asistencia, proyectos, horas ni informes universitarios. El commit `7deab5532c45b2878cb8ee71485ab3d6e4a153ba`, desarrollado en `feature/v2-practicante-csi`, forma parte de `main` (base de consolidación `fbbf05eac10dec18840185ad713313493d125e41`). La aceptación institucional sigue pendiente de Fase 7.


## Anexo de implementación — Autoservicio del Trabajador GRED (Fase 4)

La especificación del perfil es [`requirements/trabajador-gred-v1.md`](requirements/trabajador-gred-v1.md), con RF-T01–RF-T15 y criterios trazables. El portal ofrece registro en lenguaje cotidiano, consulta propia, filtro sencillo y comunicaciones de seguimiento. El impacto indicado se conserva como orientación y no altera prioridad. Las comunicaciones urgente, problema persistente y cancelación solicitada se registran en historial, generan notificaciones existentes y requieren revisión CSI; no ejecutan cambios de estado o prioridad. Se reutilizan `request_history` y `notifications`, sin migración. El registro por Responsable CSI/Locador continúa disponible y sus paneles no se reconstruyen.

El alcance responde a observaciones del contexto de uso y a decisiones de diseño del proyecto; la aceptación institucional, la utilidad de los textos y las reglas de atención deben validarse con trabajadores y CSI. Véanse las pruebas y capturas sintéticas en `evidence/v2-phase-4-trabajador/`. La revisión visual básica no constituye certificación WCAG ni prueba en dispositivos físicos.
