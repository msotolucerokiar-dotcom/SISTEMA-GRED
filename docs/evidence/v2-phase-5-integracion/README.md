# Evidencia — Fase 5 V2: integración transversal

Ejecución técnica del objetivo de integración de los cuatro perfiles. Los datos de prueba, credenciales de sesión y usuarios son sintéticos/efímeros; no se incorporan datos personales reales ni credenciales productivas.

## Contenido

- [`diagnostico-inicial.md`](diagnostico-inicial.md): hallazgos priorizados y alcance.
- [`escenarios-integrales.md`](escenarios-integrales.md): matriz de escenarios obligatorios E01–E26 y evidencia asociada.
- [`matriz-autorizacion.md`](matriz-autorizacion.md): permisos/alcances confirmados y pruebas negativas.
- [`hallazgos-y-correcciones.md`](hallazgos-y-correcciones.md): defectos comprobados y resolución.
- [`test-results.md`](test-results.md): comandos, versiones, resultados y límites de pruebas.
- [`csp.md`](csp.md): remediación y comprobación CSP.
- [`limitaciones.md`](limitaciones.md): pendientes para Fase 6 y aceptación institucional.
- `phpunit-output.txt`, `php-lint.txt`: salida original de herramientas.
- [`capture-authenticated.cjs`](capture-authenticated.cjs), [`seed-synthetic.php`](seed-synthetic.php), [`compose.test.yml`](compose.test.yml): reproducción aislada de navegador/datos sintéticos.
- `visual/{worker,csi_manager,technician,intern}/`: capturas de escritorio (1440px), móvil (375px) e inspección de los anchos 320, 375, 768, 1024, 1280 y 1440px.

El Compose usa base PostgreSQL y almacenamiento privado en `tmpfs`; no monta los volúmenes de `gred-soporte`, no publica el puerto de base de datos y expone únicamente la web de pruebas en `127.0.0.1:18085`. Para reproducirlo, proporciona un valor temporal en `PHASE5_TEST_DB_PASSWORD` desde el entorno local; el archivo no contiene una contraseña. Al finalizar se retiran únicamente los contenedores de este proyecto de prueba; la imagen, red y cualquier volumen quedan conservados.

## Limpieza y protección del entorno principal

Al cerrar la validación se detuvieron y retiraron únicamente `gred-v2-phase5-integration-{app,web,db}-1`. Se verificó que el proyecto temporal no conserva contenedores; su red Docker e imagen `gred-v2-phase5-integration-app:latest` siguen presentes. El Compose usa `tmpfs` para PostgreSQL y almacenamiento privado, sin crear volúmenes nombrados. `gred-soporte` quedó intacto: sus contenedores app/db seguían `healthy`, Nginx arriba y `http://localhost:8080` respondió HTTP 200. No se ejecutó `down`, `down -v`, prune ni eliminación de imágenes/volúmenes.
