<?php
// =====================================================
// StaySync - Application Constants
// =====================================================

// Site Info
define('SITE_NAME', 'StaySync');
define('SITE_TAGLINE', 'Smart Hotel & Hospitality Management');

// Base URL - update if your path differs
define('BASE_URL', 'http://localhost/staysync/');

// Directory Paths
define('ROOT_PATH', dirname(__DIR__) . '/');
define('ADMIN_PATH', ROOT_PATH . 'admin/');
define('USER_PATH', ROOT_PATH . 'user/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');
define('ASSETS_PATH', BASE_URL . 'assets/');

// Upload Directories
define('ROOM_IMAGES_DIR', UPLOADS_PATH . 'rooms/');
define('FOOD_IMAGES_DIR', UPLOADS_PATH . 'food/');

// Pagination
define('RECORDS_PER_PAGE', 10);
?>
