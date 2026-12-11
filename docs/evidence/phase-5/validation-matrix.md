# Matriz de validación — Fase 5

Fecha: 10 de diciembre de 2026. Rama: `feature/responsable-csi-phase-5-validation`. Base de trabajo: `82c5bd31dbfdc46c02cce1a4849396ae4585e16c`.

## Hallazgos de implementación

| ID | Requisito | Cambio comprobado | Evidencia |
|---|---|---|---|
| A | Tendencia diaria e intervalos uniformes | Los datos conservan fechas diarias y el resumen distribuye cinco intervalos sin perder los bordes del período. | `InsightsUseCasesTest::testDailyTrendKeepsPeriodBoundariesAndTimeUnits`; `PdoInsightsRepositoryTest` |
| B | Cuatro métricas temporales con muestra | Recepción/asignación, recepción/inicio, recepción/primera resolución e inicio/primera resolución se calculan por separado y muestran sus muestras. | `PdoInsightsRepository`; `ReportRequests`; `csi-report-times.php`; pruebas unitarias |
| C | PDF completo y paginado | 0, 1, 22, 23 y 100 filas, texto largo, descriptores, códigos y coordenadas se validan sin descartar contenido. | `InsightsUseCasesTest::testPdfPaginatesEmptyNormalAndLargeExportsWithoutDroppingRows`; `testPdfWrapsLongContextAndDescriptorAndKeepsAllContent` |
| D | Codificación PDF y CSV | PDF conserva acentos WinAnsi; CSV conserva BOM UTF-8 y antepone apóstrofo a fórmulas. | Pruebas unitarias y `CsiManagementFlowTest` |
| E | Discrepancia GSAP | `package.json`, lock, instalación y assets usan GSAP 3.15.1. El build detiene la copia si la versión instalada no coincide. Docker fija Tailwind a la versión del lock. | `test-results.md`; build `npm ci` y dos builds reproducibles |
| F | Interfaz y accesibilidad básica | Las pantallas autenticadas mantienen el layout por rol, no recortan filtros ni documentos y tienen nombre accesible en los controles inspeccionados. | [Inspección visual](visual/README.md); [accesibilidad](accessibility-checks.md) |

## Veinte escenarios analíticos

Todos se ejecutaron con datos sintéticos. La prueba nueva de persistencia genera una solicitud de enero resuelta/reabierta en febrero, una cancelación sin fecha efectiva y una solicitud retrospectiva fechada en febrero y capturada en marzo. También compara oficinas, categorías, prioridades, responsables y autores.

| # | Escenario | Resultado esperado | Resultado observado y prueba | Estado |
|---:|---|---|---|---|
| 1 | Registro y resolución en el mismo período | Una solicitud y una resolución efectiva en febrero aunque se capture luego. | La retrospectiva con captura en marzo se atribuye a febrero; 1 evento retrospectivo/resolución. `PdoInsightsRepositoryTest::testOperationalReportCoversCrossMonthRetrospectiveCancellationAndDistinctAggregation`. | Aprobado |
| 2 | Registro en enero y resolución en febrero | Enero cuenta recepción; febrero cuenta los eventos de resolución. | Enero: 1 solicitud de cohorte y 0 resoluciones; febrero: 3 eventos de resolución sobre 2 casos. Misma prueba de persistencia. | Aprobado |
| 3 | Atención retrospectiva | El acontecimiento aparece por fecha efectiva sin inventar inicio técnico. | La fecha efectiva de febrero prima sobre la captura de marzo; `retrospective_events = 1`; no se crea evento de inicio. | Aprobado |
| 4 | Fecha efectiva ausente | Se usa registro alternativo y se cuenta el fallback. | El caso de febrero sin `effective_at` produce `effective_date_fallback_count = 1`. | Aprobado |
| 5 | Solicitud reasignada | Se conservan las dos asignaciones y el responsable vigente. | El test combinado reasigna a un segundo técnico, verifica historial anterior/vigente y cambia el conteo de carga. | Aprobado |
| 6 | Autores distintos del responsable actual | Los acontecimientos se agrupan por actor, no por asignación presente. | Las acciones de asignación/clasificación del responsable permanecen en `by_actor`; las intervenciones del técnico aparecen en su autoría. `PdoInsightsRepositoryTest` y `ResponsableCsiFlowTest`. | Aprobado |
| 7 | Reapertura y nueva resolución | Los eventos se cuentan individualmente y la solicitud no se duplica. | 1 reapertura, 2 resoluciones del caso y 1 caso único resuelto en febrero. | Aprobado |
| 8 | Solicitud cancelada | La cancelación aparece en el flujo de eventos. | La cancelación sintética arroja `cancelled_events = 1`. | Aprobado |
| 9 | Oficinas distintas | La distribución no mezcla oficinas. | Cohorte completa por oficina: `[2, 1]`. | Aprobado |
| 10 | Categorías distintas | La distribución separa categorías. | Cohorte completa por categoría: `[2, 1]`. | Aprobado |
| 11 | Prioridades distintas | La distribución separa prioridades. | Cohorte completa por prioridad: `[2, 1]`. | Aprobado |
| 12 | Snapshots incompletos | El reporte cuenta contexto histórico incompleto sin fallar. | Se nulifican los tres snapshots de un evento y el flujo devuelve `events_with_incomplete_snapshots = 1`. | Aprobado |
| 13 | Filtros combinados | Búsqueda, estado, oficina, categoría y técnico forman intersección exacta. | El test de persistencia comprueba conteo, lista, exportación e historial con filtros combinados. | Aprobado |
| 14 | Exportación sin paginación | CSV/PDF exportan todas las coincidencias filtradas. | El flujo exporta coincidencias con `per_page=1`; las respuestas autenticadas del navegador devuelven CSV y PDF 200 con cinco filas sintéticas. | Aprobado |
| 15 | Período sin límites | La búsqueda histórica sin fechas incluye registros anteriores y recientes. | Sin `from/to`, la búsqueda por el prefijo sintético devuelve los tres casos, incluidas fechas de enero/febrero y captura posterior. | Aprobado |
| 16 | Autor distinto del responsable vigente | El agregado de autoría no se reemplaza por el técnico actual. | El responsable CSI tiene acciones `by_actor`; el técnico asignado tiene carga actual y cuatro acciones en un caso único. | Aprobado |
| 17 | Solicitudes únicas frente a movimientos | Varias acciones de un caso no se cuentan como varios casos. | 4 movimientos del técnico, 1 solicitud única; 3 eventos de resolución, 2 solicitudes únicas. | Aprobado |
| 18 | Reincidencia por activo frente a reapertura | Activos agrupan solicitudes y la reapertura sigue siendo evento. | Activo sintético: 1 caso con 1 reapertura; la consulta separa `requests` y `reopen_events`. | Aprobado |
| 19 | Fórmula peligrosa en CSV | No se evalúa una celda que empieza con `=`. | `=SUM(1,2)` sale precedida por apóstrofo; CSV incluye BOM. | Aprobado |
| 20 | Acceso no autorizado | Un trabajador no descarga informes CSI. | La prueba HTTP espera 403 en páginas y exportaciones; inspección de rol respeta el permiso. | Aprobado |

## Pantallas, responsive y regresión

| Área | Evidencia / resultado | Estado |
|---|---|---|
| 21 pantallas de Responsable CSI | 21 vistas autenticadas a 1440 px. | Aprobado |
| Locador V1 | Jornada, Mis atenciones, expediente, atención rápida, validaciones, actividad, informes personales, perfil y notificaciones. Supervisión administrativa rechazada (403 esperado). | Aprobado |
| 320, 375, 768, 1024, 1280 y 1440 px | 46 capturas Responsable y 31 Locador; 0 errores HTTP inesperados y 0 desbordamientos horizontales del documento. | Aprobado |
| Accesibilidad básica | Foco de teclado, etiquetas, encabezados, idioma, nombres de controles, tablas y gráficos con alternativa. | Aprobado en alcance básico; no certifica WCAG 2.2 AA completa. |
| CSV/PDF | Descargas autenticadas sintéticas: CSV 200 `text/csv`, cinco filas; PDF 200 `application/pdf`, firma `%PDF-1.4`. | Aprobado |
| Actualización histórica y limpia | 23 migraciones históricas y 23 limpias; 23 invariantes verdaderos, sin borrar volúmenes del proyecto. | Aprobado con límite de fecha retrospectiva antigua descrito en [historical-upgrade.md](historical-upgrade.md). |
| PHPUnit final | 70 pruebas, 1.730 aserciones, 0 fallos; ejecución directa tras límite de 300 s de Composer. | Aprobado |
| Composer, lint, build y Compose | Composer válido; lint de 153 PHP; dos builds repetibles; Docker Compose válido y contenedores de prueba saludables. | Aprobado |
