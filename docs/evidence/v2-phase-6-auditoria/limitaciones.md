# Limitaciones y riesgos residuales

1. No se ejecutó pentest externo, análisis de amenazas formal completo, escaneo dinámico amplio ni auditoría de infraestructura institucional.
2. No hubo usuarios reales, datos institucionales, aceptación del Product Owner/GRED, equipos físicos ni pruebas de producción.
3. Accesibilidad: faltan lector de pantalla, zoom 200/400% real, cobertura integral de contraste/diálogos/táctiles, pruebas de movimiento reducido en todas las rutas y evaluación con usuarios. No se declara WCAG 2.2 AA.
4. Rendimiento: referencias orientativas excedidas por p95 de paneles/búsqueda/reportes a 10.000 filas; entorno de desarrollo sin CPU/memoria institucional documentados. No se midieron por separado login, escritura, transición y notificación en todas las escalas ni planes EXPLAIN/BUFFERS. No hay SLA aprobado.
5. Concurrencia: la carga de lectura alcanzó 20 sesiones; las dos carreras de escritura demostradas fueron autoasignación e idempotencia de registro. Otras carreras complejas solo cuentan con pruebas de integridad secuenciales/aislamiento.
6. Respaldo: integridad/uso restaurado y tiempos sintéticos medidos; no hay política de RPO, RTO, retención o responsables aprobados. Los tiempos de Docker Desktop no son objetivos operativos institucionales.
7. Transporte seguro: no se probó TLS/proxy de destino. `SESSION_SECURE=1` y secretos únicos son requisito antes de salir de loopback.
8. Sesiones: revocación se probó; tiempo de expiración por inactividad no está definido por la app ni fue verificado contra una política institucional.
9. Compatibilidad: solo Microsoft Edge headless; otros motores/navegadores no probados.
10. La advertencia `caniuse-lite` desactualizado persiste como mantenimiento informativo sin advisory npm.

Estos puntos condicionan dictamen B y son entrada de Fase 7/operación, no cambios autorizados a reglas de negocio en esta fase. No implican aceptación, certificación ni publicación a producción.
