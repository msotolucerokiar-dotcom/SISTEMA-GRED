# CSI Soporte

Sistema web para registrar y dar seguimiento a solicitudes de soporte tecnológico de la GRED Lambayeque.

## Requisitos

Docker Engine con Docker Compose. Para desarrollo local de estilos: Node.js 20 o superior.

## Inicio rápido

```sh
cp .env.example .env
docker compose up --build
```

La aplicación queda disponible en <http://localhost:8080>. PostgreSQL escucha solo en `127.0.0.1:5432`. Las migraciones y los datos de referencia se aplican al iniciar `app`. No se incluyen contraseñas en el repositorio.

Comandos útiles:

```sh
docker compose exec app composer test
docker compose exec app composer migrate
docker compose logs -f app web db
docker compose down
```

## Estructura

```text
src/Domain/                 Entidades, reglas, contratos y excepciones
src/Application/            Casos de uso, DTOs y puertos
src/Infrastructure/         PDO, persistencia, migraciones y configuración
src/Presentation/           HTTP, vistas, rutas y estilos
tests/Unit/                 Pruebas unitarias
tests/Integration/          Pruebas de integración
database/migrations/        Migraciones SQL versionadas
database/seeds/             Datos de referencia
docker/                     PHP-FPM y Nginx
public/                     Único directorio público
storage/                    Archivos privados fuera del webroot
```

## Configuración

Revisa `.env.example`. En despliegues, establece credenciales de base de datos únicas y termina HTTPS antes de exponer el portal. Los adjuntos se guardan en `storage/private` y nunca bajo `public`. La guía de entrega y respaldo está en `docs/entrega.md`.

## Cuentas y acceso (Sprint 1)

No hay contraseñas demo. Para iniciar una instalación nueva, crea **solo la primera cuenta Responsable CSI** desde una terminal interactiva; la contraseña se solicita sin incluirla en el historial del shell:

```sh
docker compose exec app php bin/user-create.php responsable@regionlambayeque.gob.pe "Nombre Responsable" csi_manager
```

El acceso está en `/`, los paneles en `/dashboard` y el cierre es un `POST` protegido por CSRF. En HTTPS, establece `SESSION_SECURE=1`.

Después, el Responsable CSI crea las demás cuentas desde `/csi/users` → **Crear usuario**. Elige nombre, correo, rol, estado y una contraseña inicial de 12 a 128 caracteres; debe comunicarla privadamente. El sistema guarda un hash Argon2id y exige que la persona cambie la contraseña en su primer inicio de sesión. No se envían correos. Una cuenta desactivada no puede iniciar sesión. El responsable también administra roles y estado desde `/csi/users`; los cambios se aplican en la siguiente petición. La interfaz impide cambiar la cuenta propia y retirar al último responsable activo.

El Responsable CSI también configura allí los permisos individuales de los técnicos: asignar o reasignar, clasificar, consultar reportes y delegar tareas. Una cuenta nueva de técnico comienza sin estos permisos; cada concesión o revocación queda auditada y surte efecto en la siguiente petición. Al desactivar una cuenta técnica o cambiarle el rol, se revocan sus permisos adicionales.

La revisión verificable de autenticación, roles y permisos del Sprint 01 está en [docs/evidencias-sprint-01/](docs/evidencias-sprint-01/README.md), con salida real de PHPUnit y guía para capturas manuales.

## Solicitudes del trabajador (Sprint 2)

Después de iniciar sesión como trabajador, abre `/requests/new` para registrar un problema y `/requests` para consultar los casos propios. Cada solicitud recibe un código `SOL-año-número` y comienza en estado Pendiente. Se permiten hasta tres evidencias PDF/JPG/PNG/WebP de 8 MiB cada una. Los archivos se guardan en `storage/private` y se descargan mediante una ruta que comprueba la propiedad de la solicitud.

La migración `003_worker_requests.sql` se aplica al iniciar `app`; para ejecutarla manualmente usa `docker compose exec app composer migrate`. Tras cambiar estilos, recompila el CSS con `docker compose --profile assets run --rm tailwind`.

La portada incorpora animaciones discretas con GSAP y ScrollTrigger, que respetan la preferencia de movimiento reducido. Para regenerar los recursos locales con Node usa `npm ci` y `npm run build:assets`; en Docker, `docker compose --profile assets run --rm tailwind` construye CSS y los archivos de GSAP.

## Supervisión CSI (Sprint 3)

Inicia sesión con una cuenta `csi_manager` y abre `/csi/requests`. El responsable ve todas las solicitudes; en cada detalle puede elegir una categoría y prioridad, asignar un técnico activo o reasignar el caso. Cada cambio se guarda en una transacción y registra una acción en el historial. El trabajador no puede acceder a estas rutas.

El Responsable CSI crea las cuentas técnicas desde `/csi/users/new`. La cuenta técnica debe permanecer activa para aparecer en la lista de asignación.

## Atención técnica (Sprint 4)

Inicia sesión con una cuenta `technician` y abre `/technician/requests`. Solo aparecen las solicitudes actualmente asignadas a esa cuenta. En cada caso puedes consultar evidencias, iniciar la atención con una observación y, después, registrar la solución. La solución es obligatoria al marcar el caso como **Solucionada**; el trabajador la ve en el detalle de su propia solicitud. Una reasignación retira el acceso del técnico anterior.

Para probar el flujo completo, crea un trabajador y un técnico desde `/csi/users`; el trabajador registra un caso, el responsable lo asigna desde `/csi/requests` y el técnico lo atiende desde `/technician/requests`. Ejecuta `docker compose exec app composer test` para verificar transiciones y permisos.

## Colaboración CSI

El responsable puede asignarse un caso para atenderlo directamente. La asignación principal sigue determinando quién responde por la solicitud. Si hace falta ayuda de un practicante, crea una cuenta opcional con rol `intern` y delega una tarea desde el detalle del caso. El practicante ve solo sus tareas en `/intern/tasks`, registra lo realizado y lo envía a validación. El responsable de la solicitud o el ingeniero aprueba o cancela la tarea. Una solicitud con tareas pendientes no puede marcarse como solucionada. Varios practicantes pueden colaborar mediante tareas separadas; la reasignación cancela las tareas aún abiertas y conserva el historial.

El Responsable CSI puede crear una cuenta de practicante desde `/csi/users/new` seleccionando el rol **Practicante CSI**.

Si un practicante solo acompaña al equipo y no necesita registrar trabajo, no hace falta crearle una cuenta. Desactivar su cuenta conserva el historial de sus intervenciones.

## Historial, búsqueda y reportes (Sprint 5)

En el panel del Responsable CSI, **Actividad reciente** muestra los últimos movimientos registrados en `request_history`, con fecha, estado y acceso a cada solicitud. **Ver historial completo** abre `/csi/activity`, una lista paginada que solo puede consultar el Responsable CSI. Los movimientos se leen del historial existente; no se conserva un segundo registro.

El indicador **Urgentes abiertas** cuenta solicitudes registradas en el período seleccionado con prioridad Urgente y estado no terminal. Su tarjeta abre `/csi/requests` con los mismos filtros de fecha, prioridad y situación. El sistema aún no define una fecha límite por solicitud, por lo que no calcula solicitudes vencidas.

El historial de acciones aparece en el detalle de cada solicitud, con actor, fecha y observaciones. El trabajador solo ve solicitudes propias; el técnico, asignaciones activas; el responsable CSI, todas.

Desde `/csi/requests`, el responsable puede buscar por código o asunto y filtrar por estado, fecha, área, categoría y técnico. La paginación conserva los filtros. En `/csi/reports` se muestran totales, una distribución gráfica y una tabla por estado. Las descargas CSV y PDF contienen las solicitudes filtradas; el periodo del reporte se limita a 12 meses y, por defecto, toma los 12 meses anteriores a la fecha actual. Solo las cuentas con `report.view` pueden abrir o descargar reportes.

## Estado del proyecto

El corte publicado de la consolidación V2 y auditoría integral es `main` `fbbf05eac10dec18840185ad713313493d125e41`. El producto incluye autenticación, administración de acceso, flujos de solicitudes, atención CSI, tareas de practicantes, autoservicio del trabajador, historial, búsqueda, informes y exportaciones. La antigua Fase 5 del Responsable/Locador se documenta en `docs/evidence/phase-5/`; la integración transversal V2 de cuatro perfiles, CSP y recorridos visuales se documenta en `docs/evidence/v2-phase-5-integracion/`.

La **Especificación Maestra V2 es una referencia estratégica de trabajo, no una aprobación institucional**. La base del Design System para Responsable CSI y Locador CSI se consolidó técnicamente en la Fase 2; sus evidencias, verificaciones y límites están en `docs/evidence/v2-phase-2-design-system/`. Las experiencias técnicas de practicante y trabajador y la integración transversal constan en sus respectivas fases. La auditoría integral Fase 6 obtuvo dictamen **B, apto condicionado**, con pendientes accesibles, operativos y de rendimiento en `docs/evidence/v2-phase-6-auditoria/`. El entorno aislado de demostración se documenta en `docs/evidence/preparacion-demostracion/`. La validación institucional y la entrega siguen pendientes; `docs/entrega.md` no acredita un despliegue en producción.

## Documentación del producto

Empieza por [`docs/indice-documental.md`](docs/indice-documental.md) para consultar fuentes activas e históricas, requisitos por perfil y evidencias. La [Especificación Maestra V2](docs/especificacion-maestra-v2.md), la [matriz de trazabilidad funcional](docs/matriz-trazabilidad-funcional-v2.md), el [Product Backlog reconstruido](docs/product-backlog-reconstruido.md), el [registro de decisiones y contradicciones](docs/registro-decisiones-v2.md) y la [hoja de ruta V2](docs/hoja-de-ruta-v2.md) forman el paquete documental estratégico.

El [Design System vigente](docs/design-system.md) documenta la fuente de tokens, los componentes reutilizables, accesibilidad y el [catálogo visual local](docs/design-system-catalog.html). Los tokens se editan en `src/Presentation/Assets/css/app.css` y se distribuyen con `npm run build:css`.

Los documentos de requisitos de Locador CSI y Responsable CSI conservan sus propuestas, decisiones y fechas de origen; los resultados técnicos están en `docs/evidence/`. Lee [`AGENTS.md`](AGENTS.md) antes de realizar cambios de ingeniería. No interpretes prototipos, ejemplos ni historias reconstruidas como políticas aprobadas.

### Practicante CSI

El panel de practicante ofrece **Inicio**, **Mis tareas** y **Mi actividad**. Las actividades se vinculan a solicitudes existentes; el registro de trabajo conserva autor y fecha. Un supervisor autorizado puede registrar una participación verificada comunicada verbalmente, que queda atribuida al supervisor y diferenciada de un envío electrónico del practicante. Requisitos y límites: [`docs/requirements/practicante-csi-v1.md`](docs/requirements/practicante-csi-v1.md). La experiencia observada no constituye política institucional formal.

### Trabajador GRED

El portal del trabajador ofrece Inicio, Mis solicitudes y Ayuda. El trabajador registra solicitudes con una descripción en lenguaje cotidiano, consulta únicamente sus casos y puede enviar comunicaciones de seguimiento si necesita atención, si la solución no resolvió el problema o si ya no necesita asistencia. Estas comunicaciones no cambian automáticamente estado ni prioridad; el Responsable CSI registra su revisión. Los archivos siguen siendo opcionales y privados. Requisitos y criterios RF-T01–RF-T15: [`docs/requirements/trabajador-gred-v1.md`](docs/requirements/trabajador-gred-v1.md). Evidencia sintética de Fase 4: [`docs/evidence/v2-phase-4-trabajador/`](docs/evidence/v2-phase-4-trabajador/README.md). La aceptación institucional sigue pendiente.
