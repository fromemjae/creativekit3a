ALTER TABLE quote_requests
  ADD COLUMN IF NOT EXISTS quantity_range VARCHAR(24) DEFAULT NULL AFTER quantity,
  ADD COLUMN IF NOT EXISTS customization VARCHAR(180) DEFAULT NULL AFTER details,
  ADD COLUMN IF NOT EXISTS referral_source VARCHAR(40) DEFAULT NULL AFTER customization,
  ADD COLUMN IF NOT EXISTS logo_file VARCHAR(255) DEFAULT NULL COMMENT 'customer logo uploaded with the request (uploads/quote-logos/)' AFTER referral_source;
