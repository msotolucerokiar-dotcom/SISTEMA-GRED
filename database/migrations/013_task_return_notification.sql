CREATE FUNCTION notify_task_return() RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_intern BIGINT;
    v_code TEXT;
BEGIN
    IF NEW.action <> 'task_returned' THEN RETURN NEW; END IF;
    SELECT intern_id INTO v_intern FROM request_tasks WHERE id = (NEW.details->>'task_id')::BIGINT;
    SELECT public_code INTO v_code FROM requests WHERE id = NEW.request_id;
    IF v_intern IS NOT NULL THEN
        PERFORM add_request_notification(v_intern, NEW.id, NEW.actor_id,
            'Tarea devuelta para corrección', 'Revisa las observaciones de tu tarea.',
            '/intern/tasks/' || (NEW.details->>'task_id'));
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER request_history_task_return_notification
AFTER INSERT ON request_history FOR EACH ROW EXECUTE FUNCTION notify_task_return();
