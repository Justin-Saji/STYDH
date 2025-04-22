<?php
require_once 'payments_db.php';

// This script should be run daily using a cron job
// Example cron entry:
// 0 0 * * * php /path/to/check_payment_deadlines.php

// Check for expired payments and take appropriate actions
checkExpiredPayments();

// Log the run
file_put_contents('payment_check_log.txt', date('Y-m-d H:i:s') . " - Payment deadline check completed\n", FILE_APPEND);

echo "Payment deadline check completed.\n";
?> 