-- STAYSAFE Hotel Room Booking Platform
-- MySQL 8.0+ Compatible Schema & Seed Data (utf8mb4)
-- Importable in one go on fresh Cloud MySQL (no CREATE DATABASE / USE / DEFINER)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- 1. Users
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'owner') NOT NULL DEFAULT 'customer',
    failed_login_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. Sessions (MySQL-backed for serverless / multi-container compatibility)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMTEXT NOT NULL,
    last_activity INT UNSIGNED NOT NULL,
    INDEX idx_sessions_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Destinations (12 famous Bangladeshi tourist spots)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS destinations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    division VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    best_season VARCHAR(120) NOT NULL,
    lat DECIMAL(10, 6) NOT NULL,
    lng DECIMAL(10, 6) NOT NULL,
    hero_image VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Hotels
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotels (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    destination_id INT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    address VARCHAR(255) NOT NULL,
    lat DECIMAL(10, 6) NOT NULL,
    lng DECIMAL(10, 6) NOT NULL,
    star_rating TINYINT UNSIGNED NOT NULL DEFAULT 3,
    amenities JSON NOT NULL,
    cover_image VARCHAR(500) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hotels_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_hotels_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    INDEX idx_hotels_destination (destination_id),
    INDEX idx_hotels_owner (owner_id),
    INDEX idx_hotels_active_star (is_active, star_rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. Hotel Images
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotel_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT UNSIGNED NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_hotel_images_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    INDEX idx_hotel_images_hotel (hotel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6. Rooms
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    type VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    price_per_night DECIMAL(10, 2) NOT NULL,
    max_guests TINYINT UNSIGNED NOT NULL DEFAULT 2,
    bed_type VARCHAR(80) NOT NULL,
    size_sqft SMALLINT UNSIGNED NOT NULL DEFAULT 280,
    amenities JSON NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rooms_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    INDEX idx_rooms_hotel (hotel_id),
    INDEX idx_rooms_price (price_per_night),
    INDEX idx_rooms_active (is_active, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 7. Room Images
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS room_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_room_images_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    INDEX idx_room_images_room (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 8. Bookings
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests TINYINT UNSIGNED NOT NULL,
    nights TINYINT UNSIGNED NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    tax_amount DECIMAL(10, 2) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    guest_name VARCHAR(120) NOT NULL,
    guest_phone VARCHAR(30) NOT NULL,
    special_requests TEXT NULL,
    booking_ref VARCHAR(32) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    INDEX idx_bookings_user (user_id),
    INDEX idx_bookings_room_dates (room_id, status, check_in, check_out),
    INDEX idx_bookings_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 9. Payments (NEVER stores full card numbers, CVV, expiry, or bKash PIN/OTP)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    method ENUM('bkash', 'card') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    transaction_id VARCHAR(80) NULL,
    account_brand VARCHAR(40) NULL,
    account_last4 VARCHAR(4) NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    INDEX idx_payments_booking (booking_id),
    INDEX idx_payments_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 10. Reviews
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    hotel_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    UNIQUE KEY uq_reviews_user_hotel (user_id, hotel_id),
    INDEX idx_reviews_hotel (hotel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 11. Wishlist
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wishlist (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    hotel_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    UNIQUE KEY uq_wishlist_user_hotel (user_id, hotel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 12. Contact Messages
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================================================
-- SEED DATA
-- ===========================================================================

-- Seed Users (Password for all: StaySafe@123)
INSERT INTO users (id, name, email, phone, password_hash, role) VALUES
(1, 'Tariqul Islam', 'owner1@staysafe.test', '01711000001', '$2y$10$rXtmGpsTK0Fu3qCDjBhf/eaQvsX.Zvfd8DZKuaiOnlGP6VCHgH7CO', 'owner'),
(2, 'Nusrat Jahan', 'owner2@staysafe.test', '01711000002', '$2y$10$rXtmGpsTK0Fu3qCDjBhf/eaQvsX.Zvfd8DZKuaiOnlGP6VCHgH7CO', 'owner'),
(3, 'Arif Rahman', 'customer@staysafe.test', '01811000003', '$2y$10$rXtmGpsTK0Fu3qCDjBhf/eaQvsX.Zvfd8DZKuaiOnlGP6VCHgH7CO', 'customer');

-- Seed 12 Destinations
INSERT INTO destinations (id, name, slug, division, description, best_season, lat, lng, hero_image) VALUES
(1, 'Cox''s Bazar', 'coxs-bazar', 'Chattogram Division', 'Home to the world''s longest natural unbroken sea beach stretching 120 km along the Bay of Bengal. Visitors enjoy golden sunsets at Laboni Point, marine drives to Inani, and fresh coastal seafood.', 'November – March', 21.427200, 92.005800, '/assets/img/dest-1.jpg'),
(2, 'Saint Martin''s Island', 'saint-martins-island', 'Cox''s Bazar District', 'Bangladesh''s only coral island, famous for crystal-clear turquoise water, coconut groves, and starry night skies. A tranquil boat ride from Teknaf brings you to Chera Dwip''s vibrant reefs.', 'November – February', 20.627000, 92.322600, '/assets/img/dest-2.jpg'),
(3, 'Sundarbans', 'sundarbans', 'Khulna Division', 'The world''s largest tidal mangrove forest and a UNESCO World Heritage Site, sheltering the iconic Royal Bengal Tiger. Cruise through serene creeks, spot spotted deer, and experience untouched wilderness.', 'November – March', 22.000000, 89.183300, '/assets/img/dest-3.jpg'),
(4, 'Sajek Valley', 'sajek-valley', 'Rangamati, Chattogram Division', 'Known as the Queen of Hills, Sajek sits 1,800 feet above sea level where clouds drift right through your balcony. Wake up to misty valleys, Konglak Para trails, and warm indigenous hospitality.', 'October – March', 23.381700, 92.293300, '/assets/img/dest-4.jpg'),
(5, 'Bandarban', 'bandarban', 'Chattogram Division', 'A paradise for trekkers featuring Nilgiri''s cloud-kissed peaks, Boga Lake''s emerald waters, and the dramatic Nafakhum waterfall. Rich tribal culture and panoramic hilltops await every traveler.', 'October – March', 22.195300, 92.218400, '/assets/img/dest-5.jpg'),
(6, 'Rangamati', 'rangamati', 'Chattogram Division', 'Famed for the vast Kaptai Lake surrounded by lush green hills and the iconic Hanging Bridge. Explore Shuvolong Waterfall by boat and shop for vibrant handwoven textiles.', 'November – March', 22.650000, 92.170000, '/assets/img/dest-6.jpg'),
(7, 'Srimangal', 'srimangal', 'Sylhet Division', 'The tea capital of Bangladesh, carpeted in rolling emerald tea gardens and misty hills. Trek through Lawachara National Park, spot Hoolock gibbons, and sip the famous seven-layer tea.', 'October – April', 24.306500, 91.729600, '/assets/img/dest-7.jpg'),
(8, 'Sylhet', 'sylhet', 'Sylhet Division', 'A land of haors, stone-bedded rivers, and Ratargul—Bangladesh''s only freshwater swamp forest. Discover Jaflong''s crystal waters, Bichanakandi''s boulder streams, and historic shrines.', 'June – February', 24.894900, 91.868700, '/assets/img/dest-8.jpg'),
(9, 'Kuakata', 'kuakata', 'Barishal Division', 'Rarely found anywhere else, Kuakata offers uninterrupted views of both sunrise and sunset over the Bay of Bengal. Stroll along 18 km of quiet sandy shore and visit the Rakhine villages.', 'November – March', 21.816300, 90.118800, '/assets/img/dest-9.jpg'),
(10, 'Bagerhat', 'bagerhat', 'Khulna Division', 'A historic UNESCO World Heritage city founded in the 15th century, anchored by the magnificent Sixty Dome Mosque. Wander among ancient terracotta mosques, Khan Jahan Ali''s tomb, and quiet ponds.', 'November – February', 22.674200, 89.742500, '/assets/img/dest-10.jpg'),
(11, 'Paharpur', 'paharpur', 'Naogaon, Rajshahi Division', 'Home to Somapura Mahavihara, an 8th-century Buddhist monastery and UNESCO World Heritage Site. Its massive terracotta-adorned central stupa offers a breathtaking window into ancient Bengal.', 'November – February', 25.031000, 88.976800, '/assets/img/dest-11.jpg'),
(12, 'Dhaka Old Town', 'dhaka-old-town', 'Dhaka Division', 'The vibrant historic heart of the capital, alive with Mughal-era Lalbagh Fort, pink Ahsan Manzil, and colorful rickshaw art. Savor legendary Old Dhaka biriyani and riverside Sadarghat.', 'November – February', 23.718900, 90.388300, '/assets/img/dest-12.jpg');

-- Seed 24 Fictional Hotels (2 per destination; owner1 owns dest 1,2,4,5,6,9; owner2 owns dest 3,7,8,10,11,12)
INSERT INTO hotels (id, owner_id, destination_id, name, description, address, lat, lng, star_rating, amenities, cover_image) VALUES
(1, 1, 1, 'Bay Breeze Coral Resort', 'Steps away from Laboni Beach, Bay Breeze Coral Resort blends coastal luxury with warm Bangladeshi hospitality and panoramic ocean-facing terraces.', 'Marine Drive Road, Kolatoli, Cox''s Bazar', 21.418500, 91.984500, 5, '["WiFi","AC","Pool","Restaurant","Parking","Sea View","Breakfast"]', '/assets/img/hotel-1.jpg'),
(2, 1, 1, 'Samudra Horizon Inn', 'A tranquil boutique stay near Inani Beach offering spacious family suites, rooftop dining, and direct beach access.', 'Inani Beach Road, Cox''s Bazar', 21.235000, 92.048000, 4, '["WiFi","AC","Restaurant","Parking","Sea View"]', '/assets/img/hotel-2.jpg'),
(3, 1, 2, 'Coral Reef Eco Cottages', 'Eco-friendly bamboo and timber cottages nestled among coconut palms just 100 meters from Saint Martin''s western beach.', 'West Beach, Saint Martin''s Island', 20.629000, 92.318000, 4, '["WiFi","Restaurant","Sea View","Breakfast"]', '/assets/img/hotel-3.jpg'),
(4, 1, 2, 'Blue Lagoon Island Retreat', 'Wake up to the sound of gentle waves at Blue Lagoon, featuring private verandas and fresh grilled seafood dinners.', 'Uttar Para, Saint Martin''s Island', 20.634000, 92.325000, 3, '["WiFi","AC","Restaurant","Sea View"]', '/assets/img/hotel-4.jpg'),
(5, 2, 3, 'Mangrove Mist Eco Lodge', 'Your gateway to the Sundarbans, offering guided boat safaris, naturalist briefings, and comfortable riverside cabins.', 'Mongla Port Road, Sundarbans Gateway', 22.485000, 89.602000, 4, '["WiFi","AC","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-5.jpg'),
(6, 2, 3, 'Tiger''s Trail River Resort', 'Overlooking the Pashur River, this peaceful lodge provides modern comfort before and after your mangrove expedition.', 'Dhangmari Creek, Sundarbans', 22.420000, 89.580000, 3, '["WiFi","Restaurant","Parking"]', '/assets/img/hotel-6.jpg'),
(7, 1, 4, 'Cloud Nine Sajek Resort', 'Perched on Ruilui Para ridge, Cloud Nine lets you watch clouds roll through your room with unobstructed valley views.', 'Ruilui Para, Sajek Valley', 23.383000, 92.291000, 4, '["WiFi","Restaurant","Hill View","Breakfast"]', '/assets/img/hotel-1.jpg'),
(8, 1, 4, 'Meghalaya Hilltop Cottages', 'Cozy wooden cottages with private sunset decks, bonfire evenings, and authentic hill-tract cuisine.', 'Konglak Para Road, Sajek Valley', 23.386000, 92.289000, 3, '["WiFi","Restaurant","Hill View"]', '/assets/img/hotel-2.jpg'),
(9, 1, 5, 'Nilgiri Crest Sanctuary', 'Surrounded by misty Bandarban peaks, Nilgiri Crest offers serene mountain suites and guided treks to Boga Lake.', 'Chimbuk Hill Road, Bandarban', 22.189000, 92.224000, 4, '["WiFi","AC","Restaurant","Parking","Hill View","Breakfast"]', '/assets/img/hotel-3.jpg'),
(10, 1, 5, 'Sangu River Valley Lodge', 'Set beside the winding Sangu River, this lodge combines modern rooms with easy access to Nafakhum and Nilachal.', 'Thanchi Road, Bandarban', 22.201000, 92.212000, 3, '["WiFi","AC","Parking","Hill View"]', '/assets/img/hotel-4.jpg'),
(11, 1, 6, 'Kaptai Lakefront Pavilion', 'Enjoy shimmering lake views from every balcony, private kayak rentals, and a lakeside infinity terrace.', 'Reserve Bazar, Rangamati', 22.648000, 92.175000, 4, '["WiFi","AC","Pool","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-5.jpg'),
(12, 1, 6, 'Hanging Bridge Heritage Inn', 'Just minutes from Rangamati''s famous Hanging Bridge, offering warm hospitality and family-friendly rooms.', 'Tabalchari, Rangamati', 22.639000, 92.181000, 3, '["WiFi","AC","Restaurant","Parking"]', '/assets/img/hotel-6.jpg'),
(13, 2, 7, 'Emerald Tea Garden Resort', 'Nestled inside a lush tea estate, Emerald Resort features colonial-style bungalows, cycling trails, and spa services.', 'Grand Sultan Road, Srimangal', 24.312000, 91.734000, 5, '["WiFi","AC","Pool","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-1.jpg'),
(14, 2, 7, 'Lawachara Mist Cottage', 'A quiet nature retreat bordering Lawachara National Park, ideal for birdwatchers and tea-country explorers.', 'Bhanugach Road, Srimangal', 24.328000, 91.782000, 3, '["WiFi","AC","Restaurant","Parking"]', '/assets/img/hotel-2.jpg'),
(15, 2, 8, 'Surma Valley Grand Hotel', 'Contemporary comfort in the heart of Sylhet with easy day-trip connections to Ratargul, Jaflong, and Bichanakandi.', 'Zindabazar, Sylhet', 24.896500, 91.871000, 4, '["WiFi","AC","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-3.jpg'),
(16, 2, 8, 'Jaflong Stone & Stream Inn', 'Wake up to misty Meghalaya hill views and crystal river air near Jaflong''s iconic zero point.', 'Tamabil Highway, Jaflong, Sylhet', 25.163000, 92.017000, 3, '["WiFi","AC","Restaurant","Hill View"]', '/assets/img/hotel-4.jpg'),
(17, 1, 9, 'Sunrise Sunset Beach Resort', 'Positioned right on Kuakata''s main beach so you can witness both dawn and dusk over the ocean from your terrace.', 'Zero Point, Kuakata', 21.817000, 90.119500, 4, '["WiFi","AC","Restaurant","Parking","Sea View","Breakfast"]', '/assets/img/hotel-5.jpg'),
(18, 1, 9, 'Rakhine Coastline Inn', 'Affordable coastal comfort near the Rakhine market and Buddhist temple, with clean family rooms.', 'Lebur Char Road, Kuakata', 21.821000, 90.112000, 3, '["WiFi","AC","Parking","Sea View"]', '/assets/img/hotel-6.jpg'),
(19, 2, 10, 'Shat Gombuj Heritage Stay', 'Located a short walk from the Sixty Dome Mosque, offering peaceful courtyard rooms and local Khulna cuisine.', 'Mosque Road, Bagerhat', 22.675500, 89.744000, 3, '["WiFi","AC","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-1.jpg'),
(20, 2, 10, 'Khan Jahan Courtyard Inn', 'A serene boutique guesthouse celebrating Bagerhat''s 15th-century heritage with modern air-conditioned comfort.', 'Dighi Par, Bagerhat', 22.671000, 89.748000, 3, '["WiFi","AC","Parking"]', '/assets/img/hotel-2.jpg'),
(21, 2, 11, 'Somapura Heritage Lodge', 'The closest comfortable stay to Paharpur''s UNESCO Buddhist Vihara, featuring quiet garden rooms.', 'Paharpur Bazar, Naogaon', 25.032500, 88.978000, 3, '["WiFi","AC","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-3.jpg'),
(22, 2, 11, 'Varendra Plains Retreat', 'A peaceful countryside lodge offering clean rooms, local Rajshahi delicacies, and guided heritage tours.', 'Badalgachhi Road, Paharpur', 25.028000, 88.972000, 2, '["WiFi","Parking","Restaurant"]', '/assets/img/hotel-4.jpg'),
(23, 2, 12, 'Lalbagh Heritage Boutique Hotel', 'Step into Old Dhaka''s Mughal charm with modern amenities, rooftop views, and walking access to Lalbagh Fort.', 'Lalbagh Road, Old Dhaka', 23.719500, 90.387000, 4, '["WiFi","AC","Restaurant","Parking","Breakfast"]', '/assets/img/hotel-5.jpg'),
(24, 2, 12, 'Buriganga Riverside Inn', 'Overlooking the historic Buriganga River near Ahsan Manzil, perfect for foodies and heritage walkers.', 'Wiseghat, Old Dhaka', 23.708500, 90.406000, 3, '["WiFi","AC","Restaurant"]', '/assets/img/hotel-6.jpg');

-- Seed Hotel Images
INSERT INTO hotel_images (hotel_id, image_url, sort_order) VALUES
(1, '/assets/img/hotel-1.jpg', 1), (1, '/assets/img/room-1.jpg', 2), (1, '/assets/img/dest-1.jpg', 3),
(2, '/assets/img/hotel-2.jpg', 1), (2, '/assets/img/room-2.jpg', 2),
(3, '/assets/img/hotel-3.jpg', 1), (3, '/assets/img/dest-2.jpg', 2),
(4, '/assets/img/hotel-4.jpg', 1), (4, '/assets/img/room-3.jpg', 2),
(5, '/assets/img/hotel-5.jpg', 1), (5, '/assets/img/dest-3.jpg', 2),
(7, '/assets/img/hotel-1.jpg', 1), (7, '/assets/img/dest-4.jpg', 2),
(13, '/assets/img/hotel-1.jpg', 1), (13, '/assets/img/dest-7.jpg', 2),
(23, '/assets/img/hotel-5.jpg', 1), (23, '/assets/img/dest-12.jpg', 2);

-- Seed 72 Rooms (3 per hotel: Standard, Deluxe, Family Suite / View Room)
INSERT INTO rooms (hotel_id, name, type, description, price_per_night, max_guests, bed_type, size_sqft, amenities) VALUES
(1, 'Standard Coastal Room', 'Standard', 'Bright air-conditioned room with modern bath and high-speed WiFi.', 4500.00, 2, 'Queen Bed', 260, '["WiFi","AC","TV","Breakfast"]'),
(1, 'Deluxe Sea View Room', 'Deluxe', 'Spacious balcony overlooking the Bay of Bengal with sunset views.', 7800.00, 2, 'King Bed', 360, '["WiFi","AC","TV","Sea View","Mini Bar","Breakfast"]'),
(1, 'Royal Ocean Family Suite', 'Family Suite', 'Two-room suite ideal for families, featuring a living area and panoramic sea terrace.', 14500.00, 4, '2 King Beds', 620, '["WiFi","AC","TV","Sea View","Balcony","Breakfast"]'),
(2, 'Standard Garden Room', 'Standard', 'Cozy room facing the tropical courtyard.', 3200.00, 2, 'Queen Bed', 240, '["WiFi","AC","TV"]'),
(2, 'Deluxe Sea Breeze', 'Deluxe', 'Airy room with partial sea view and work desk.', 5500.00, 3, 'King Bed', 330, '["WiFi","AC","TV","Sea View"]'),
(2, 'Inani Family Suite', 'Family Suite', 'Large family suite steps from Inani Beach.', 9500.00, 4, '1 King + 2 Twins', 540, '["WiFi","AC","TV","Sea View","Balcony"]'),
(3, 'Coral Standard Cottage', 'Standard', 'Eco-built timber cottage with sea breeze.', 3800.00, 2, 'Queen Bed', 250, '["WiFi","Breakfast"]'),
(3, 'Beachfront Deluxe', 'Deluxe', 'Direct beach access with private hammock veranda.', 6500.00, 2, 'King Bed', 320, '["WiFi","Sea View","Breakfast"]'),
(3, 'Island Family Villa', 'Family Suite', 'Spacious bamboo villa for families or groups.', 11000.00, 4, '2 Queen Beds', 500, '["WiFi","Sea View","Balcony","Breakfast"]'),
(4, 'Lagoon Standard', 'Standard', 'Clean island room with fan and AC.', 2800.00, 2, 'Double Bed', 220, '["WiFi","AC"]'),
(4, 'Lagoon Sea View', 'Sea View', 'Upper-deck room with ocean horizon.', 4800.00, 2, 'Queen Bed', 290, '["WiFi","AC","Sea View"]'),
(4, 'Lagoon Family Room', 'Family Suite', 'Comfortable 4-guest island room.', 7500.00, 4, '2 Queen Beds', 420, '["WiFi","AC","Sea View"]'),
(5, 'Mangrove Standard Cabin', 'Standard', 'Comfortable cabin for Sundarbans explorers.', 3500.00, 2, 'Queen Bed', 250, '["WiFi","AC","Breakfast"]'),
(5, 'Riverfront Deluxe', 'Deluxe', 'Overlooks the tranquil mangrove river.', 5800.00, 2, 'King Bed', 340, '["WiFi","AC","River View","Breakfast"]'),
(5, 'Expedition Family Suite', 'Family Suite', 'Ideal for small groups on wildlife tours.', 9800.00, 4, '2 King Beds', 520, '["WiFi","AC","River View","Breakfast"]'),
(6, 'Standard Creek Room', 'Standard', 'Simple, clean stay near Mongla.', 2200.00, 2, 'Double Bed', 210, '["WiFi"]'),
(6, 'Deluxe Creek View', 'Deluxe', 'Quiet room with river breeze.', 3600.00, 2, 'Queen Bed', 280, '["WiFi","River View"]'),
(6, 'Group Family Cabin', 'Family Suite', 'Spacious 4-bed cabin.', 6200.00, 4, '4 Twin Beds', 440, '["WiFi","River View"]'),
(7, 'Cloud Standard Room', 'Standard', 'Warm timber room with hill-valley window.', 4200.00, 2, 'Queen Bed', 250, '["WiFi","Breakfast"]'),
(7, 'Skyline Hill-View Deluxe', 'Hill View', 'Private balcony where clouds drift past.', 6800.00, 2, 'King Bed', 340, '["WiFi","Hill View","Balcony","Breakfast"]'),
(7, 'Sajek Ridge Family Suite', 'Family Suite', 'Panoramic 180-degree valley view suite.', 11500.00, 4, '2 Queen Beds', 520, '["WiFi","Hill View","Balcony","Breakfast"]'),
(8, 'Konglak Standard', 'Standard', 'Cozy cottage room.', 2900.00, 2, 'Double Bed', 220, '["WiFi"]'),
(8, 'Hilltop Deluxe', 'Hill View', 'Sunset-facing wooden deck.', 4600.00, 2, 'Queen Bed', 290, '["WiFi","Hill View","Balcony"]'),
(8, 'Tribal Heritage Family', 'Family Suite', 'Spacious cottage for 4 guests.', 7800.00, 4, '2 Queen Beds', 440, '["WiFi","Hill View"]'),
(9, 'Nilgiri Standard', 'Standard', 'Crisp mountain air and modern comfort.', 3800.00, 2, 'Queen Bed', 260, '["WiFi","AC","Breakfast"]'),
(9, 'Peak View Deluxe', 'Hill View', 'Balcony facing Bandarban''s green ridges.', 6200.00, 2, 'King Bed', 340, '["WiFi","AC","Hill View","Breakfast"]'),
(9, 'Mountain Family Suite', 'Family Suite', 'Large suite for trekking families.', 10500.00, 4, '2 King Beds', 520, '["WiFi","AC","Hill View","Breakfast"]'),
(10, 'Sangu Standard', 'Standard', 'Clean and quiet riverside room.', 2500.00, 2, 'Double Bed', 220, '["WiFi","AC"]'),
(10, 'Valley Deluxe', 'Deluxe', 'Spacious room with hill views.', 4200.00, 2, 'Queen Bed', 300, '["WiFi","AC","Hill View"]'),
(10, 'Explorer Family Room', 'Family Suite', 'Fits up to 4 guests comfortably.', 6900.00, 4, '2 Queen Beds', 450, '["WiFi","AC","Hill View"]'),
(11, 'Kaptai Standard', 'Standard', 'Modern room with garden view.', 3900.00, 2, 'Queen Bed', 260, '["WiFi","AC","Breakfast"]'),
(11, 'Lakefront Deluxe', 'Deluxe', 'Direct balcony overlooking Kaptai Lake.', 6400.00, 2, 'King Bed', 350, '["WiFi","AC","Lake View","Breakfast"]'),
(11, 'Pavilion Family Suite', 'Family Suite', 'Two-bedroom lakeside suite.', 11800.00, 4, '2 King Beds', 560, '["WiFi","AC","Lake View","Breakfast"]'),
(12, 'Heritage Standard', 'Standard', 'Comfortable stay near Hanging Bridge.', 2400.00, 2, 'Double Bed', 220, '["WiFi","AC"]'),
(12, 'Lake Breeze Deluxe', 'Deluxe', 'Bright room with lake-side breeze.', 3800.00, 2, 'Queen Bed', 290, '["WiFi","AC"]'),
(12, 'Rangamati Family Room', 'Family Suite', 'Spacious room for families.', 6500.00, 4, '2 Queen Beds', 430, '["WiFi","AC"]'),
(13, 'Tea Estate Standard', 'Standard', 'Elegant room surrounded by tea gardens.', 5500.00, 2, 'Queen Bed', 290, '["WiFi","AC","TV","Breakfast"]'),
(13, 'Bungalow Deluxe', 'Deluxe', 'Colonial-inspired suite with garden patio.', 9200.00, 2, 'King Bed', 400, '["WiFi","AC","TV","Balcony","Breakfast"]'),
(13, 'Grand Tea Family Villa', 'Family Suite', 'Luxury two-bedroom tea-estate villa.', 17500.00, 4, '2 King Beds', 700, '["WiFi","AC","TV","Balcony","Breakfast"]'),
(14, 'Forest Edge Standard', 'Standard', 'Peaceful room near Lawachara.', 2600.00, 2, 'Double Bed', 230, '["WiFi","AC"]'),
(14, 'Mist View Deluxe', 'Deluxe', 'Overlooks misty green canopy.', 4100.00, 2, 'Queen Bed', 300, '["WiFi","AC"]'),
(14, 'Nature Family Cottage', 'Family Suite', 'Great for families visiting Srimangal.', 6800.00, 4, '2 Queen Beds', 450, '["WiFi","AC"]'),
(15, 'City Standard Room', 'Standard', 'Modern business and leisure room.', 3600.00, 2, 'Queen Bed', 260, '["WiFi","AC","TV","Breakfast"]'),
(15, 'Surma Executive Deluxe', 'Deluxe', 'Spacious room with city skyline.', 5900.00, 2, 'King Bed', 350, '["WiFi","AC","TV","Breakfast"]'),
(15, 'Sylhet Family Suite', 'Family Suite', 'Comfortable suite for 4 guests.', 9600.00, 4, '2 King Beds', 520, '["WiFi","AC","TV","Breakfast"]'),
(16, 'Jaflong Standard', 'Standard', 'Clean room near Tamabil.', 2300.00, 2, 'Double Bed', 220, '["WiFi","AC"]'),
(16, 'Meghalaya View Deluxe', 'Hill View', 'Views of distant waterfalls and hills.', 3900.00, 2, 'Queen Bed', 300, '["WiFi","AC","Hill View"]'),
(16, 'Stream Family Room', 'Family Suite', 'Spacious 4-guest room.', 6400.00, 4, '2 Queen Beds', 430, '["WiFi","AC","Hill View"]'),
(17, 'Beachside Standard', 'Standard', 'Steps from Kuakata Zero Point.', 3400.00, 2, 'Queen Bed', 250, '["WiFi","AC","Breakfast"]'),
(17, 'Sunrise Sea View Deluxe', 'Sea View', 'Watch sunrise and sunset from your balcony.', 5800.00, 2, 'King Bed', 340, '["WiFi","AC","Sea View","Breakfast"]'),
(17, 'Kuakata Family Suite', 'Family Suite', 'Large ocean-facing family suite.', 9900.00, 4, '2 King Beds', 530, '["WiFi","AC","Sea View","Breakfast"]'),
(18, 'Coastline Standard', 'Standard', 'Budget-friendly clean coastal room.', 1900.00, 2, 'Double Bed', 210, '["WiFi","AC"]'),
(18, 'Coastline Deluxe', 'Deluxe', 'Bright room with sea breeze.', 3200.00, 2, 'Queen Bed', 280, '["WiFi","AC","Sea View"]'),
(18, 'Coastline Family', 'Family Suite', 'Fits 4 guests comfortably.', 5400.00, 4, '2 Queen Beds', 420, '["WiFi","AC"]'),
(19, 'Mosque View Standard', 'Standard', 'Quiet room near Sixty Dome Mosque.', 2400.00, 2, 'Queen Bed', 240, '["WiFi","AC","Breakfast"]'),
(19, 'Heritage Deluxe', 'Deluxe', 'Spacious room with courtyard terrace.', 3900.00, 2, 'King Bed', 320, '["WiFi","AC","Breakfast"]'),
(19, 'Bagerhat Family Suite', 'Family Suite', 'Ideal for heritage-tour families.', 6500.00, 4, '2 Queen Beds', 460, '["WiFi","AC","Breakfast"]'),
(20, 'Courtyard Standard', 'Standard', 'Simple, clean heritage stay.', 1800.00, 2, 'Double Bed', 210, '["WiFi","AC"]'),
(20, 'Courtyard Deluxe', 'Deluxe', 'Comfortable air-conditioned room.', 2900.00, 2, 'Queen Bed', 270, '["WiFi","AC"]'),
(20, 'Courtyard Family', 'Family Suite', 'Spacious 4-guest room.', 4900.00, 4, '2 Queen Beds', 400, '["WiFi","AC"]'),
(21, 'Somapura Standard', 'Standard', 'Clean garden-facing room.', 2200.00, 2, 'Queen Bed', 230, '["WiFi","AC","Breakfast"]'),
(21, 'Vihara Deluxe', 'Deluxe', 'Spacious room with quiet terrace.', 3500.00, 2, 'King Bed', 310, '["WiFi","AC","Breakfast"]'),
(21, 'Paharpur Family Suite', 'Family Suite', 'Great for family heritage trips.', 5800.00, 4, '2 Queen Beds', 450, '["WiFi","AC","Breakfast"]'),
(22, 'Plains Standard', 'Standard', 'Budget countryside room.', 1800.00, 2, 'Double Bed', 200, '["WiFi"]'),
(22, 'Plains Deluxe', 'Deluxe', 'Comfortable double room.', 2700.00, 2, 'Queen Bed', 260, '["WiFi"]'),
(22, 'Plains Family', 'Family Suite', 'Four-bed countryside room.', 4500.00, 4, '2 Queen Beds', 390, '["WiFi"]'),
(23, 'Mughal Standard Room', 'Standard', 'Boutique room in historic Old Dhaka.', 3800.00, 2, 'Queen Bed', 250, '["WiFi","AC","TV","Breakfast"]'),
(23, 'Lalbagh Fort Deluxe', 'Deluxe', 'Stylish room with rooftop fort views.', 6200.00, 2, 'King Bed', 340, '["WiFi","AC","TV","Breakfast"]'),
(23, 'Old Dhaka Family Suite', 'Family Suite', 'Spacious suite for families exploring Dhaka.', 10500.00, 4, '2 King Beds', 520, '["WiFi","AC","TV","Breakfast"]'),
(24, 'Riverside Standard', 'Standard', 'Cozy room near Sadarghat.', 2500.00, 2, 'Double Bed', 220, '["WiFi","AC"]'),
(24, 'Buriganga Deluxe', 'Deluxe', 'Overlooks the bustling river.', 4100.00, 2, 'Queen Bed', 290, '["WiFi","AC","River View"]'),
(24, 'Ahsan Family Room', 'Family Suite', 'Comfortable 4-guest heritage room.', 6900.00, 4, '2 Queen Beds', 430, '["WiFi","AC"]');

-- Seed Room Images
INSERT INTO room_images (room_id, image_url, sort_order) VALUES
(1, '/assets/img/room-1.jpg', 1),
(2, '/assets/img/room-2.jpg', 1),
(3, '/assets/img/room-3.jpg', 1),
(19, '/assets/img/room-1.jpg', 1),
(20, '/assets/img/room-2.jpg', 1),
(37, '/assets/img/room-1.jpg', 1),
(38, '/assets/img/room-2.jpg', 1),
(67, '/assets/img/room-3.jpg', 1);

-- Seed a past completed booking for customer@staysafe.test so they can test leaving a review
INSERT INTO bookings (id, user_id, room_id, check_in, check_out, guests, nights, subtotal, tax_amount, total_amount, status, guest_name, guest_phone, special_requests, booking_ref) VALUES
(1, 3, 2, '2026-10-10', '2026-10-12', 2, 2, 15600.00, 1560.00, 17160.00, 'completed', 'Arif Rahman', '01811000003', 'High floor please', 'SS-2026-100001');

INSERT INTO payments (booking_id, method, amount, status, transaction_id, account_brand, account_last4, paid_at) VALUES
(1, 'bkash', 17160.00, 'paid', 'BKASH-DEMO-982341', 'bKash', '0003', '2026-10-09 14:30:00');

-- Seed Reviews
INSERT INTO reviews (user_id, hotel_id, rating, comment) VALUES
(3, 1, 5, 'Amazing sea view from the Deluxe room! Staff were super helpful and breakfast was delicious.'),
(1, 13, 5, 'Peaceful tea garden surroundings. Truly a refreshing getaway in Srimangal.'),
(2, 7, 4, 'Waking up above the clouds in Sajek was unforgettable. Great hospitality.');

SET FOREIGN_KEY_CHECKS = 1;
