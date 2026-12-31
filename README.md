# Hoyga Estates: Real Estate Management System
Web Application Dev (PHP & MySQL), Class CA23s, Jamhuriya University of Science & Technology.

## Group members
1. Name jaabir cabdi hassan, : ID c1231052
2. Name Abdikarim Mohamed Ali : ID c1230934
3. Name Salah Hussein Hassan : ID c1220102


## Description
Visitors browse houses, search, filter by type and send inquiries. Agents manage their own listings.
Admins manage users, properties, categories, pages, settings and messages. All content comes from MySQL. Coded with the help of Gemini AI $ Cluade AI.

## Setup (XAMPP, PHP 8.0 or newer)
1. Copy the `realestate` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL.
3. Open http://localhost/phpmyadmin, choose Import and select `database.sql`.
4. Open http://localhost/realestate/
5. Log in with username `admin`, password `Admin@123`. Change it under My profile.

## Security
- Password hashing, strong password rule, prepared statements, output escaping, CSRF tokens.
- Account lock for 5 minutes after 5 wrong passwords.
- Session ID regenerated at login; HttpOnly, SameSite cookies; 5-minute idle expiry.
- Role-based access; new agents need admin approval.
- Image uploads checked by type and size; scripts blocked in `uploads/`.

## Cookies
`remember_user` (username only), `last_login`, and the PHP session cookie.

## Forgot password
The user sends a request. The admin sees "Reset requested: Yes" under Users and sets a new password.

## Files
db.php (connection, security), layout.php, index.php, register.php, login.php, forgot.php,
logout.php, dashboard.php, style.css, database.sql.

## Photos
Sample house photos from the public Houses-dataset (github.com/emanhamed/Houses-dataset).
They are for coursework only. Listings, prices and locations are invented.
