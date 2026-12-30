<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
// Recover Cart Sales admin filenames (combined zenX update).
if (!defined('FILENAME_RECOVER_CART_SALES')) define('FILENAME_RECOVER_CART_SALES', 'recover_cart_sales');
if (!defined('FILENAME_STATS_RECOVER_CART_SALES')) define('FILENAME_STATS_RECOVER_CART_SALES', 'recover_cart_sales');
if (!defined('TABLE_SCART')) define('TABLE_SCART', DB_PREFIX . 'scart');
