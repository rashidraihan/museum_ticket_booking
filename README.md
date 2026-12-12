<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="images/logo-dark.png">
    <img src="images/logo-light.png" alt="The Dacca Automobile Museum" width="380">
  </picture>
</p>

<h3 align="center">Online ticket booking system</h3>

<p align="center">
  A full-stack web app where visitors register, book a museum visit, receive a confirmation email, and get a printable ticket with a QR code.
</p>

<p align="center">
  <a href="https://dacca-car-museum.infinityfree.me"><strong>Live demo</strong></a>
</p>

<p align="center">
  <img src="screenshots/1-home.png" alt="Home page" width="49%">
  <img src="screenshots/2-register.png" alt="Register page with live password rules" width="49%">
</p>

## Features

- **Secure accounts:** hashed passwords, strong-password rules (8+ characters, uppercase letter, number), CSRF protection, prepared statements
- **Booking:** server-side validation and a reference number for every booking (e.g. `MUS-000001`)
- **Confirmation email:** sent after each booking through SMTP (PHPMailer)
- **Ticket with QR code:** print it or save it as PNG or JPEG
- **QR verification:** scanning a ticket opens a page that checks a signed token and confirms the ticket is genuine
- **My Account:** tickets purchased, bookings, upcoming visits and every ticket in one place
- **Responsive:** works on desktop and phone
- **SQL analytics:** `analytics_queries.sql` covers monthly trends, popular places, repeat visitors and month-over-month change (CTEs and window functions)

## Screenshots

<p align="center">
  <img src="screenshots/4-booking-form.png" alt="Booking form" width="49%">
  <img src="screenshots/6-account.png" alt="My Account" width="49%">
</p>

**Ticket with QR code**

![Ticket](screenshots/5-ticket.png)

**Mobile**

![Mobile views](screenshots/7-mobile.png)

## Tech stack

PHP 8 (mysqli) · MySQL / MariaDB · PHPMailer · qrcode-generator · HTML5 Canvas · CSS

## Run locally

1. Install PHP 8+ and MySQL/MariaDB (or XAMPP).
2. Create the database and tables:
   ```
   mysql -u root -e "CREATE DATABASE museum_db CHARACTER SET utf8mb4"
   mysql -u root museum_db < schema.sql
   ```
3. Copy `config.sample.php` to `config.php` and enter your database details.
4. Start the server: `php -S localhost:8000`, then open http://localhost:8000/home.php

Optional: `sample_data.sql` loads demo bookings for the analytics queries.

### Confirmation emails

Emails are off until SMTP details are set in `config.php`. With Gmail: turn on 2-Step Verification, create an **App password**, then set `smtp_host` to `smtp.gmail.com`, `smtp_port` to `587`, `smtp_user` to your address and `smtp_pass` to the app password. Free hosts such as InfinityFree block PHP `mail()`, so SMTP is required there.

## Database

| Table | Purpose |
|---|---|
| `user_form` | Accounts: unique email, hashed password |
| `book_form` | Bookings: visitor, contact details, place, number of visitors, arrival date |

## Author

**Raihan Rashid** · [GitHub](https://github.com/rashidraihan)
