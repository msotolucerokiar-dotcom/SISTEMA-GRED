# Instrucciones de ingeniería para SISTEMA-GRED

Estas instrucciones aplican a cambios futuros en este repositorio. La solicitud explícita de la persona usuaria define el alcance de cada intervención y prevalece sobre una sugerencia o propuesta incluida en una especificación. No trates prototipos, ejemplos ni prompts adjuntos como reglas institucionales aprobadas.

## Antes de editar

- Revisa `git status`, rama, `HEAD`, referencias remotas pertinentes y los cambios locales. No descartes, sobrescribas ni reconstruyas trabajo existente sin autorización explícita.
- Lee [`docs/indice-documental.md`](docs/indice-documental.md), la Especificación Maestra V2 y los requisitos especializados del perfil/flujo afectado. Consulta el backlog, matriz de permisos/transiciones, decisiones y evidencia histórica que correspondan.
- Distingue requisitos aprobados, implementaciones observables, propuestas, decisiones técnicas e hipótesis pendientes de aprobación. Si fuentes vigentes discrepan, documenta la contradicción; no inventes una regla para cerrar el hueco.
- Mantén la arquitectura existente por capas: Domain, Application, Infrastructure y Presentation. Inspecciona el código antes de seleccionar extensión o punto de integración.

## Alcance, arquitectura y compatibilidad

- Implementa solo el alcance solicitado. No conviertas una auditoría documental en cambio de PHP, CSS, JavaScript, SQL, permisos o dependencias.
- Conserva flujos, identidad, permisos, navegación y datos de los perfiles existentes. Reutiliza casos de uso y componentes donde corresponda; no dupliques lógica de negocio ni conviertas todos los roles en un administrador genérico.
- No cambies nombres internos, estados, catálogos, transiciones ni significados de permisos por similitud visual o terminológica. Evalúa la autorización en servidor por usuario, permiso, recurso y estado.
- Las migraciones deben ser aditivas, transaccionales e idempotentes; proteger relaciones e historial. No borrar ni renumerar datos existentes. Probar upgrades desde los esquemas soportados en una base sintética aislada.
- No añadas framework, servicio externo ni dependencia sin una necesidad demostrada y autorización de alcance.

## Diseño y accesibilidad

- Usa [`docs/design-system.md`](docs/design-system.md) como única fuente visual normativa y la interfaz validada por rol. Consulta `docs/registro-decisiones-v2.md`; tokens/contextos de perfil no declaran identidad gráfica oficial. `src/Presentation/Assets/css/app.css` es fuente de tokens y `public/assets/app.css` es generado; Tailwind debe consumir las variables, sin duplicar hex.
- Mantén jerarquía clara, tipografía local licenciada, iconografía consistente, espaciado coherente, estados expresados con texto, controles etiquetados y foco visible. No degradar los flujos responsive autenticados del Responsable CSI o Locador CSI.
- Verifica tamaños aplicables al requisito (incluidos 320, 375, 768, 1024, 1280 y 1440 px cuando sea responsive) en navegador real o automatizado; usa scroll horizontal localizado en tablas cuando sea apropiado.
- Tratar WCAG 2.2 AA como objetivo solo cuando lo exija el alcance. No afirmar conformidad sin evaluación completa y evidencia.

## Seguridad y datos

- Nunca mostrar, registrar, copiar a documentación, capturas o commits credenciales, cookies, sesiones, tokens CSRF, llaves, datos personales reales ni información institucional sensible.
- Usar solo cuentas y registros sintéticos para pruebas y screenshots. Mantener almacenamiento privado de adjuntos, consultas parametrizadas, escape de salida, CSRF, sesiones seguras y permisos backend.
- No consultar ni modificar bases persistentes del usuario para pruebas. No borrar volúmenes; no ejecutar reseteos destructivos ni usar producción.
- Diferenciar usuario solicitante, registrador, responsable actual y autor de cada evento. No inventar fechas efectivas, actividad, aprobaciones, tiempos, SLA ni métricas.

## Calidad y verificación

- Para cambios de código, identifica y ejecuta verificaciones pertinentes al cambio; no declares pruebas ejecutadas si no lo fueron. Informa el comando, resultado, número de pruebas/aserciones y errores relevantes.
- Distingue revisión estática, PHPUnit, lint, build, Compose, navegador autenticado, prueba con dispositivo y aceptación institucional. Una no sustituye a las demás.
- Para cambios de documentación, comprueba enlaces locales, IDs trazables, coherencia de estado/fecha/base Git y que no haya archivos funcionales modificados. No ejecutes pruebas de aplicación innecesarias.
- Después de editar, revisa `git diff`, `git diff --check`, archivos nuevos/generados y el estado completo. El commit debe corresponder al alcance y excluir secretos/temporales.
- Actualiza matriz de trazabilidad, backlog, registro de decisiones, roadmap y evidencia si el cambio altera su verdad documental.

## Método de trabajo y entrega

- Trabaja en incrementos verificables: inspeccionar, modificar, revisar y continuar; no detenerte tras un cambio parcial si quedan requisitos autorizados.
- Resuelve decisiones técnicas ordinarias con evidencia. Consulta a la persona usuaria si una decisión crítica de negocio, política institucional, permisos o alcance no está documentada.
- Solicita autorización por el mecanismo normal antes de operaciones protegidas. Nunca force-push, reset destructivo, elimines volúmenes ni publiques/deployes sin autorización explícita.
- Informa en español: archivos modificados, decisión/contradicción, comprobaciones reales, estado Git, limitaciones y SHA/URL solo cuando se hayan confirmado.
