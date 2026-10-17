# Tour Management and Booking System

![Tour Management and Booking System home page](home.jpg)


A database-driven web application for browsing, managing and booking guided tours. Visitors can explore tours and destinations, customers can book tours with an optional hotel and add-on services, and administrators manage the whole catalogue and see every booking.

Built with plain **PHP**, **MySQL** and **CSS**: no framework, no build step.
> 🎓 **Databse A school project**: developed for the Database A course at the University of Messina.

---

## Features

### Public visitors
- Browse all tours with dates, price and remaining seats
- Search tours by name
- Browse destinations (search by city or country) with the tours available for each
- Register for an account and log in

### Customers
- Personal dashboard listing every tour that still has free seats
- Book a tour for a number of people
- Optionally pick **one hotel** from those linked to the tour
- Optionally add **services** (for example transfers or guides) with a quantity per service
- Review a full price breakdown before confirming
- "My Bookings" page with status, hotel, selected services and total price
- Seats are decremented automatically when a booking is confirmed; sold-out tours cannot be booked

### Administrators
- Add tours in a two-step flow: tour details, then prices for hotels and services
- Create new destinations, hotels and services on the fly while adding a tour, or reuse existing ones
- Edit tour details (name, description, price, dates, seats, destination)
- Edit or remove a tour's hotels and services and their prices
- Delete tours (blocked automatically when bookings exist for the tour)
- View all customer bookings with customer name, email, hotel and services

### Pricing

```
Total = BasePrice × people
      + HotelPricePerNight × nights × people     (if a hotel is chosen, minimum 1 night)
      + Σ ServicePrice × quantity                (quantity per service ≤ number of people)
```

`nights` is calculated from the tour's start and end dates.

---

## Tech stack

| Layer     | Technology                                   |
|-----------|----------------------------------------------|
| Backend   | PHP 7.4+ (`mysqli`, prepared statements)     |
| Database  | MySQL / MariaDB                              |
| Frontend  | HTML + a single hand-written `style.css`     |
| Auth      | PHP sessions, `password_hash` / `password_verify` |

---


### Requirements
- PHP 7.4 or newer with the `mysqli` extension
- MySQL or MariaDB
- A local web server stack such as XAMPP, MAMP or WAMP (or Apache/Nginx + PHP-FPM)

### 1. Get the code

```bash
git clone https://github.com/<your-username>/<your-repo>.git
```

Place the folder inside your web server's document root (for XAMPP: `htdocs/`).

### 2. Create the database

The repository includes the database file `TourBookingDB.sql`.

1. Open **phpMyAdmin** (or any MySQL client) and go to the **SQL** tab.
2. Open `TourBookingDB.sql`, copy its entire contents, and paste them into the SQL box.
3. Click **Go** / **Run**.

This creates the `TourBookingDB` database with all the tables the application needs.

### 3. Configure the connection

Edit `db.php` to match your environment. The defaults are the usual local XAMPP settings:

```php
$host     = "localhost";
$user     = "root";
$password = "";
$database = "TourBookingDB";
```

### 4. Create an admin account

Registration always creates `CUSTOMER` accounts, so the first administrator has to be inserted manually.

Generate a password hash:

```bash
php -r "echo password_hash('ChooseAStrongPassword', PASSWORD_DEFAULT);"
```

Then insert the user:

```sql
INSERT INTO Users (FirstName, LastName, Email, PhoneNumber, PasswordHash, Role)
VALUES ('Admin', 'User', 'admin@example.com', '+10000000000', '<paste-hash-here>', 'ADMIN');
```

### 5. Run it

Start Apache and MySQL, then open:

```
http://localhost/<folder-name>/
```

Log in as the admin to add your first tours, or register a normal account to try the booking flow.

---

## How it works

| Role     | Entry point after login                | Access                                 |
|----------|----------------------------------------|----------------------------------------|
| Admin    | `admin/admin_dashboard.php`            | All `admin/*` pages                    |
| Customer | `customer/customer_dashboard.php`      | All `customer/*` pages, can book tours |
| Visitor  | `index.php`                            | Public pages only; booking prompts login |

Every page under `admin/` and `customer/` checks the session role and redirects to `login.php` if it does not match.

**Booking flow:** `tours.php` or the customer dashboard → `book_tour.php` (people, hotel, services) → `confirm_booking.php` (price breakdown) → "Book Now" → `my_bookings.php`.

**Add-tour flow:** `admin_add_tour.php` collects and validates tour details and the selection of existing or new hotels and services, then `admin_add_services.php` collects the prices and writes everything to the database.

---

## Security notes

- All database access uses prepared statements
- Passwords are stored with `password_hash` and checked with `password_verify`
- Output is escaped through the `e()` helper (`htmlspecialchars`)
- Role checks guard every admin and customer page



