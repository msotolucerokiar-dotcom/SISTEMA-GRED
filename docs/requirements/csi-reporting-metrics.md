# Métricas e informes CSI

## Convenciones de fecha

- El período del informe usa `America/Lima` y límites inclusivos por día.
- Los informes de solicitudes agrupan una cohorte por fecha efectiva registrada; si falta `effective_at`, usan `created_at` y muestran el número de casos con esa sustitución.
- Los informes de actividad filtran cada acontecimiento por `occurred_at`; las resoluciones retrospectivas usan `details.effective_at` como alternativa y, si no existe, `created_at`. La fecha de captura se conserva por separado.
- La gráfica usa agrupaciones diarias en `America/Lima`; la aplicación asigna cada día a un solo intervalo visible. No se distribuyen semanas entre intervalos.
- La exportación de la bandeja se filtra por fecha de registro (`created_at`) y representa la búsqueda/lista actual sin paginación. No equivale al informe analítico por fecha efectiva.

## Conteos

- **Solicitudes del período (cohorte):** conjunto de solicitudes únicas cuya fecha efectiva disponible pertenece al período; si se desconoce, se usa fecha de registro y se cuenta esa alternativa.
- **Estado al corte:** estado actual de cada solicitud de la cohorte. Es una fotografía al momento de consultar, no una reconstrucción histórica.
- **Acontecimientos:** filas de historial incluidas en el período. Una solicitud puede producir varios acontecimientos de resolución, asignación, espera o reapertura.
- **Solicitudes resueltas únicas:** `COUNT(DISTINCT request_id)` para acontecimientos de resolución del período. No se debe sumar con los eventos de resolución como si fueran la misma unidad.
- **Resoluciones hoy del panel:** el valor principal cuenta acontecimientos de resolución con fecha efectiva de hoy; el subtítulo comunica las solicitudes únicas afectadas. El enlace abre esos acontecimientos.
- **Recepción a primera asignación:** fecha efectiva de recepción (o fecha de registro alternativa) hasta el primer evento de asignación, reasignación o autoasignación.
- **Recepción a primer inicio de atención:** fecha efectiva de recepción (o fecha de registro alternativa) hasta el primer evento `started` o `quick_started`.
- **Recepción a primera resolución:** fecha efectiva de recepción (o fecha de registro alternativa) hasta el primer evento `resolved` o `retrospective_resolved`.
- **Inicio de atención a primera resolución:** primer evento de inicio hasta el primer evento de resolución, solo cuando ambos existen y la resolución no precede al inicio.
- Todos son tiempos transcurridos de calendario: incluyen esperas y no equivalen a horas trabajadas. Los registros sin acontecimientos requeridos o con fechas invertidas quedan fuera de la muestra. La pantalla informa el tamaño de cada muestra y adapta las unidades entre minutos, horas y días.

## Dimensiones y filtros

- Área, categoría y estado de actividad usan snapshots del historial cuando existen. Los datos anteriores a esos snapshots pueden quedar incompletos y se cuentan explícitamente.
- Responsable actual, asignación actual, prioridad, tipo, canal, modalidad, código patrimonial, atención requerida y validación de tareas describen datos actuales de la solicitud. No se presentan como atributos históricos.
- Los filtros que el historial no puede reconstruir se enumeran en el alcance del informe y en el CSV de actividad. No se aplican silenciosamente a los acontecimientos.
- Autor del acontecimiento es distinto de responsable técnico actual.

## Exportaciones

- **Solicitudes de la bandeja (CSV/PDF):** conjunto completo coincidente, no paginado, usa fecha de registro y conserva filtros de la bandeja. La vista activa excluye estados terminales; la vista Todas los incluye.
- **Solicitudes de la cohorte (CSV):** filas de solicitudes para las dimensiones y período del informe; incluye fecha efectiva, fecha de registro y dimensiones actuales.
- **Acontecimientos operativos (CSV):** una fila por acontecimiento histórico y dos columnas de fecha (efectiva y de captura), junto a su alcance de filtros y advertencia de snapshots.
- **Informe operativo (PDF):** presenta el conteo de cohorte, estados actuales, acontecimientos y contexto del período. Tiene encabezado institucional, paginación y fecha de generación.
- Las descargas requieren `report.view`; no exponen datos a usuarios sin ese permiso.

## Límites conocidos

Las tablas actuales no guardan snapshots históricos para todos los campos y eventos. Por ello, las dimensiones actuales no permiten reconstruir asignaciones, prioridades o categorías pasadas cuando los snapshots de historial no existen. Las cifras se deben interpretar con la base indicada en cada sección y no como una reconstrucción histórica completa.
