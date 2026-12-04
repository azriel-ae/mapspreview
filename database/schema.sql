CREATE TABLE IF NOT EXISTS anonymous_sessions (
  id BINARY(16) PRIMARY KEY,
  session_hash CHAR(64) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at TIMESTAMP NOT NULL,
  INDEX idx_sessions_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS temporary_workspaces (
  id BINARY(16) PRIMARY KEY,
  anonymous_session_id BINARY(16) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at TIMESTAMP NOT NULL,
  UNIQUE KEY uq_workspace_session (anonymous_session_id),
  CONSTRAINT fk_workspace_session FOREIGN KEY (anonymous_session_id) REFERENCES anonymous_sessions(id) ON DELETE CASCADE,
  INDEX idx_workspace_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
  id BINARY(16) PRIMARY KEY,
  workspace_id BINARY(16) NOT NULL,
  name VARCHAR(160) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at TIMESTAMP NOT NULL,
  CONSTRAINT fk_project_workspace FOREIGN KEY (workspace_id) REFERENCES temporary_workspaces(id) ON DELETE CASCADE,
  INDEX idx_projects_workspace (workspace_id, created_at),
  INDEX idx_projects_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_locations (
  id BINARY(16) PRIMARY KEY,
  project_id BINARY(16) NOT NULL,
  submitted_url TEXT NOT NULL,
  canonical_url TEXT NULL,
  place_id VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  display_name VARCHAR(255) NULL,
  resolver_status VARCHAR(32) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_location_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  INDEX idx_location_project (project_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS media_sources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL UNIQUE,
  display_name VARCHAR(160) NOT NULL,
  permission_policy VARCHAR(32) NOT NULL DEFAULT 'disabled',
  enabled BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS media_assets (
  id BINARY(16) PRIMARY KEY,
  project_id BINARY(16) NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  preview_url TEXT NOT NULL,
  original_source_reference TEXT NOT NULL,
  attribution VARCHAR(500) NOT NULL,
  permission_status VARCHAR(32) NOT NULL DEFAULT 'unknown',
  download_eligible BOOLEAN NOT NULL DEFAULT FALSE,
  mime_type VARCHAR(100) NULL,
  byte_size INT UNSIGNED NULL,
  retrieved_at TIMESTAMP NULL,
  expires_at TIMESTAMP NOT NULL,
  CONSTRAINT fk_asset_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_asset_source FOREIGN KEY (source_id) REFERENCES media_sources(id),
  INDEX idx_assets_project (project_id, expires_at),
  INDEX idx_assets_download (download_eligible, permission_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manual_photos (
  id BINARY(16) PRIMARY KEY,
  project_id BINARY(16) NOT NULL,
  storage_key VARCHAR(40) NOT NULL UNIQUE,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(32) NOT NULL,
  byte_size INT UNSIGNED NOT NULL,
  caption VARCHAR(180) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_manual_photo_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  INDEX idx_manual_photos_project (project_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS media_collections (
  id BINARY(16) PRIMARY KEY,
  project_id BINARY(16) NOT NULL,
  name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_collection_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS collection_items (
  collection_id BINARY(16) NOT NULL,
  media_asset_id BINARY(16) NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (collection_id, media_asset_id),
  CONSTRAINT fk_item_collection FOREIGN KEY (collection_id) REFERENCES media_collections(id) ON DELETE CASCADE,
  CONSTRAINT fk_item_asset FOREIGN KEY (media_asset_id) REFERENCES media_assets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS api_usage (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id BINARY(16) NULL,
  route VARCHAR(120) NOT NULL,
  occurred_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_usage_session FOREIGN KEY (session_id) REFERENCES anonymous_sessions(id) ON DELETE SET NULL,
  INDEX idx_usage_route_time (route, occurred_at),
  INDEX idx_usage_session_time (session_id, occurred_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS provider_monthly_usage (
  provider_code VARCHAR(80) NOT NULL,
  month_start DATE NOT NULL,
  requests_reserved INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (provider_code, month_start)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS storage_usage (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id BINARY(16) NOT NULL,
  bytes_used BIGINT UNSIGNED NOT NULL DEFAULT 0,
  asset_count INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_storage_workspace (workspace_id),
  CONSTRAINT fk_storage_workspace FOREIGN KEY (workspace_id) REFERENCES temporary_workspaces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jobs (
  id BINARY(16) PRIMARY KEY,
  workspace_id BINARY(16) NOT NULL,
  job_type VARCHAR(80) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'queued',
  payload JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at TIMESTAMP NULL,
  CONSTRAINT fk_job_workspace FOREIGN KEY (workspace_id) REFERENCES temporary_workspaces(id) ON DELETE CASCADE,
  INDEX idx_jobs_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cleanup_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_type VARCHAR(48) NOT NULL,
  target_id BINARY(16) NULL,
  scheduled_at TIMESTAMP NOT NULL,
  completed_at TIMESTAMP NULL,
  INDEX idx_cleanup_schedule (completed_at, scheduled_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id BINARY(16) NULL,
  action VARCHAR(100) NOT NULL,
  detail JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_session FOREIGN KEY (session_id) REFERENCES anonymous_sessions(id) ON DELETE SET NULL,
  INDEX idx_activity_time (created_at)
) ENGINE=InnoDB;
