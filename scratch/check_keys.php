<?php
require_once __DIR__ . '/../includes/config.php';
echo "RAZORPAY_KEY: " . (defined('RAZORPAY_KEY') ? RAZORPAY_KEY : 'NOT DEFINED') . "\n";
echo "RAZORPAY_SECRET: " . (defined('RAZORPAY_SECRET') ? RAZORPAY_SECRET : 'NOT DEFINED') . "\n";
unlink(__FILE__);
