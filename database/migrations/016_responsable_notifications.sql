CREATE OR REPLACE FUNCTION notify_responsable_action() RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_code TEXT;
    v_manager BIGINT;
    v_technician BIGINT;
BEGIN
    IF NEW.action NOT IN ('support_note', 'retrospective_resolved', 'self_assigned') THEN
        RETURN NEW;
    END IF;
    SELECT public_code INTO v_code FROM requests WHERE id = NEW.request_id;
    IF NEW.action = 'support_note' THEN
        SELECT technician_id INTO v_technician FROM request_assignments WHERE request_id = NEW.request_id AND ended_at IS NULL LIMIT 1;
        IF v_technician IS NOT NULL AND v_technician <> NEW.actor_id THEN
            PERFORM add_request_notification(v_technician, NEW.id, NEW.actor_id,
                'Orientación del Responsable CSI', 'Hay una nota de apoyo en ' || v_code || '.', '/technician/requests/' || v_code);
        END IF;
    ELSE
        FOR v_manager IN SELECT u.id FROM users u JOIN roles role ON role.id = u.role_id
            WHERE role.code = 'csi_manager' AND u.is_active = TRUE AND u.id <> NEW.actor_id
        LOOP
            PERFORM add_request_notification(
                v_manager, NEW.id, NEW.actor_id,
                CASE WHEN NEW.action = 'retrospective_resolved' THEN 'Atención retrospectiva registrada' ELSE 'Solicitud autoasignada' END,
                'Revisa la solicitud ' || v_code || '.',
                '/csi/requests/' || v_code
            );
        END LOOP;
    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS request_history_responsable_notifications ON request_history;
CREATE TRIGGER request_history_responsable_notifications
AFTER INSERT ON request_history FOR EACH ROW EXECUTE FUNCTION notify_responsable_action();
