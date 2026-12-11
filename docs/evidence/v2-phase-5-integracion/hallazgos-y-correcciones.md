# Hallazgos y correcciones

| ID | Severidad | Evidencia del defecto | Corrección | Verificación |
|---|---|---|---|---|
| F5-01 | Alta | No había ruta de descubrimiento para solicitudes con mensajes del trabajador aún no revisados. | Añadida consulta acotada `pendingForManager()` con conteo/lista ordenada y tarjeta en dashboard CSI. | Prueba de permisos, persistencia de lectura de aviso, revisión y altas posteriores; HTTP CSI muestra enlace al expediente. |
| F5-02 | Alta | Mensajes previos a asignación no avisaban al técnico entrante; un aviso previo conservaba destino a caso para un técnico que pierde acceso. | La asignación/reasignación sincroniza avisos en la transacción; retargetea el aviso del técnico saliente y actualiza destino para el perfil vigente (CSI o Locador). Un nuevo destinatario vuelve a recibir aviso no leído mientras haya comunicación pendiente. | Test de persistencia con reasignación técnico→CSI; consulta de avisos/destinos y acceso a comunicaciones. |
| F5-03 | Alta | Inline JS/handlers incompatibles con CSP strict `script-src 'self'`. | Se externalizaron interacciones en `public/assets/csp-interactions.js` y se conectaron mediante `data-*`; no se habilitó `unsafe-inline`/`unsafe-eval`. | `rg` no encontró handlers/scripts inline objetivo; navegador sin violaciones CSP en rutas capturadas; sintaxis JS válida. |
| F5-04 | Media | Documentos aún marcaban Fase 4 como pendiente y no distinguían la Fase 5 V2 transversal de la Fase 5 histórica del Responsable/Locador. | Roadmap, backlog, matriz, README e índice actualizados; aceptación institucional diferenciada. | Revisión de enlaces y consistencia documental. |
| F5-05 | Baja | La tarjeta de comunicaciones mostraba “1 pendientes” en singular. | Concordancia singular/plural según el total. | Revisión visual posterior y lint PHP. |

Sin evidencia de defecto, no se cambiaron prioridad, SLA, permisos base, tablas, reglas de cancelación/reapertura ni definiciones métricas.
