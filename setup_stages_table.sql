-- Create production_stages table
CREATE TABLE production_stages (
    id INT IDENTITY(1,1) PRIMARY KEY,
    part_number NVARCHAR(50) NOT NULL,
    stage_number INT NOT NULL,
    stage_name NVARCHAR(100) NOT NULL,
    is_active BIT DEFAULT 1,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    CONSTRAINT FK_stages_parts FOREIGN KEY (part_number) REFERENCES production_parts(part_number),
    CONSTRAINT UQ_part_stage UNIQUE (part_number, stage_number)
);

-- Create index for faster queries
CREATE INDEX IDX_part_number ON production_stages(part_number);
CREATE INDEX IDX_is_active ON production_stages(is_active);
