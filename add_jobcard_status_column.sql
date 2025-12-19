-- Add jobcard_status column to material_in table
USE wip_viros;
GO

-- Check if column exists, if not add it
IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[material_in]') AND name = 'jobcard_status')
BEGIN
    ALTER TABLE material_in
    ADD jobcard_status NVARCHAR(20) DEFAULT 'open' CHECK (jobcard_status IN ('open', 'closed'));
    
    -- Add closed_at column to track when jobcard was closed
    ALTER TABLE material_in
    ADD closed_at DATETIME NULL;
    
    -- Add closed_by column to track who closed the jobcard
    ALTER TABLE material_in
    ADD closed_by INT NULL;
    
    PRINT 'jobcard_status columns added successfully!';
END
ELSE
BEGIN
    PRINT 'jobcard_status column already exists.';
END
GO

-- Create index on jobcard_status for faster filtering
IF NOT EXISTS (SELECT * FROM sys.indexes WHERE name = 'idx_material_in_jobcard_status')
BEGIN
    CREATE INDEX idx_material_in_jobcard_status ON material_in(jobcard_status);
    PRINT 'Index created on jobcard_status column!';
END
GO
