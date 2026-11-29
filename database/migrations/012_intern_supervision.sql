CREATE TABLE intern_supervision (
    technician_id BIGINT NOT NULL REFERENCES users(id),
    intern_id BIGINT NOT NULL REFERENCES users(id),
    assigned_by BIGINT NOT NULL REFERENCES users(id),
    assigned_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    ended_at TIMESTAMPTZ,
    PRIMARY KEY (technician_id, intern_id, assigned_at)
);
CREATE UNIQUE INDEX intern_supervision_active_idx ON intern_supervision(technician_id, intern_id) WHERE ended_at IS NULL;

ALTER TABLE request_tasks DROP CONSTRAINT request_tasks_state_check;
ALTER TABLE request_tasks ADD CONSTRAINT request_tasks_state_check CHECK (state IN ('assigned', 'submitted', 'returned', 'approved', 'cancelled'));
ALTER TABLE request_tasks ADD COLUMN review_note TEXT;
ALTER TABLE request_tasks ADD COLUMN returned_at TIMESTAMPTZ;
