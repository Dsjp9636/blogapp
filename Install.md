# Installation Guide

## Requirements
- PHP 7.2+
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx
- PHP Extensions: mysqli, gd

## Step-by-Step Setup

### 1. Download/Clone Project
```bash
git clone https://github.com/YOUR_USERNAME/blogapp.git
```

### 2. Database Setup
1. Create database: `CREATE DATABASE blog_app;`
2. Import `database.sql`

### 3. Configuration
1. Copy `config.example.php` to `config.php`
2. Edit database credentials

### 4. Folder Permissions
```bash
chmod 755 uploads
chmod 755 uploads/profiles
```

### 5. Access
Open: `http://localhost/blog-app/`

## Troubleshooting
See main README.md