-- Create Database
CREATE DATABASE wip_viros;
GO

USE wip_viros;
GO

-- Create Users Table
CREATE TABLE users (
    id INT PRIMARY KEY IDENTITY(1,1),
    username NVARCHAR(50) NOT NULL UNIQUE,
    email NVARCHAR(100) NOT NULL UNIQUE,
    password NVARCHAR(255) NOT NULL,
    full_name NVARCHAR(100),
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    last_login DATETIME NULL,
    is_active BIT DEFAULT 1
);
GO

-- Create index on email for faster lookup
CREATE INDEX idx_email ON users(email);
CREATE INDEX idx_username ON users(username);
GO

-- Insert default admin user
-- Email: admin@viros.com
-- Password: Admin@2025
-- Note: Generate the password hash by running create_admin.php file first
INSERT INTO users (username, email, password, full_name) 
VALUES (
    'admin',
    'admin@viros.com',
    '$2y$10$rM4VXvXoLh8H9dNKBZx0EuJWzXt0MJQqGY8KrHLDw0W.Jv.xQqN8u', -- Admin@2025
    'Administrator'
);
GO

-- Create Sessions Table (optional - for better session management)
CREATE TABLE user_sessions (
    id INT PRIMARY KEY IDENTITY(1,1),
    user_id INT NOT NULL,
    session_token NVARCHAR(255) NOT NULL,
    ip_address NVARCHAR(45),
    user_agent NVARCHAR(255),
    created_at DATETIME DEFAULT GETDATE(),
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
GO

-- View to check users
CREATE VIEW vw_active_users AS
SELECT id, username, email, full_name, created_at, last_login, is_active
FROM users
WHERE is_active = 1;
GO

-- Stored Procedure to update last login
CREATE PROCEDURE sp_UpdateLastLogin
    @user_id INT
AS
BEGIN
    UPDATE users 
    SET last_login = GETDATE()
    WHERE id = @user_id;
END;
GO

SELECT 'Database setup completed successfully!' AS Status;
