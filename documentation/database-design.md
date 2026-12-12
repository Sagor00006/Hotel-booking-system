# Database Design — StaySafe

Database name: `hotel_booking` (defined in `database.sql`).

## Tables
1. **users**: `id`, `name`, `email` (unique), `password` (bcrypt hash), `phone`, `role` (`customer` | `owner`), `created_at`
2. **destinations**: `id`, `name`, `division`, `best_season`, `description`, `image`, `created_at`
3. **hotels**: `id`, `destination_id` (FK), `owner_id` (FK), `name`, `address`, `description`, `amenities`, `map_query`, `image`, `is_featured`, `created_at`
4. **rooms**: `id`, `hotel_id` (FK), `room_type`, `price_per_night`, `capacity`, `amenities`, `image`, `status` (`available` | `unavailable`), `created_at`
5. **bookings**: `id`, `user_id` (FK), `room_id` (FK), `check_in`, `check_out`, `guests`, `total_price`, `status` (`pending` | `confirmed` | `cancelled`), `created_at`
6. **payments**: `id`, `booking_id` (FK), `method` (`bkash` | `card`), `amount`, `status` (`pending` | `paid` | `failed`), `card_last4`, `transaction_ref`, `created_at`
7. **reviews**: `id`, `user_id` (FK), `hotel_id` (FK), `rating`, `comment`, `created_at`
8. **wishlist**: `id`, `user_id` (FK), `hotel_id` (FK), `created_at` (unique on `user_id, hotel_id`)
