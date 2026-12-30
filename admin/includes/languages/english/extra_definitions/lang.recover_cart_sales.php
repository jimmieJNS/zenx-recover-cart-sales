<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
// Recover Cart Sales menu labels (combined zenX update).
$define = [
    'BOX_TOOLS_RECOVER_CART' => 'Recover Cart Sales',
    'BOX_REPORTS_RECOVER_CART_SALES' => 'Recovered Sales Results',
    'BOX_CONFIG_RECOVER_CART_SALES' => 'Configure RCS',
    'BOX_CUSTOMERS_JNS_ABANDONED_CART' => 'Recover Cart Sales',
];
return $define;
