# 🌟 BlogApp - Full-Stack Blogging Platform

A modern, feature-rich blogging platform built with PHP, MySQL, and JavaScript. This project demonstrates full-stack web development skills including user authentication, CRUD operations, real-time interactions, and responsive design.

![BlogApp Banner](https://via.placeholder.com/1200x400/667eea/ffffff?text=BlogApp+-+PHP+Blogging+Platform)

## 🚀 Features

### Core Functionality
- ✅ **User Authentication** - Secure registration/login with bcrypt password hashing
- ✅ **Blog Post Management** - Create, read, update, delete posts
- ✅ **Markdown Support** - Rich content formatting with live preview
- ✅ **Image Upload** - Featured images for posts and profile photos
- ✅ **Real-time Interactions** - Like/unlike posts via AJAX
- ✅ **Comment System** - Add, edit, delete comments with validation
- ✅ **User Profiles** - Customizable profiles with activity statistics
- ✅ **Social Sharing** - Share posts on Facebook, Twitter, LinkedIn, WhatsApp
- ✅ **Responsive Design** - Mobile-first, works on all devices

### Technical Features
- 🔒 **Security Best Practices**
  - SQL injection prevention (prepared statements)
  - XSS protection (output escaping)
  - CSRF protection
  - File upload validation
  - Secure password hashing
- 📊 **Database Relationships** - Foreign keys with cascade delete
- ⚡ **AJAX Operations** - Non-blocking UI updates
- 🎨 **Modern UI/UX** - Clean, intuitive interface
- 📱 **Progressive Enhancement** - Works without JavaScript

## 🛠️ Technology Stack

**Backend:**
- PHP 7.2+
- MySQL / MariaDB 11.4+
- Session-based authentication

**Frontend:**
- HTML5
- CSS3 (Responsive Grid, Flexbox)
- JavaScript (ES6+)
- marked.js (Markdown parser)
- EasyMDE (Markdown editor)

**Database:**
- 4 tables with relational design
- Foreign key constraints
- Indexed columns for performance

## 📋 Prerequisites

- PHP 7.2 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx web server
- PHP extensions: mysqli, gd

## 🔧 Installation

### 1. Clone Repository
```bash
git clone https://github.com/YOUR_USERNAME/blogapp.git
cd blogapp
```

### 2. Database Setup
```sql
-- Create database
CREATE DATABASE blog_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Import schema
SOURCE database.sql;
```

Or import `if0_40321464_blog_app.sql` via phpMyAdmin.

### 3. Configure Database

Copy `config.example.php` to `config.php`:
```bash
cp config.example.php config.php
```

Edit `config.php` with your credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'blog_app');
```

### 4. Set Permissions
```bash
# Create upload directories
mkdir -p uploads/profiles
chmod 755 uploads
chmod 755 uploads/profiles

# On Linux/Mac
chown www-data:www-data uploads -R
```

### 5. Access Application

Navigate to: `http://localhost/blog-app/`

## 📁 Project Structure

blog-app/
├── css/
│   └── style.css              # Main stylesheet
├── uploads/
│   └── profiles/              # User profile photos
├── config.php                 # Database configuration (not in repo)
├── config.example.php         # Example configuration
├── index.php                  # Homepage
├── login.php                  # User login
├── register.php               # User registration
├── logout.php                 # Logout handler
├── profile.php                # User profile
├── create.php                 # Create post
├── edit.php                   # Edit post
├── view.php                   # View post
├── delete.php                 # Delete post
├── like_handler.php           # like handler
├── comment_handler.php        # comment handler
├── diagnostic.php             # System diagnostics
└── database.sql               # Database schema


## 💾 Database Schema

### Tables

1. **user** - User accounts
   - id, username, email, profile_photo, password, role, created_at

2. **blogPost** - Blog posts
   - id, user_id, title, content, image, created_at, updated_at

3. **post_likes** - Like system
   - id, post_id, user_id, created_at

4. **post_comments** - Comments
   - id, post_id, user_id, comment, created_at, updated_at

### Relationships
- `blogPost.user_id` → `user.id` (CASCADE DELETE)
- `post_likes.post_id` → `blogPost.id` (CASCADE DELETE)
- `post_likes.user_id` → `user.id` (CASCADE DELETE)
- `post_comments.post_id` → `blogPost.id` (CASCADE DELETE)
- `post_comments.user_id` → `user.id` (CASCADE DELETE)

## 🎯 Usage

### Creating a Post

1. Register/Login to your account
2. Click "Create Post"
3. Enter title and content (Markdown supported)
4. Optionally upload a featured image
5. Click "Publish Post"

### Interacting with Posts

- **Like:** Click the heart icon (requires login)
- **Comment:** Scroll to comment section, enter text, submit
- **Share:** Click share button for social media options
- **Edit:** Click "Edit Post" on your own posts
- **Delete:** Click "Delete Post" with confirmation

### Profile Management

1. Go to Profile page
2. Upload profile photo (max 2MB)
3. Update email address
4. Change password
5. View activity statistics

## 🔐 Security Features

- ✅ Password hashing with bcrypt
- ✅ Prepared statements prevent SQL injection
- ✅ Output escaping prevents XSS
- ✅ File upload validation (type, size)
- ✅ Session security (regeneration, timeout)
- ✅ Input validation and sanitization
- ✅ CSRF token protection

## 🐛 Troubleshooting

### Database Connection Fails
- Check credentials in `config.php`
- Verify MySQL service is running
- Confirm database exists

### Image Upload Fails
- Check `uploads/` folder permissions (755)
- Verify PHP settings: `upload_max_filesize`, `post_max_size`
- Ensure file type is allowed (JPG/PNG/GIF/WEBP)

### Like/Comment Not Working
- Check browser console for JavaScript errors
- Verify user is logged in
- Run `diagnostic.php` for system check
- Check `like_handler.php` returns valid JSON


## 🎓 Learning Outcomes

This project demonstrates:
- Full-stack web development
- Database design and relationships
- Secure authentication systems
- CRUD operations
- AJAX and asynchronous programming
- File upload handling
- Responsive web design
- Version control with Git


## 👨‍💻 Author

**Dineth Sanjula**
- Course: IN2120 Web Programming
- Institution:University of Moratuwa
- GitHub:(https://github.com/sanjulajpd)

## 🙏 Acknowledgments

- Hosting: InfinityFree (for demo)

## 🚀 Live Demo

Visit the live demo: [https://blogapp.infinityfreeapp.com](https://blogapp.infinityfreeapp.com)


## 📧 Contact

For questions or feedback, please open an issue on GitHub

---
