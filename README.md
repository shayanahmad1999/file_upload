# MediaFlow - Modern Media Upload & Stream System

A modern, secure media file upload and streaming system with chunked uploads, real-time progress tracking, and an elegant dark-mode UI.

## ✨ Features

- **Drag & Drop Upload**: Easy file selection with drag-and-drop support
- **Chunked Uploads**: Large files split into 5MB chunks for reliable uploads
- **Resume Capability**: Pause and resume uploads without losing progress
- **Real-time Progress**: Live upload speed, time remaining, and progress display
- **Media Streaming**: Play uploaded audio and video files directly in browser
- **Search & Filter**: Find your media files with instant search
- **Pagination**: Browse large file collections efficiently
- **Modern UI**: Beautiful dark-mode interface with smooth animations
- **File Validation**: Client and server-side validation for security
- **Responsive Design**: Works perfectly on desktop, tablet, and mobile

## 🔒 Security Improvements

### Database
- ✅ Proper CRUD operations with prepared statements
- ✅ SQL injection prevention using parameterized queries
- ✅ Error handling without exposing sensitive information
- ✅ TODO: Move credentials to environment variables (.env file)

### File Upload
- ✅ Filename sanitization to prevent directory traversal
- ✅ MIME type validation using `finfo`
- ✅ File size limits (100MB max, 5MB per chunk)
- ✅ Allowed formats: MP3, WAV, FLAC, OGG, M4A
- ✅ Chunk integrity verification

### API
- ✅ Request method validation (POST, GET)
- ✅ Input validation and sanitization
- ✅ Proper HTTP status codes (400, 403, 404, 405, 500)
- ✅ JSON error responses
- ✅ Directory traversal prevention in stream handler

### Frontend
- ✅ XSS protection through HTML escaping
- ✅ File type validation before upload
- ✅ File size validation before upload
- ✅ Proper error notifications and user feedback

## 📋 Database Schema

```sql
CREATE TABLE uploads (
    id SERIAL PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL UNIQUE,
    total_chunks INT NOT NULL,
    uploaded_chunks INT DEFAULT 0,
    uploaded_chunk_indexes TEXT,
    file_size BIGINT,
    status VARCHAR(20) DEFAULT 'uploading' CHECK (status IN ('uploading', 'completed', 'failed')),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP,
    accessed_at TIMESTAMP
);

CREATE INDEX idx_uploads_status ON uploads(status);
CREATE INDEX idx_uploads_created ON uploads(created_at DESC);
```

## 🚀 Installation & Setup

### Prerequisites
- PHP 7.4+
- PostgreSQL or MySQL
- XAMPP/AMP stack
- Modern web browser

### Steps

1. **Clone/Copy the project**
   ```
   Copy to: d:/xampp/htdocs/file_upload/
   ```

2. **Create Database**
   ```sql
   CREATE DATABASE file_upload;
   -- Run the schema above
   ```

3. **Update Database Credentials** (db.php)
   ```php
   $host = "localhost";
   $db   = "file_upload";
   $user = "your_db_user";
   $pass = "your_db_password";
   ```

4. **Create Uploads Directory**
   ```
   mkdir uploads
   mkdir uploads/chunks
   chmod 755 uploads
   chmod 755 uploads/chunks
   ```

5. **Access the Application**
   ```
   http://localhost/file_upload/
   ```

## 📁 Project Structure

```
file_upload/
├── index.html              # Modern UI with all client-side logic
├── db.php                  # Database connection & helpers
├── upload.php              # Chunk upload handler
├── check_chunks.php        # Check uploaded chunks
├── merge.php               # Merge chunks into final file
├── get_audio.php           # Retrieve uploaded files with pagination
├── stream.php              # Stream media files with range support
├── uploads/                # Storage directory (create if missing)
├── uploads/chunks/         # Temporary chunk storage
└── README.md              # This file
```

## 🔧 API Endpoints

### POST `/upload.php`
Upload a file chunk
- **Parameters**: fileName, chunkIndex, totalChunks, file (multipart)
- **Response**: `{"status":"ok"}`

### GET `/check_chunks.php`
Check which chunks are already uploaded
- **Parameters**: fileName
- **Response**: `{"uploaded":[0,1,2,...]}`

### POST `/merge.php`
Merge all chunks into final file
- **Parameters**: fileName, totalChunks (JSON)
- **Response**: `{"status":"merged"}`

### GET `/get_audio.php`
Get list of uploaded files with pagination
- **Parameters**: page (default: 1), search (optional)
- **Response**: Array of file objects

### GET `/stream.php`
Stream media file with range support
- **Parameters**: file, download (optional)
- **Response**: Binary audio stream

## 🎨 UI Customization

The UI uses CSS variables for easy theming. Edit the `:root` section in `index.html`:

```css
:root {
    --primary: #6366f1;           /* Primary color */
    --primary-dark: #4f46e5;      /* Darker shade */
    --success: #10b981;
    --danger: #ef4444;
    --warning: #f59e0b;
    --bg: #0f172a;               /* Background */
    --bg-secondary: #1e293b;
    --border: #334155;
    --text: #f1f5f9;
    --text-muted: #cbd5e1;
}
```

## 📱 Browser Support

- Chrome/Edge 90+
- Firefox 88+
- Safari 14+
- Mobile browsers (iOS Safari, Chrome Mobile)

## ⚙️ Configuration

### Upload Limits (in index.html)
```javascript
const CHUNK_SIZE = 5 * 1024 * 1024;    // 5MB
const MAX_PARALLEL = 5;                // Parallel chunks
const MAX_FILE_SIZE = 100 * 1024 * 1024; // 100MB max
```

### Database Limits
- Filename: VARCHAR(255)
- File size: BIGINT (up to 9.2 EB)

## 🐛 Troubleshooting

### Upload fails with "Invalid file type"
- ✅ Check allowed MIME types in `upload.php`
- ✅ Ensure PHP `fileinfo` extension is installed

### "Failed to create upload directory"
- ✅ Check write permissions on `uploads/` folder
- ✅ Verify folder exists and permissions are 755

### Database connection error
- ✅ Verify PostgreSQL is running
- ✅ Check credentials in `db.php`
- ✅ Ensure `file_upload` database exists

### Files not appearing in list
- ✅ Check database status column (must be 'completed')
- ✅ Verify file exists in `uploads/` directory

## 📈 Performance Tips

1. **Chunk Size**: Adjust `CHUNK_SIZE` based on user bandwidth
   - Fast connections: 10MB chunks
   - Slow connections: 2MB chunks

2. **Parallel Uploads**: Increase `MAX_PARALLEL` for faster uploads
   - High bandwidth: 10 parallel
   - Shared bandwidth: 3 parallel

3. **Database**: Add indexes for frequently searched fields
   ```sql
   CREATE INDEX idx_file_name ON uploads(file_name);
   ```

## 🔐 Production Checklist

- [ ] Move database credentials to `.env` file
- [ ] Enable HTTPS/SSL for file transmission
- [ ] Add rate limiting to prevent abuse
- [ ] Implement user authentication
- [ ] Add file upload quotas per user
- [ ] Enable CORS for API endpoints if needed
- [ ] Set up regular database backups
- [ ] Configure maximum execution time for large uploads
- [ ] Add virus scanning for uploaded files
- [ ] Implement CSRF token protection

## 📝 Improvements Made

### UI/UX
- ✅ Modern dark-mode design with gradient borders
- ✅ Smooth animations and transitions
- ✅ Better visual feedback with notifications
- ✅ Real-time upload statistics
- ✅ Responsive mobile-first design
- ✅ Improved typography and spacing

### Code Quality
- ✅ Comprehensive error handling
- ✅ Input validation on client and server
- ✅ Better code organization and comments
- ✅ Consistent JSON response format
- ✅ Proper HTTP status codes

### Security
- ✅ Sanitized filename handling
- ✅ MIME type validation
- ✅ File size limits
- ✅ Directory traversal prevention
- ✅ SQL injection prevention
- ✅ XSS protection

### Features
- ✅ Pause/Resume functionality
- ✅ Cancel upload feature
- ✅ Download file option
- ✅ Search functionality
- ✅ Pagination for file browsing
- ✅ Time remaining estimate

## 📄 License

Free to use and modify.

## 💡 Future Enhancements

- User authentication & authorization
- Batch upload multiple files
- File preview (for supported formats)
- Delete functionality with confirmation
- File tagging and categorization
- Usage statistics and analytics
- Webhook support for external services
- CDN integration for fast downloads
- Admin dashboard with statistics
- Email notifications for upload completion

## 🤝 Contributing

Feel free to fork, modify, and improve this project!

---

**Last Updated**: April 2026  
**Version**: 2.0 - Modern Redesign with Enhanced Security
