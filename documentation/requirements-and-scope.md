# Requirements and Scope — StaySafe

## 1. Project Overview
StaySafe is a web-based Hotel Room Booking System for Bangladesh. It connects travellers looking for accommodations across 12 popular Bangladeshi destinations with hotel owners who want to manage their properties and bookings online.

## 2. Functional Requirements
- **Authentication:** Registration, login, logout, and profile management for `customer` and `owner` roles using PHP sessions and `password_hash()`.
- **Destinations & Hotels:** Browse 12 Bangladesh destinations and 24+ hotels with live AJAX filtering by destination, price, room type, and amenities.
- **Hotel Details:** Image gallery (SwiperJS), room list, Google Maps location, wishlist toggle, and guest reviews.
- **Room Booking:** Date validation (`check_out > check_in`), live price calculation, and database transaction overlap checks to prevent double booking.
- **Demo Payment & Email:** Simulated bKash and Visa/Mastercard checkout (storing only `card_last4`) and PHPMailer booking confirmation.
- **My Bookings:** Customers can view bookings, cancel upcoming stays, and manage their wishlist.
- **Owner Dashboard:** View total bookings, confirmed revenue, monthly bookings chart (Chart.js), update booking statuses, and add hotels/rooms with image uploads.

## 3. Scope
- **Included:** Local XAMPP deployment, PHP 8 + MySQL (PDO), Bootstrap 5, vanilla JS + AJAX/JSON, demo payment simulation.
- **Excluded:** Live payment gateway credentials, mobile apps, multi-branch hotel-chain management.
