# Cierre correctivo del Responsable CSI V1

## Base y conservación

El trabajo local parte del commit `44e9dde04915facdeba599f461c2471146f3ca79`, que coincide con `origin/main`. Se conserva la arquitectura por capas, las migraciones aditivas, la integración de Locador V1, la autenticación, los permisos, usuarios, tareas, historial y exportaciones existentes. No se modificó la base persistente del proyecto.

## Correcciones realizadas

- Reorganicé la navegación en Gestión operativa, Supervisión, Administración y Soporte; separé Equipo CSI de Tareas y validaciones y corregí los enlaces de administración.
- El dashboard presenta cifras reales de solicitudes sin asignar, en atención, en espera y solucionadas hoy; mantiene decisiones y validaciones pendientes en sus secciones operativas.
- Las operaciones de asignación, asignación asistida, autoasignación y transferencia revalidan elegibilidad, rol, permiso, cuenta y disponibilidad en transacción.
- La transferencia individual valida todas las tareas abiertas y conserva historial, autoría y supervisor autorizado. La transferencia múltiple permite distintos tratamientos por tarea y solicitud; si una validación falla, revierte el lote completo.
- Los informes distinguen cohorte, movimientos históricos y situación actual. Incluyen recurrencia por código patrimonial registrado y reaperturas, sin presentar frecuencia de categoría como recurrencia comprobada por equipo.
- Añadí recomendaciones técnicas estructuradas al historial existente y una exportación PDF protegida por `request.view_all`. El locador asignado recibe la notificación que ya produce el evento de apoyo.
- Añadí ayuda contextual para el Responsable CSI.
- Corregí el ancho implícito de la grilla del acceso a 320 px, retiré las fuentes remotas y declaré Inter Variable local. Se añadió favicon SVG local para evitar solicitudes fallidas.

## Verificaciones ejecutadas

- PHPUnit, 4 de diciembre de 2026: **66 pruebas, 1.055 aserciones, 0 fallos**. PHP 8.3.37, PHPUnit 11.5.57. Evidencia en [phpunit-final-2026-12-04.txt](evidencias-responsable-csi-v1/phpunit-final-2026-12-04.txt).
- Las pruebas de integración validan lote atómico con decisiones de tarea diferentes, registro técnico, descarga PDF y denegación del PDF a un rol sin permiso.
- La actualización histórica se repitió desde el esquema del commit `02c2d38aeddf3b1c5c80bda3611e3995622d88b1` en PostgreSQL temporal sin volumen persistente. Se conservaron 4 usuarios y registros sintéticos de solicitud, asignación, historial, tarea y supervisión; se aplicaron 23 migraciones y las comprobaciones de conservación, permisos, autoría e idempotencia pasaron. Evidencia en [actualizacion-historica-2026-12-04.md](evidencias-responsable-csi-v1/actualizacion-historica-2026-12-04.md); script reproducible: [verify-historical-upgrade.ps1](../bin/verify-historical-upgrade.ps1).
- PHP lint, `composer validate --no-check-publish`, `docker compose config --quiet`, `npm.cmd run build:assets`, `node --check public/assets/batch-transfer.js` y `git diff --check` finalizaron correctamente. Tailwind avisó que `caniuse-lite` está desactualizado.
- Docker Compose informa `app` y `db` saludables y `web` activo. La página pública se recargó en Chrome: seis viewports sin desbordamiento horizontal, `favicon.svg` con HTTP 200 y ninguna excepción JavaScript ni respuesta fallida en la inspección final. Capturas y métricas en [responsive-check-2026-12-04.md](evidencias-responsable-csi-v1/responsive-check-2026-12-04.md).
- No se usaron ni borraron volúmenes persistentes. La base temporal y los datos fueron sintéticos.

## Pendiente para declarar cierre definitivo

- No se encontró el prompt maestro de 69 secciones ni la matriz de 86 escenarios. No reconstruí criterios ausentes. El documento de requisitos disponible incluye RF-R01 a RF-R26 y RN01 a RN13.
- Falta prueba histórica ampliada para registros de meses distintos, varios autores/oficinas/categorías, reasignación, reapertura y contexto histórico incompleto.
- Se inspeccionó la pantalla pública de acceso en Chrome con emulación de viewport a 320, 375, 768, 1024, 1280 y 1440 px. Se corrigió el ancho mínimo implícito de la grilla; el documento ya no excede el viewport, incluso a 320 px. Las capturas están en [responsive-login](evidencias-responsable-csi-v1/responsive-login/). No se pudo acceder con una sesión de prueba a las vistas privadas; quedan pendientes la revisión visual de esas pantallas y la inspección de errores JavaScript/HTTP autenticados.
- La revisión visual autenticada de las pantallas privadas y su inspección JavaScript/HTTP quedan pendientes porque no se usó una sesión de prueba en el navegador. El conjunto principal de rutas está cubierto por pruebas HTTP, pero eso no sustituye la inspección visual autenticada.

La especificación maestra de 69 secciones y la matriz de 86 escenarios no están en los archivos del proyecto ni en los adjuntos disponibles; no se inventaron esos criterios. La especificación local complementaria contiene RF-R01–RF-R26 y RN01–RN13. La matriz de pruebas históricas extensa también queda pendiente; la comprobación reproducible ejecutada cubre un conjunto sintético acotado.

## Fase 4 — coherencia funcional, informes y exportaciones

### Correcciones e implementación

- La vista de solicitudes activa solo aplica el estado predeterminado cuando no hay un criterio explícito incompatible. Las exportaciones de la bandeja conservan los filtros de esa consulta, omiten la paginación y no agregan silenciosamente un período.
- Separé las unidades temporales: cohorte por fecha efectiva (con fecha de registro como alternativa explícita), acontecimientos por fecha efectiva y captura, y estado actual al momento de consultar. El informe indica cuándo los snapshots históricos no permiten aplicar una dimensión.
- Autor del acontecimiento se filtra aparte del responsable técnico actual. Se identifican límites históricos para filtros de prioridad, asignación, modalidad, tipo, canal, patrimonio y situación actual.
- El panel cuenta acontecimientos de resolución en «Resoluciones hoy» y comunica solicitudes únicas por separado; una solicitud resuelta, reabierta y resuelta otra vez cuenta como dos eventos y un caso.
- El informe concentra agregaciones en aplicación/repositorio y organiza resumen, solicitudes, equipo, impedimentos, practicantes e historial técnico. PDF operativo, CSV de cohorte y CSV de acontecimientos se separan por alcance; PDF de la bandeja y CSV/PDF analíticos conservan sus propios criterios temporales.
- Se mantuvo el permiso `report.view`, la protección de CSV contra fórmulas, el BOM UTF-8 y la paginación del PDF. No se añadieron migraciones ni se cambiaron datos persistidos.
- Se corrigió el ajuste móvil de la navegación superior, los filtros y las tarjetas del informe. Las pestañas y las tablas extensas conservan desplazamiento horizontal cuando lo requieren.

### Comprobaciones del 7 de diciembre de 2026

- PHPUnit 11.5.57 sobre PHP 8.3.37: **66 pruebas, 1.126 aserciones, 0 fallos, 0 warnings**. La integración CSI dirigida pasó con **1 prueba y 275 aserciones**.
- Las pruebas incluyen filtros de bandeja y sus conjuntos, descargas completas frente a paginación, permisos, UTF-8 y fórmula CSV, alcance del autor, resolución retrospectiva, exportación PDF y dos resoluciones en un caso reabierto.
- PHP lint en controladores, aplicación, dominio, repositorio, PDF, vistas y pruebas; `composer validate --no-check-publish`; build Tailwind; `git diff --check`; Docker Compose con aplicación y PostgreSQL saludables. La build avisó únicamente que `caniuse-lite` está desactualizado.
- Evidencias sintéticas y capturas autenticadas de informe en escritorio, tablet y móvil: [docs/evidence/phase-4](evidence/phase-4/README.md). Convenciones de fecha, filtros, unidades, exportaciones y límites: [csi-reporting-metrics.md](requirements/csi-reporting-metrics.md).

El conjunto es una regresión funcional de las rutas y reglas cubiertas; no equivale a la matriz de veinte escenarios aislados ni a la verificación integral de todas las pantallas y tamaños, que corresponde a la Fase 5.
