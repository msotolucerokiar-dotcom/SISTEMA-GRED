# Resultados técnicos — Fase 5

Fecha final: 10 de diciembre de 2026. Rama: `feature/responsable-csi-phase-5-validation`.

## PHPUnit y regresión

- Ejecución final: `docker compose ... exec -T app vendor/bin/phpunit` en el Compose aislado `gred-phase5-validation`.
- Resultado: **70 pruebas, 1.730 aserciones, 0 fallos**; PHP 8.3.37, PHPUnit 11.5.57; 05:07.460.
- El comando `composer test` alcanzó el timeout configurado de 300 segundos tras 65/70 pruebas. Según la instrucción de continuación, se ejecutó PHPUnit directamente; terminó correctamente con la suite completa.
- Se encontró y corrigió una aserción HTTP que asumía una base vacía: las métricas del dashboard son globales y podían incluir eventos sintéticos previos. La prueba compara ahora contra el baseline y comprueba el incremento de dos eventos de resolución sobre una solicitud única. La prueba aislada pasó con 277 aserciones; la ejecución integral final también pasó.
- Incluye regresión del Locador V1 y escenarios de historial, autorización, informes, CSV y PDF.

## Composer, PHP y Compose

- `composer validate --no-check-publish`: `composer.json` válido.
- PHP lint sobre **153 archivos** de `src/` y `tests/`: sin errores de sintaxis.
- `docker compose config --quiet`: correcto. El proyecto `gred-phase5-validation` dejó `app` y `db` saludables y `web` operativo en loopback `18081`; PostgreSQL de prueba en `5433`. El stack previo en `8080/5432` permaneció sin modificar.
- `git diff --check`: sin errores. Git advierte normalización local LF/CRLF en los archivos ya modificados.

## Dependencias y assets

- `npm ci --ignore-scripts --no-audit --no-fund`: instalación limpia correcta, Node 24.14.1 y npm 11.11.0.
- `npm run build:assets`: dos builds consecutivos exitosos. Tailwind mostró solamente el aviso conocido de `caniuse-lite` desactualizado.
- SHA-256 en ambos builds: `gsap.min.js` `3D1BEA374AB1B703CC5C4105358EEC63C4465EFDC573931DC116E34A0A190C1B`; `ScrollTrigger.min.js` `B5BB360661F478F0FF6FFA11500D8CE5E2B6AAF6F7288237CDCA3AAC9548035A`.
- `node --check` pasó para `bin/build-motion.cjs`, el capturador de navegador y ambos assets de movimiento.
- Decisión: fijar GSAP 3.15.1 en manifest, lockfile y build, la misma versión que ya se distribuía. El instalador ya no copia una versión distinta silenciosamente; verifica la instalada contra el manifest. Tailwind se fijó en 3.4.19, ya presente en el lock. [Versión de GSAP en npm](https://www.npmjs.com/package/gsap).

## Exportaciones y actualización histórica

- CSV y PDF obtenidos con `fetch` same-origin desde la sesión Edge autenticada de Responsable CSI. CSV: HTTP 200, `text/csv; charset=UTF-8`, BOM y cinco filas de casos sintéticos. PDF: HTTP 200, `application/pdf`, 4.846 bytes y firma `%PDF-1.4`. Se conservaron en `exports/` y sus comprobaciones en `exports/export-check.json`.
- `bin/verify-historical-upgrade.ps1` se ejecutó de nuevo con PostgreSQL efímero y sin montar volúmenes. Se preservaron conteos sintéticos de usuarios, casos, asignaciones, historial, tareas, supervisiones, permisos y soluciones. Las 23 migraciones históricas y las 23 limpias pasaron; también pasaron los 23 controles de autoría/fecha/contexto, relaciones, permisos, estado, transferencia, solución, acceso Locador e idempotencia.
- El esquema antiguo carece de `requests.effective_at`; la evidencia no inventa esa fecha retrospectiva. Detalles en [historical-upgrade.md](historical-upgrade.md).

## Resultado visual autenticado

Edge registró **46 capturas** de Responsable CSI y **31 de Locador CSI**. Las 77 tuvieron cero errores HTTP inesperados y cero desbordamientos horizontales globales. Informes se midió a 320, 375, 768, 1024, 1280 y 1440 px. El Locador conserva su propia navegación/identidad; la página “Tomar solicitudes” es un flujo rápido independiente con retorno al panel, y la supervisión administrativa sigue devolviendo 403 al Locador.

La revisión de accesibilidad cubrió foco inicial, controles con nombre, idioma, encabezados, tablas, alternativas textuales de gráficos y movimiento reducido. Es una verificación básica y no afirma certificación integral WCAG 2.2 AA. Véanse [capturas](visual/README.md), [inspección](accessibility-checks.md) y [matriz](validation-matrix.md).
