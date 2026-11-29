CREATE FUNCTION notify_locador_action() RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_code TEXT;
    v_requester BIGINT;
    v_manager BIGINT;
    v_title TEXT;
BEGIN
    IF NEW.action NOT IN ('wait', 'resume', 'impediment', 'cancel', 'reopen') THEN RETURN NEW; END IF;
    SELECT public_code, requester_id INTO v_code, v_requester FROM requests WHERE id = NEW.request_id;
    v_title := CASE NEW.action
        WHEN 'wait' THEN 'Atención en espera'
        WHEN 'resume' THEN 'Atención reanudada'
        WHEN 'impediment' THEN 'Impedimento comunicado'
        WHEN 'cancel' THEN 'Solicitud cancelada'
        ELSE 'Solicitud reabierta' END;
    FOR v_manager IN SELECT u.id FROM users u JOIN roles role ON role.id = u.role_id
        WHERE role.code = 'csi_manager' AND u.is_active = TRUE AND u.id <> NEW.actor_id
    LOOP
        PERFORM add_request_notification(v_manager, NEW.id, NEW.actor_id,
            v_title, 'Revisa la solicitud ' || v_code || '.', '/csi/requests/' || v_code);
    END LOOP;
    IF NEW.action IN ('wait', 'resume', 'cancel', 'reopen') THEN
        PERFORM add_request_notification(v_requester, NEW.id, NEW.actor_id,
            v_title, 'Se actualizó tu solicitud ' || v_code || '.', '/requests/' || v_code);
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER request_history_locador_notifications
AFTER INSERT ON request_history FOR EACH ROW EXECUTE FUNCTION notify_locador_action();
