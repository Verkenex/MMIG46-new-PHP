-- Nach 2026_invoice_management.sql ausführen.
ALTER TABLE membership_applications
  ADD COLUMN approved_member_id INT UNSIGNED NULL,
  ADD CONSTRAINT fk_membership_approved_member
    FOREIGN KEY (approved_member_id) REFERENCES members(id) ON DELETE SET NULL;

ALTER TABLE invoices
  ADD COLUMN pdf_exported_at DATETIME NULL,
  ADD COLUMN cancellation_pdf_exported_at DATETIME NULL;
