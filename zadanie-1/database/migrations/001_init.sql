CREATE TABLE IF NOT EXISTS offices (
    id UUID PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    timezone VARCHAR(64) NOT NULL,
    opens_at TIME NOT NULL,
    closes_at TIME NOT NULL,
    cancellation_notice_hours INTEGER NOT NULL CHECK (cancellation_notice_hours >= 0),
    slot_granularity_minutes INTEGER NOT NULL CHECK (slot_granularity_minutes > 0),
    CONSTRAINT offices_hours_chk CHECK (opens_at < closes_at)
);

CREATE TABLE IF NOT EXISTS rooms (
    id UUID PRIMARY KEY,
    office_id UUID NOT NULL REFERENCES offices (id),
    name VARCHAR(120) NOT NULL
);

CREATE TABLE IF NOT EXISTS reservations (
    id UUID PRIMARY KEY,
    room_id UUID NOT NULL REFERENCES rooms (id),
    starts_at TIMESTAMPTZ NOT NULL,
    ends_at TIMESTAMPTZ NOT NULL,
    email VARCHAR(255) NOT NULL,
    title VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT reservations_range_chk CHECK (starts_at < ends_at)
);

CREATE INDEX IF NOT EXISTS reservations_room_time_idx
    ON reservations (room_id, starts_at, ends_at);

CREATE INDEX IF NOT EXISTS rooms_office_id_idx ON rooms (office_id);
