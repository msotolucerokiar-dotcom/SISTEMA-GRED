# Auditoría de dependencias y compatibilidad

- `composer audit --locked --no-interaction`: **No security vulnerability advisories found**; salida conservada en `composer-audit.txt`.
- `npm audit --json`: 0 vulnerabilidades info/low/moderate/high/critical, 77 dependencias en el reporte; `npm-audit.json`.
- `npm.cmd run build:assets`: CSS, movimiento/GSAP y fuente local completaron correctamente. Aviso informativo: `caniuse-lite` desactualizado; no se aplicó `npm audit fix`, actualización masiva ni dependencia nueva.
- `node --check`: scripts del build y harness de captura, benchmark, concurrencia y recuperación sin errores de sintaxis.
- Docker Compose de auditoría y regresión iniciaron con bases `tmpfs`; `nginx -t` y configuración Compose se conservarán en la salida de checks.
- PHP 8.3.37, PHPUnit 11.5.57 y PostgreSQL 16.15; Edge headless con Node v24.14.1.
- Sólo Edge headless fue utilizado para los recorridos visuales. Firefox, Safari, Chromium estable independiente y equipos móviles físicos no se probaron.

La auditoría de bibliotecas no es una revisión de licencias completa ni demuestra que toda dependencia sea alcanzable en cada flujo. No se informó CVE en el inventario auditado.
