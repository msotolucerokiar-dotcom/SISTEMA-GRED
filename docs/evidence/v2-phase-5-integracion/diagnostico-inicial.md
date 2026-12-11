# Diagnóstico inicial — Fase 5 V2

**Fecha de ejecución:** 11 de diciembre de 2026 (America/Bogota). **Base solicitada:** `28156419d63846c52d37442dfa7d626094c811fc`, rama `feature/v2-integracion-transversal`. **Datos:** fixtures y usuarios sintéticos `example.test`; base y almacenamiento del Compose de pruebas son efímeros.

Se revisaron rutas, autorización, repositorios PDO, vistas, CSP, migraciones existentes, pruebas de cuatro roles, documentación V2, Design System y evidencias de las fases anteriores. La integración utilizó el historial JSONB y los repositorios existentes; no se añadió esquema ni dependencia.

## Hallazgos iniciales priorizados

| Severidad | Hallazgo comprobado | Evidencia y corrección |
|---|---|---|
| Alta | La comunicación pendiente del trabajador era visible en el expediente y avisaba al CSI, pero no había una bandeja directa para localizarla. | `PdoWorkerCommunicationRepository::pendingForManager`, tarjeta en dashboard CSI y prueba de permisos/revisión. |
| Alta | Mensajes registrados antes de la asignación no avisaban al técnico al recibir el caso; los avisos existentes conservaban un vínculo al expediente para el técnico saliente. | Sincronización transaccional de destinatarios con asignación/reasignación; destino histórico retargeteado y prueba de redirección por rol. |
| Alta | Scripts/handlers inline entraban en conflicto con `script-src 'self'` en flujos de filtros, creación de solicitud, administración y divulgaciones. | Delegación a `public/assets/csp-interactions.js`; ver matriz CSP y comprobación del navegador. |
| Media | Roadmap y matriz V2 marcaban la experiencia del trabajador y la integración de cuatro perfiles como pendientes, aunque la Fase 4 ya tenía implementación técnica publicada y había evidencia previa de los perfiles. | Documentación corregida distinguiendo entrega técnica, rama/publicación y aceptación institucional. |
| Observación | Algunos perfiles solo pueden acceder a funciones de reporte con permisos explícitos; no se asumió que el acceso autenticado implicaba `report.view`/`report.personal`. | Fixture sintético concede el permiso personal únicamente para verificar esa pantalla; matriz de permisos conserva la distinción. |

No se encontró base para alterar SLA, prioridades, políticas institucionales, permisos por defecto ni métricas. La fase no cambia reglas de negocio salvo la entrega coherente de notificaciones dentro de destinatarios ya autorizados.
