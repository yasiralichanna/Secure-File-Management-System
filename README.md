# 🔒 SecureVault - Secure File Management System

A robust PHP-based platform for uploading, managing, and tracking files with advanced security features.

## ✨ Features

- **Multi-Format Support** — PDF, Images (JPG, PNG, GIF, WebP), Documents (DOC, DOCX, XLS, XLSX), TXT, CSV
- **File Validation** — MIME type verification, extension checking, and 10MB size limit
- **Bulk Uploads** — Drag-and-drop or click to upload multiple files at once
- **Download Tracking** — Automatic download count per file
- **File Expiration** — Set, update, or remove expiry dates on any file
- **Token-Based Secure Links** — 64-character random tokens for access control
- **Storage Security** — `.htaccess` blocks direct access to uploaded files; stored filenames are randomized

## 📁 Project Structure

```
task6/
├── index.php          # Main UI (drag-and-drop, file table, modals)
├── api.php            # API handler (upload, list, delete, set expiry)
├── config.php         # Configuration, PDO SQLite setup, helpers
├── download.php       # Secure download with token validation
├── assets/
│   └── style.css      # Dark theme with modern styling
├── uploads/
│   └── .htaccess      # Prevents direct file access
└── README.md
```

## 🚀 Getting Started

### Prerequisites

- PHP 8.0+ with `pdo_sqlite` and `fileinfo` extensions
- A web server (Apache/Nginx) or PHP built-in server

### Run Locally

```bash
cd task6
php -S localhost:8000
```

Open **http://localhost:8000** in your browser.

## 🔐 Security Measures

| Feature | Description |
|---------|-------------|
| Token-based access | Files are accessed via 64-char random tokens, not filenames |
| MIME validation | Uploaded files are verified by both extension and MIME type |
| Randomized storage | Files are stored with token-based names, hiding originals |
| Directory protection | `.htaccess` disables PHP execution and denies direct access in uploads |
| Expiration control | Links can be set to expire at a specific date/time |

## 🛠️ Tech Stack

- **Backend:** PHP 8, PDO SQLite
- **Frontend:** HTML5, Vanilla CSS, JavaScript (ES6+)
- **Database:** SQLite (auto-created on first run)
- **Fonts:** Google Fonts (Inter)

## 📸 Usage

1. **Upload** — Drag files onto the drop zone or click to browse. Optionally set an expiry date.
2. **Manage** — View all files in the dashboard with search and filters.
3. **Share** — Click the token link to copy a secure download URL.
4. **Download** — Use the secure link; downloads are tracked automatically.
5. **Expire** — Set or remove expiration on any file via the ⏰ button.
6. **Delete** — Permanently remove files with the ✕ button.

## 📄 License

This project is open source and available for educational purposes.
