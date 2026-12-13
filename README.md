# Naz Public Model School — Website + Study Portal

Core PHP 8+, MySQL (PDO), vanilla HTML/CSS/JS. English + Urdu (RTL).
Navy / white / gold design. Runs locally on XAMPP.

## Install on XAMPP (Windows)

1. Install XAMPP (PHP 8.0 or newer). Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `naz-school` folder to `C:\xampp\htdocs\naz-school`.
3. Open <http://localhost/phpmyadmin> → **Import** tab → choose `database/naz_school.sql` → **Go**.
   (This creates the `naz_school` database, all tables, the 12 classes, starter subjects and the admin account.)
4. If your MySQL has a root password, edit `config/database.php` (`DB_USER`, `DB_PASS`). XAMPP default: user `root`, empty password.
5. Open the site: <http://localhost/naz-school/>

If links/CSS break (site not at `/naz-school`), set `BASE_URL_OVERRIDE` in `config/database.php` (e.g. `'/naz-school'`).

### Admin login
- URL: <http://localhost/naz-school/admin/login.php>
- Username `admin`, password `Admin@12345`
- You are **forced to change the password** on first login. Do this before anything else.

### First steps after login
1. **Settings** → fill in school address, phone, email, About text, Principal's message, Admissions info (English + Urdu). Empty fields are simply hidden on the public site — no fake school data is shown.
2. **Subjects** → adjust the starter subject lists per class (they are generic demo defaults).
3. **Upload Material** → upload PDFs; they appear immediately in the Student Portal, Notes, Papers and Worksheets pages.
4. Delete the `[DEMO]` announcement (Announcements).

## Features
**Public:** Home, About, Principal's message, Classes (each class has its own study-material section), Teachers, Admissions (enquiry form → admin inbox), Student Portal, Notes, Past/Model Papers, Worksheets, Gallery, Announcements, Contact. English/Urdu switcher (cookie + session, flips `lang`/`dir`).

**Study portal:** filter by class, subject, type, language (English / Urdu — "Both" files match either), keyword search (MySQL `LIKE`), pagination, in-browser PDF preview and download.

**Student area:** register, login, dashboard (class selection, material for my class), download history, profile, change password.

**Admin:** dashboard statistics; CRUD for classes, subjects, materials (upload / edit / replace PDF / delete), teachers (photo), announcements (publish/unpublish), gallery (multi-upload), contact messages (read / unread / delete); site settings; change password; manage admin accounts (Super Admin only).

## Security notes
- PDO prepared statements everywhere; output escaped with `e()`.
- `password_hash()` / `password_verify()`; session ID regenerated on login; separate `admin` and `student` session data; Super Admin vs Editor roles.
- CSRF token on every POST form; logout links carry a token.
- Login throttling (5 failures / 15 min per account + IP), idle admin timeout (2 h).
- Uploads: PDF only — extension, real MIME (finfo), `%PDF-` signature and size are checked; random filenames; stored in `uploads/` where `.htaccess` blocks direct access and script execution. PDFs are only served through `download.php`. Images (gallery / teachers) are validated with `getimagesize` and MIME.
- `config/`, `includes/`, `database/` are denied by `.htaccess`.
- Optional: Settings → "Require students to log in before previewing/downloading PDFs".

## For production
Use HTTPS, create a dedicated MySQL user (not root), set `display_errors=Off`, and remove `database/naz_school.sql` from the web root after import.

## Structure
See the folder tree in the project brief; extra helper files: `includes/lang.php` (translations), `includes/materials.php` (search/filter/render), `includes/admin_header.php`, `includes/admin_footer.php`, `includes/admin_forms.php`.
