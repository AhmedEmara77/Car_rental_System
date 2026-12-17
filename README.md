# Car Rental System — Final Project

## Requirements
- PHP 8.2+ (the project uses `mysqli::execute_query`)
- MySQL 8+ or MariaDB with InnoDB
- XAMPP / WAMP / Laragon
- phpMyAdmin (for importing the database)

## Installation
1. Copy the `car_rental_system_completed` folder into `xampp/htdocs/`.
2. Start Apache and MySQL from XAMPP.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database.sql`.
5. If your MySQL root account has a password, update the connection line in `db.php`.
6. Open `http://localhost/car_rental_system_completed/`.

## Demo accounts
- Staff username: `admin`
- Staff password: `admin123`
- Customer email: `ahmed@test.com`
- Customer password: `12345678`
- Other sample customers: `mona@test.com`, `omar@test.com` (same password).

## Main screens
- `index.php`: search by model, year, plate, color, office, maximum daily price and rental dates; logged-in customers can reserve.
- `register.php`: create customer accounts.
- `login.php`: customer and staff login.
- `cars.php`: staff register cars (model, year, plate, color, type, seats, transmission, price, office), edit car data, and set status (Active / Out of service / Rented).
- `rentals.php`: staff process pickup, return and payment.
- `reports.php`: four required reports.

## Added features (v2)
- Car specs: type, seats, transmission (add on `cars.php`, search on `index.php`).
- Reservation: pickup office + return office, automatic total cost (days x daily price), confirmation message.
- `rentals.php` shows pickup/return offices and the estimated cost; reports include the new fields.
- **If you imported an older `database.sql`, drop the `car_system` database first, then import the new file.**

## Reports
1. Reservations overlapping a selected period, including customer and car information.
2. Status of all cars on a selected date, reconstructed from `car_log`.
3. All reservations for a selected customer, including customer details and car model/plate.
4. Daily payment totals within a selected period.

## Important notes
- Rental periods use an exclusive end date: a car booked from June 1 to June 4 is reserved for June 1, 2 and 3.
- Payment is calculated from actual pickup and return dates, with a minimum of one rental day.
- Staff demo credentials are hard-coded for a classroom demonstration only. For a real deployment, store staff accounts securely in the database and use HTTPS.
- The SQL sample data uses `INSERT IGNORE` so importing it again does not duplicate the fixed sample IDs. For a completely clean reset, drop the `car_system` database first, then import the SQL file again.
