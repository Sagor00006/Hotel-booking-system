# Database Design

## Tables

| Table | Purpose |
|---|---|
| users | Customer, owner and admin accounts |
| hotels | Hotel information |
| rooms | Rooms that belong to hotels |
| bookings | Customer room reservations |
| payments | Demo payment records |
| reviews | Customer hotel reviews |
| wishlists | Hotels saved by customers |

## Relationships
- One user can own multiple hotels.
- One hotel can have multiple rooms.
- One user can create multiple bookings.
- One room can appear in multiple bookings over time.
- One booking can have payment records.
- One user can write multiple reviews.
- One hotel can receive multiple reviews.
- Users can save multiple hotels in wishlists.

## Key constraints
- User email is unique.
- Hotel rooms reference an existing hotel.
- Bookings reference an existing user and room.
- Wishlist user/hotel pairs are unique.
- Monetary values use DECIMAL rather than FLOAT.

## Import
Open phpMyAdmin, select Import, choose `database.sql`, and run it.
