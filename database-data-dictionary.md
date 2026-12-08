# Database Data Dictionary — Hotel Room Booking System

## 1. Purpose

This data dictionary describes the columns defined in the supplied `database.sql` file. It records the actual column names, data types, nullability, defaults, and key information from that schema.

## 2. `users`

Stores customer, hotel-owner, and administrator account information.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique user identifier |
| name | VARCHAR(100) | No | — | User's name |
| email | VARCHAR(150) | No | UNIQUE | User email address |
| password | VARCHAR(255) | No | — | Password value; application should store a secure hash |
| role | ENUM('customer','owner','admin') | No | DEFAULT 'customer' | Account role |
| created_at | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP | Account creation time |

## 3. `hotels`

Stores hotel information and an optional owner reference.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique hotel identifier |
| owner_id | INT | Yes | FK to users.id, ON DELETE SET NULL | Optional hotel owner |
| name | VARCHAR(150) | No | — | Hotel name |
| city | VARCHAR(100) | No | — | Hotel city |
| address | VARCHAR(255) | No | — | Hotel address |
| description | TEXT | Yes | — | Hotel description |
| image_url | VARCHAR(500) | Yes | — | Hotel image URL |
| created_at | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP | Record creation time |

## 4. `rooms`

Stores room types and their availability status.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique room identifier |
| hotel_id | INT | No | FK to hotels.id, ON DELETE CASCADE | Hotel containing the room |
| room_type | VARCHAR(100) | No | — | Room category or type |
| capacity | INT | No | DEFAULT 2 | Maximum stated room capacity |
| price_per_night | DECIMAL(10,2) | No | — | Price for one night |
| status | ENUM('available','unavailable') | No | DEFAULT 'available' | Room availability flag |

## 5. `bookings`

Stores a customer's reservation information.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique booking identifier |
| user_id | INT | No | FK to users.id | Customer who made the booking |
| room_id | INT | No | FK to rooms.id | Room being booked |
| check_in | DATE | No | — | Check-in date |
| check_out | DATE | No | — | Check-out date |
| total_price | DECIMAL(10,2) | No | — | Total booking price |
| status | ENUM('pending','confirmed','cancelled') | No | DEFAULT 'pending' | Booking status |
| created_at | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP | Booking creation time |

## 6. `payments`

Stores payment information associated with a booking.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique payment identifier |
| booking_id | INT | No | FK to bookings.id | Related booking |
| payment_method | VARCHAR(50) | No | — | Payment method label |
| amount | DECIMAL(10,2) | No | — | Payment amount |
| status | ENUM('pending','paid','failed') | No | DEFAULT 'pending' | Payment status |
| transaction_reference | VARCHAR(100) | Yes | — | Optional transaction reference |
| created_at | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP | Payment creation time |

## 7. `reviews`

Stores a user's review of a hotel.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique review identifier |
| user_id | INT | No | FK to users.id | User who wrote the review |
| hotel_id | INT | No | FK to hotels.id | Reviewed hotel |
| rating | TINYINT | No | — | Numeric rating; allowed range is not constrained in this SQL |
| review_text | TEXT | Yes | — | Optional written review |
| created_at | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP | Review creation time |

## 8. `wishlists`

Stores hotels saved by users.

| Column | Data type | Null allowed? | Default / constraint | Description |
|---|---|---:|---|---|
| id | INT | No | AUTO_INCREMENT, PRIMARY KEY | Unique wishlist row identifier |
| user_id | INT | No | FK to users.id | User who saved the hotel |
| hotel_id | INT | No | FK to hotels.id | Saved hotel |
| created_at | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP | Save time |

The pair `(user_id, hotel_id)` has a UNIQUE constraint named `unique_user_hotel`, preventing the same user from saving the same hotel more than once.

## 9. Schema-level notes

- The database is named `hotel_booking`.
- The schema requests `utf8mb4` character set and `utf8mb4_unicode_ci` collation.
- All seven tables define an integer auto-increment primary key.
- Password security depends on the PHP application storing password hashes, not on the column definition alone.
- The SQL file does not define a CHECK constraint for date order, positive prices, positive capacity, or rating range.
- The SQL file does not define an explicit unique constraint on `payments.booking_id`; therefore the schema permits more than one payment row for a booking.

## 10. Review record

| Field | Details |
|---|---|
| SQL file reviewed | `database.sql` |
| Reviewed by | To be completed |
| Review date | To be completed |
| Differences found against running database | To be completed |
