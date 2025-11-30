# TinyMCE API Key Problem - Solutions / TinyMCE API Key சிக்கல் - தீர்வுகள்

## Problem / சிக்கல்
TinyMCE editor shows: "A valid API key is required to continue using TinyMCE"

## Solutions / தீர்வுகள்

### Solution 1: Get Free TinyMCE API Key (Recommended)

1. **Visit TinyMCE Website:**
   ```
   https://www.tiny.cloud/auth/signup/
   ```

2. **Sign Up for Free Account:**
   - Enter your email
   - Create password
   - Sign up (free)

3. **Get API Key:**
   - After signup, go to dashboard
   - Copy your API key
   - Format: `your-api-key-here`

4. **Update Files:**
   - Open `staff/add_questions.php`
   - Find: `<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js">`
   - Replace `no-api-key` with your API key
   - Do same in `student/take_exam.php`

---

### Solution 2: Use Quill.js (Free, No API Key)

Quill.js is a free, open-source rich text editor that doesn't require API key.

**Files to Update:**
- `staff/add_questions.php` - Replace TinyMCE with Quill.js
- `student/take_exam.php` - Replace TinyMCE with Quill.js

This solution will be implemented below.

---

### Solution 3: Use Basic Textarea (Simplest)

If rich text editing is not critical, use regular textarea with basic formatting.

---

## Implementation

I'll update the files to use Quill.js which is completely free and requires no API key.

