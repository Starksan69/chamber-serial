# Chamber Serial
Live serial (queue) system for doctors' chambers. PHP, MySQL, vanilla JavaScript.

## Features
- Patients book a serial and see the live number and estimated wait
- Reception adds walk-ins, calls next, marks absent
- Admin adds doctors
- Waiting room display (`#screen`)
- Prepared statements, password hashing, CSRF tokens, role checks, locked transactions

## Run locally (XAMPP)
1. Start MySQL and import `database.sql`
2. Copy `src/config.example.php` to `src/config.php`
3. `php -S localhost:8000 -t public`

Make an admin after registering:
`UPDATE users SET role='admin' WHERE email='you@example.com';`
