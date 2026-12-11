-- DOCU-138 Supabase PostgreSQL Schema Reference
-- Note: Laravel's `php artisan migrate --seed` creates all tables automatically when DB_CONNECTION=pgsql.
-- You can also run this reference SQL in the Supabase SQL Editor if provisioning manually.

CREATE TABLE IF NOT EXISTS document_types (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    requirements TEXT NOT NULL,
    fee NUMERIC(8, 2) NOT NULL DEFAULT 0,
    processing_days INTEGER NOT NULL DEFAULT 1,
    template VARCHAR(40) NOT NULL,
    validity_text VARCHAR(120) NOT NULL DEFAULT 'Valid for 3 months',
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS residents (
    id BIGSERIAL PRIMARY KEY,
    first_name VARCHAR(60) NOT NULL,
    middle_name VARCHAR(60) NULL,
    last_name VARCHAR(60) NOT NULL,
    suffix VARCHAR(20) NULL,
    sex VARCHAR(16) NULL,
    birthdate DATE NOT NULL,
    address VARCHAR(255) NOT NULL,
    years_of_residency SMALLINT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(20) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS doc_requests (
    id BIGSERIAL PRIMARY KEY,
    reference_no VARCHAR(32) NOT NULL UNIQUE,
    control_no VARCHAR(32) NULL UNIQUE,
    pin_hash VARCHAR(255) NOT NULL,
    resident_id BIGINT NOT NULL REFERENCES residents(id) ON DELETE CASCADE,
    document_type_id BIGINT NOT NULL REFERENCES document_types(id),
    purpose VARCHAR(255) NOT NULL,
    extra_data JSONB NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Submitted',
    remarks TEXT NULL,
    proof_type VARCHAR(100) NULL,
    verified_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    or_number VARCHAR(40) NULL,
    amount_paid NUMERIC(8, 2) NULL,
    generated_pdf VARCHAR(255) NULL,
    generated_disk VARCHAR(32) NOT NULL DEFAULT 'local',
    released_at TIMESTAMP NULL,
    released_to VARCHAR(150) NULL,
    walk_in BOOLEAN NOT NULL DEFAULT FALSE,
    ip_hash VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    is_flagged BOOLEAN NOT NULL DEFAULT FALSE,
    flag_severity VARCHAR(16) NULL,
    flag_summary TEXT NULL,
    flag_status VARCHAR(32) NULL,
    flag_reviewed_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    flag_reviewed_at TIMESTAMP NULL,
    qr_token VARCHAR(64) NULL UNIQUE,
    expires_at TIMESTAMP NULL,
    validated_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE INDEX IF NOT EXISTS idx_doc_requests_status ON doc_requests(status);
CREATE INDEX IF NOT EXISTS idx_doc_requests_ip_hash ON doc_requests(ip_hash);
CREATE INDEX IF NOT EXISTS idx_doc_requests_flagged ON doc_requests(is_flagged);
CREATE INDEX IF NOT EXISTS idx_doc_req_expires_at ON doc_requests(expires_at);

CREATE TABLE IF NOT EXISTS attachments (
    id BIGSERIAL PRIMARY KEY,
    doc_request_id BIGINT NOT NULL REFERENCES doc_requests(id) ON DELETE CASCADE,
    label VARCHAR(255) NOT NULL,
    disk VARCHAR(32) NOT NULL DEFAULT 'local',
    path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NULL,
    size_bytes INTEGER NULL,
    sha256_hash VARCHAR(64) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS status_logs (
    id BIGSERIAL PRIMARY KEY,
    doc_request_id BIGINT NOT NULL REFERENCES doc_requests(id) ON DELETE CASCADE,
    user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    action VARCHAR(255) NOT NULL,
    status VARCHAR(40) NOT NULL,
    note TEXT NULL,
    ip_hash VARCHAR(64) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS security_flags (
    id BIGSERIAL PRIMARY KEY,
    doc_request_id BIGINT NULL REFERENCES doc_requests(id) ON DELETE SET NULL,
    event_type VARCHAR(50) NOT NULL,
    severity VARCHAR(16) NOT NULL,
    reason TEXT NOT NULL,
    details JSONB NULL,
    ip_hash VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'pending_review',
    reviewed_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    reviewed_at TIMESTAMP NULL,
    review_note TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE INDEX IF NOT EXISTS idx_security_flags_event_type ON security_flags(event_type);
CREATE INDEX IF NOT EXISTS idx_security_flags_severity ON security_flags(severity);
CREATE INDEX IF NOT EXISTS idx_security_flags_ip_hash ON security_flags(ip_hash);
CREATE INDEX IF NOT EXISTS idx_security_flags_status ON security_flags(status);
