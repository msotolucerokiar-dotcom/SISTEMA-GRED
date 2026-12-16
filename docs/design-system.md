# Design System vigente — SISTEMA-GRED

**Estado:** fuente visual vigente desde la Fase 2. Paleta de producto; no constituye una declaración de identidad gráfica oficial de la GRED.
**Fuente de tokens de ejecución:** [`src/Presentation/Assets/css/app.css`](../src/Presentation/Assets/css/app.css), bloque `:root` de `@layer base`.
**Integración Tailwind:** [`tailwind.config.js`](../tailwind.config.js) consume las variables CSS; no debe duplicar sus valores.
**Estilos de distribución:** `public/assets/manager-v1.css`, `technician-v1.css`, `technician-workspace.css` y `technician-forms.css` deben usar los tokens compartidos o aliases de perfil.
**Catálogo:** [`design-system-catalog.html`](design-system-catalog.html), HTML local con datos sintéticos.

## Decisión DV2-04

Se adopta una base visual compartida con Azul institucional `#123B70`, Azul interactivo `#1D5BBF`, Verde petróleo `#0F766E`, fondo `#F5F7FB`, superficies blancas, texto `#17263C`, texto secundario `#52637A` y bordes `#DEE5EE`. Colores de estado semántico permanecen diferenciados y siempre se acompañan de una etiqueta textual. No se escoge una paleta corporativa oficial ni se cambia el nombre visible vigente.

La expresión aprobada visualmente para el Locador CSI se conserva mediante aliases de perfil sobre la misma escala de tokens. Graphite & Petroleum de la propuesta anterior y el tema Fira/navy del Master generado se marcan como referencias históricas, no como sistemas normativos paralelos. La interfaz operativa validada conserva el azul/petróleo compartido y su navegación propia. Responsable y Locador comparten fundamentos, tipografía y componentes, pero no están obligados a tener igual navegación.

## Capas y reglas de tokens

1. **Primitivos:** canales RGB cromáticos, escala de 4 px, tipografía, radios, sombras y tiempos de movimiento en el bloque `:root` de `app.css`.
2. **Semánticos:** marca, acción, servicio, texto, fondo, superficie, borde, foco, éxito, advertencia y error. Los componentes no asignan significado directamente a un valor hexadecimal.
3. **Componente:** aliases de botones, campos, tarjetas, tablas y navegación definidos en el mismo bloque. Las hojas de perfil pueden reasignar el alias de rol, no crear una paleta independiente.

La hoja fuente `src/Presentation/Assets/css/app.css` se compila a `public/assets/app.css` con `npm run build:css` o el perfil Docker `assets`. Todas las pantallas incluyen `app.css`; por eso los tokens están disponibles antes de las hojas por perfil. `public/assets/app.css` es artefacto generado y no se edita a mano. No descargar fuentes de Google ni añadir bibliotecas de iconos solo para el catálogo.

### Valores primitivos y semánticos

| Token | Valor | Uso |
|---|---|---|
| `--ds-color-brand` | `#123B70` | Identificación CSI y navegación institucional |
| `--ds-color-action` | `#1D5BBF` | Acción primaria interactiva y foco |
| `--ds-color-service` | `#0F766E` | Acciones de servicio / acento operativo |
| `--ds-color-surface-soft` | `#E6F4F1` | Superficie suave de servicio |
| `--ds-color-background` | `#F5F7FB` | Fondo de aplicación |
| `--ds-color-surface` | `#FFFFFF` | Tarjetas y controles |
| `--ds-color-text` | `#17263C` | Texto principal |
| `--ds-color-text-muted` | `#52637A` | Texto secundario, etiquetas |
| `--ds-color-text-subtle` | `#64748B` | Metadatos, solo cuando supera contraste AA |
| `--ds-color-border` | `#DEE5EE` | Bordes y separadores |
| `--ds-color-success` | `#15803D` | Éxito, acompañado de texto |
| `--ds-color-warning` | `#92400E` | Advertencia, sobre superficie clara |
| `--ds-color-danger` | `#B91C1C` | Error/destructivo, acompañado de texto |
| `--ds-color-focus` | `#1D5BBF` | Indicador de foco visible |

Neutrales/sombras específicas de datos deben usar los aliases definidos en el mismo bloque. No se usan degradados decorativos, transparencia de tipo glass, sombra fuerte ni animación de adorno. Movimiento reducido elimina animación y transición global. El gradiente existente en la tarjeta de atención del Locador es una pieza de identidad histórica validada y se conserva como excepción contextual; no debe generalizarse.

### Tipografía, ritmo y forma

- **Inter Variable local** (archivo con licencia en `public/assets/fonts/`) es la tipografía general del sistema. El login usa **Manrope Variable local** exclusivamente en sus títulos; conserva Inter en campos, controles y texto general. Ambas tienen su licencia en `public/assets/fonts/` y no hay dependencia de Google Fonts.
- `--ds-font-mono` es monoespaciada de sistema para códigos y metadatos. IBM Plex Mono no está instalada localmente, por lo que no se afirma que se sirva esa familia.
- Espaciado: múltiplos base de 4 px (`--ds-space-1`…`--ds-space-12`); secciones usan escalones visuales más amplios.
- Radios de control 6 px, tarjeta 8 px y panel 12 px; borde 1 px. Sombras solo para superficies elevadas o popovers.
- Iconos: SVG inline lineales presentes en vistas y parciales. El inventario usa grosor/terminaciones coherentes con Lucide como dirección visual; no se importa el paquete Lucide ni se afirma compatibilidad de cada path. SVG decorativo usa `aria-hidden`; botón con solo icono requiere nombre accesible.

## Especificación del catálogo de componentes

Las implementaciones citadas son el patrón real observado al corte; los elementos no existentes se describen como patrones, no se agregan al producto solo por aparecer aquí.

| Componente | Propósito y anatomía | Variantes, estados y comportamiento | Accesibilidad y responsive | Implementación / estado |
|---|---|---|---|---|
| Botones | Acción textual; etiqueta, icono opcional y contexto. | Primario (crear/guardar), secundario (alternativa), terciario (enlace), destructivo (cancelación). Hover/focus/disabled; confirmación para acción irreversible. | `button`/`a` nativos, nombre claro, foco visible, objetivo táctil >=44 px; en móvil se apilan si falta espacio. | `manager-register`, `csi-list-create`, `tech-submit`, utilidades Tailwind; consolidados por tokens. |
| Campos y fechas | Control con etiqueta persistente, valor y ayuda/error asociado. | Texto, búsqueda, select, fecha, textarea, file; vacío, válido, inválido, disabled. Error junto al campo y valor conservado. | `<label for>`, `aria-describedby`, `aria-invalid`; no usar placeholder como única etiqueta; ancho fluido. | Formularios PHP existentes, `technician-forms.css`; implementados, migración de estilos gradual. |
| Checkbox y radio | Opción binaria o excluyente con texto visible. | Marcado, no marcado, disabled; grupo con leyenda; estado persistido al error. | Controles nativos y agrupación semántica (`fieldset/legend`); foco y target de 44 px. | Controles nativos de formularios; documentado, sin componente propietario equivalente. |
| Búsqueda y filtros | Refinar un conjunto; filtros antes del resultado. | Búsqueda, selects, filtros expandibles, activos, limpieza y query persistida. | Formularios GET/POST según operación; labels y botón para ejecutar; en tablet/móvil envuelven o apilan. | `csi-list-filters.php`, `csi-report-filters.php`, filtros de técnico. |
| Tabla y paginación | Comparar filas y navegar conjuntos. | Encabezados, orden únicamente donde está soportado, acciones por fila, vacío, paginación y cantidad. | `table/thead/th/scope`; scroll localizado o presentación móvil por tarjetas; nunca ocultar solo por recorte global. | Tablas CSI y `.tech-table`; componentes consolidados por tokens compartidos. |
| Acciones contextuales | Operaciones secundarias de una fila/caso. | Menú nativo `<details>` con enlaces y control de permiso antes de renderizar; abierto/cerrado. | Nombre accesible del `summary`, teclado nativo y sin acciones hover-only. | `.csi-list-more`, `.manager-workload__more`; implementado. |
| Tarjeta e indicador KPI | Resumen operativo con cifra, etiqueta y contexto. | Normal, enlace, alerta; número no reemplaza una descripción. | Orden de lectura lógico, cifra legible, target solo si toda la tarjeta enlaza. | `.manager-kpi`, `.tech-metrics`, tarjetas Tailwind; implementado. |
| Etiquetas de estado/prioridad | Explicar situación de una solicitud o tarea. | Estado y prioridad semánticos; texto persistente, color de apoyo. | Nunca depender solo de color; contraste sobre fondo del badge. | Clases de vistas Responsable/Locador; paleta semántica preservada. |
| Alerta y mensaje | Feedback persistente, claro y cercano al contexto. | Error, advertencia, éxito, información; texto y próxima acción si aplica. | `role=alert` para error urgente, `role=status` para éxito; no cerrar automáticamente avisos esenciales. | Mensajes PHP existentes y patrones Tailwind; parcialmente consolidados. |
| Notificación/toast | Aviso dirigido y estado leído. | Campana, contador, menú, lista, vacío, sin leer. No incluye toast transitorio adicional. | `details/summary` y botón/enlace nativos; contador accesible; menú limita altura y desplaza internamente. | `notifications-bell.php`, `notifications-bell.js`, `.notification-bell*`; implementado. |
| Diálogo/confirmación | Confirmar acción sensible, presentar formulario contextual. | Abierto, cerrado, invalidación, cancelar, confirmar. | Revisar foco inicial, escape, trampa/retorno de foco por cada diálogo antes de declarar AA; no usar pseudo-dialog no modal sin explicación. | `manager-action-dialogs.js`, `<dialog>`/disclosures de vistas; comprobación básica, audit pendiente. |
| Dropdown y navegación | Acceder a secciones y acciones de cuenta. | Sidebar por perfil, topbar, menú perfil; activo explícito, colapsado/expandido. | `nav`, `aria-current=page`, botón disclosure con `aria-expanded`; teclado. Tablet/móvil no pierde navegación. | Parciales `manager-sidebar*`, `manager-topbar`, `technician-nav`; implementado, layout por rol. |
| Breadcrumbs y encabezado | Ubicar página dentro del módulo y resumir propósito. | Ruta legible y título H1 único; acción principal al extremo disponible. | `nav aria-label=Breadcrumb`, último nodo actual; wrap/recorte que conserva nombre en estrecho. | `manager-topbar.php`, shell Locador; implementado. |
| Pestañas | Alternar contexto dentro de una ruta/sección. | Seleccionada/no seleccionada; conservar URL/estado si es navegación. | Navegación por enlace cuando cambia ruta; `tablist` solo con teclado y patrón de tabs implementado. | Tabs de reportes/administración; su comportamiento debe verificarse por vista. |
| Historial y timeline | Mostrar eventos cronológicos y autoría. | Actor, evento, fecha, observación; vacío o historial paginado. | Lista semántica ordenada, texto completo, iconos decorativos. | `request-history.php`, `manager-follow-up.php`, actividad Locador; implementado. |
| Gráfico y leyenda | Resumir distribución o evolución con datos. | Series, leyenda, puntos y tabla/listado equivalente. | No depender solo del color; alternativa textual/cifras y resize del contenedor. | Reportes Responsable usa SVG/barras y tabla/lista de soporte; validado en Fase 5. |
| Estados vacío/carga/error/éxito | Explicar resultado y continuación. | Vacío con acción; carga con indicador y texto; fallo con reintento y valores conservados; éxito anunciado. | Estado comunicado mediante texto/roles live; evitar skeleton permanente. | Vistas existentes; éxito/error y vacío implementados, skeleton no uniforme. |
| Adjuntos | Elegir y consultar archivos según acceso al recurso. | Selector, lista, error de validación, descarga autorizada; archivo no accesible por URL pública directa. | Label, límite/formato junto al campo, mensaje vinculado, teclado. | Formularios worker y descarga privada; implementado en backend y UI. |
| Ayuda contextual | Explicar tarea y resolver preguntas frecuentes. | Guía, vínculo de escalamiento; texto breve. | Encabezados y enlaces explícitos, no depender de tooltip hover. | `manager-help.php`; implementado. |
| Perfil y opciones de cuenta | Presentar identidad autenticada, perfil, contraseña, logout. | Menú cerrado/abierto, avatar decorativo, sesión. | El control posee nombre, logout POST con CSRF, links claros, foco y Escape según nativo. | `profile.php`, `manager-topbar.php`, `technician-shell-open.php`; implementado. |

## Layouts por perfil

Los tokens de color/tipografía/forma y patrones de datos son compartidos. Responsable CSI conserva su sidebar de dirección y administración; Locador CSI conserva su navegación operacional y tema perfil. El practicante reutiliza Inter Variable, tokens y componentes de notificación/perfil/ayuda en su layout propio, sin alterar las interfaces de Responsable o Locador. La aplicación del sistema visual a este perfil se verificó en la Fase 3; las pantallas del trabajador no se rediseñan aquí.

## Accesibilidad: evaluación y límites

Objetivo WCAG 2.2 AA. Pares de texto normal revisados con WCAG relative luminance por `node bin/check-design-tokens.cjs`: tinta `#17263C` sobre blanco 15.23:1; secundario `#52637A` sobre blanco 6.13:1; acción `#1D5BBF` sobre blanco 6.36:1; petróleo `#0F766E` sobre blanco 5.47:1; blanco sobre marca `#123B70` 11.14:1; advertencia `#92400E` sobre `#FFF3DE` 6.46:1. Todos superan 4.5:1 en esta comprobación. Los textos de estado deben emplear estos tonos de tinta, no el verde/amarillo claro como texto pequeño.

Evidencia base previa: `docs/evidence/phase-5/accessibility-checks.md` probó foco inicial, nombres de controles, idioma, landmarks, encabezados, movimiento reducido y alternativas de gráficos en pantallas seleccionadas. La Fase 2 repitió esas verificaciones en Edge autenticado para Responsable y Locador; detalles y límites constan en `docs/evidence/v2-phase-2-design-system/README.md`. Contraste de seis pares de tokens, todos los estados y componentes, todos los diálogos, lector de pantalla, foco retornante y pruebas con usuarios permanecen fuera de una declaración integral: **no se afirma conformidad WCAG completa**.

Verificaciones obligatorias para nuevas vistas: foco `:focus-visible` perceptible; navegación por teclado en orden visual; labels persistentes; objetivo táctil >=44 px; estado expresado con texto/icono más color; zoom/reflow sin corte; tabla con scroll interior; `prefers-reduced-motion`; mantener foco visible al abrir overlays. Evaluar cada breakpoint 320, 375, 768, 1024, 1280, 1440 px en vistas afectadas.

## Incorporar componentes futuros

1. Revisar Especificación Maestra, permisos del perfil y tokens de este documento; resolver contradicciones antes de diseñar.
2. Preferir patrón/markup nativo y composición de clases existentes; no añadir librería sin una brecha demostrada.
3. Definir variantes, hover/focus/active/disabled/error, texto accesible, comportamiento en anchos requeridos y vista sin datos.
4. Añadir estilos en la hoja fuente correspondiente y referenciar tokens semánticos/componentes. Evitar hex/espaciados independientes; incluir los archivos generados cuando así lo requiera build.
5. Documentar componente y captura sintética; comprobar teclado, contraste de estados y regresión de ambos perfiles antes de integrar.

### Implementado, consolidado y futuro

- **Implementado:** layouts de Responsable/Locador, tablas, formularios, notificaciones, perfil, listas, historial y reportes en PHP/CSS/JS actuales.
- **Consolidado en Fase 2:** tokens, integración Tailwind, tipografía local común, aliases cromáticos, documentación maestra y catálogo visual. Los layouts aprobados no se reconstruyen.
- **Patrón documentado, no funcionalidad creada:** WCAG completa, navegación tabs con patrón ARIA completo por cada módulo, tabla universal reusable, estados de carga homogéneos, y experiencias de Practicante/Trabajador.


## Portal Trabajador GRED — Fase 4

El shell del trabajador usa la fuente local Inter, tokens del producto, navegación **Inicio / Mis solicitudes / Ayuda**, enlace de salto al contenido, notificaciones y perfil existentes. Las pantallas priorizan descripción libre, controles grandes con etiquetas persistentes, instrucciones breves y tarjetas/listas adaptables; el formulario mantiene evidencias opcionales y estados de error accesibles. No incorpora tablas densas, iconos sin etiqueta, animaciones decorativas ni herramientas técnicas.

La experiencia se comprobó con cuentas y registros sintéticos entre 320 y 1440 px. El recorrido automatizado revisa desbordamiento, controles con nombre, foco, fuente, errores de consola y respuestas HTTP; no certifica WCAG, zoom de todos los estados ni uso en dispositivos físicos. Ver [`evidence/v2-phase-4-trabajador/README.md`](evidence/v2-phase-4-trabajador/README.md).
