# StaySync - Hotel Management System

StaySync is a comprehensive, modern, and fully-featured hotel management web application built using PHP, MySQL, CSS, and JavaScript.

## Features

*   **User/Guest Portal:** 
    *   Browse and filter available rooms.
    *   Book rooms with a sleek UI.
    *   Dynamic, in-room food ordering system (only accessible after check-in).
    *   Review system for past stays.
    *   User dashboard to track bookings and orders.
*   **Admin Dashboard:**
    *   Manage guest bookings and room inventory in real-time.
    *   Food order management interface.
    *   Real-time visual and audio notifications for new bookings and orders.
    *   Staff and Support ticket management.
*   **Security:**
    *   CSRF Protection across all forms.
    *   Prepared SQL statements to prevent injection.
    *   Strict booking and cart logic validations.

## Setup Instructions

1.  **Environment:** Requires a local server environment like XAMPP or WAMP (PHP & MySQL).
2.  **Database Setup:**
    *   Create a database named `staysync_db` in phpMyAdmin.
    *   Import the `database/staysync_db.sql` file to build the tables and initial data.
3.  **Configuration:**
    *   Check `config/db.php` to ensure the database credentials match your local setup (default: `root` with no password).
4.  **Run:**
    *   Place the `staysync` folder inside your `htdocs` directory (or `www` for WAMP).
    *   Navigate to `http://localhost/staysync` in your browser.

## Technologies Used
*   **Frontend:** HTML5, Vanilla CSS, JavaScript, FontAwesome
*   **Backend:** PHP
*   **Database:** MySQL

## Author
Developed as a complete hotel administration project.
