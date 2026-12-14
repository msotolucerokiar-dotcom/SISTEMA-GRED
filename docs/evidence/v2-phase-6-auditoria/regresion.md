# Regresión final

**Entorno:** `gred-v2-phase6-regression`; contenedor app conectado a un PostgreSQL limpio `gred_v2_phase6_tests` en `tmpfs`. HTTP de pruebas usó servicio `web` del mismo Compose y la misma DB. Se ejecutó PHPUnit dentro del contenedor, evitando el timeout de Composer desde host.

| Verificación | Resultado |
|---|---|
| PHPUnit completo | **81 pruebas, 1.861 aserciones; OK, 0 fallos/errores**; 6:59.084; PHP 8.3.37 / PHPUnit 11.5.57 |
| E01–E26 | Flujos del inventario integrado cubiertos por el conjunto actual; mapeo y evidencia original en `../v2-phase-5-integracion/escenarios-integrales.md` |
| PHP lint | 179 archivos PHP de src/public/bin/tests/evidencia sin errores de sintaxis |
| JavaScript | `node --check` correcto para 7 scripts de build y auditoría |
| Build de assets | `npm.cmd run build:assets` correcto; warning informativo de Browserslist |
| Tokens/contraste | `node bin/check-design-tokens.cjs`: 6 pares documentados aprobados, 0 fallos |
| Responsive/autenticado | 102 observaciones, 34 capturas, 4 roles, 6 breakpoints nominales; 0 overflow, controles sin nombre detectados, fallos JS o CSP |
| Restauración | Conteos/hash equivalentes; login, consulta, descarga PDF, denegaciones y CSV idéntico |
| Documentación | 99 enlaces Markdown locales comprobados; 0 destinos rotos |

PHPUnit emitió una advertencia no bloqueante al intentar guardar `.phpunit.cache` en el montaje de solo lectura; la ejecución no tuvo fallos y salió con código 0. No se alteró el modo de solo lectura para esconder esa advertencia.

Los intentos anteriores (`phpunit-inicial.txt`, `phpunit-limpia.txt`) se preservan: uno usó dataset de 10.000 registros sobre aserciones con baseline vacío; otro conectó HTTP y PDO a bases distintas. No son el resultado final y no indican fallo de producto.

El `git diff --check` final se completará después de redactar los documentos de esta fase.
