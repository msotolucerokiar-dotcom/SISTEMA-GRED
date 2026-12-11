# Resultados de pruebas — Fase 5 V2

**Fecha:** 11 de diciembre de 2026 (America/Bogota). **Base:** `28156419d63846c52d37442dfa7d626094c811fc`. **Entorno:** Compose temporal `gred-v2-phase5-integration`, PostgreSQL/almacenamiento efímeros, datos sintéticos. **Versiones:** PHP 8.3.37, PHPUnit 11.5.57, PostgreSQL 16.

| Comprobación | Resultado |
|---|---|
| Suite completa `vendor/bin/phpunit` | **81 pruebas, 1.861 aserciones, 0 fallos/errores**, 5:46.055. Salida íntegra: [`phpunit-output.txt`](phpunit-output.txt). |
| Pruebas específicas | Comunicaciones/reasignación: 2 pruebas y 39 aserciones; Responsable CSI tras el ajuste singular/plural: 1 prueba y 286 aserciones; 0 fallos/errores. |
| PHP lint (`src public tests bin`) | 174 archivos sin errores, más lint dirigido de la vista cambiada después de la suite completa; salida en [`php-lint.txt`](php-lint.txt). |
| Build `npm run build:assets` | Correcto (CSS, movimiento/GSAP y fuentes). Advertencia de `caniuse-lite` desactualizado; no se actualizaron dependencias en este alcance. |
| Design tokens / contraste calculado | 6 pares aprobados (ratios 15.23, 6.13, 6.36, 5.47, 11.14 y 6.46). No se presenta como auditoría WCAG completa. |
| JavaScript | `node --check` correcto para interacciones CSP y capturador. Búsqueda de scripts/handlers inline objetivo sin coincidencias. |
| Compose de prueba | `docker compose ... config --quiet` correcto. |
| Nginx temporal | `nginx -t`: sintaxis correcta, prueba satisfactoria. |
| Git | `git diff --check`: sin errores. |
| Navegador autenticado y responsive | 102 observaciones, 17 rutas de cuatro perfiles × 6 anchos; 34 capturas PNG para 1440 y 375 px. La captura CSI se repitió después del ajuste visual. Cero overflow horizontal, controles sin etiqueta, scripts/handlers inline o violaciones CSP reportadas. Ver `visual/*/inspection.json`. |
| Sistema persistente `gred-soporte` | PHP/PostgreSQL healthy, web arriba; `curl http://localhost:8080` devolvió HTTP 200. No se alteró su base, almacenamiento ni contenedores. |

## Incidencia del límite de Composer

La primera llamada `composer test` desde el host expiró con el timeout predeterminado interno de 300 segundos; el `COMPOSER_PROCESS_TIMEOUT` definido solo en PowerShell no se propagó al contenedor. Para evitar reportar ese intento incompleto como resultado, se ejecutó la suite completa directamente con `vendor/bin/phpunit` dentro del mismo Compose aislado. Esta ejecución terminó en 5:46 y pasó todas las pruebas. No se cambió la configuración global de Composer.
