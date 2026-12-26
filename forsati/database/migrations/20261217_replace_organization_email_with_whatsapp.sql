ALTER TABLE opportunities
    CHANGE COLUMN organization_email organization_whatsapp VARCHAR(32) NULL;

UPDATE opportunities
SET organization_whatsapp = NULL;
