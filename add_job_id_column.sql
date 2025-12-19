-- Add job_id column to material_in table
USE wip_viros;
GO

-- Check if column exists, if not add it
IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[material_in]') AND name = 'job_id')
BEGIN
    ALTER TABLE material_in
    ADD job_id NVARCHAR(50) NULL;
    
    PRINT 'job_id column added successfully!';
END
ELSE
BEGIN
    PRINT 'job_id column already exists.';
END
GO

-- Create unique index on job_id (run separately after column is added)
IF NOT EXISTS (SELECT * FROM sys.indexes WHERE name = 'idx_material_in_job_id')
BEGIN
    CREATE INDEX idx_material_in_job_id ON material_in(job_id);
    PRINT 'Index created on job_id column!';
END
ELSE
BEGIN
    PRINT 'job_id column already exists.';
END
GO
