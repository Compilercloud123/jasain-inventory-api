# jasain-inventory-api

JASAIN Inventory Management API - Laravel on AWS Lambda

## Overview

REST API untuk manajemen inventaris dan reservasi layanan di platform JASAIN.

- **Runtime**: PHP 8.3 (Bref)
- **Framework**: Laravel 11
- **Entry Point**: `public/index.php`

## Project Structure

```
jasain-inventory-api/
├── public/
│   └── index.php          # Lambda entry point
├── app/
│   ├── Http/Controllers/
│   │   ├── InventoryController.php
│   │   └── ReservationController.php
│   ├── Models/
│   │   ├── Inventory.php
│   │   ├── Reservation.php
│   │   ├── Booking.php
│   │   ├── Service.php
│   │   ├── Tenant.php
│   │   └── User.php
│   └── Services/
│       └── SQSService.php
├── config/
├── database/
│   └── migrations/
├── routes/
│   └── api.php
├── bootstrap/
├── artisan
├── composer.json
├── .gitignore
├── LICENSE
└── README.md
```

## API Endpoints

| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| GET | /inventory | List inventory | Yes |
| GET | /inventory/{id} | Get inventory by ID | Yes |
| POST | /inventory | Create inventory | Yes |
| PUT | /inventory/{id} | Update inventory | Yes |
| DELETE | /inventory/{id} | Delete inventory | Yes |
| GET | /reservations | List reservations | Yes |
| GET | /reservations/{id} | Get reservation by ID | Yes |
| POST | /reservations | Create reservation | Yes |
| PUT | /reservations/{id} | Update reservation | Yes |
| GET | /health | Health check | No |

## Deployment

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
zip -r jasain-inventory-api.zip . -x "vendor/*" -x ".*" -x "tests/*" -x "storage/*"
aws lambda update-function-code --function-name jasain-inventory --zip-file fileb://jasain-inventory-api.zip --region ap-southeast-3
```

## License

MIT
