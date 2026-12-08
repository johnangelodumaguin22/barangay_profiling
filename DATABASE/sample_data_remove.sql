-- ============================================================
-- Removes the SAMPLE residents & households from sample_data.sql.
-- Only rows with encoded_by = NULL (no staff encoder) are deleted;
-- records entered by staff through the system are kept.
-- ============================================================
DELETE FROM residents  WHERE encoded_by IS NULL;
DELETE FROM households WHERE encoded_by IS NULL;
