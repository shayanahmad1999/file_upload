-- MediaFlow Database Schema
-- PostgreSQL Version 10+
--
-- Run this SQL script to create the necessary database tables
-- for the MediaFlow application

-- Create uploads table
CREATE TABLE IF NOT EXISTS uploads (
    id SERIAL PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL UNIQUE,
    total_chunks INT NOT NULL,
    uploaded_chunks INT DEFAULT 0,
    uploaded_chunk_indexes TEXT,
    file_size BIGINT,
    status VARCHAR(20) DEFAULT 'uploading' 
        CHECK (status IN ('uploading', 'completed', 'failed')),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP,
    accessed_at TIMESTAMP
);

-- Create indexes for better query performance
CREATE INDEX IF NOT EXISTS idx_uploads_status ON uploads(status);
CREATE INDEX IF NOT EXISTS idx_uploads_file_name ON uploads(file_name);
CREATE INDEX IF NOT EXISTS idx_uploads_created ON uploads(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_uploads_accessed ON uploads(accessed_at DESC);

-- Create audit log table for tracking file operations
CREATE TABLE IF NOT EXISTS audit_logs (
    id SERIAL PRIMARY KEY,
    file_id INT REFERENCES uploads(id) ON DELETE CASCADE,
    action VARCHAR(50) NOT NULL,
    details TEXT,
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_audit_logs_file_id ON audit_logs(file_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON audit_logs(created_at DESC);

-- Optional: Create table for tracking failed uploads
CREATE TABLE IF NOT EXISTS failed_uploads (
    id SERIAL PRIMARY KEY,
    file_name VARCHAR(255),
    error_message TEXT,
    ip_address INET,
    created_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_failed_uploads_created ON failed_uploads(created_at DESC);

-- Optional: Create sessions table for user authentication (future feature)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id INT,
    ip_address INET,
    user_agent TEXT,
    expires_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_sessions_expires ON sessions(expires_at);
CREATE INDEX IF NOT EXISTS idx_sessions_user_id ON sessions(user_id);

-- Comments for table documentation
COMMENT ON TABLE uploads IS 'Stores information about uploaded media files';
COMMENT ON COLUMN uploads.file_name IS 'Unique filename of the uploaded media file';
COMMENT ON COLUMN uploads.total_chunks IS 'Total number of chunks the file was split into';
COMMENT ON COLUMN uploads.uploaded_chunks IS 'Number of chunks successfully uploaded';
COMMENT ON COLUMN uploads.uploaded_chunk_indexes IS 'Comma-separated list of uploaded chunk indexes';
COMMENT ON COLUMN uploads.status IS 'Upload status: uploading, completed, or failed';
COMMENT ON COLUMN uploads.file_size IS 'Final file size in bytes';
COMMENT ON COLUMN uploads.accessed_at IS 'Last time file was streamed/downloaded';

COMMENT ON TABLE audit_logs IS 'Tracks all operations on uploaded files';
COMMENT ON TABLE failed_uploads IS 'Logs failed upload attempts for debugging';
