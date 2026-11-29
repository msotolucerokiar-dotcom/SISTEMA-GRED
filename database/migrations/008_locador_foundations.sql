-- Campos nuevos opcionales: los registros históricos conservan sus valores conocidos.
ALTER TABLE requests ADD COLUMN registered_by BIGINT REFERENCES users(id);
ALTER TABLE requests ADD COLUMN origin_channel VARCHAR(20)
    CHECK (origin_channel IN ('web', 'phone', 'whatsapp', 'in_person', 'other'));
ALTER TABLE requests ADD COLUMN request_type VARCHAR(20)
    CHECK (request_type IN ('incident', 'service', 'consultation'));
ALTER TABLE requests ADD COLUMN asset_code VARCHAR(80);
ALTER TABLE requests ADD COLUMN service_mode VARCHAR(12)
    CHECK (service_mode IN ('remote', 'in_person'));

INSERT INTO statuses (code, name, is_terminal)
VALUES ('waiting', 'En espera', FALSE)
ON CONFLICT (code) DO NOTHING;

-- Los códigos internos y el orden semántico existente se conservan.
UPDATE priorities SET name = CASE code
    WHEN 'urgent' THEN 'P1 Crítica'
    WHEN 'high' THEN 'P2 Alta'
    WHEN 'normal' THEN 'P3 Media'
    WHEN 'low' THEN 'P4 Baja'
END WHERE code IN ('urgent', 'high', 'normal', 'low');
