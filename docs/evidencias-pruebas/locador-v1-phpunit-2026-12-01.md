# Evidencia de pruebas PHPUnit — Locador V1.0

- Fecha de ejecución: 1 de diciembre de 2026.
- Entorno: stack Docker aislado `locador-v1-isolated`, base PostgreSQL de pruebas, sin uso de la base persistente de desarrollo.
- Docker Engine: 29.8.2.
- PHP: 8.3.37.
- PHPUnit: 11.5.57.
- Suite: `composer test`.
- Resultado: 58 pruebas, 864 aserciones, 0 fallas.
- Duración: 2 minutos y 44.902 segundos.

Salida de PHPUnit:

```text
PHPUnit 11.5.57 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: /var/www/app/phpunit.xml

...................................
.
.....
.
................        58 / 58 (100%)

Time: 02:44.902, Memory: 12.00 MB

OK (58 tests, 864 assertions)
```

La prueba se ejecutó en la base aislada para proteger los registros existentes del entorno local. El resultado corresponde a la revisión final publicada en `main`; los cambios posteriores a la prueba fueron solo documentales.
