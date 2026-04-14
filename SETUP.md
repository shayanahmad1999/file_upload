# MediaFlow - Quick Setup Guide

## 🎯 Quick Start (5 minutes)

### Step 1: Prerequisites Check
- [ ] XAMPP/PHP 7.4+ installed
- [ ] PostgreSQL (or MySQL) running
- [ ] Web browser with ES6 support

### Step 2: Database Setup

#### Option A: PostgreSQL (Recommended)

1. **Open PostgreSQL Command Line**
   ```
   psql -U postgres
   ```

2. **Create Database**
   ```sql
   CREATE DATABASE file_upload;
   \connect file_upload
   ```

3. **Run Schema**
   ```sql
   -- Copy and paste contents from database.sql file
   ```

4. **Exit**
   ```
   \quit
   ```

#### Option B: Using pgAdmin (GUI)
1. Open pgAdmin
2. Create new database: `file_upload`
3. Open query editor
4. Paste content from `database.sql`
5. Execute

### Step 3: Configure Application

1. **Update database credentials** in `db.php`:
   ```php
   $host = "localhost";
   $db   = "file_upload";
   $user = "postgres";  // Change if needed
   $pass = "your_password";  // Your password
   ```

2. **Create uploads directory** (if not exists):
   ```bash
   mkdir uploads
   mkdir uploads/chunks
   ```

3. **Set permissions** (Linux/Mac):
   ```bash
   chmod 755 uploads
   chmod 755 uploads/chunks
   ```

### Step 4: Launch Application

1. **Start XAMPP**
   - Start Apache & PostgreSQL services

2. **Open Browser**
   ```
   http://localhost/file_upload/
   ```

3. **Test Upload**
   - Drag a test audio file to the drop zone
   - Watch progress in real-time
   - Play the uploaded file

## ✅ Verification Checklist

- [ ] Page loads without errors
- [ ] Drop zone is visible
- [ ] Can select file from browser dialog
- [ ] Upload progress shows percentage
- [ ] File uploads complete
- [ ] File appears in list below
- [ ] Can play uploaded file
- [ ] Search functionality works
- [ ] Pagination works

## 🔧 Troubleshooting

### Issue: "Database connection failed"
**Solution:**
```php
// Check credentials in db.php
// Verify PostgreSQL is running
// Test connection: psql -U postgres -d file_upload
```

### Issue: "Failed to create upload directory"
**Solution:**
```bash
# Ensure write permissions
chmod 755 uploads
chmod 755 uploads/chunks

# Or create manually if missing
mkdir -p uploads/chunks
```

### Issue: Upload fails silently
**Solutions:**
1. Check PHP error log: `tail -f /var/log/apache2/error.log`
2. Check browser console: F12 → Console tab
3. Verify file is audio format
4. Check file size < 100MB

### Issue: Files don't appear after upload
**Solution:**
```sql
-- Check database
SELECT * FROM uploads;

-- Should show status='completed'
-- If status='uploading', merge didn't complete

-- Fix: Check merge.php for errors
```

### Issue: Strange characters in filename
**Solution:**
- Filenames are sanitized automatically
- Use ASCII characters only
- Avoid special characters

## 📊 Database Verification

### Check Table Structure
```sql
\d uploads
```

### View Uploaded Files
```sql
SELECT file_name, file_size, status, created_at FROM uploads;
```

### Count Total Uploads
```sql
SELECT COUNT(*) FROM uploads WHERE status='completed';
```

### Clear Old Uploads (CAUTION!)
```sql
-- Delete old incomplete uploads
DELETE FROM uploads WHERE status='uploading' 
    AND created_at < NOW() - INTERVAL '1 day';
```

## 🚀 Performance Tuning

### For Slow Uploads
In `index.html`, reduce chunk size:
```javascript
const CHUNK_SIZE = 2 * 1024 * 1024; // 2MB instead of 5MB
const MAX_PARALLEL = 2; // Reduce parallel uploads
```

### For Fast Uploads
Increase aggressive settings:
```javascript
const CHUNK_SIZE = 10 * 1024 * 1024; // 10MB chunks
const MAX_PARALLEL = 10; // More parallel uploads
```

### Database Optimization
```sql
-- Analyze table for better query plans
ANALYZE uploads;

-- Vacuum to clean up dead tuples
VACUUM uploads;
```

## 📝 Configuration Files

### config.php
Edit constants for:
- Max file size
- Allowed file types
- Upload directory
- Database settings

### .env.example
Create `.env` file from example for environment-specific config:
```bash
cp .env.example .env
# Edit .env with your settings
```

## 🔒 Security After Setup

1. **Change Database Password**
   ```sql
   ALTER USER postgres WITH PASSWORD 'strong_password';
   ```

2. **Delete .env.example**
   ```bash
   rm .env.example
   ```

3. **Set Proper Permissions**
   ```bash
   chmod 650 uploads/
   chmod 650 uploads/chunks/
   ```

4. **Enable HTTPS**
   - Update uploads/chunks to not be web-accessible
   - Configure firewall rules
   - Set FORCE_HTTPS in config

5. **Backup Database Regularly**
   ```bash
   # Daily backup
   pg_dump file_upload > backup_$(date +%Y%m%d).sql
   ```

## 🧹 Cleanup Old Files

### Remove Failed Uploads
```php
// Add this to clean-up.php
$stmt = $pdo->prepare("SELECT file_name FROM uploads WHERE status='failed'");
$stmt->execute();
$files = $stmt->fetchAll();

foreach ($files as $file) {
    unlink("uploads/" . $file['file_name']);
    $pdo->prepare("DELETE FROM uploads WHERE file_name=?")->
        execute([$file['file_name']]);
}
```

## 📞 Need Help?

### Common Resources
- Check README.md for feature documentation
- Review API endpoints in README.md
- Check browser console for client-side errors
- Check server logs for backend errors

### Log Files
```bash
# PHP errors
tail -f /var/log/apache2/error.log

# PostgreSQL logs
tail -f /var/log/postgresql/postgresql.log

# Application logs (if enabled)
ls logs/ 2>/dev/null
```

## ✨ Next Steps

1. ✅ Explore the modern UI
2. ✅ Test with various audio formats
3. ✅ Try pause/resume functionality
4. ✅ Test search and pagination
5. ✅ Review security settings for production
6. ✅ Set up automated backups
7. ✅ Consider user authentication
8. ✅ Add virus scanning for production use

---

**Having Issues?**

1. Check browser console: `F12 → Console`
2. Check PHP error log
3. Verify database connection
4. Check file permissions on uploads folder
5. Verify PostgreSQL service is running

**Everything Working?** 🎉

Enjoy uploading and streaming your media files!
