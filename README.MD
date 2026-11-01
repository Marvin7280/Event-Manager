# Event Manager: Online Event Management System

## 1. About the Event Manager

Event Manager is a web application where registered users can create and manage events, search for other users and events, view each other's profiles, and exchange private messages.

The system was built with plain PHP (using PDO for the database), MySQL, hand-written CSS and JavaScript. No PHP framework and no CSS or JavaScript framework is used.

**Main features**

- Registration with an optional profile picture, secure login and logout, and password reset
- A dashboard listing upcoming events (soonest first) with create, edit and delete for your own events
- A personal profile page, profile editing (name and picture) and read-only profiles of other users
- Search for users and events, with results that update while you type
- Private messaging with an inbox, conversation view and unread counters
- Security measures against SQL injection, XSS, CSRF, session attacks and unsafe file uploads

---

## 2. Requirements

| Requirement   | Notes |
|---------------|---|
| Web server    | **Apache** (XAMPP or WAMP). The `.htaccess` protections only work on Apache |
| PHP           | 7.4 or newer, with the `pdo_mysql`, `fileinfo` and `mbstring` extensions (all enabled in a default XAMPP install) |
| Database      | MySQL or MariaDB |
| Browser       | A current version of Chrome, Edge or Firefox |

Tested on: XAMPP *[v3.3.0]* (PHP *[8.5.12]*, MySQL/MariaDB *[8.0.45]*) on Windows.

> **Important:** run the project through Apache at `http://localhost/eventmanager/`. PHP's built-in development server (`php -S`, or a VS Code "PHP Server" extension) ignores `.htaccess` files, so the folder protections described in section 7 would not apply there.

---

## 3. Installation

1. **Copy the project.** Unzip it and place the `eventmanager` folder inside XAMPP's `htdocs` folder (for example `C:\xampp\htdocs\eventmanager`).
2. **Start the services.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. **Import the database.** The file `database/event_manager.sql` contains the structure only (no data). Import it with either tool:
   - **MySQL Workbench:** *File → Open SQL Script*, choose the file, then click the lightning bolt to run it.
   - **phpMyAdmin:** open the *Import* tab, choose the file and click *Go*.

   This creates the database `event_manager` with four tables. **Warning:** the script drops and recreates these tables, so do not run it on a database that holds data you want to keep.
4. **Check the connection settings.** Open `includes/db.php`. The defaults match a standard XAMPP install (user `root`, empty password, database `event_manager`). Change them if your MySQL account is different.
5. **Open the site.** Go to `http://localhost/eventmanager/`. You will be taken to the login page.
6. **Create an account.** Click *Register*, fill in the form and log in. Register a second user too, so you can try messaging and searching.

The `uploads/` folder must be writable by the web server. On Windows this is the default. On Linux or macOS, give the web server user write access to it.

---

## 4. User guide

### Registering and logging in
1. Click **Register** in the top bar. Enter your full name, a valid email and a password of 8 to 72 characters. A profile picture (JPG, PNG or GIF, up to 4 MB) is optional, and a preview appears as soon as you choose a file.
2. Mistakes are shown under the field as you fill in the form, and again by the server if anything slips through.
3. After registering you are taken to the login page. Log in with your email and password.
4. Use **Logout** (top right) to end your session.

### Forgotten password
1. On the login page, click **Forgot Password** and enter your registered email.
2. The system creates a one-time reset link that expires after one hour.
3. **Demo mode:** a local computer has no mail server, so instead of emailing the link, the page shows it on screen. A live deployment would send it by email.
4. Open the link, enter a new password twice, and you are logged in again.

### Events (Dashboard)
- The **Dashboard** lists all upcoming events from every user, soonest first, with the creator and the created and last-updated times.
- **Create Event** (top bar): enter a title, description, location and a future date and time.
- On events that **you** created, **Edit** changes the details and **Delete** removes the event after a confirmation. You cannot edit or delete other users' events.

### Profile
- Click your **name** (top right) to open your profile: picture, name, email, join date and number of events created.
- **Edit Profile** lets you change your name and replace your picture. Your email cannot be changed.
- Clicking another user's name anywhere opens their **read-only profile**: name, picture, join date and upcoming events. Their email is never shown.

### Search
- Open **Search**, then type a name, event title, location or description word. Results for users and events appear while you type.
- Users are matched by **name only**, never by email.
- Event results include past events, marked *(past event)*.

### Messages
- Open a user's profile and click **Send message**, or open **Messages** in the top bar to see your inbox.
- The inbox shows one line per conversation with the latest message, the time and a count of unread messages. The same total is shown as a badge next to **Messages** in the top bar.
- Opening a conversation marks the other person's messages as read. Messages are limited to 1000 characters.
- Only the sender and the receiver can ever see a message.

---

## 5. Project structure

```
eventmanager/
├── index.php                 Entry point: sends visitors to login or dashboard
├── register.php              Registration
├── login.php                 Login
├── logout.php                Logout (destroys session and cookie)
├── forgot_password.php       Request a password reset link
├── reset_password.php        Choose a new password using the link
├── dashboard.php             Upcoming events
├── create_event.php          Create an event
├── edit_event.php            Edit your own event
├── delete_event.php          Delete your own event (POST only)
├── profile.php               Your profile
├── edit_profile.php          Change name and picture
├── view_profile.php          Read-only profile of another user
├── search.php                Search page (works without JavaScript)
├── search_api.php            JSON endpoint used by live search
├── conversation.php          One private conversation
├── messages.php              Inbox
├── .htaccess                 Blocks folder listings and .sql/.md/.log/.ini/.bak files
|
├── database/
│   └── event_manager.sql     Database structure
|
├── css/
│   └── style.css             All styles (grey and blue theme)
|
├── js/
│   ├── validation.js         Registration form validation
│   ├── image-preview.js      Picture preview before upload
│   ├── live-search.js        Search as you type
│   └── conversation.js       Scrolls a conversation to the newest message
|
├── includes/                 PHP helpers (not accessible from the browser)
│   ├── .htaccess             Denies all direct web access to this folder
│   ├── db.php                PDO database connection
│   ├── session.php           Starts the session with hardened cookie settings
│   ├── auth.php              Login guard for protected pages
│   ├── functions.php         Shared functions (uploads, CSRF, search, unread count)
│   ├── header.php            Page top and navigation bar
│   └── footer.php            Page bottom and script loader
|
└── uploads/                  Profile pictures
    └── .htaccess             Blocks script execution and folder listing
```

---

## 6. Database

The database `event_manager` has four tables.

| Table | Purpose | Main columns |
|---|---|---|
| **users** | Registered accounts | `id`, `full_name`, `email` (**unique**), `password_hash`, `profile_image`, `created_at` |
| **events** | Events created by users | `id`, `user_id`, `title`, `description`, `location`, `event_date`, `created_at`, `updated_at` |
| **password_resets** | One-time reset tokens | `id`, `user_id`, `token_hash`, `expires_at`, `used` |
| **messages** | Private messages | `id`, `sender_id`, `receiver_id`, `body`, `created_at`, `read_at` (`NULL` means unread) |

**Relationships**

- `events.user_id`, `password_resets.user_id`, `messages.sender_id` and `messages.receiver_id` all refer to `users.id` through foreign keys.
- Deleting a user also removes their reset tokens and messages (`ON DELETE CASCADE`).
- A conversation is not stored as an object. It is found by selecting the messages between two users, in either direction.

**Notes**

- `password_hash` is long enough for any `password_hash()` result (`VARCHAR(255)`).
- Reset tokens are stored only as a SHA-256 hash, so a copy of the database cannot be used to reset anyone's password.
- The `messages` table uses `utf8mb4`, so messages can contain emoji and any language.

---

## 7. Security

### Measures by requirement

| Requirement | What was done |
|---|---|
| **Prepared statements** | Every query that uses a variable uses PDO prepared statements with real (non-emulated) preparation |
| **XSS protection** | All output is escaped with `htmlspecialchars()`. Line breaks are converted only *after* escaping. JavaScript inserts text with `textContent`, never `innerHTML` |
| **Validation and sanitization** | Every input is validated on the server (presence, length, format, type). JavaScript validation is only a convenience. Limits: password 8 to 72 bytes, name 100, email 150, message 1000 characters |
| **Secure file uploads** | The real file type is read from the file contents (`finfo`) and checked again with `getimagesize()`. Only JPG, PNG and GIF are allowed, up to 4 MB. Files are saved under a random name, and the extension comes from an allow-list. `uploads/.htaccess` blocks script execution and directory listing |
| **Protected pages** | `includes/auth.php` redirects logged-out visitors to the login page, and is used on every protected page. Protected pages are sent with no-cache headers |

### Additional protections

- **Ownership checks in SQL.** Editing and deleting use `WHERE id = ? AND user_id = ?`, so a forged id cannot touch another user's data. Messaging queries are always tied to the logged-in user's id from the session, never one from the browser.
- **CSRF tokens** on every form that submits data. Deleting uses `POST` only, with a confirmation and a token.
- **Session hardening.** The session cookie is `HttpOnly` and `SameSite=Lax`, strict mode is on, the `Secure` flag is set automatically on HTTPS, and the session ID is regenerated at login and after a password reset.
- **Passwords** are stored with `password_hash()` and checked with `password_verify()`.
- **Generic messages.** A wrong email and a wrong password give the same message, and the forgot password page answers identically whether or not the email exists.
- **Private data stays private.** Other users' emails are never selected for public pages, and user search matches names only.
- **Direct file access is blocked.** `includes/` is closed to the web, and `.sql`, `.md`, `.log`, `.ini` and `.bak` files are denied by the root `.htaccess`.

### Security testing carried out

| Test | Result |
|---|---|
| Typing another user's event id in the address bar (`edit_event.php?id=…`) | Rejected, redirected to the dashboard |
| Changing the hidden `id` field of the edit and delete forms in browser DevTools | Rejected, nothing changed |
| Deleting through a plain link or typing `delete_event.php?id=…` | Ignored (POST only) |
| Changing or removing the hidden CSRF token on every form | Rejected, nothing saved |
| Searching `%`, `_`, `' OR '1'='1` | No results, no error |
| Searching `<script>alert(1)</script>` and registering a name containing HTML | Displayed as plain text, no script runs |
| Uploading a text file renamed to `.jpg` | Rejected |
| Opening a `.php` file placed in `uploads/` (Apache) | 403 Forbidden |
| Opening `includes/db.php`, `functions.php`, `auth.php` and the `.sql` file directly | 403 Forbidden |
| Inspecting the session cookie | `HttpOnly` and `SameSite=Lax`, and not visible in `document.cookie` |
| Replacing the session cookie with a made-up value | PHP issues a new session ID |
| Reading a message between two other users by changing the address | Never shown |
| Opening every protected page while logged out | Redirected to the login page |
| Registering and logging in with JavaScript turned off, or by bypassing the form's script | Server-side validation still applies |

---

## 8. Front-end

- **JavaScript validation** (`js/validation.js`): the registration form is checked as the user types and leaves a field, with all messages shown at once. The same limits as the server are used, and the server always re-validates.
- **Image preview** (`js/image-preview.js`): a chosen profile picture is shown immediately, using `URL.createObjectURL()`, with nothing sent to the server. It is used on registration and on the edit profile page.
- **Live search** (`js/live-search.js`): results update after a 300 ms pause in typing using `fetch()`. An `AbortController` cancels out-of-date requests. Search still works without JavaScript through the normal form.
- **Responsive design** (`css/style.css`): one hand-written stylesheet with a grey and blue palette defined as CSS variables. It uses a centred card layout, a navigation bar that wraps on small screens, and a media query for phones. Focus outlines are visible for keyboard users.

---

## 9. Design decisions and limitations

- **Forgot password uses demo mode.** The reset link is displayed on the page because a local computer has no mail server. The token mechanism (random, hashed, expiring, single use) is the same one a live site would use.
- **The dashboard shows every user's upcoming events**, but only the creator sees Edit and Delete. Past events are hidden from the dashboard and remain findable through search.
- **A user's email address cannot be changed** after registering.
- **There is no login attempt limit or email verification.** These would be sensible additions for a live deployment.
- **File protections depend on Apache.** `.htaccess` rules are ignored by PHP's built-in server and by servers that do not support `.htaccess`.

---

## 10. Troubleshooting

| Problem | Likely cause and fix |
|---|---|
| "Database connection failed." | MySQL is not running, the database was not imported, or the credentials in `includes/db.php` are wrong |
| Page says *Not Found* or folder protections do not work | The site is being served by PHP's built-in server. Use Apache at `http://localhost/eventmanager/` |
| "Redirected you too many times" | Old cookies from another server on `localhost`. Clear the cookies for `localhost` and reload |
| Profile picture does not save | Check that `uploads/` is writable, that the `fileinfo` extension is enabled in `php.ini`, and that the file is a JPG, PNG or GIF under 4 MB |
| Times look wrong | The time zone is set in `includes/db.php` (`Africa/Johannesburg`). Change it if needed |
| 403 Forbidden on a folder or on `includes/` | This is intentional. Folder listings and internal files are blocked |
| Reset link is not emailed | Expected. The link is shown on the page (demo mode) |

---
