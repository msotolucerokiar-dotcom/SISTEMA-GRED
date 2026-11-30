-- Catálogo tecnológico aditivo: las categorías históricas conservan su identidad y vínculos.
INSERT INTO categories (name) VALUES
 ('Hardware y periféricos'),
 ('Software y sistemas'),
 ('Redes y conectividad'),
 ('Impresión y escaneo'),
 ('Cuentas y accesos'),
 ('Correo corporativo'),
 ('Seguridad informática'),
 ('Servidores y servicios TI'),
 ('Orientación y capacitación'),
 ('Otros servicios TI')
ON CONFLICT (name) DO NOTHING;
