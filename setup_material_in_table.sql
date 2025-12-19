-- Create Material In Table
USE wip_viros;
GO

CREATE TABLE material_in (
    id INT PRIMARY KEY IDENTITY(1,1),
    line_id INT NOT NULL,
    part_number NVARCHAR(50) NOT NULL,
    raw_material NVARCHAR(200),
    units NVARCHAR(50),
    quantity INT NOT NULL,
    production_quantity INT,
    production_units NVARCHAR(50),
    batch_number NVARCHAR(100),
    received_date DATETIME DEFAULT GETDATE(),
    remarks NVARCHAR(500),
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    is_active BIT DEFAULT 1,
    CONSTRAINT FK_material_in_line FOREIGN KEY (line_id) REFERENCES production_lines(id),
    CONSTRAINT FK_material_in_part FOREIGN KEY (part_number) REFERENCES production_parts(part_number)
);
GO

-- Create indexes for faster lookup
CREATE INDEX idx_material_in_line ON material_in(line_id);
CREATE INDEX idx_material_in_part ON material_in(part_number);
CREATE INDEX idx_material_in_date ON material_in(received_date);
GO

SELECT 'Material In table created successfully!' AS Status;
