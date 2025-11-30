# Smart Examination System (SES)

A comprehensive digital platform for conducting exams with Student Login and Staff Login modules. The system supports multiple exam patterns (2-mark, 6-mark, and 10-mark questions), secure encrypted text storage, auto-correction, and manual correction mechanisms.

## Features

### Core Features
- **Dual Login System**: Separate login modules for Students and Staff
- **Multiple Exam Patterns**: Support for 2-mark, 6-mark, and 10-mark questions
- **Secure Encryption**: All questions and answers are stored in encrypted format
- **Rich Text Editor**: Full support for images, shapes, tables, bullets, and formatting
- **Auto-Correction**: Intelligent evaluation using keyword matching and similarity scoring
- **Manual Correction**: Staff can manually review and override auto-correction results
- **Real-time Timer**: Countdown timer for exams with auto-submission
- **Result Viewing**: Students can view their evaluated results

### Staff Features
- Create and manage exams
- Add questions with rich text editor support
- Set keywords and model answers for auto-correction
- Grant exam access to specific students
- View all submissions
- Auto-correct all submissions with one click
- Manual review and override of auto-corrections
- Add evaluation notes for students

### Student Features
- View available exams
- Take exams with rich text editor
- Auto-save answers periodically
- View exam results with marks breakdown
- See evaluation notes from staff

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Apache/Nginx web server
- OpenSSL extension (for encryption)
- PDO extension (for database)

## Installation

### Step 1: Clone or Download the Project

```bash
git clone <repository-url>
cd newsr
```

### Step 2: Database Setup

1. Create a MySQL database:
```sql
CREATE DATABASE smart_exam_system;
```

2. Import the database schema:
```bash
mysql -u root -p smart_exam_system < database/schema.sql
```

Or manually import `database/schema.sql` through phpMyAdmin.

### Step 3: Configure Database Connection

Edit `config/database.php` and update the database credentials:

```php
private $host = "localhost";
private $db_name = "smart_exam_system";
private $username = "root";  // Your MySQL username
private $password = "";      // Your MySQL password
```

### Step 4: Set Up Encryption Key (IMPORTANT)

For production, edit `includes/encryption.php` and change the encryption key:

```php
private static $encryption_key = "YOUR_STRONG_RANDOM_KEY_HERE";
```

Or better, use environment variables or a config file outside the web root.

### Step 5: Create Upload Directory

Create the uploads directory with write permissions:

```bash
mkdir -p uploads/images
chmod 755 uploads/images
```

On Windows:
```
mkdir uploads\images
```

### Step 6: Configure Web Server

#### Apache Configuration

Ensure mod_rewrite is enabled and create/update `.htaccess` in the root directory:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx Configuration

Add to your server block:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### Step 7: Access the Application

1. Start your web server
2. Navigate to: `http://localhost/newsr/` or your configured domain
3. You will be redirected to the login page

## Default Login Credentials

### Staff Login
- **Username**: `admin`
- **Password**: `admin123`
- **Note**: Change this password immediately after first login!

### Student Login
- **Username**: `student1`
- **Password**: `student123`
- **Note**: Change this password immediately after first login!

## Usage Guide

### For Staff

1. **Login** using staff credentials
2. **Create Exam**:
   - Click "Create New Exam"
   - Fill in exam details (title, dates, duration)
   - Add questions with rich text editor
   - Set keywords and model answers for auto-correction
   - Publish exam and grant access to students

3. **Manage Exams**:
   - View all your exams on the dashboard
   - Edit exam details
   - Add/remove questions (if exam is in draft status)
   - View submissions

4. **Evaluate Submissions**:
   - Click "View Submissions" for an exam
   - Use "Auto-Correct All" to automatically evaluate all answers
   - Click "Review" to manually review and override marks
   - Add evaluation notes for students

### For Students

1. **Login** using student credentials
2. **View Available Exams**:
   - See all published exams you have access to
   - Check start/end dates and duration

3. **Take Exam**:
   - Click "Start Exam" when available
   - Answer questions using the rich text editor
   - Use formatting, images, tables, bullets as needed
   - Answers auto-save every 30 seconds
   - Submit exam when completed

4. **View Results**:
   - After submission, view your results
   - See marks for each question
   - Read evaluation notes from staff

## Rich Text Editor Features

The system uses TinyMCE editor with the following features:
- **Text Formatting**: Bold, italic, underline, headings
- **Lists**: Bullet points and numbered lists
- **Tables**: Insert and format tables
- **Images**: Upload and insert images
- **Links**: Add hyperlinks
- **Alignment**: Left, center, right alignment
- **Code View**: HTML code editor

### TinyMCE Configuration

The system currently uses TinyMCE from CDN without an API key (for development). For production:

1. **Option 1**: Get a free API key from [TinyMCE Cloud](https://www.tiny.cloud/) and update the script tags:
   ```javascript
   <script src="https://cdn.tiny.cloud/1/YOUR_API_KEY/tinymce/6/tinymce.min.js"></script>
   ```

2. **Option 2**: Download TinyMCE and host it locally, then update the script paths in:
   - `staff/add_questions.php`
   - `student/take_exam.php`

## Auto-Correction Algorithm

The auto-correction system uses:

1. **Keyword Matching** (60% weight):
   - Checks if student answer contains predefined keywords
   - Calculates percentage of keywords found

2. **Similarity Scoring** (40% weight):
   - Uses Levenshtein distance algorithm
   - Compares student answer with model answer
   - Calculates word-level similarity

3. **Final Score**:
   - Combines keyword and similarity scores
   - Applies marking scheme rules
   - Allocates marks based on maximum marks for question

## Security Features

- **Encrypted Storage**: All questions and answers encrypted using AES-256-CBC
- **Password Hashing**: Passwords stored using bcrypt
- **Session Management**: Secure session handling
- **SQL Injection Prevention**: Using PDO prepared statements
- **Input Validation**: All user inputs are validated and sanitized

## File Structure

```
newsr/
├── assets/
│   └── css/
│       └── style.css          # Main stylesheet
├── config/
│   └── database.php           # Database configuration
├── database/
│   └── schema.sql             # Database schema
├── includes/
│   ├── auth.php               # Authentication functions
│   ├── encryption.php         # Encryption/decryption
│   ├── auto_correction.php    # Auto-correction logic
│   ├── upload_image.php       # Image upload handler
│   ├── header.php             # Header include
│   └── footer.php             # Footer include
├── staff/
│   ├── dashboard.php          # Staff dashboard
│   ├── create_exam.php        # Create exam page
│   ├── add_questions.php      # Add questions page
│   ├── manage_exam.php        # Manage exam page
│   ├── publish_exam.php       # Publish exam page
│   ├── view_submissions.php   # View all submissions
│   └── review_submission.php  # Manual review page
├── student/
│   ├── dashboard.php          # Student dashboard
│   ├── take_exam.php          # Take exam page
│   └── view_result.php        # View results page
├── uploads/
│   └── images/                # Uploaded images
├── index.php                  # Entry point
├── login.php                  # Login page
├── logout.php                 # Logout handler
└── README.md                  # This file
```

## Troubleshooting

### Common Issues

1. **Database Connection Error**:
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Encryption Errors**:
   - Ensure OpenSSL extension is enabled in PHP
   - Check `php.ini` for `extension=openssl`

3. **Image Upload Fails**:
   - Check `uploads/images` directory permissions
   - Ensure PHP `upload_max_filesize` is sufficient
   - Check web server write permissions

4. **Session Issues**:
   - Ensure PHP sessions are enabled
   - Check session save path permissions
   - Clear browser cookies

5. **Rich Text Editor Not Loading**:
   - Check internet connection (TinyMCE loads from CDN)
   - For offline use, download TinyMCE and update paths

## Customization

### Change Encryption Key

Edit `includes/encryption.php`:
```php
private static $encryption_key = "YOUR_NEW_KEY";
```

### Modify Auto-Correction Weights

Edit `includes/auto_correction.php`:
```php
$combinedScore = ($keywordScore * 0.6) + ($similarityScore * 0.4);
```

### Styling

Modify `assets/css/style.css` to customize colors, fonts, and layout.

## Future Enhancements

- [ ] Email notifications
- [ ] PDF export of results
- [ ] Advanced analytics dashboard
- [ ] Question banks and templates
- [ ] Plagiarism detection
- [ ] Mobile app support
- [ ] Real-time notifications
- [ ] Bulk student import

## License

This project is provided as-is for educational purposes.

## Support

For issues or questions, please contact the development team or create an issue in the repository.

## Security Notes

⚠️ **IMPORTANT**: 
- Change all default passwords immediately
- Use a strong encryption key in production
- Keep PHP and MySQL updated
- Use HTTPS in production
- Regularly backup the database
- Review and customize security settings based on your requirements

---

**Version**: 1.0.0  
**Last Updated**: 2024

