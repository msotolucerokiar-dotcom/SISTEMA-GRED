# Locador CSI V2 · override acotado

Fuente funcional: `docs/requirements/locador-v1.md`. Referencia visual: `docs/design/locador/panel_locador_v2.html` y capturas adjuntas. La especificación prevalece sobre este diseño y sobre las decisiones anteriores para el alcance del locador. No hay aprobación institucional registrada.

## Tokens

- Graphite `#222b2b`: navegación y texto principal.
- Petroleum `#164e4a`: continuidad de atención y acciones principales.
- Teal `#287d76`: foco contextual y estado activo.
- Mineral `#dde8e4`: superficies secundarias.
- Paper `#f4f5f2`: fondo.
- Fuente: Inter si está disponible, luego tipografía de sistema; códigos y metadatos en monoespaciada. No se depende de una fuente remota.

## Componentes

Panel de cuatro cifras enlazadas a sus conjuntos reales: por atender, en atención, en espera y tareas por validar. La última cifra cuenta tareas. La bandeja usa una lista filtrable y un detalle lateral; en pantallas estrechas el detalle pasa debajo de la lista. Los controles de acción residen en el expediente. Las notas internas no aparecen en la vista del trabajador. Color y texto describen los estados; hay foco visible, etiquetas persistentes y mensajes con roles accesibles.

El archivo `public/assets/technician-workspace.css` contiene los tokens y reglas locales. Los estilos globales y la identidad de otros roles siguen definidos por `MASTER.md` y `docs/design-system.md`.
