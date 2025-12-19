-- Create Production Parts Table
USE wip_viros;
GO

CREATE TABLE production_parts (
    id INT PRIMARY KEY IDENTITY(1,1),
    part_number NVARCHAR(50) NOT NULL UNIQUE,
    part_name NVARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    is_active BIT DEFAULT 1
);
GO

-- Create index for faster lookup
CREATE INDEX idx_part_number ON production_parts(part_number);
GO

SELECT 'Production Parts table created successfully!' AS Status;
