# Evidencia de Fase 6 V2 — auditoría integral

**Corte:** 14 de diciembre de 2026 (America/Bogota; mediciones iniciadas el 13). **Base auditada:** `b34378bbb11e49a6a3b01d76ae1f530ea37f3513`. **Rama de ejecución histórica:** `feature/v2-auditoria-integral`, integrada posteriormente en `main` (commit `fbbf05eac10dec18840185ad713313493d125e41`). **Entorno:** Docker temporal, PostgreSQL 16.15, PHP 8.3.37, PHPUnit 11.5.57, Edge headless y datos sintéticos.

## Resultado resumido

El recorrido completo de los cuatro perfiles, las pruebas negativas de autorización de la suite, los experimentos concurrentes incluidos, las exportaciones, el build y la recuperación en un segundo entorno sintético terminaron sin defectos críticos o altos confirmados. El dictamen es **B: apto condicionado a pendientes no bloqueantes**. No es una aceptación institucional, certificación WCAG ni autorización de producción.

## Documentos de esta evidencia

- [`informe-ejecutivo.md`](informe-ejecutivo.md), [`hallazgos.md`](hallazgos.md), [`matriz-riesgos.md`](matriz-riesgos.md), [`dictamen.md`](dictamen.md)
- [`auditoria-seguridad.md`](auditoria-seguridad.md), [`matriz-autorizacion.md`](matriz-autorizacion.md), [`accesibilidad.md`](accesibilidad.md)
- [`rendimiento.md`](rendimiento.md), [`concurrencia.md`](concurrencia.md), [`backup-restauracion.md`](backup-restauracion.md)
- [`dependencias.md`](dependencias.md), [`regresion.md`](regresion.md), [`limitaciones.md`](limitaciones.md)
- `visual/`: 34 capturas de Edge y cuatro inspecciones JSON; datos/personas de prueba sintéticos.
- `phpunit-final.txt`, `php-lint-final.txt`, `composer-audit.txt`, `npm-audit.json`, `benchmark-data.json`, `benchmark-http.json`, `concurrency-*.json`, `backup-*-manifest.json`, `backup-http-verification.json`, `backup-timings.json`.

## Reproducción aislada

El Compose de auditoría usa `tmpfs` para PostgreSQL y almacenamiento privado, sin volúmenes nombrados y sin publicar puertos de base de datos. La restauración expone solo `127.0.0.1:18087`; el origen de prueba, `127.0.0.1:18086`. La regresión limpia usa el proyecto `gred-v2-phase6-regression`, la base `gred_v2_phase6_tests` y `127.0.0.1:18088`. Los secretos de fixture se entregaron solo por variables efímeras; no se guardaron en el repositorio.

Archivos auxiliares: `compose.audit.yml`, `compose.regression.yml`, `nginx-restore.conf`, `seed-audit-data.php`, `repair-audit-attachments.php`, `clean-restore-files.php`, `verify-manifest.php`, `verify-restore-http.mjs`, `benchmark-*.{php,mjs}`, `concurrency-*.mjs`, `capture-authenticated.cjs`.

Los resultados de `phpunit-inicial.txt` y `phpunit-limpia.txt` se conservan como intentos de configuración que fallaron por mezclar fixture/base de test o dirigir HTTP y PDO a bases distintas. El resultado final válido está en `phpunit-final.txt`.

## Protección del entorno principal

No se consultaron ni modificaron tablas, almacenamiento privado ni volúmenes de `gred-soporte`. Sus contenedores se inspeccionaron solo para confirmar estado: aplicación y PostgreSQL healthy; Nginx arriba. Los artefactos de auditoría y temporales no contienen cuentas, nombres ni adjuntos reales.
