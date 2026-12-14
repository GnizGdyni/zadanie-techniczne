-- Stable UUIDs for demos and tests
INSERT INTO offices (id, name, timezone, opens_at, closes_at, cancellation_notice_hours, slot_granularity_minutes)
VALUES
    ('11111111-1111-1111-1111-111111111111', 'Gdansk', 'Europe/Warsaw', '08:00', '18:00', 24, 1),
    ('22222222-2222-2222-2222-222222222222', 'London', 'Europe/London', '08:00', '18:00', 24, 1)
ON CONFLICT (id) DO NOTHING;

INSERT INTO rooms (id, office_id, name)
VALUES
    ('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1', '11111111-1111-1111-1111-111111111111', 'Baltic'),
    ('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa2', '11111111-1111-1111-1111-111111111111', 'Neptune'),
    ('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa3', '11111111-1111-1111-1111-111111111111', 'Amber'),
    ('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbb1', '22222222-2222-2222-2222-222222222222', 'Thames'),
    ('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbb2', '22222222-2222-2222-2222-222222222222', 'Bridge'),
    ('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbb3', '22222222-2222-2222-2222-222222222222', 'Crown')
ON CONFLICT (id) DO NOTHING;
