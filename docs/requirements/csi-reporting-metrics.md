# Métricas e informes CSI

## Convenciones de fecha

- El período del informe usa `America/Lima` y límites inclusivos por día.
- Los informes de solicitudes agrupan una cohorte por fecha efectiva registrada; si falta `effective_at`, usan `created_at` y muestran el número de casos con esa sustitución.
- Los informes de actividad filtran cada acontecimiento por `occurred_at`; las resoluciones retrospectivas usan `details.effective_at` como alternativa y, si no existe, `created_at`. La fecha de captura se conserva por separado.
- La exportación de la bandeja se filtra por fecha de registro (`created_at`) y representa la búsqueda/lista actual sin paginación. No equivale al informe analítico por fecha efectiva.

## Conteos

- **Solicitudes de la cohorte:** solicitudes únicas registradas en el período según la fecha efectiva disponible.
- **Estado al corte:** estado actual de cada solicitud de la cohorte. Es una fotografía al momento de consultar, no una reconstrucción histórica.
- **Acontecimientos:** filas de historial incluidas en el período. Una solicitud puede producir varios acontecimientos de resolución, asignación, espera o reapertura.
- **Solicitudes resueltas únicas:** `COUNT(DISTINCT request_id)` para acontecimientos de resolución del período. No se debe sumar con los eventos de resolución como si fueran la misma unidad.
- **Resoluciones hoy del panel:** el valor principal cuenta acontecimientos de resolución con fecha efectiva de hoy; el subtítulo comunica las solicitudes únicas afectadas. El enlace abre esos acontecimientos.
- **Tiempo a primera resolución:** duración desde el inicio de atención al primer acontecimiento de resolución; las esperas forman parte del tiempo transcurrido. Se informa el tamaño de muestra.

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
