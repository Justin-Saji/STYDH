<?php
require 'vendor/autoload.php';
require_once 'payments_db.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_GET['payment_id'])) {
    die("Payment ID not provided");
}

$payment_id = $_GET['payment_id'];

// Get payment details
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");
$stmt = $conn->prepare("SELECT p.*, pr.address, pr.rent_amount, t.name as tenant_name 
    FROM payments p 
    JOIN property pr ON p.property_id = pr.property_id 
    JOIN tenants t ON p.tenant_id = t.tenant_id 
    WHERE p.payment_id = ?");
$stmt->bind_param("i", $payment_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();

// Initialize dompdf (modified initialization)
require __DIR__ . '/vendor/dompdf/dompdf/src/Dompdf.php';
require __DIR__ . '/vendor/dompdf/dompdf/src/Options.php';

$options = new \Dompdf\Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isPhpEnabled', true);
$dompdf = new Dompdf($options);

// Prepare HTML content
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .header {
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 30px;
        }
        .receipt-details {
            line-height: 1.6;
        }
        .receipt-item {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="header">Payment Receipt</div>
    <div class="receipt-details">
        <div class="receipt-item">Receipt No: ' . $payment_id . '</div>
        <div class="receipt-item">Date: ' . date('d/m/Y') . '</div>
        <div class="receipt-item">Tenant Name: ' . htmlspecialchars($payment['tenant_name']) . '</div>
        <div class="receipt-item">Property Address: ' . htmlspecialchars($payment['address']) . '</div>
        <div class="receipt-item">Amount Paid: Rs. ' . number_format($payment['total_amount'] - $payment['remaining_amount'], 2) . '</div>
        <div class="receipt-item">Payment Type: ' . ucfirst($payment['payment_type']) . '</div>
        <div class="receipt-item">Status: ' . ucfirst($payment['status']) . '</div>';

if ($payment['payment_type'] == 'installment') {
    $html .= '
        <div class="receipt-item">Remaining Amount: Rs. ' . number_format($payment['remaining_amount'], 2) . '</div>';
    if ($payment['next_due_date']) {
        $html .= '
        <div class="receipt-item">Next Due Date: ' . date('d/m/Y', strtotime($payment['next_due_date'])) . '</div>';
    }
}

$html .= '
    </div>
</body>
</html>';

// Load HTML content
$dompdf->loadHtml($html);

// Set paper size and orientation
$dompdf->setPaper('A4', 'portrait');

// Render PDF
$dompdf->render();

// Output PDF
$dompdf->stream('Payment_Receipt_' . $payment_id . '.pdf', array('Attachment' => true));