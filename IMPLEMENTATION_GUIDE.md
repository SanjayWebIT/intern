# 📋 Implementation Checklist & Guide

## Phase 1: Security (Do First) ⚠️

- [ ] Copy `.env.example` to `.env`
- [ ] Edit `.env` with your database credentials
- [ ] Edit `.env` with your Razorpay keys (from dashboard)
- [ ] Create `logs/` directory: `mkdir -p logs && chmod 755 logs`
- [ ] Update `includes/header.php` to require:
  ```php
  require_once __DIR__ . '/includes/config-improved.php';
  require_once __DIR__ . '/includes/db-improved.php';
  ```
- [ ] Test: Login and verify no database errors
- [ ] Test: Check that `.env` values are being read

## Phase 2: Payment & Forms (Critical)

- [ ] Replace `checkout.php` with `checkout-improved.php`
  - Tests CSRF tokens on payment form
  - Better coupon validation
  - Payment logging
- [ ] Replace `instructor/add_course.php` with `add_course-improved.php`
  - Tests: Title, description, price validation
  - Tests: File upload security
- [ ] Test course creation with invalid data (should show errors)
- [ ] Test checkout flow
- [ ] Test coupon application

## Phase 3: Performance (Recommended)

- [ ] Replace `courses.php` with `courses-improved.php`
  - Tests pagination
  - Optimized queries
  - Better filtering
- [ ] Test: Browse courses, use filters
- [ ] Test: Navigate through pages
- [ ] Verify page load speed is faster

## Phase 4: Database Schema (Automatic)

- [ ] Database auto-migrates when improved config loads
- [ ] Verify new columns exist:
  ```sql
  ALTER TABLE courses SHOW COLUMNS; -- check for max_students, updated_at
  ```
- [ ] Check that indexes were created:
  ```sql
  SHOW INDEX FROM courses;
  ```

## Phase 5: Monitoring

- [ ] Check logs:
  ```bash
  tail -f logs/app.log
  ```
- [ ] Monitor for errors:
  ```bash
  tail -f logs/php_errors.log
  ```
- [ ] Test error scenarios (invalid coupon, bad file upload, etc.)

---

## Testing Scenarios

### Test 1: Security - CSRF Protection
1. Go to `/checkout.php?id=1` 
2. Check page source for `csrf_token` hidden input
3. Try removing token and submitting - should fail
✅ **Pass**: Error message appears

### Test 2: Validation - Price Limits
1. Go to `instructor/add_course.php`
2. Enter title, description
3. Try price: -100 → Should error
4. Try price: 50 → Should error (below ₹99)
5. Try price: 100000 → Should error (above ₹99,999)
6. Try price: 499 → Should succeed
✅ **Pass**: Only valid prices accepted

### Test 3: File Upload Security
1. Go to `instructor/add_course.php`
2. Try uploading:
   - `.php` file → Should reject
   - `.exe` file → Should reject
   - `10MB.jpg` → Should reject (size)
   - Valid `1MB.png` → Should accept
✅ **Pass**: Only images accepted with size limit

### Test 4: Pagination
1. Go to `/courses.php`
2. Should show 12 courses max per page
3. Click next page → New courses appear
4. Verify page number shows in URL
✅ **Pass**: Pagination works smoothly

### Test 5: Database Performance
1. Open browser DevTools → Network tab
2. Go to `/courses.php?cat=1`
3. Check page load time
4. Should be < 500ms for queries
✅ **Pass**: Fast page load

### Test 6: Error Logging
1. Trigger an error in PHP
2. Check `/logs/app.log` exists
3. Should contain error with timestamp & context
✅ **Pass**: Errors logged properly

---

## Rollback Plan (If Needed)

If something breaks after implementing improvements:

```bash
# 1. Revert to original config
git checkout includes/config.php
```

## Local Setup Scripts

Use these PowerShell scripts from the project root to speed local preview and setup.

1. Prepare environment and optional DB setup:

```powershell
cd c:\MAMP\htdocs\intern
.\setup-local.ps1
```

2. Start a quick preview server:

```powershell
cd c:\MAMP\htdocs\intern
.\preview-local.ps1
```

3. Open preview:

- `http://localhost/intern/`
- or if using the built-in server: `http://localhost:8000`

> Note: `setup-local.ps1` sets `SITE_URL=http://localhost/intern` and creates `logs/` + `uploads/` if missing.

git checkout includes/db.php

# 2. Remove improved files
rm includes/config-improved.php
rm includes/db-improved.php

# 3. Restore original database if needed
mysql lms_saas < backups/lms_saas_backup.sql

# 4. Verify original works
# Test login, courses page, etc.
```

---

## Common Issues & Fixes

### Issue: "Database connection failed"
**Solution**: Check `.env` file:
- Is it in root directory?
- Are credentials correct?
- Is MySQL running?
```bash
# Verify .env exists
ls -la .env

# Check MySQL
mysql -u root -proot -e "USE lms_saas; SELECT 1;"
```

### Issue: "CSRF token expired"
**Solution**: Session might be cleared:
- Check session timeout in `php.ini`
- Verify cookies are enabled
- Try in different browser

### Issue: "File upload failed"
**Solution**: Check permissions:
```bash
# Verify uploads directory is writable
chmod 755 uploads/
chmod 755 uploads/thumbnails/
ls -la uploads/
```

### Issue: "Logs not being created"
**Solution**: Check logs directory:
```bash
# Create and verify logs directory
mkdir -p logs
chmod 755 logs
ls -la logs/
```

---

## Performance Checklist

After implementing, verify:

- [ ] Homepage loads < 1 second
- [ ] Courses page with 100+ courses loads < 2 seconds
- [ ] Checkout page loads < 500ms
- [ ] Database queries use indexes (check EXPLAIN plans)
- [ ] No N+1 queries in logs
- [ ] Course creation form validates instantly (client-side)

---

## Security Checklist

After implementing, verify:

- [ ] Credentials NOT in config.php files
- [ ] All credentials in `.env` (not in git)
- [ ] CSRF tokens on all forms
- [ ] File uploads validate MIME type
- [ ] Price validation server-side
- [ ] Coupon date range checked
- [ ] Error messages don't leak sensitive info
- [ ] Logs don't contain passwords/keys

---

## What NOT to Do

❌ **DON'T** commit `.env` to git  
❌ **DON'T** disable CSRF token verification  
❌ **DON'T** skip file type validation  
❌ **DON'T** trust client-side validation only  
❌ **DON'T** log sensitive data  
❌ **DON'T** hardcode environment values  
❌ **DON'T** disable error logs  

---

## Questions During Implementation?

Reference these files:
1. **IMPROVEMENTS_REPORT.md** - Full technical details
2. **QUICK_SUMMARY.md** - High-level overview
3. **Improved PHP files** - Code examples
4. **.env.example** - Configuration template

Good luck with your implementation! 🚀
