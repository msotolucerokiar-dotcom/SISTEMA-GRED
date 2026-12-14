# Consolidación final y preparación para demostración

**Base:** `main` en `fbbf05eac10dec18840185ad713313493d125e41` antes de esta consolidación. **Fecha:** 14 de diciembre de 2026 (America/Bogota). **Datos de demostración:** sintéticos, temporales y solo locales.

## Entorno principal

La comprobación previa encontró `gred-soporte-web-1` arriba, `gred-soporte-app-1` y `gred-soporte-db-1` healthy, y `http://localhost:8080` respondió HTTP 200. El código está montado desde la raíz del repositorio. Los volúmenes `gred-soporte_postgres_data` y `gred-soporte_private_uploads` permanecieron intactos. No había contenedores detenidos de pruebas. La imagen, redes y volúmenes existentes se conservaron.

## Demostración aislada

`compose.demo.yml` combina el Compose del producto con la configuración de auditoría basada en el mismo árbol de `main`. Usa el proyecto Docker `gred-soporte-demo`, PostgreSQL y adjuntos en `tmpfs`, expone solo `127.0.0.1:18089` y no conecta ni copia datos desde `gred-soporte`. La base y el almacenamiento privados desaparecen al retirar sus contenedores; no se usan volúmenes nombrados. Se generan cuatro cuentas de rol y 100 solicitudes sintéticas mediante el sembrador ya existente de Fase 6. La contraseña es aleatoria por ejecución, no está en Git y se cifra con DPAPI en `%TEMP%\gred-soporte-demo-credentials.json` para el usuario Windows actual.

Desde PowerShell en la raíz del proyecto:

```powershell
pwsh -File docs/evidence/preparacion-demostracion/start-demo.ps1
pwsh -File docs/evidence/preparacion-demostracion/show-demo-credentials.ps1
pwsh -File docs/evidence/preparacion-demostracion/capture-all-demo.ps1
```

Abre <http://localhost:18089>. Cuentas sintéticas: `phase6.manager@example.invalid` (Responsable CSI), `phase6.technician01@example.invalid` (Locador CSI), `phase6.intern05@example.invalid` (Practicante CSI; cuenta con tareas de demostración) y `phase6.worker01@example.invalid` (Trabajador GRED). Comparten la contraseña sintética cifrada. El comando local de credenciales la revela en la consola del operador; no copiarla a capturas, documentos ni Git.

Para reiniciar desde cero solo el proyecto aislado, ejecuta `pwsh -File docs/evidence/preparacion-demostracion/reset-demo.ps1`. El script elimina únicamente los contenedores app/web/db del proyecto `gred-soporte-demo` sin `down`, `-v`, prune ni operación sobre el proyecto principal; luego crea una base vacía, migra y siembra los 100 registros de nuevo. Para detener la presentación sin borrar contenedores, usa `docker compose -p gred-soporte-demo -f docker-compose.yml -f docs/evidence/v2-phase-6-auditoria/compose.audit.yml -f docs/evidence/preparacion-demostracion/compose.demo.yml stop`.

No es una instalación para producción ni un respaldo persistente. El código fuente se monta en solo lectura y debe permanecer en el commit publicado de `main` para que la demostración represente esa versión.

## Consolidación Git y archivos locales

La inspección de ramas comparó cada head local/remoto con `main`: no encontró commits exclusivos. `docs/informes/` ya estaba sin seguimiento y contiene `Tercer_Informe_Quincenal_IQ03_GRED_Soporte.docx` y un ZIP que lo contiene. Por su carácter de informe institucional no se añadió, extrajo a documentación ni publicó. Se conservaron ambos archivos locales. No se encontraron contenedores de pruebas detenidos que retirar.

La evidencia de Fase 6 conserva su dictamen **B**, no una aceptación institucional. Siguen pendientes evaluación humana más amplia de accesibilidad, política de HTTPS y expiración de sesión, objetivos de rendimiento institucionales, carreras adicionales de escritura, RPO/RTO/retención y validación con usuarios/Product Owner. Esta consolidación no cierra Fase 7 ni declara conformidad WCAG o autorización de producción.

## Evidencias y límites

La inspección de actividad encontró que el título de la página no tenía un encabezado H1; se añadió un H1 solo para tecnología asistiva, manteniendo la presentación visual existente. La revisión también encontró que `csi-user-create.php` y `csi-intern-supervision.php` tenían layouts independientes; ambas vistas ahora usan el shell del Responsable CSI y conservan sus formularios, CSRF, rutas y reglas existentes. La vista de alta de Locador conserva su shell propio. Las capturas nuevas de 1440 y 375 px muestran esas pantallas bajo el mismo menú/topbar del Responsable. Algunas pantallas simples no requieren un archivo JavaScript propio; el verificador no las clasifica como fallo si no presentan scripts inline ni violaciones CSP.

Los resultados de pruebas, inspección visual y verificaciones finales se agregan en este directorio solo cuando se ejecutan; el README no declara aprobada una comprobación sin evidencia. Las capturas usan cuentas y solicitudes sintéticas. No conservar cookies, CSRF, tokens ni datos personales reales.

### Resultados de esta consolidación

- Datos demo: 100 solicitudes (`pending` 50, `in_progress` 25, `waiting` 10, `resolved` 10, `closed` 5); 1 Responsable, 5 Locadores, 5 practicantes y 8 trabajadores sintéticos; 3 tareas.
- PHPUnit: **81 pruebas y 1.861 aserciones, OK**, PHP 8.3.37 / PHPUnit 11.5.57. Para conservar resultados verificables ante la interrupción de una ejecución monolítica (código 137), se ejecutaron las suites por separado: Unit (45/696, 3.645 s), Integration HTTP (15/782, 2:58.845) e Integration Persistence (21/383, 7.048 s). La suma cubre todas las pruebas del `phpunit.xml`; cada bloque terminó con `OK`.
- PHP lint: **174 archivos**, sin errores.
- Build de CSS/animaciones/fuente y verificación de tokens: completados; seis pares de contraste aprobados, cero fallos. `caniuse-lite` generó solo un aviso informativo de mantenimiento.
- Nginx: `nginx -t` correcto. Los archivos `compose.demo.yml`, auditoría y regresión pasaron `docker compose config --quiet`.
- Revisión autenticada Edge: **288 combinaciones de ruta y viewport; 96 capturas PNG** en 375 y 1440 px. Viewports revisados: 320, 375, 768, 1024, 1280 y 1440 px. Sin overflow, controles sin etiqueta, H1 faltantes, errores JavaScript, recursos fallidos ni CSP. Los seis 403 del Locador en `/technician/reports` son denegaciones esperadas por permiso y coinciden con su pantalla sin acceso a informes.
- Se conservan los intentos no finales de PHPUnit como evidencia separada (`phpunit-initial-unmigrated-db.txt` y `phpunit-interrupted-attempt.txt`); no se cuentan como aprobación. La ejecución final se hizo en suites independientes después de aplicar migraciones en la base temporal.
- Evidencia por perfil: `visual/{csi_manager,technician,intern,worker}/inspection.json`, PNG y `visual-*-run.txt`. Los estados esperados 403 se conservan en el JSON sin contarlos como errores inesperados.
