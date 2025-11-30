# Setup Checklist - Smart Examination System

Use this checklist to ensure proper installation and configuration.

## Pre-Installation

- [ ] PHP 7.4+ installed
- [ ] MySQL 5.7+ installed and running
- [ ] Apache/Nginx web server installed
- [ ] OpenSSL extension enabled in PHP
- [ ] PDO extension enabled in PHP

## Installation Steps

### Database Setup
- [ ] MySQL service is running
- [ ] Database `smart_exam_system` created
- [ ] Database schema imported (`database/schema.sql`)
- [ ] Default users created (admin, student1)

### Configuration
- [ ] Database credentials updated in `config/database.php`
- [ ] Encryption key changed in `includes/encryption.php` (production only)
- [ ] Web server configured (Apache .htaccess or Nginx config)
- [ ] Upload directory created: `uploads/images/`
- [ ] Upload directory has write permissions (755)

### File Permissions (Linux/Mac)
```bash
chmod 755 uploads/images
chmod 644 config/database.php
chmod 644 includes/encryption.php
```

### Testing
- [ ] Can access login page: `http://localhost/newsr/`
- [ ] Staff login works (admin/admin123)
- [ ] Student login works (student1/student123)
- [ ] Can create an exam as staff
- [ ] Can add questions with rich text editor
- [ ] Images upload successfully
- [ ] Can publish exam
- [ ] Can take exam as student
- [ ] Answers save correctly
- [ ] Auto-correction works
- [ ] Manual correction works
- [ ] Results display correctly

## Security Checklist

- [ ] Changed default admin password
- [ ] Changed default student password
- [ ] Updated encryption key
- [ ] Database user has minimal required privileges
- [ ] .htaccess files are in place
- [ ] Upload directory protected from PHP execution
- [ ] Error reporting disabled in production
- [ ] HTTPS configured (production)
- [ ] Regular backups scheduled

## Post-Installation

- [ ] Created additional staff accounts (if needed)
- [ ] Created student accounts (if needed)
- [ ] Tested with sample exam
- [ ] Verified all features work
- [ ] Documented custom configurations
- [ ] Backup created

## Troubleshooting

If any step fails:
1. Check PHP error logs
2. Check MySQL error logs
3. Verify file permissions
4. Check database connection
5. Review README.md troubleshooting section

---

**Installation Date**: _______________
**Installed By**: _______________
**Notes**: 
_________________________________
_________________________________
_________________________________



