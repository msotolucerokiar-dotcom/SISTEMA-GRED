-- Permisos opcionales de Locador, canal de correo y fecha efectiva de intervenciones.
ALTER TABLE requests DROP CONSTRAINT IF EXISTS requests_origin_channel_check;
ALTER TABLE requests ADD CONSTRAINT requests_origin_channel_check
    CHECK (origin_channel IN ('web', 'phone', 'whatsapp', 'in_person', 'email', 'other'));

ALTER TABLE request_history ADD COLUMN IF NOT EXISTS occurred_at TIMESTAMPTZ;
ALTER TABLE request_history ADD COLUMN IF NOT EXISTS area_id_snapshot BIGINT REFERENCES areas(id);
ALTER TABLE request_history ADD COLUMN IF NOT EXISTS category_id_snapshot SMALLINT REFERENCES categories(id);
ALTER TABLE request_history ADD COLUMN IF NOT EXISTS status_code_snapshot VARCHAR(32);
CREATE INDEX IF NOT EXISTS request_history_actor_effective_idx
    ON request_history(actor_id, COALESCE(occurred_at, created_at) DESC, id DESC);

INSERT INTO permissions (code, description) VALUES
    ('request.close', 'Cerrar solicitudes solucionadas'),
    ('request.record_retroactive', 'Registrar atenciones con fecha efectiva anterior'),
    ('report.personal', 'Consultar y exportar informes personales de atención')
ON CONFLICT (code) DO NOTHING;

INSERT INTO role_permission (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'csi_manager' AND p.code = 'request.close'
ON CONFLICT DO NOTHING;

CREATE OR REPLACE FUNCTION notify_locador_action() RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE v_code TEXT; v_requester BIGINT; v_manager BIGINT; v_title TEXT;
BEGIN
    IF NEW.action NOT IN ('wait', 'resume', 'impediment', 'cancel', 'reopen', 'close') THEN RETURN NEW; END IF;
    SELECT public_code, requester_id INTO v_code, v_requester FROM requests WHERE id = NEW.request_id;
    v_title := CASE NEW.action WHEN 'wait' THEN 'Atención en espera' WHEN 'resume' THEN 'Atención reanudada' WHEN 'impediment' THEN 'Impedimento comunicado' WHEN 'cancel' THEN 'Solicitud cancelada' WHEN 'close' THEN 'Solicitud cerrada' ELSE 'Solicitud reabierta' END;
    FOR v_manager IN SELECT u.id FROM users u JOIN roles role ON role.id = u.role_id WHERE role.code = 'csi_manager' AND u.is_active = TRUE AND u.id <> NEW.actor_id LOOP
        PERFORM add_request_notification(v_manager, NEW.id, NEW.actor_id, v_title, 'Revisa la solicitud ' || v_code || '.', '/csi/requests/' || v_code);
    END LOOP;
    IF NEW.action IN ('wait', 'resume', 'cancel', 'reopen', 'close') THEN
        PERFORM add_request_notification(v_requester, NEW.id, NEW.actor_id, v_title, 'Se actualizó tu solicitud ' || v_code || '.', '/requests/' || v_code);
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION snapshot_request_history_context() RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE v_area BIGINT; v_category SMALLINT; v_status TEXT;
BEGIN
    SELECT r.area_id, r.category_id, s.code INTO v_area, v_category, v_status
    FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.id = NEW.request_id;
    NEW.area_id_snapshot := v_area;
    NEW.category_id_snapshot := v_category;
    NEW.status_code_snapshot := COALESCE(NULLIF(NEW.details->>'to', ''), v_status);
    RETURN NEW;
END;
$$;
CREATE TRIGGER request_history_snapshot_before_insert
BEFORE INSERT ON request_history FOR EACH ROW EXECUTE FUNCTION snapshot_request_history_context();

-- Se dejan sin asignación por defecto. El Responsable CSI puede concederlas expresamente.
