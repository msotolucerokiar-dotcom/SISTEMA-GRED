-- Incremento A: fundamentos de Responsable CSI V1 (migración aditiva y compatible)
ALTER TABLE requests ADD COLUMN IF NOT EXISTS effective_at TIMESTAMPTZ NULL;

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_available BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS availability_note VARCHAR(160) NULL;

INSERT INTO permissions (code, description) VALUES
('request.self_assign', 'Autoasignarse solicitudes elegibles sin asignar'),
('request.retrospective', 'Registrar atenciones resueltas de forma retrospectiva'),
('user.create_worker', 'Crear cuentas de trabajadores'),
('catalog.manage', 'Administrar catálogos básicos de oficinas y categorías')
ON CONFLICT (code) DO NOTHING;

INSERT INTO role_permission (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'csi_manager'
  AND p.code IN ('request.self_assign', 'request.retrospective', 'user.create_worker', 'catalog.manage')
ON CONFLICT DO NOTHING;
