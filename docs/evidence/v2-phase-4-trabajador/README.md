# Evidencia de Fase 4 — Portal de autoservicio del Trabajador GRED

Fecha de ejecución: 11 de diciembre de 2026 (America/Bogota)
Rama de trabajo: `feature/v2-trabajador-gred`
Base verificada al iniciar: `7deab5532c45b2878cb8ee71485ab3d6e4a153ba`
Datos utilizados: sintéticos; no se usaron cuentas ni información personal institucional.

## Alcance y aislamiento

Las verificaciones funcionales y visuales se ejecutaron en el Compose `gred-v2-phase4-trabajador`, publicado solo en `127.0.0.1:18084`. La base efímera usa almacenamiento `tmpfs`, no publica el puerto PostgreSQL y el directorio privado de adjuntos es `tmpfs`. No se montaron volúmenes persistentes de datos. El entorno principal `gred-soporte` no se utilizó para crear ni modificar registros de prueba.

El portal comprobado incluye inicio, creación de solicitud, listado y búsqueda/estado, detalle, historial público, comunicaciones del trabajador, perfil y notificaciones. El registro y revisión de mensajes se prueba también en las pruebas de integración; los avisos de seguimiento no alteran prioridad ni estado de una solicitud.

## Resultados

- PHPUnit 11.5.57 sobre PHP 8.3.37: **79 pruebas, 1.808 aserciones, 0 fallidas**. Salida completa: [`phpunit-output.txt`](phpunit-output.txt).
- Lint de PHP: todos los PHP de `src`, `public`, `tests` y el sembrador sintético pasan. Salida: [`php-lint.txt`](php-lint.txt).
- Recursos: `npm.cmd run build:assets` terminó correctamente. Tailwind informó que `caniuse-lite` está desactualizado; no impidió generar CSS, movimiento ni fuentes.
- Captura autenticada con Edge headless: 7 rutas × 6 anchos (320, 375, 768, 1024, 1280 y 1440 px), **42 observaciones**. No se detectaron desbordamiento horizontal, controles sin etiqueta, carga fallida de Inter, errores JavaScript/consola ni respuestas HTTP de error. El skip link dirige a `#contenido` en todas las rutas.
- Se inspeccionaron visualmente capturas representativas de escritorio y móvil. PNG y reporte: [`visual/worker/`](visual/worker/), [`inspection.json`](visual/worker/inspection.json).
- Se ejecutó `git diff --check` sin errores de whitespace.
- Comprobación de contraste de tokens registrada en [`contrast.json`](contrast.json): seis pares comprobados, sin fallos (ratios 15,23; 6,13; 6,36; 5,47; 11,14; 6,46).

## Repetir la verificación

Con Docker Desktop operativo, desde la raíz del repositorio:

```powershell
$env:DB_NAME='gred_phase4_test'
$env:DB_USER='gred_phase4_test'
$env:DB_PASSWORD='synthetic-phase4-only'
docker compose -p gred-v2-phase4-trabajador -f docker-compose.yml -f docs/evidence/v2-phase-4-trabajador/compose.test.yml exec -T app composer test
```

Las capturas requieren las variables sintéticas temporales que lee `seed-synthetic.php` y una instalación local de Microsoft Edge. No se guardan credenciales en el repositorio. `capture-authenticated.cjs` produce las 42 capturas y `inspection.json`.

## Límites de la evidencia

Estas verificaciones no sustituyen aceptación institucional, auditoría de seguridad independiente, certificación WCAG ni pruebas en dispositivos físicos. No se añadió migración ni tabla: la idempotencia y el impacto inicial reutilizan el historial JSONB existente; comunicaciones y revisiones se almacenan en el historial y las notificaciones actuales.
