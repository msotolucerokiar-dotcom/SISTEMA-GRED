# Rendimiento

## Condiciones

Datos sintéticos progresivos de 100, 1.000 y 10.000 solicitudes, con historial, asignaciones, tareas, comunicaciones, notificaciones y adjuntos. PostgreSQL 16.15 y PHP 8.3.37 en Docker Desktop/WSL2; Edge/Node v24.14.1 para HTTP. Se calentó cada consulta y se tomaron 20 muestras SQL; endpoints se repitieron 5–15 veces. Los valores son mediana y p95 en milisegundos, no SLA.

La telemetría fue en máquina de desarrollo con recursos compartidos y contenedores; no se dispone de baseline institucional ni infraestructura destino. Los datos completos están en `benchmark-data.json` y `benchmark-http.json`.

## Consultas SQL

| Solicitudes | Consulta | Mediana | p95 |
|---:|---|---:|---:|
| 100 | Agregado de estados | 2.23 ms | 7.60 ms |
| 100 | Búsqueda de título | 2.92 ms | 10.86 ms |
| 100 | Página reciente | 1.07 ms | 2.34 ms |
| 1.000 | Agregado | 2.62 ms | 8.88 ms |
| 1.000 | Búsqueda de título | 3.27 ms | 4.48 ms |
| 1.000 | Página reciente | 1.68 ms | 2.75 ms |
| 10.000 | Agregado | 22.71 ms | 44.05 ms |
| 10.000 | Búsqueda de título | 28.05 ms | 53.06 ms |
| 10.000 | Página reciente | 7.84 ms | 15.75 ms |

## Endpoints autenticados con 10.000 solicitudes

| Recorrido | N | Mediana | p95 | Respuesta |
|---|---:|---:|---:|---:|
| Dashboard CSI | 15 | 1.558 s | 3.236 s | 50.528 B |
| Bandeja | 15 | 1.155 s | 2.538 s | 36.049 B |
| Búsqueda | 15 | 1.546 s | 3.317 s | 18.847 B |
| Expediente | 15 | 1.188 s | 1.638 s | 29.886 B |
| Resumen de informe | 10 | 2.838 s | 4.121 s | 26.375 B |
| CSV | 5 | 2.918 s | 3.214 s | 2.247.245 B |
| PDF | 5 | 4.032 s | 4.634 s | 4.202.328 B |

Todas las respuestas medidas fueron HTTP 200. Para 5/10/20 sesiones simultáneas × 5 rondas no hubo respuestas fallidas; p95 de ronda: 2.606 s, 3.800 s y 5.833 s. No se midió CPU/memoria en una plataforma institucional; los resultados concurrentes aumentan con el paralelismo. Las referencias de `Especificación Maestra` (página ~2 s, búsqueda ~500 ms, escritura ~1 s) son orientativas y algunas métricas p95 las superan. No hay SLA aprobado.

La batería cubrió dashboards, lista, búsqueda, detalle, reportes y exportaciones. No midió por separado login, cada escritura, asignación, transición y entrega de notificaciones a varias escalas. La batería SQL registra tiempos, no planes `EXPLAIN (ANALYZE, BUFFERS)`; por ello esta fase no declara ausencia total de N+1 ni certifica todos los índices. No se aplicaron migraciones ni índices nuevos. Cualquier optimización requiere baseline aprobado y profiling dirigido.
