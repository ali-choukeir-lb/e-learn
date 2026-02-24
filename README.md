# e-learn

## Project Structure

- `index.php` and root `*.php` files:
  Public/student-facing routes (home, courses, profile, progress, notifications, etc.).
- `admin/*.php`:
  Thin route wrappers that delegate to `includes/admin/*.php`.
- `instructor/*.php`:
  Thin route wrappers that delegate to `includes/instructor/*.php`.
- `includes/*.php`:
  Shared modules (security, DB, enrollments, notifications, routes, materials).
- `assets/css/`:
  Global styles (`style.css`) and home visual layer (`home-bg.css`).
- `storage/course_pdfs/`:
  Uploaded course PDFs.

## Canonical Paths

- Admin implementation files live in `includes/admin/`.
- Instructor implementation files live in `includes/instructor/`.
- Route entry files stay in `admin/` and `instructor/` as wrappers only.
- Shared business logic stays in `includes/`.

## Notifications

- Feed endpoint: `/e-learn/notifications-feed.php`
- Backend module: `includes/notifications.php`
- UI page: `/e-learn/notifications.php`
- Notification retention: items older than 48 hours are auto-deleted.

## Next-Step Workflow

1. Add or update shared logic in `includes/` first.
2. Connect pages/routes in root or wrappers (`admin/`, `instructor/`).
3. Keep UI styles in `assets/css/style.css`; keep home-only visual effects in `assets/css/home-bg.css`.
4. Run PHP lint (`C:\\xampp\\php\\php.exe -l`) before finalizing changes.
