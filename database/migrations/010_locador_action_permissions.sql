INSERT INTO permissions (code, description) VALUES
('request.register_for_other', 'Registrar solicitudes en nombre de un trabajador'),
('request.cancel', 'Cancelar solicitudes con motivo'),
('request.reopen', 'Reabrir solicitudes solucionadas')
ON CONFLICT (code) DO NOTHING;

INSERT INTO role_permission (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'csi_manager' AND p.code IN ('request.register_for_other', 'request.cancel', 'request.reopen', 'request.view_assigned', 'request.update_status')
ON CONFLICT DO NOTHING;
