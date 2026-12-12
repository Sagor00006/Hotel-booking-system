DROP DATABASE IF EXISTS hotel_booking;
CREATE DATABASE IF NOT EXISTS hotel_booking
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE hotel_booking;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    role ENUM('customer', 'owner') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS destinations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    division VARCHAR(80) NOT NULL,
    best_season VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dest_division (division)
);

CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destination_id INT NOT NULL,
    owner_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    amenities VARCHAR(255) NOT NULL DEFAULT '',
    map_query VARCHAR(255) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hotels_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    CONSTRAINT fk_hotels_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_hotels_dest (destination_id),
    INDEX idx_hotels_owner (owner_id)
);

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT NOT NULL,
    room_type VARCHAR(100) NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    capacity INT NOT NULL DEFAULT 2,
    amenities VARCHAR(255) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL,
    status ENUM('available', 'unavailable') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rooms_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    INDEX idx_rooms_hotel (hotel_id),
    INDEX idx_rooms_price (price_per_night)
);

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests INT NOT NULL DEFAULT 1,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    INDEX idx_bookings_user (user_id),
    INDEX idx_bookings_room_dates (room_id, check_in, check_out)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    method ENUM('bkash', 'card') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
    card_last4 CHAR(4) NULL,
    transaction_ref VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    INDEX idx_payments_booking (booking_id)
);

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hotel_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    INDEX idx_reviews_hotel (hotel_id)
);

CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hotel_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_hotel (user_id, hotel_id),
    CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
);

USE hotel_booking;

-- Demo accounts (plain password for all 4 accounts: password)
INSERT INTO users (id, name, email, password, phone, role) VALUES
(1, 'Rahim Uddin', 'rahim@staysafe.bd', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01711000001', 'owner'),
(2, 'Karim Ahmed', 'karim@staysafe.bd', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01711000002', 'owner'),
(3, 'Tania Rahman', 'tania@staysafe.bd', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01811000003', 'customer'),
(4, 'Farhan Hasan', 'farhan@staysafe.bd', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01911000004', 'customer');

-- 12 Bangladesh Destinations
INSERT INTO destinations (id, name, division, best_season, description, image) VALUES
(1, 'Cox''s Bazar', 'Chattogram', 'November to March', 'Walking along the world''s longest natural sea beach at sunset never really gets old, even if you have been here five times. Most people stick to Laboni or Kolatoli, but taking a morning drive down Marine Drive toward Inani feels much quieter.', 'assets/img/destinations/coxsbazar.jpg'),
(2, 'Saint Martin''s Island', 'Chattogram', 'November to February', 'This tiny coral island at the southern tip of Bangladesh runs on its own slow clock. You can cycle around the whole island in an afternoon, eat fresh grilled rupchanda by the shore, and fall asleep to the sound of waves.', 'assets/img/destinations/saintmartin.jpg'),
(3, 'Sundarbans', 'Khulna', 'November to February', 'Taking a wooden boat into the world''s largest mangrove forest is a completely different kind of trip. Early mornings on the narrow creeks are dead quiet except for kingfishers, spotted deer on the banks, and the occasional splash of a crocodile.', 'assets/img/destinations/sundarbans.jpg'),
(4, 'Sylhet', 'Sylhet', 'June to October', 'Sylhet is where you go when you want green hills, stone rivers, and sudden afternoon rain. Between boating through the submerged trees of Ratargul swamp forest and watching the clear water at Jaflong, two days here go by way too fast.', 'assets/img/destinations/sylhet.jpg'),
(5, 'Srimangal', 'Sylhet', 'October to March', 'Known as the tea capital of the country, Srimangal smells like damp earth and fresh tea leaves after a shower. Rent a bike early in the morning, ride past endless rolling tea gardens, and stop by Nilkantha for a seven-layer tea.', 'assets/img/destinations/srimangal.jpg'),
(6, 'Bandarban', 'Chattogram', 'October to March', 'Bandarban has some of the most dramatic hill views in the country, especially when clouds drift right through Nilgiri in the morning. If you are up for a proper trek, the trail to Nafakhum waterfall through Remakri is worth every sore muscle.', 'assets/img/destinations/bandarban.jpg'),
(7, 'Rangamati', 'Chattogram', 'November to March', 'Built around the huge man-made Kaptai Lake, Rangamati feels calm and unhurried. Cross the iconic hanging bridge, take a boat out to Shuvolong waterfall, and browse the local Chakma weaving markets before heading back.', 'assets/img/destinations/rangamati.jpg'),
(8, 'Sajek Valley', 'Chattogram', 'October to March', 'Perched high on the hills of Rangamati, Sajek is famous for waking up above a thick sea of white clouds. The evenings get pleasantly chilly, and sitting outside a wooden cottage with hot tea and bamboo chicken is the whole point of the trip.', 'assets/img/destinations/sajek.jpg'),
(9, 'Kuakata', 'Barishal', 'November to March', 'Kuakata is one of the rare beaches where you can watch both the sunrise and the sunset over the Bay of Bengal. It is much less crowded than Cox''s Bazar, and the nearby Rakhine market and Fatrar Char forest make for easy side trips.', 'assets/img/destinations/kuakata.jpg'),
(10, 'Bagerhat', 'Khulna', 'November to February', 'Bagerhat is a quiet town hiding centuries-old brick mosques from the 15th-century Khalifatabad era. The Sixty Dome Mosque (Shat Gombuj Masjid) stands peacefully beside a large pond, and visiting early in the morning lets you take it all in without crowds.', 'assets/img/destinations/bagerhat.jpg'),
(11, 'Dhaka', 'Dhaka', 'November to February', 'Dhaka is loud, busy, and full of character if you know where to look. Spend a morning wandering the Mughal gardens of Lalbagh Fort and the pink facade of Ahsan Manzil by the Buriganga, then grab biriyani in Old Dhaka.', 'assets/img/destinations/dhaka.jpg'),
(12, 'Paharpur & Mahasthangarh', 'Rajshahi', 'November to February', 'North Bengal holds some of our oldest history, from the massive 8th-century Buddhist monastery at Paharpur to the ancient citadel walls of Mahasthangarh. Walking through these brick ruins in winter feels like stepping back more than a thousand years.', 'assets/img/destinations/paharpur.jpg');

-- Hotels (2-3 per destination)
INSERT INTO hotels (id, destination_id, owner_id, name, address, description, amenities, map_query, image, is_featured) VALUES
(1, 1, 1, 'Sea Pearl Resort', 'Kolatoli Road, Cox''s Bazar', 'A breezy seaside resort just a short walk from Kolatoli beach with a rooftop pool and family suites.', 'WiFi,AC,Pool,Breakfast,Parking', 'Kolatoli, Coxs Bazar, Bangladesh', 'assets/img/hotels/hotel1.jpg', 1),
(2, 1, 2, 'Coral Bay Inn', 'Laboni Point, Cox''s Bazar', 'Clean, budget-friendly rooms right near Laboni beach, popular with student groups and weekenders.', 'WiFi,AC,Parking', 'Laboni Beach, Coxs Bazar, Bangladesh', 'assets/img/hotels/hotel2.jpg', 0),
(3, 2, 1, 'Blue Marine Cottage', 'West Beach, Saint Martin''s Island', 'Simple wooden and brick cottages facing the western shore, great for watching sunsets.', 'WiFi,Breakfast,Sea View', 'Saint Martins Island, Bangladesh', 'assets/img/hotels/hotel3.jpg', 1),
(4, 2, 2, 'Narikel Jinjira Lodge', 'Bazar Para, Saint Martin''s Island', 'A cozy island lodge near the jetty with home-cooked seafood dinners on request.', 'WiFi,Breakfast', 'Saint Martins Island Jetty, Bangladesh', 'assets/img/hotels/hotel4.jpg', 0),
(5, 3, 1, 'Mangrove Eco Resort', 'Mongla, Bagerhat', 'A quiet eco-lodge near the Sundarbans entry point, ideal before boarding morning river boats.', 'WiFi,AC,Breakfast,Parking', 'Mongla, Bangladesh', 'assets/img/hotels/hotel5.jpg', 0),
(6, 3, 2, 'Sundarban Tiger Camp', 'Dhangmari, Khulna', 'Rustic riverside cabins surrounded by trees, with local guides available for day trips.', 'Breakfast,Parking', 'Dhangmari, Sundarbans, Bangladesh', 'assets/img/hotels/hotel6.jpg', 0),
(7, 4, 1, 'Hill View Inn', 'Zindabazar, Sylhet', 'A central city stay close to Zindabazar restaurants, making it easy to head out to Jaflong or Ratargul.', 'WiFi,AC,Breakfast,Parking', 'Zindabazar, Sylhet, Bangladesh', 'assets/img/hotels/hotel7.jpg', 1),
(8, 4, 2, 'Surma River Retreat', 'Shahjalal Upashahar, Sylhet', 'Peaceful rooms in a quiet residential block with reliable WiFi and quick airport access.', 'WiFi,AC,Parking', 'Upashahar, Sylhet, Bangladesh', 'assets/img/hotels/hotel8.jpg', 0),
(9, 5, 1, 'Tea Valley Cottage', 'Grand Sultan Road, Srimangal', 'Surrounded by green tea estates, this cottage offers verandas where you can sip fresh tea in the mist.', 'WiFi,AC,Breakfast,Parking', 'Srimangal, Bangladesh', 'assets/img/hotels/hotel9.jpg', 1),
(10, 5, 2, 'Lemon Grove Eco Stay', 'Lawachara Road, Srimangal', 'A small family-run stay near Lawachara National Park with quiet garden rooms.', 'WiFi,Breakfast,Parking', 'Lawachara, Srimangal, Bangladesh', 'assets/img/hotels/hotel10.jpg', 0),
(11, 6, 1, 'Nilgiri Cloud Resort', 'Chimbuk Road, Bandarban', 'Hilltop rooms with wide balconies looking out over the Bandarban valleys.', 'WiFi,AC,Breakfast,Parking', 'Bandarban, Bangladesh', 'assets/img/hotels/hotel11.jpg', 1),
(12, 6, 2, 'Sangu Riverside Hotel', 'Bandarban Sadar, Bandarban', 'Practical, comfortable rooms in town, a good base before heading to Boga Lake or Thanchi.', 'WiFi,AC,Parking', 'Bandarban Sadar, Bangladesh', 'assets/img/hotels/hotel12.jpg', 0),
(13, 7, 1, 'Kaptai Lake View Resort', 'Tabalchari, Rangamati', 'Overlooking Kaptai Lake with a private dock for morning boat rides.', 'WiFi,AC,Breakfast,Parking', 'Rangamati, Bangladesh', 'assets/img/hotels/hotel13.jpg', 0),
(14, 7, 2, 'Hanging Bridge Inn', 'Reserve Bazar, Rangamati', 'Affordable rooms within walking distance of the famous hanging bridge and local markets.', 'WiFi,AC', 'Rangamati Hanging Bridge, Bangladesh', 'assets/img/hotels/hotel14.jpg', 0),
(15, 8, 1, 'Meghla Timber Cottage', 'Ruilui Para, Sajek Valley', 'Wooden cottages perched on the ridge with front-row views of the morning clouds.', 'Breakfast,Hill View', 'Sajek Valley, Bangladesh', 'assets/img/hotels/hotel15.jpg', 1),
(16, 8, 2, 'Konglak Hill Resort', 'Konglak Para, Sajek Valley', 'A quiet stay near Konglak peak with warm blankets and rooftop seating for stargazing.', 'Breakfast,Hill View', 'Konglak Para, Sajek, Bangladesh', 'assets/img/hotels/hotel16.jpg', 0),
(17, 9, 1, 'Sagar Kanya Resort', 'Beach Road, Kuakata', 'A relaxed coastal resort just steps from the sand, great for catching both sunrise and sunset.', 'WiFi,AC,Breakfast,Parking', 'Kuakata Sea Beach, Bangladesh', 'assets/img/hotels/hotel17.jpg', 0),
(18, 9, 2, 'Kuakata Bay Lodge', 'Zero Point, Kuakata', 'Simple, clean rooms near Zero Point with helpful staff who can arrange local bike rides.', 'WiFi,AC,Parking', 'Kuakata Zero Point, Bangladesh', 'assets/img/hotels/hotel18.jpg', 0),
(19, 10, 1, 'Khan Jahan Heritage Inn', 'Shat Gombuj Road, Bagerhat', 'A neat guesthouse a few minutes from the Sixty Dome Mosque, ideal for history lovers.', 'WiFi,AC,Breakfast,Parking', 'Sixty Dome Mosque, Bagerhat, Bangladesh', 'assets/img/hotels/hotel19.jpg', 0),
(20, 10, 2, 'Sundarban Gate Hotel', 'Bagerhat Sadar, Bagerhat', 'Comfortable budget rooms in Bagerhat town with easy highway access.', 'WiFi,AC,Parking', 'Bagerhat, Bangladesh', 'assets/img/hotels/hotel20.jpg', 0),
(21, 11, 1, 'Green Valley Hotel', 'Road 11, Banani, Dhaka', 'A calm city hotel in Banani with fast WiFi, breakfast, and easy access to Gulshan and Dhanmondi.', 'WiFi,AC,Breakfast,Parking', 'Banani, Dhaka, Bangladesh', 'assets/img/hotels/hotel21.jpg', 1),
(22, 11, 2, 'Buriganga Heritage Stay', 'Lalbagh Road, Old Dhaka', 'A modest guesthouse near Lalbagh Fort, great if you want to explore Old Dhaka on foot.', 'WiFi,AC', 'Lalbagh Fort, Dhaka, Bangladesh', 'assets/img/hotels/hotel22.jpg', 0),
(23, 12, 1, 'Vihara Guest House', 'Paharpur, Naogaon', 'Quiet, simple rooms right near the Paharpur Buddhist Vihara ruins.', 'WiFi,AC,Breakfast,Parking', 'Paharpur, Naogaon, Bangladesh', 'assets/img/hotels/hotel23.jpg', 0),
(24, 12, 2, 'Mahasthan Inn', 'Sherpur Road, Bogura', 'A reliable hotel in Bogura town, perfect for visiting Mahasthangarh and trying local doi.', 'WiFi,AC,Breakfast,Parking', 'Bogura, Bangladesh', 'assets/img/hotels/hotel24.jpg', 0);

-- Rooms (3 rooms per hotel)
INSERT INTO rooms (hotel_id, room_type, price_per_night, capacity, amenities, image, status) VALUES
(1, 'Standard Room', 6500.00, 2, 'AC,WiFi,TV', 'assets/img/hotels/room1.jpg', 'available'),
(1, 'Sea View Deluxe', 9500.00, 3, 'AC,WiFi,Balcony,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(1, 'Family Suite', 14000.00, 5, 'AC,WiFi,Pool Access,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(2, 'Budget Twin', 1800.00, 2, 'Fan/AC,WiFi', 'assets/img/hotels/room1.jpg', 'available'),
(2, 'Standard Double', 2500.00, 2, 'AC,WiFi,TV', 'assets/img/hotels/room2.jpg', 'available'),
(2, 'Group Room', 3200.00, 4, 'AC,WiFi', 'assets/img/hotels/room3.jpg', 'available'),
(3, 'Beach Cottage', 4500.00, 2, 'Sea View,Breakfast,WiFi', 'assets/img/hotels/room1.jpg', 'available'),
(3, 'Couple Villa', 6500.00, 2, 'Sea View,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(3, 'Family Cottage', 8500.00, 4, 'Sea View,Breakfast,WiFi', 'assets/img/hotels/room3.jpg', 'available'),
(4, 'Standard Room', 2000.00, 2, 'WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(4, 'Deluxe Room', 2800.00, 3, 'WiFi,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(4, 'Group Cabin', 3600.00, 4, 'WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(5, 'Eco Standard', 3200.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(5, 'River View Room', 4800.00, 3, 'AC,WiFi,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(5, 'Family Lodge', 6500.00, 4, 'AC,WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(6, 'Bamboo Cabin', 1800.00, 2, 'Breakfast,Mosquito Net', 'assets/img/hotels/room1.jpg', 'available'),
(6, 'Twin Cabin', 2400.00, 2, 'Breakfast,Fan', 'assets/img/hotels/room2.jpg', 'available'),
(6, 'Group Dorm', 3500.00, 4, 'Breakfast,Parking', 'assets/img/hotels/room3.jpg', 'available'),
(7, 'Standard Room', 2800.00, 2, 'AC,WiFi,TV', 'assets/img/hotels/room1.jpg', 'available'),
(7, 'Deluxe Double', 4200.00, 3, 'AC,WiFi,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(7, 'Executive Suite', 6000.00, 4, 'AC,WiFi,Breakfast,Balcony', 'assets/img/hotels/room3.jpg', 'available'),
(8, 'Single Room', 2200.00, 1, 'AC,WiFi', 'assets/img/hotels/room1.jpg', 'available'),
(8, 'Twin Room', 3000.00, 2, 'AC,WiFi,TV', 'assets/img/hotels/room2.jpg', 'available'),
(8, 'Family Room', 4500.00, 4, 'AC,WiFi,Parking', 'assets/img/hotels/room3.jpg', 'available'),
(9, 'Garden Cottage', 6000.00, 2, 'AC,WiFi,Breakfast,Tea', 'assets/img/hotels/room1.jpg', 'available'),
(9, 'Tea View Villa', 8800.00, 3, 'AC,WiFi,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(9, 'Family Bungalow', 12500.00, 5, 'AC,WiFi,Breakfast,Garden', 'assets/img/hotels/room3.jpg', 'available'),
(10, 'Standard Room', 2000.00, 2, 'WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(10, 'Deluxe Room', 2900.00, 2, 'WiFi,Breakfast,Garden', 'assets/img/hotels/room2.jpg', 'available'),
(10, 'Family Room', 3800.00, 4, 'WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(11, 'Hill View Standard', 6200.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(11, 'Cloud Balcony Suite', 9200.00, 3, 'AC,WiFi,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(11, 'Premium Family Villa', 13500.00, 5, 'AC,WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(12, 'Budget Room', 1600.00, 2, 'WiFi,Fan', 'assets/img/hotels/room1.jpg', 'available'),
(12, 'AC Double', 2500.00, 2, 'AC,WiFi', 'assets/img/hotels/room2.jpg', 'available'),
(12, 'Triple Room', 3200.00, 3, 'AC,WiFi', 'assets/img/hotels/room3.jpg', 'available'),
(13, 'Lake View Room', 6500.00, 2, 'AC,WiFi,Breakfast,Balcony', 'assets/img/hotels/room1.jpg', 'available'),
(13, 'Deluxe Lake Suite', 8500.00, 3, 'AC,WiFi,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(13, 'Family Lake Cottage', 11000.00, 4, 'AC,WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(14, 'Standard Twin', 1800.00, 2, 'AC,WiFi', 'assets/img/hotels/room1.jpg', 'available'),
(14, 'Deluxe Double', 2400.00, 2, 'AC,WiFi,TV', 'assets/img/hotels/room2.jpg', 'available'),
(14, 'Family Room', 3400.00, 4, 'AC,WiFi', 'assets/img/hotels/room3.jpg', 'available'),
(15, 'Couple Timber Room', 3500.00, 2, 'Hill View,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(15, 'Cloud Deck Cottage', 4800.00, 3, 'Hill View,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(15, 'Group Wooden Cabin', 6200.00, 5, 'Hill View,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(16, 'Standard Hill Room', 2500.00, 2, 'Hill View,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(16, 'Deluxe Hill Room', 3400.00, 3, 'Hill View,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(16, 'Family Hill Suite', 4500.00, 4, 'Hill View,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(17, 'Standard Sea Room', 4500.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(17, 'Sunrise Deluxe', 6500.00, 3, 'AC,WiFi,Breakfast,Balcony', 'assets/img/hotels/room2.jpg', 'available'),
(17, 'Family Beach Suite', 9000.00, 4, 'AC,WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(18, 'Budget Double', 1500.00, 2, 'WiFi,Fan', 'assets/img/hotels/room1.jpg', 'available'),
(18, 'AC Standard', 2200.00, 2, 'AC,WiFi', 'assets/img/hotels/room2.jpg', 'available'),
(18, 'Group Room', 3000.00, 4, 'AC,WiFi', 'assets/img/hotels/room3.jpg', 'available'),
(19, 'Heritage Single', 1800.00, 1, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(19, 'Heritage Double', 2600.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(19, 'Family Room', 3500.00, 4, 'AC,WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(20, 'Standard Room', 1500.00, 2, 'WiFi,AC', 'assets/img/hotels/room1.jpg', 'available'),
(20, 'Twin Room', 2000.00, 2, 'WiFi,AC', 'assets/img/hotels/room2.jpg', 'available'),
(20, 'Deluxe Room', 2800.00, 3, 'WiFi,AC', 'assets/img/hotels/room3.jpg', 'available'),
(21, 'Standard City Room', 4500.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(21, 'Executive Deluxe', 6800.00, 2, 'AC,WiFi,Breakfast,Desk', 'assets/img/hotels/room2.jpg', 'available'),
(21, 'Banani Suite', 9800.00, 4, 'AC,WiFi,Breakfast,Parking', 'assets/img/hotels/room3.jpg', 'available'),
(22, 'Standard Room', 1800.00, 2, 'AC,WiFi', 'assets/img/hotels/room1.jpg', 'available'),
(22, 'Twin Room', 2400.00, 2, 'AC,WiFi', 'assets/img/hotels/room2.jpg', 'available'),
(22, 'Family Room', 3200.00, 4, 'AC,WiFi', 'assets/img/hotels/room3.jpg', 'available'),
(23, 'Standard Room', 1600.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(23, 'Deluxe Double', 2200.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(23, 'Family Room', 3000.00, 4, 'AC,WiFi,Breakfast', 'assets/img/hotels/room3.jpg', 'available'),
(24, 'Standard Room', 2000.00, 2, 'AC,WiFi,Breakfast', 'assets/img/hotels/room1.jpg', 'available'),
(24, 'Deluxe Room', 2800.00, 3, 'AC,WiFi,Breakfast', 'assets/img/hotels/room2.jpg', 'available'),
(24, 'Executive Room', 3800.00, 3, 'AC,WiFi,Breakfast,Parking', 'assets/img/hotels/room3.jpg', 'available');

-- Sample Reviews (natural, slightly imperfect wording)
INSERT INTO reviews (user_id, hotel_id, rating, comment) VALUES
(3, 1, 5, 'Really liked the rooftop pool and the walk to Kolatoli beach was super short. Breakfast buffet had good parathas too.'),
(4, 1, 4, 'Clean rooms and helpful staff, though the lift was a bit slow during check-out time on Saturday.'),
(3, 7, 5, 'Great location in Zindabazar. We easily hired a CNG from right outside to go to Ratargul in the morning.'),
(4, 9, 5, 'Waking up to the mist over the tea garden was amazing. WiFi was a little patchy in the evening but honestly we didn''t care.'),
(3, 15, 4, 'The view of the clouds from the wooden balcony is unbeatable. Bring a warm jacket if you go in December!'),
(4, 21, 5, 'Quiet street in Banani, very convenient for a two-day work trip in Dhaka.');

-- Sample Bookings & Payments (for owner dashboard chart & customer history)
INSERT INTO bookings (id, user_id, room_id, check_in, check_out, guests, total_price, status, created_at) VALUES
(1, 3, 1, '2026-10-10', '2026-10-12', 2, 13000.00, 'confirmed', '2026-10-01 10:15:00'),
(2, 4, 19, '2026-11-05', '2026-11-07', 2, 5600.00, 'confirmed', '2026-11-01 14:20:00'),
(3, 3, 25, '2026-12-20', '2026-12-22', 2, 12000.00, 'confirmed', '2026-12-05 09:30:00');

INSERT INTO payments (booking_id, method, amount, status, card_last4, transaction_ref) VALUES
(1, 'bkash', 13000.00, 'paid', NULL, 'BKASH-884120'),
(2, 'card', 5600.00, 'paid', '4242', 'CARD-992310'),
(3, 'bkash', 12000.00, 'paid', NULL, 'BKASH-774512');
