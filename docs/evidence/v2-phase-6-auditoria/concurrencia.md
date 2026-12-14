# Concurrencia e integridad

## Operaciones HTTP simultáneas reales

Dos sesiones independientes publicaron al mismo tiempo y con el mismo token de idempotencia de trabajador: ambas recibieron 303 a la **misma** solicitud `CSI-2026-000001`; se creó un solo caso. Evidencia íntegra en `concurrency-create.json`.

Dos técnicos distintos intentaron autoasignarse simultáneamente el mismo caso sintético `CSI-2026-800119`: una respuesta 303 y la otra 409; exactamente una asignación ganó, en 984 ms. Evidencia en `concurrency-take.json`.

## Carga paralela de lectura

La batería HTTP ejecutó cinco rondas con 5, 10 y 20 sesiones; todas las respuestas fueron 200. Las medianas/p95 de tiempo de ronda fueron 1.993/2.606 s, 2.799/3.800 s y 4.926/5.833 s. Esto no equivale a 20 operaciones de escritura simultáneas.

## Integridad cubierta por PHPUnit

La regresión incluye transacciones de asignación, transferencias múltiples atómicas, tareas pendientes/validación, revisión de comunicaciones, revocación, historial y rechazo de duplicados. Ver `phpunit-final.txt` y `../v2-phase-5-integracion/escenarios-integrales.md` (E01–E26).

## Límite

No se sometieron simultáneamente los escenarios de reasignación mientras se registra trabajo, resolución con tareas pendientes, validación/corrección simultánea, transferencia masiva con fallos de almacenamiento, ni revocación en medio de una operación. PHPUnit valida sus invariantes bajo secuencia/aislamiento; estas carreras concretas quedan como QA futuro. No se observó duplicado, estado imposible o pérdida en las dos carreras HTTP realizadas.
