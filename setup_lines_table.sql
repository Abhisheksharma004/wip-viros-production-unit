-- Create Production Lines Table
USE wip_viros;
GO

CREATE TABLE production_lines (
    id INT PRIMARY KEY IDENTITY(1,1),
    line_number NVARCHAR(50) NOT NULL UNIQUE,
    line_name NVARCHAR(100) NOT NULL,
    line_user_id NVARCHAR(50) NOT NULL UNIQUE,
    line_password NVARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    is_active BIT DEFAULT 1
);
GO

-- Create index for faster lookup
CREATE INDEX idx_line_number ON production_lines(line_number);
CREATE INDEX idx_line_user_id ON production_lines(line_user_id);
GO

SELECT 'Production Lines table created successfully!' AS Status;
