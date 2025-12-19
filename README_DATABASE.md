# Database Setup Instructions for MS SQL Server

## Prerequisites

1. **SQL Server** installed (Express, Developer, or Standard edition)
2. **PHP SQL Server Extension** installed
   - Download from: https://docs.microsoft.com/en-us/sql/connect/php/download-drivers-php-sql-server
   - Enable in php.ini: `extension=php_sqlsrv_*.dll` and `extension=php_pdo_sqlsrv_*.dll`

## Installation Steps

### 1. Enable SQL Server Extensions in PHP

Edit your `php.ini` file (located in XAMPP: `C:\xampp\php\php.ini`):

```ini
extension=php_sqlsrv_81_ts.dll
extension=php_pdo_sqlsrv_81_ts.dll
```

*Note: The version number (81) depends on your PHP version*

### 2. Download SQL Server Drivers

1. Download Microsoft Drivers for PHP for SQL Server from:
   https://docs.microsoft.com/en-us/sql/connect/php/download-drivers-php-sql-server

2. Extract and copy the appropriate DLL files to `C:\xampp\php\ext\`

3. Restart Apache in XAMPP

### 3. Configure Database Connection

Edit `config/database.php` and update these values:

```php
define('DB_SERVER', 'localhost'); // or your SQL Server instance
define('DB_NAME', 'viros_db');
define('DB_USERNAME', 'sa'); // Your SQL Server username
define('DB_PASSWORD', 'YourPassword'); // Your SQL Server password
```

### 4. Create Database and Tables

Open SQL Server Management Studio (SSMS) or Azure Data Studio and:

1. Connect to your SQL Server instance
2. Open the file `setup_database.sql`
3. Execute the script to create:
   - Database: `viros_db`
   - Table: `users`
   - Sample users with credentials

## Default Admin Account

After running the setup script, you can login with:

**Admin Account:**
- Email: `admin@viros.com`
- Password: `Admin@2025`

**Important:** For security, run `create_admin.php` first to generate a fresh password hash before running the SQL setup script.

## Testing the Connection

Create a test file `test_connection.php`:

```php
<?php
require_once 'config/database.php';

try {
    $conn = getConnection();
    echo "Connection successful!";
    closeConnection($conn);
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
```

## Security Notes

⚠️ **Important Security Reminders:**

1. **Change default passwords** immediately in production
2. **Never commit** `config/database.php` with real credentials to version control
3. **Use environment variables** for sensitive data
4. **Enable SSL/TLS** for database connections in production
5. **Implement rate limiting** on login attempts
6. **Add CSRF protection** to forms
7. **Keep SQL Server updated** with latest security patches

## Troubleshooting

### Error: "Extension not loaded"
- Verify DLL files are in `php\ext` folder
- Check php.ini has correct extension lines uncommented
- Restart Apache after changes

### Error: "Login failed for user"
- Check SQL Server authentication mode (Windows/Mixed)
- Verify username and password in `database.php`
- Check if SQL Server is running

### Error: "Cannot open database"
- Run `setup_database.sql` script first
- Verify database name matches in config

## Additional Features

The database includes:

- Password hashing with PHP's `password_hash()`
- Session management
- Remember me functionality
- User activity tracking (last login)
- Account status (active/inactive)

## Production Deployment

Before deploying to production:

1. Create separate production database
2. Use strong passwords (16+ characters)
3. Enable SQL Server firewall rules
4. Set up database backups
5. Implement logging and monitoring
6. Add two-factor authentication
7. Use prepared statements (already implemented)
