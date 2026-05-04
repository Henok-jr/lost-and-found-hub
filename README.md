# Lost & Found Hub

A PHP web application where users can report **lost** and **found** items, browse/search listings, and manage their own posts.

## Features

### User (sessions)
- Register
- Login / Logout
- Session-based access control (`require_login()`)

### Items
- Post **lost** and **found** items
- Browse/search listings
- View item details
- Owners can:
  - Edit their posts
  - Delete their posts
  - Mark items as **resolved**

## UI pages

- Home: `home.php`
- Register/Login: `register.php`, `login.php`
- Post Item: `post-item.php` (requires login)
- Browse/Search: `browse.php` (supports live search via fetch)
- Item Details: `item.php`
- Dashboard: `dashboard.php`
- Edit Item: `edit-item.php` (requires login; owner only)

## Client-side functionality (JavaScript)

Implemented in `assets/js/app.js`:

- Form validation (login, registration, post item)
- DOM manipulation for dynamic result rendering
- Async live search + filtering on `browse.php` using `fetch()`
  - Endpoint: `GET /api/search.php?q=...&type=lost|found|`

## Project structure

```
lost-and-found-hub/
├── index.php
├── home.php
├── login.php
├── register.php
├── post-item.php
├── browse.php
├── item.php
├── dashboard.php
├── edit-item.php
│
├── assets/
│   ├── css/
│   └── js/
│
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   ├── db.php
│   ├── flash.php
│   ├── items.php
│   ├── layout.php
│   └── users.php
│
├── api/
│   └── search.php
│
└── database.sql
```

## Requirements

- PHP 8.x
- MySQL/MariaDB

## Setup

1. Import `database.sql` into MySQL/MariaDB.
2. Update credentials in `includes/db.php`.
3. Serve the project via Apache/Nginx or PHP built-in server.

## Security notes

- Passwords are hashed with `password_hash()`.
- Forms include CSRF tokens (`includes/csrf.php`).

## Notes

This is a straightforward educational project scaffold; add pagination, image uploads, and a messaging/contact system as next improvements.
