-- Explicit delegated permission: registering for a worker remains unassigned by default.
-- Keep this narrower than request.self_assign, which authorizes taking eligible
-- requests from the general queue in the Responsable CSI branch.
INSERT INTO permissions (code, description)
VALUES ('request.self_assign_registered', 'Autoasignarse una solicitud registrada por terceros')
ON CONFLICT (code) DO NOTHING;
