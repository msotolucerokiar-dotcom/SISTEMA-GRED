-- Managers are created by earlier reference seeds, which run after migrations.
-- Keep these manager capabilities in a post-reference seed so clean installs receive them.
INSERT INTO permissions (code, description) VALUES
    ('request.self_assign', 'Autoasignarse solicitudes elegibles sin asignar'),
    ('request.retrospective', 'Registrar atenciones resueltas de forma retrospectiva'),
    ('user.create_worker', 'Crear cuentas de trabajadores'),
    ('catalog.manage', 'Administrar catálogos básicos de oficinas y categorías')
ON CONFLICT (code) DO NOTHING;

INSERT INTO role_permission (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.code = 'csi_manager'
  AND p.code IN ('request.self_assign', 'request.retrospective', 'request.register_for_other', 'user.create_worker', 'catalog.manage')
ON CONFLICT DO NOTHING;
