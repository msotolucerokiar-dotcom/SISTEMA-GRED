# Simulacro de respaldo y recuperación

## Aislamiento y pérdida temporal

El proyecto `gred-v2-phase6-audit` mantuvo DB y almacenamiento de prueba en `tmpfs`, sin volúmenes nombrados ni dependencia de `gred-soporte`. Un reinicio del Docker Engine reinicializó ese contenido efímero. No hay evidencia suficiente para atribuir quién o qué produjo el reinicio. Se confirmó el origen vacío/parcial antes de volver a cargar; el generador usa rangos y claves sintéticas, y la carga se comprobó por conteos para no duplicar solicitudes.

## Procedimiento reproducible

1. Levantar `compose.audit.yml` en proyecto independiente y aplicar migraciones.
2. Cargar 100, 1.000 y 10.000 solicitudes con `seed-audit-data.php`, usando contraseña temporal solo por variable de entorno.
3. Crear dump consistente con `pg_dump -Fc --no-owner --no-acl` y archivar `/var/www/app/storage/private`.
4. Generar manifiesto (`verify-manifest.php`) con conteos y SHA-256 de cada archivo.
5. Restaurar dump en `restore-db` (base `gred_v2_phase6_restore`) con `pg_restore --clean --if-exists --no-owner --no-privileges --exit-on-error`; copiar almacenamiento al `restore-app`.
6. Comparar el manifiesto y usar `restore-web` solo en loopback `127.0.0.1:18087`.
7. Iniciar sesión como trabajador sintético, consultar caso `CSI-2026-800100`, descargar su adjunto, comprobar rechazo anónimo/ajeno y comparar CSV CSI con el origen.

## Resultado final

La restauración posterior a la corrección de la semilla coincide: 10.000 solicitudes, 20.701 eventos de historial, 5.001 asignaciones, 300 tareas, 200 comunicaciones, 100 adjuntos y 19 cuentas sintéticas. Los 100 nombres y hashes SHA-256 coinciden. El login y la lectura devolvieron 303/200; el PDF, 200 (`application/pdf`, 42 bytes); acceso anónimo y worker ajeno, 404/404. El CSV de origen y restaurado tuvo 2.247.448 bytes y el mismo SHA-256 `26edf0ccd84e9a06fd5e50715dcf7635167da2c0057166a3ad6674068be56782`.

Manifiestos: `backup-source-after.json` y `backup-restored-manifest.json`. Comprobación HTTP sin credenciales: `backup-http-verification.json`. Medición repetida controlada en `backup-timings.json`: dump 636.028 bytes, SHA-256 `2FAC4948DD43EF93B95B2DFB26C920E8473FED1EAAB2DE3A3FF7CB1545A85F34`; respaldo y preparación del dump 4,36 s; `pg_restore` 3,82 s; copia/restauración de los archivos 1,53 s. Solo son tiempos medidos en Docker Desktop, no RTO contractual.

Una corrida cronometrada anterior fue interrumpida por el entorno. Antes de repetir, se inspeccionaron origen, destino y almacenamiento y se comprobó que estaban completos; no se recargaron datos. La última repetición se verificó mediante manifiestos, login, descarga y CSV equivalente. No se definieron RPO, RTO, retención o responsables institucionales. La prueba demuestra recuperación utilizable técnicamente, no una política de respaldo aprobada.
