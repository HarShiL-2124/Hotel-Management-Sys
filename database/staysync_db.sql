-- =====================================================
-- StaySync - Smart Hotel & Hospitality Management System
-- Database File
-- =====================================================

DROP DATABASE IF EXISTS staysync_db;
CREATE DATABASE IF NOT EXISTS staysync_db;
USE staysync_db;

-- =====================================================
-- USERS TABLE
-- =====================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','customer','staff') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- ROOMS TABLE
-- =====================================================

CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) UNIQUE NOT NULL,
    room_type VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    capacity INT DEFAULT 1,
    status ENUM(
        'available',
        'occupied',
        'reserved',
        'cleaning',
        'maintenance'
    ) DEFAULT 'available',
    image VARCHAR(255),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- BOOKINGS TABLE
-- =====================================================

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests INT DEFAULT 1,
    total_price DECIMAL(10,2),
    booking_status ENUM(
        'pending',
        'confirmed',
        'checked_in',
        'checked_out',
        'cancelled'
    ) DEFAULT 'pending',
    payment_status ENUM(
        'pending',
        'paid',
        'failed'
    ) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON DELETE CASCADE
);

-- =====================================================
-- PAYMENTS TABLE
-- =====================================================

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    payment_method VARCHAR(50),
    transaction_id VARCHAR(255),
    amount DECIMAL(10,2),
    payment_status ENUM(
        'pending',
        'completed',
        'failed'
    ) DEFAULT 'pending',
    paid_at TIMESTAMP NULL,

    FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON DELETE CASCADE
);

-- =====================================================
-- STAFF TABLE
-- =====================================================

CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    role VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    salary DECIMAL(10,2),
    joining_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- FOOD MENU TABLE
-- =====================================================

CREATE TABLE food_menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    price DECIMAL(10,2),
    image VARCHAR(255),
    availability ENUM('available','unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- FOOD ORDERS TABLE
-- =====================================================

CREATE TABLE food_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    room_id INT NOT NULL,
    total_amount DECIMAL(10,2),
    order_status ENUM(
        'pending',
        'preparing',
        'delivered',
        'cancelled'
    ) DEFAULT 'pending',
    ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON DELETE CASCADE,

    FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON DELETE CASCADE
);

-- =====================================================
-- FOOD ORDER ITEMS TABLE
-- =====================================================

CREATE TABLE food_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    quantity INT DEFAULT 1,
    subtotal DECIMAL(10,2),

    FOREIGN KEY (order_id) REFERENCES food_orders(id)
        ON DELETE CASCADE,

    FOREIGN KEY (food_id) REFERENCES food_menu(id)
        ON DELETE CASCADE
);

-- =====================================================
-- REVIEWS TABLE
-- =====================================================

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON DELETE CASCADE
);

-- =====================================================
-- CONTACT / SUPPORT TABLE
-- =====================================================

CREATE TABLE support_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(255),
    message TEXT,
    status ENUM(
        'open',
        'in_progress',
        'resolved'
    ) DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
);

-- =====================================================
-- SAMPLE ADMIN ACCOUNT
-- Password: admin123
-- =====================================================

INSERT INTO users (
    name,
    email,
    phone,
    password,
    role
) VALUES (
    'Admin',
    'admin@staysync.com',
    '9999999999',
    '$2y$10$bv.1dhOXBloQ5C3rnlid1e.CiFYlaa9EICKW3BTppdoI8dlNFZ4ey',
    'admin'
);

-- =====================================================
-- SAMPLE ROOMS
-- =====================================================

INSERT INTO rooms (
    room_number,
    room_type,
    price,
    capacity,
    status,
    description
) VALUES
('101', 'Deluxe', 3500.00, 2, 'available', 'Luxury deluxe room'),
('102', 'Suite', 5500.00, 4, 'available', 'Premium suite room'),
('103', 'Standard', 2000.00, 2, 'available', 'Affordable standard room');

-- =====================================================
-- NOTIFICATIONS TABLE
-- =====================================================

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message TEXT,
    type VARCHAR(50) DEFAULT 'info',
    link VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
);

-- =====================================================
-- DATABASE FILE END
-- =====================================================
