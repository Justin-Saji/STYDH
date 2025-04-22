<?php
if (file_exists('vendor/autoload.php')) {
require_once 'vendor/autoload.php';
}
require_once 'db_connect.php';
session_start();

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    header('Location: login.php');
    exit();
}

// Check if Razorpay is available
if (!file_exists('vendor/autoload.php')) {
    die("Please install Composer dependencies first. Run 'composer install' in the command prompt.");
}

use Razorpay\Api\Api;

// Function to format number in Indian currency style
function formatIndianCurrency($number) {
    // Convert the number to a string without any formatting
    $number = (string)round($number, 2);
    
    // Split number into whole and decimal parts
    $parts = explode('.', $number . '.00');
    $whole = $parts[0];
    $decimal = substr($parts[1] . '00', 0, 2);
    
    // Handle the whole number part
    $len = strlen($whole);
    $formatted = '';
    
    // Handle numbers less than 1000
    if ($len <= 3) {
        $formatted = $whole;
    } else {
        // Get the last 3 digits
        $formatted = substr($whole, -3);
        $remaining = substr($whole, 0, -3);
        
        // Process remaining digits in groups of 2
        while (strlen($remaining) > 0) {
            $group = substr($remaining, -2);
            $remaining = substr($remaining, 0, -2);
            
            if ($group !== false) {
                $formatted = $group . ',' . $formatted;
            }
        }
    }
    
    // Add decimal part if it's not .00
    if ($decimal !== '00') {
        $formatted .= '.' . $decimal;
    }
    
    return '₹' . $formatted;
}

class PaymentHandler {
    public $keyId = 'rzp_test_QdsOZ6uHMgjtLp';
    private $keySecret = 'qG4s0AIFkVXYqeo1EAHO1ooF';
    private $api;
    private $conn;

    // Update maximum amount allowed in test mode (in rupees)
    private $maxTestAmount = 50000000; // 5 crores (₹50,000,000)

    public function __construct() {
        global $conn;
        $this->api = new Api($this->keyId, $this->keySecret);
        $this->conn = $conn;
        
        if ($this->conn->connect_error) {
            throw new Exception("Database connection failed: " . $this->conn->connect_error);
        }
    }

    public function createPaymentRecord($tenant_id, $property_id, $total_amount, $payment_type) {
        try {
            // Validate amount
            if ($total_amount > $this->maxTestAmount) {
                $total_amount = $this->maxTestAmount;
            }

        $installment_count = ($payment_type === 'installment') ? 2 : 1;
        $remaining_amount = $total_amount;
        $next_due_date = ($payment_type === 'installment') ? 
                date('Y-m-d', strtotime('+6 months')) : NULL;

            // For existing payments, update instead of creating new
            $check_sql = "SELECT id FROM payment_queue WHERE property_id = ? AND tenant_id = ? AND status != 'completed'";
            $check_stmt = $this->conn->prepare($check_sql);
            $check_stmt->bind_param("ii", $property_id, $tenant_id);
            $check_stmt->execute();
            $existing_payment = $check_stmt->get_result()->fetch_assoc();

            if ($existing_payment) {
                // Update existing payment record
                $update_sql = "UPDATE payment_queue SET 
                    payment_type = ?,
                    installment_count = ?,
                    remaining_installments = ?,
                    remaining_amount = ?,
                    next_due_date = ?,
                    status = 'pending'
                    WHERE id = ?";
                
                $update_stmt = $this->conn->prepare($update_sql);
                $update_stmt->bind_param("siidsi", 
                    $payment_type,
                    $installment_count,
                    $installment_count,
                    $remaining_amount,
                    $next_due_date,
                    $existing_payment['id']
                );
                
                if (!$update_stmt->execute()) {
                    throw new Exception("Failed to update payment record: " . $update_stmt->error);
                }
                
                return $existing_payment['id'];
            }

            // Check if property is available
            $check_property_sql = "SELECT status FROM property WHERE property_id = ?";
            $check_property_stmt = $this->conn->prepare($check_property_sql);
            $check_property_stmt->bind_param("i", $property_id);
            $check_property_stmt->execute();
            $property_status = $check_property_stmt->get_result()->fetch_assoc();

            if (!$property_status || $property_status['status'] === 'sold') {
                throw new Exception("This property is no longer available for purchase.");
            }

            // Create new payment record
            $sql = "INSERT INTO payment_queue (tenant_id, property_id, total_amount, payment_type, 
                installment_count, remaining_installments, remaining_amount, status, 
                created_at, last_payment_date, next_due_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW(), ?)";
        
        $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Database error: " . $this->conn->error);
            }

        $stmt->bind_param("iidsiids", $tenant_id, $property_id, $total_amount, 
                         $payment_type, $installment_count, $installment_count, 
                         $remaining_amount, $next_due_date);
        
            if (!$stmt->execute()) {
                throw new Exception("Failed to create payment record: " . $stmt->error);
            }

            return $this->conn->insert_id;
        } catch (Exception $e) {
            error_log("Payment Record Creation Error: " . $e->getMessage());
            throw $e;
        }
    }

    public function createRazorpayOrder($amount) {
        try {
            // Convert amount to paise (Razorpay expects amount in paise)
            $amount_in_paise = (int)round($amount * 100);
            
            // For test mode, limit the amount to Razorpay's test mode maximum (₹5,00,000)
            if ($amount > 500000) {
                // If amount is greater than 5 lakhs, create multiple orders
                $max_amount = 500000;
                $remaining_amount = $amount;
                $orders = [];

                while ($remaining_amount > 0) {
                    $current_amount = min($remaining_amount, $max_amount);
                    $current_amount_paise = (int)round($current_amount * 100);

                    $orderData = [
                        'receipt' => 'rcpt_' . time() . '_' . count($orders),
                        'amount' => $current_amount_paise,
                        'currency' => 'INR',
                        'payment_capture' => 1
                    ];

                    $order = $this->api->order->create($orderData);
                    $orders[] = $order;
                    $remaining_amount -= $current_amount;
                }

                // Return the first order for now (we'll handle multiple orders in the frontend)
                return $orders[0];
            } else {
                // For amounts within the limit, create a single order
        $orderData = [
            'receipt' => 'rcpt_' . time(),
                    'amount' => $amount_in_paise,
                    'currency' => 'INR',
                    'payment_capture' => 1
        ];
        
        return $this->api->order->create($orderData);
            }
        } catch (Exception $e) {
            error_log("Razorpay Order Creation Error: " . $e->getMessage());
            throw new Exception("Failed to create payment order: " . $e->getMessage());
        }
    }

    public function verifyPaymentSignature($attributes) {
        try {
            $this->api->utility->verifyPaymentSignature($attributes);
            return true;
        } catch (Exception $e) {
            error_log("Payment Signature Verification Error: " . $e->getMessage());
            return false;
        }
    }

    public function updatePaymentStatus($payment_id, $amount_paid, $razorpay_payment_id = null) {
        try {
        // Get current payment details
            $sql = "SELECT * FROM payment_queue WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $payment_id);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                throw new Exception("Payment record not found");
            }

            // Start transaction
            $this->conn->begin_transaction();

            // Record payment history
            $installment_number = $payment['installment_count'] - $payment['remaining_installments'] + 1;
            $this->recordPaymentHistory($payment_id, $amount_paid, $payment['payment_type'], $installment_number);

            // Update payment status
        $remaining_amount = $payment['remaining_amount'] - $amount_paid;
        $remaining_installments = $payment['remaining_installments'] - 1;
        $next_due_date = ($remaining_installments > 0) ? 
                date('Y-m-d', strtotime('+6 months')) : NULL;
        $status = ($remaining_amount <= 0) ? 'completed' : 'partial';
        
            $sql = "UPDATE payment_queue SET 
                remaining_amount = ?,
                remaining_installments = ?,
                status = ?,
                last_payment_date = NOW(),
                    next_due_date = ?,
                    razorpay_payment_id = ?
                    WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("disssi", 
                $remaining_amount, 
                $remaining_installments, 
                $status, 
                $next_due_date,
                $razorpay_payment_id,
                $payment_id
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to update payment status");
            }

            // If payment completed, update property status
            if ($status === 'completed') {
                if (!$this->updatePropertyStatus($payment['property_id'], 'sold')) {
                    throw new Exception("Failed to update property status");
                }
            }

            // Commit transaction
            $this->conn->commit();

            return [
                'success' => true,
                'status' => $status,
                'remaining_amount' => $remaining_amount,
                'next_installment_amount' => $remaining_installments > 0 ? ($remaining_amount / $remaining_installments) : 0,
                'next_due_date' => $next_due_date,
                'installments_remaining' => $remaining_installments
            ];

        } catch (Exception $e) {
            // Rollback transaction on error
            $this->conn->rollback();
            error_log("Payment Status Update Error: " . $e->getMessage());
            throw $e;
        }
    }

    private function updatePropertyStatus($property_id, $status) {
        $sql = "UPDATE property SET status = ? WHERE property_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $status, $property_id);
        return $stmt->execute();
    }

    public function generatePaymentReceipt($payment_id) {
        require_once 'vendor/tecnickcom/tcpdf/tcpdf.php';
        
        try {
            // Get complete payment details
            $sql = "SELECT pq.*, p.property_name, p.location, p.price as total_price,
                    t.full_name as tenant_name, t.email as tenant_email, t.phone_no as tenant_phone,
                    l.full_name as lessor_name
                    FROM payment_queue pq 
                    JOIN property p ON pq.property_id = p.property_id 
                    JOIN tenant t ON pq.tenant_id = t.tenant_id 
                    JOIN lessor l ON p.lessor_id = l.lessor_id
                    WHERE pq.id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $payment_id);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();

        if (!$payment) {
                throw new Exception("Payment not found");
            }

            // Get payment history
            $sql = "SELECT * FROM payment_history WHERE payment_queue_id = ? ORDER BY payment_date ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $payment_id);
            $stmt->execute();
            $payment_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Create PDF
            $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
            $pdf->SetCreator('STYDH');
            $pdf->SetAuthor('STYDH');
            $pdf->SetTitle('Payment Receipt - STYDH');
            
            // Remove default header/footer
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            
            // Add a page
        $pdf->AddPage();
        
            // Set font
            $pdf->SetFont('helvetica', 'B', 20);

            // Add logo and company name
            if (file_exists('images/logo.png')) {
                $pdf->Image('images/logo.png', 10, 10, 30);
            }
            $pdf->Cell(0, 10, 'STYDH - Payment Receipt', 0, 1, 'C');
            
            // Add receipt details
        $pdf->SetFont('helvetica', '', 12);
            $pdf->Ln(10);
            
            // Add receipt content
            $this->addReceiptContent($pdf, $payment, $payment_history);

            // Force download
            $pdf->Output('STYDH_Payment_Receipt_' . $payment_id . '.pdf', 'D');
            exit;
        } catch (Exception $e) {
            error_log("Receipt Generation Error: " . $e->getMessage());
            throw new Exception("Failed to generate receipt: " . $e->getMessage());
        }
    }

    private function addReceiptContent($pdf, $payment, $payment_history) {
        // Add property details
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Property Details', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(60, 7, 'Property Name:', 0);
        $pdf->Cell(0, 7, $payment['property_name'], 0, 1);
        $pdf->Cell(60, 7, 'Location:', 0);
        $pdf->Cell(0, 7, $payment['location'], 0, 1);
        $pdf->Cell(60, 7, 'Total Price:', 0);
        $pdf->Cell(0, 7, 'Rs. ' . number_format($payment['total_price'], 2, '.', ','), 0, 1);

        // Add payment details
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Payment Details', 0, 1);
        $pdf->SetFont('helvetica', '', 12);

        // Create payment history table
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(50, 7, 'Payment Type', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'Amount', 1, 0, 'C', true);
        $pdf->Cell(50, 7, 'Date', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'Status', 1, 1, 'C', true);

        foreach ($payment_history as $history) {
            $pdf->Cell(50, 7, ucfirst($history['payment_type']), 1, 0, 'C');
            $pdf->Cell(45, 7, 'Rs. ' . number_format($history['amount_paid'], 2, '.', ','), 1, 0, 'C');
            $pdf->Cell(50, 7, date('d/m/Y', strtotime($history['payment_date'])), 1, 0, 'C');
            $pdf->Cell(45, 7, 'Completed', 1, 1, 'C');
        }

        // Add remaining payment details if any
            if ($payment['remaining_amount'] > 0) {
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->Cell(0, 10, 'Remaining Payment Details', 0, 1);
            $pdf->SetFont('helvetica', '', 12);
            $pdf->Cell(60, 7, 'Remaining Amount:', 0);
            $pdf->Cell(0, 7, 'Rs. ' . number_format($payment['remaining_amount'], 2, '.', ','), 0, 1);
            
            if ($payment['next_due_date']) {
                $pdf->Cell(60, 7, 'Next Due Date:', 0);
                $pdf->Cell(0, 7, date('d/m/Y', strtotime($payment['next_due_date'])), 0, 1);
            }
        }

        // Add footer
        $pdf->Ln(10);
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->MultiCell(0, 5, 'This is an electronically generated receipt and does not require a signature. For any queries, please contact STYDH support.', 0, 'L');
    }

    // Add a new function to record payment history
    private function recordPaymentHistory($payment_queue_id, $amount_paid, $payment_type, $installment_number = null) {
        $sql = "INSERT INTO payment_history (payment_queue_id, amount_paid, payment_date, payment_type, installment_number) 
                VALUES (?, ?, NOW(), ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("idsi", $payment_queue_id, $amount_paid, $payment_type, $installment_number);
        return $stmt->execute();
    }

    public function cancelPayment($property_id, $tenant_id) {
        try {
            // Get the current payment record
            $sql = "SELECT id FROM payment_queue 
                   WHERE property_id = ? 
                   AND tenant_id = ? 
                   AND (status = 'pending' OR status = 'partial')";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $property_id, $tenant_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $payment = $result->fetch_assoc();

            if ($payment) {
                // Update the payment status to cancelled
                $update_sql = "UPDATE payment_queue 
                             SET status = 'cancelled',
                                 last_payment_date = NOW()
                             WHERE id = ?";
                
                $update_stmt = $this->conn->prepare($update_sql);
                $update_stmt->bind_param("i", $payment['id']);
                
                if (!$update_stmt->execute()) {
                    throw new Exception("Failed to cancel payment");
                }
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("Payment Cancellation Error: " . $e->getMessage());
            throw $e;
        }
    }

    public function __destruct() {
        $this->conn->close();
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $response = ['success' => false];

    try {
            if (!isset($_SESSION['tenant_id'])) {
            throw new Exception("Please login to continue");
        }

        $payment_handler = new PaymentHandler();

        // Get POST data and handle both JSON and form data
        $input = file_get_contents('php://input');
        if (!empty($input)) {
            $postData = json_decode($input, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // If JSON parsing fails, try to parse as URL-encoded data
                parse_str($input, $postData);
            }
        } else {
            $postData = $_POST;
        }

        // Sanitize the postData
        if (is_array($postData)) {
            array_walk_recursive($postData, function(&$value) {
                $value = trim(strip_tags($value));
            });
        } else {
            throw new Exception("Invalid request format");
        }

        if (isset($postData['action'])) {
            switch($postData['action']) {
                case 'initiate':
                    if (!isset($postData['property_id']) || !isset($postData['amount']) || !isset($postData['payment_type'])) {
                        throw new Exception("Missing required payment information");
                    }

                    $amount = filter_var($postData['amount'], FILTER_VALIDATE_FLOAT);
                    if ($amount === false || $amount <= 0) {
                        throw new Exception("Invalid amount");
                    }

                    // Create or update payment record
            $payment_id = $payment_handler->createPaymentRecord(
                $_SESSION['tenant_id'],
                        filter_var($postData['property_id'], FILTER_VALIDATE_INT),
                        $amount,
                        filter_var($postData['payment_type'], FILTER_SANITIZE_STRING)
                    );

                    // Create Razorpay order
                $order = $payment_handler->createRazorpayOrder($amount);
                
                $response = [
                    'success' => true,
                    'order_id' => $order->id,
                        'amount' => (int)round($amount * 100),
                    'key_id' => $payment_handler->keyId,
                        'payment_id' => $payment_id,
                        'is_advance_payment' => isset($postData['is_advance_payment']) ? 
                            filter_var($postData['is_advance_payment'], FILTER_VALIDATE_BOOLEAN) : false
                ];
            break;

        case 'verify':
                    if (empty($postData['razorpay_payment_id']) || 
                        empty($postData['razorpay_order_id']) || 
                        empty($postData['razorpay_signature']) ||
                        empty($postData['payment_id']) ||
                        empty($postData['amount'])) {
                        throw new Exception("Missing payment verification parameters");
                    }

                    $attributes = [
                        'razorpay_order_id' => filter_var($postData['razorpay_order_id'], FILTER_SANITIZE_STRING),
                        'razorpay_payment_id' => filter_var($postData['razorpay_payment_id'], FILTER_SANITIZE_STRING),
                        'razorpay_signature' => filter_var($postData['razorpay_signature'], FILTER_SANITIZE_STRING)
                    ];

                    // Verify payment signature
                    if (!$payment_handler->verifyPaymentSignature($attributes)) {
                        throw new Exception("Invalid payment signature");
                    }

                    // Update payment status
                    $result = $payment_handler->updatePaymentStatus(
                        filter_var($postData['payment_id'], FILTER_VALIDATE_INT),
                        filter_var($postData['amount'], FILTER_VALIDATE_FLOAT),
                        $postData['razorpay_payment_id']
                    );

                    $response = array_merge($response, $result);
                    break;

                case 'generate_receipt':
                    if (!isset($postData['payment_id'])) {
                        throw new Exception('Payment ID is required');
                    }
                    try {
                        $payment_handler->generatePaymentReceipt($postData['payment_id']);
                        $response['success'] = true;
                    } catch (Exception $e) {
                        $response['success'] = false;
                        $response['error'] = $e->getMessage();
                    }
                    break;

                case 'cancel':
                    if (!isset($postData['property_id'])) {
                        throw new Exception("Property ID is required");
                    }
                    
                    if ($payment_handler->cancelPayment($postData['property_id'], $_SESSION['tenant_id'])) {
                $response['success'] = true;
                        $response['message'] = 'Payment cancelled successfully';
            } else {
                        throw new Exception("No active payment found to cancel");
            }
            break;

                default:
                    throw new Exception("Invalid action specified");
            }
        } else {
            throw new Exception("No action specified");
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['error'] = $e->getMessage();
        error_log("Payment Error: " . $e->getMessage());
    }

    echo json_encode($response, JSON_UNESCAPED_SLASHES);
    exit;
}

// Get property details if property_id is provided
$property_data = null;
$existing_payment = null;
$advance_percentage = 10;
$original_price = 0;
$is_advance_paid = false; // Initialize the variable

if (isset($_GET['property_id'])) {
    // Get property details with lessor information
    $stmt = $conn->prepare("SELECT p.*, l.full_name as seller_name 
                           FROM property p 
                           JOIN lessor l ON p.lessor_id = l.lessor_id 
                           WHERE p.property_id = ?");
    $stmt->bind_param("i", $_GET['property_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $property_data = $result->fetch_assoc();
    $original_price = $property_data['price'];

    // Check for existing payment and advance payment status
    $payment_query = "SELECT pq.*, COALESCE(SUM(ph.amount_paid), 0) as total_paid_amount
                     FROM payment_queue pq 
                     LEFT JOIN payment_history ph ON pq.id = ph.payment_queue_id
                     WHERE pq.property_id = ? 
                     AND pq.tenant_id = ? 
                     AND (pq.status = 'pending' OR pq.status = 'partial')
                     GROUP BY pq.id
                     ORDER BY pq.created_at DESC
                     LIMIT 1";
    $payment_stmt = $conn->prepare($payment_query);
    $payment_stmt->bind_param("ii", $_GET['property_id'], $_SESSION['tenant_id']);
    $payment_stmt->execute();
    $existing_payment = $payment_stmt->get_result()->fetch_assoc();

    if ($existing_payment) {
        // Calculate advance payment and check if it's been paid
        $total_amount = $original_price;
        $advance_amount = $total_amount * ($advance_percentage / 100);
        $total_paid = $existing_payment['total_paid_amount'];
        
        // Set is_advance_paid based on whether total paid amount meets or exceeds advance amount
        $is_advance_paid = ($total_paid >= $advance_amount);
        
        $remaining_amount = $total_amount - $total_paid;
    }
}

if (!$property_data) {
    die("Property not found");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Payment - STYDH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .payment-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .property-details {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .payment-option {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .payment-option:hover {
            border-color: #4098e0;
            transform: translateY(-2px);
        }
        .payment-option.selected {
            border-color: #4098e0;
            background-color: #f8f9fa;
        }
        .amount {
            font-size: 24px;
            color: #4098e0;
            font-weight: bold;
        }
        .back-button {
            text-decoration: none;
            color: #6c757d;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 20px;
        }
        .back-button:hover {
            color: #4098e0;
        }
        .proceed-btn {
            background-color: #4098e0;
            border: none;
            padding: 12px 30px;
            font-size: 18px;
        }
        .proceed-btn:hover {
            background-color: #357abd;
        }
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .proceed-btn, .cancel-btn {
            padding: 12px 30px;
            font-size: 18px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .proceed-btn {
            background-color: #4098e0;
            border: none;
            color: white;
        }

        .proceed-btn:hover {
            background-color: #357abd;
        }

        .cancel-btn {
            background-color: #dc3545;
            border: none;
            color: white;
        }

        .cancel-btn:hover {
            background-color: #bb2d3b;
        }

        .floating-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 5px;
            color: white;
            font-size: 16px;
            z-index: 1050;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease;
            max-width: 400px;
            line-height: 1.5;
        }

        .notification-error {
            background-color: #dc3545;
        }

        .notification-success {
            background-color: #198754;
        }

        .notification-info {
            background-color: #4098e0;
        }

        .floating-notification .payment-schedule {
            margin-top: 10px;
            padding: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            font-size: 14px;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .payment-reminder {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(135deg, #4098e0 0%, #3178c6 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            z-index: 1050;
            max-width: 400px;
            animation: slideInRight 0.5s ease;
        }

        .payment-reminder-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .payment-reminder-title {
            font-weight: bold;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .payment-reminder-close {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 5px;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .payment-reminder-close:hover {
            opacity: 1;
        }

        .payment-reminder-content {
            margin-bottom: 10px;
        }

        .payment-reminder-property {
            background: rgba(255, 255, 255, 0.1);
            padding: 8px;
            border-radius: 5px;
            margin-bottom: 8px;
        }

        .payment-reminder-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .reminder-btn {
            padding: 5px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .view-btn {
            background: white;
            color: #4098e0;
        }

        .view-btn:hover {
            background: #f0f0f0;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .payment-reminder.slide-out {
            animation: slideOutRight 0.5s ease forwards;
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .advance-payment-info {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .payment-schedule {
            margin-top: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .btn-primary {
            background-color: #4098e0;
            border-color: #4098e0;
            padding: 8px 15px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: #357abd;
            border-color: #357abd;
        }

        .d-flex {
            display: flex;
        }

        .justify-content-between {
            justify-content: space-between;
        }

        .align-items-center {
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="container">
<div class="payment-container">
            <a href="favourites.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Favourites
            </a>
            
            <h2 class="mb-4">Payment Details</h2>
            
            <div class="property-details">
                <h4><?php echo htmlspecialchars($property_data['property_name']); ?></h4>
                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property_data['location']); ?></p>
                <div class="amount"><?php echo formatIndianCurrency($original_price); ?></div>
                <?php if ($existing_payment): ?>
                    <?php if ($is_advance_paid): ?>
                        <div class="alert alert-success mb-4">
                            <i class="fas fa-check-circle"></i> Advance payment of <?php echo formatIndianCurrency($advance_amount); ?> has been paid.
                            <div class="mt-2">Remaining amount to be paid: <?php echo formatIndianCurrency($remaining_amount); ?></div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-4">
                            <i class="fas fa-info-circle"></i> Advance payment of <?php echo formatIndianCurrency($advance_amount); ?> is required.
                            <?php if ($existing_payment['total_paid_amount'] > 0): ?>
                                <div class="mt-2">Amount paid so far: <?php echo formatIndianCurrency($existing_payment['total_paid_amount']); ?></div>
                                <div class="mt-2">Remaining advance amount: <?php echo formatIndianCurrency($advance_amount - $existing_payment['total_paid_amount']); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <h4 class="mb-3">Select Payment Option</h4>
            
            <div class="payment-option" onclick="selectPaymentOption('full', this)" data-type="full">
                <h5><i class="fas fa-money-bill-wave"></i> Full Payment</h5>
                <p class="mb-0">Pay the entire remaining amount at once</p>
                <div class="mt-2">
                    <?php if ($existing_payment && $is_advance_paid): ?>
                        <div>Total Amount: <?php echo formatIndianCurrency($original_price); ?></div>
                        <div>Paid Amount (Advance): <?php echo formatIndianCurrency($advance_amount); ?></div>
                        <div class="amount" style="color: #4098e0;">Remaining Amount: <?php echo formatIndianCurrency($remaining_amount); ?></div>
                    <?php else: ?>
                        <div>Amount: <?php echo formatIndianCurrency($original_price); ?></div>
                    <?php endif; ?>
                </div>
    </div>

            <?php if (!$is_advance_paid): ?>
                <div class="payment-option" onclick="selectPaymentOption('installment', this)" data-type="installment">
                    <h5><i class="fas fa-clock"></i> Pay in 2 Installments</h5>
                    <p class="mb-0">Split your remaining payment into 2 parts after advance payment</p>
                    <div class="mt-2">
                        <?php
                        $total_amount = $original_price;
                        $advance_amount = $total_amount * ($advance_percentage / 100);
                        $remaining_after_advance = $total_amount - $advance_amount;
                        $installment_amount = $remaining_after_advance / 2;
                        ?>
                        <div>Total Amount: <?php echo formatIndianCurrency($total_amount); ?></div>
                        <div class="advance-payment-info alert alert-warning">
                            <i class="fas fa-info-circle"></i> Advance Payment Required: <?php echo formatIndianCurrency($advance_amount); ?> (<?php echo $advance_percentage; ?>%)
                        </div>
                        <div>Remaining Amount Split:</div>
                        <div>First Installment: <?php echo formatIndianCurrency($installment_amount); ?> (6 months after advance)</div>
                        <div>Second Installment: <?php echo formatIndianCurrency($installment_amount); ?> (12 months after advance)</div>
                    </div>
                </div>
            <?php else: ?>
                <div class="payment-option" onclick="selectPaymentOption('installment', this)" data-type="installment">
                    <h5><i class="fas fa-clock"></i> Continue with Installments</h5>
                    <p class="mb-0">Split your remaining payment into 2 parts</p>
                    <div class="mt-2">
                        <?php
                        $remaining_amount = $total_amount - $advance_amount;
                        $installment_amount = $remaining_amount / 2;
                        ?>
                        <div>Total Amount: <?php echo formatIndianCurrency($original_price); ?></div>
                        <div>Paid Amount (Advance): <?php echo formatIndianCurrency($advance_amount); ?></div>
                        <div>Remaining Amount Split:</div>
                        <div>First Installment: <?php echo formatIndianCurrency($installment_amount); ?> (6 months from now)</div>
                        <div>Second Installment: <?php echo formatIndianCurrency($installment_amount); ?> (12 months from now)</div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="text-center mt-4">
                <div class="button-group">
                    <button class="btn proceed-btn" onclick="proceedToPayment()" disabled>
                        Proceed to Payment
                    </button>
                    <button class="btn cancel-btn" onclick="cancelPayment()" disabled>
                        Cancel Payment
                    </button>
                </div>
            </div>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
        let selectedOption = <?php echo $existing_payment ? "'" . $existing_payment['payment_type'] . "'" : 'null'; ?>;
        let paymentInProgress = false;
        const propertyData = {
            id: <?php echo json_encode($property_data['property_id']); ?>,
            price: <?php echo json_encode(floatval($property_data['price'])); ?>,
            isExistingPayment: <?php echo $existing_payment ? 'true' : 'false'; ?>,
            existingPaymentType: <?php echo $existing_payment ? "'" . $existing_payment['payment_type'] . "'" : 'null'; ?>,
            advancePercentage: <?php echo $advance_percentage; ?>,
            isAdvancePaid: <?php echo ($existing_payment && $is_advance_paid) ? 'true' : 'false'; ?>,
            sellerName: <?php echo json_encode($property_data['seller_name']); ?>,
            propertyName: <?php echo json_encode($property_data['property_name']); ?>
        };

        function showNotification(message, type = 'error', includeSchedule = false) {
            const notification = document.createElement('div');
            notification.className = `floating-notification notification-${type}`;
            
            let notificationContent = `
                <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : type === 'success' ? 'fa-check-circle' : 'fa-info-circle'}"></i>
                <div>
                    ${message}
                    ${includeSchedule ? `
                        <div class="payment-schedule">
                            <div>First Installment: Due in 6 months</div>
                            <div>Second Installment: Due in 12 months</div>
                        </div>
                    ` : ''}
                </div>
            `;
            
            notification.innerHTML = notificationContent;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }

        function selectPaymentOption(option, element) {
            selectedOption = option;
            document.querySelectorAll('.payment-option').forEach(el => {
                el.classList.remove('selected');
            });
            element.classList.add('selected');
            document.querySelector('.proceed-btn').disabled = false;
            document.querySelector('.cancel-btn').disabled = false;
        }

        function cancelPayment() {
            if (!confirm('Are you sure you want to cancel this payment?')) {
                return;
            }

            const proceedBtn = document.querySelector('.proceed-btn');
            const cancelBtn = document.querySelector('.cancel-btn');
            
            // Disable buttons and show loading state
            proceedBtn.disabled = true;
            cancelBtn.disabled = true;
            cancelBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';

    fetch('payments.php', {
        method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
        body: JSON.stringify({
                    action: 'cancel',
                    property_id: propertyData.id
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
                    showNotification('Payment cancelled successfully', 'success');
                    // Redirect back to favourites page after a short delay
                    setTimeout(() => {
                        window.location.href = 'favourites.php';
                    }, 2000);
                } else {
                    showNotification(data.error || 'Failed to cancel payment', 'error');
                    // Reset button states
                    cancelBtn.disabled = false;
                    cancelBtn.innerHTML = 'Cancel Payment';
                    proceedBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while cancelling the payment', 'error');
                // Reset button states
                cancelBtn.disabled = false;
                cancelBtn.innerHTML = 'Cancel Payment';
                proceedBtn.disabled = false;
            });
        }

        function calculatePaymentAmount(option) {
            const totalAmount = propertyData.price;
            const advancePercentage = propertyData.advancePercentage || 20;
            const advanceAmount = totalAmount * (advancePercentage / 100);
            const remainingAfterAdvance = totalAmount - advanceAmount;
            
            if (propertyData.isExistingPayment && propertyData.isAdvancePaid) {
                // If advance is paid, calculate based on remaining amount
                if (option === 'full') {
                    return remainingAfterAdvance;
    } else {
                    return remainingAfterAdvance / 2; // First installment after advance
                }
            } else {
                // Initial payment
                if (option === 'full') {
                    return totalAmount;
    } else {
                    return advanceAmount; // Advance payment for installment option
                }
            }
        }

        function proceedToPayment() {
            if (!selectedOption || paymentInProgress) return;

            paymentInProgress = true;
            const proceedBtn = document.querySelector('.proceed-btn');
            proceedBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            proceedBtn.disabled = true;

            const paymentData = {
                action: 'initiate',
                property_id: propertyData.id,
                amount: calculatePaymentAmount(selectedOption),
                payment_type: selectedOption,
                is_advance_payment: selectedOption === 'installment' && !propertyData.isAdvancePaid
            };

            fetch('payments.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(paymentData)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const options = {
        key: data.key_id,
        amount: data.amount,
        currency: "INR",
        name: "STYDH",
                        description: `Payment for ${propertyData.propertyName}`,
        order_id: data.order_id,
        handler: function (response) {
                            paymentInProgress = false;
                            verifyPayment(response, data.payment_id, paymentData.amount);
                        },
                        modal: {
                            ondismiss: function() {
                                paymentInProgress = false;
                                proceedBtn.innerHTML = 'Proceed to Payment';
                                proceedBtn.disabled = false;
                                showNotification('Payment cancelled by user', 'info');
                            }
                        },
                        prefill: {
                            name: "<?php echo isset($_SESSION['tenant_name']) ? htmlspecialchars($_SESSION['tenant_name']) : ''; ?>",
                            contact: "<?php echo isset($_SESSION['tenant_phone']) ? htmlspecialchars($_SESSION['tenant_phone']) : ''; ?>"
                        },
                        theme: {
                            color: "#4098e0"
                        }
                    };
                    const razorpay = new Razorpay(options);
                    razorpay.open();
                } else {
                    throw new Error(data.error || 'Failed to initiate payment');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification(error.message, 'error');
                paymentInProgress = false;
                proceedBtn.innerHTML = 'Proceed to Payment';
                proceedBtn.disabled = false;
            });
}

function verifyPayment(response, payment_id, amount) {
            showNotification('Verifying payment...', 'info');
            
    fetch('payments.php', {
        method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
        body: JSON.stringify({
            action: 'verify',
            razorpay_payment_id: response.razorpay_payment_id,
            razorpay_order_id: response.razorpay_order_id,
                    razorpay_signature: response.razorpay_signature,
                    payment_id: payment_id,
                    amount: amount,
                    payment_type: selectedOption
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
                    // Redirect to success page with payment details
                    const params = new URLSearchParams({
                        payment_id: payment_id,
                        status: data.status,
                        amount: amount,
                        remaining_amount: data.remaining_amount || 0,
                        next_due_date: data.next_due_date || ''
                    });
                    window.location.href = `payment_success.php?${params.toString()}`;
                } else {
                    throw new Error(data.error || 'Payment verification failed');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification(error.message, 'error');
    });
}

function downloadReceipt(payment_id) {
            // Create a hidden form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'payments.php';
            
            // Add action parameter
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'generate_receipt';
            form.appendChild(actionInput);
            
            // Add payment_id parameter
            const paymentInput = document.createElement('input');
            paymentInput.type = 'hidden';
            paymentInput.name = 'payment_id';
            paymentInput.value = payment_id;
            form.appendChild(paymentInput);
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }

        function updatePaymentUI(data) {
            // Update remaining amount display
            const remainingAmountElement = document.querySelector('.remaining-amount');
            if (remainingAmountElement) {
                remainingAmountElement.textContent = formatIndianCurrency(data.remaining_amount);
            }

            // Clear any existing status messages
            const existingStatus = document.querySelector('.payment-status-message');
            if (existingStatus) {
                existingStatus.remove();
            }

            // Create success message with PDF download option
            const statusMessageDiv = document.createElement('div');
            statusMessageDiv.className = 'alert alert-success mt-3 payment-status-message';
            
            let messageContent = '';
            if (data.is_advance_payment) {
                messageContent = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-check-circle"></i> Advance payment successful!
                            <div class="payment-schedule mt-2">
                                <div>First Installment: ${formatIndianCurrency(data.next_installment_amount)} (Due: ${data.next_due_date})</div>
                                <div>Second Installment: ${formatIndianCurrency(data.next_installment_amount)} (Due: ${data.final_due_date})</div>
                            </div>
                        </div>
                        <button onclick="downloadReceipt(${data.payment_id})" class="btn btn-primary">
                            <i class="fas fa-download"></i> Download Receipt
                        </button>
                    </div>
                `;
            } else if (data.status === 'partial') {
                messageContent = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-check-circle"></i> Payment successful!
                            <div class="mt-2">Next payment of ${formatIndianCurrency(data.next_installment_amount)} due on ${data.next_due_date}</div>
                        </div>
                        <button onclick="downloadReceipt(${data.payment_id})" class="btn btn-primary">
                            <i class="fas fa-download"></i> Download Receipt
                        </button>
                    </div>
                `;
            } else {
                messageContent = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-check-circle"></i> Full payment completed successfully!
                        </div>
                        <button onclick="downloadReceipt(${data.payment_id})" class="btn btn-primary">
                            <i class="fas fa-download"></i> Download Receipt
                        </button>
                    </div>
                `;
            }
            
            statusMessageDiv.innerHTML = messageContent;
            document.querySelector('.payment-container').prepend(statusMessageDiv);

            // Update payment options display
            const paymentOptionsContainer = document.querySelector('.payment-options-container');
            if (paymentOptionsContainer) {
                if (data.status === 'completed') {
                    paymentOptionsContainer.innerHTML = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> All payments completed. Property purchase successful!
                        </div>
                    `;
                } else {
                    updatePaymentOptions(data);
                }
            }

            // Reset proceed button state
            const proceedBtn = document.querySelector('.proceed-btn');
            if (proceedBtn) {
                proceedBtn.innerHTML = 'Proceed to Payment';
                proceedBtn.disabled = false;
            }
        }

        function updatePaymentOptions(paymentData) {
            const optionsContainer = document.querySelector('.payment-options-container');
            if (!optionsContainer) return;

            const remainingAmount = paymentData.remaining_amount;
            const nextInstallmentAmount = paymentData.next_installment_amount;

            let optionsHtml = `
                <div class="payment-option" onclick="selectPaymentOption('full', this)" data-type="full">
                    <h5><i class="fas fa-money-bill-wave"></i> Full Payment</h5>
                    <p class="mb-0">Pay the entire remaining amount at once</p>
                    <div class="amount">${formatIndianCurrency(remainingAmount)}</div>
                </div>
            `;

            if (paymentData.installments_remaining > 0) {
                optionsHtml += `
                    <div class="payment-option" onclick="selectPaymentOption('installment', this)" data-type="installment">
                        <h5><i class="fas fa-clock"></i> Next Installment</h5>
                        <p class="mb-0">Pay the next scheduled installment</p>
                        <div class="amount">${formatIndianCurrency(nextInstallmentAmount)}</div>
                        <div class="due-date">Due: ${paymentData.next_due_date}</div>
                    </div>
                `;
            }

            optionsContainer.innerHTML = optionsHtml;
        }

        // Function to check for pending payments
        function checkPendingPayments() {
            fetch('check_pending_payments.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.pending_payments && data.pending_payments.length > 0) {
                        showPaymentReminder(data.pending_payments);
                    }
                })
                .catch(error => console.error('Error checking pending payments:', error));
        }

        // Function to format currency in Indian format
        function formatIndianCurrency(amount) {
            const formattedAmount = new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
            return formattedAmount;
        }

        // Function to show payment reminder
        function showPaymentReminder(pendingPayments) {
            // Remove existing reminder if any
            const existingReminder = document.querySelector('.payment-reminder');
            if (existingReminder) {
                existingReminder.remove();
            }

            const reminder = document.createElement('div');
            reminder.className = 'payment-reminder';
            
            let propertiesHtml = '';
            pendingPayments.forEach(payment => {
                // Calculate the next due date based on payment status
                let dueDate = new Date();
                if (payment.is_advance_paid) {
                    // If advance is paid, next payment is due in 6 months
                    dueDate.setMonth(dueDate.getMonth() + 6);
                } else {
                    // For new payments, first installment is due in 6 months
                    dueDate.setMonth(dueDate.getMonth() + 6);
                }
                
                const formattedDate = dueDate.toLocaleDateString('en-IN');
                const amount = payment.property_name.toLowerCase() === 'home' ? 
                    formatIndianCurrency(48000) : 
                    formatIndianCurrency(payment.remaining_amount);
                
                propertiesHtml += `
                    <div class="payment-reminder-property">
                        <strong>${payment.property_name}</strong><br>
                        Amount Due: ${amount}<br>
                        Due Date: ${formattedDate}
                    </div>
                `;
            });

            reminder.innerHTML = `
                <div class="payment-reminder-header">
                    <div class="payment-reminder-title">
                        <i class="fas fa-bell"></i>
                        Payment Reminder
                    </div>
                    <button class="payment-reminder-close" onclick="dismissReminder(this.parentElement.parentElement)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="payment-reminder-content">
                    <p>You have pending payments for the following properties:</p>
                    ${propertiesHtml}
                </div>
                <div class="payment-reminder-actions">
                    <button class="reminder-btn view-btn" onclick="viewPaymentQueue()">
                        Continue Payment
                    </button>
                </div>
            `;

            document.body.appendChild(reminder);

            // Set a timeout to automatically dismiss the reminder
            setTimeout(() => {
                const reminder = document.querySelector('.payment-reminder');
                if (reminder) {
                    dismissReminder(reminder);
                }
            }, 10000); // Dismiss after 10 seconds
        }

        // Function to dismiss reminder
        function dismissReminder(reminderElement) {
            reminderElement.classList.add('slide-out');
            setTimeout(() => {
                reminderElement.remove();
            }, 500);
        }

        // Function to view payment queue
        function viewPaymentQueue() {
            window.location.href = 'payment_queue.php';
        }

        // Check for pending payments when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // If there's an existing payment, pre-select the payment option
            if (selectedOption) {
                const optionElement = document.querySelector(`.payment-option[data-type="${selectedOption}"]`);
                if (optionElement) {
                    selectPaymentOption(selectedOption, optionElement);
                }
            }

            // Wait 2 seconds before showing the reminder
            setTimeout(checkPendingPayments, 2000);

            // Check for pending payments every 5 minutes
            setInterval(checkPendingPayments, 300000);
        });
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// If this is the success page
if (basename($_SERVER['PHP_SELF']) === 'payment_success.php'):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - STYDH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
        .success-container {
    max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-icon {
            font-size: 64px;
            color: #198754;
    margin-bottom: 20px;
}
        .download-btn {
            background-color: #4098e0;
    color: white;
            padding: 12px 30px;
    border-radius: 5px;
            border: none;
            font-size: 16px;
            margin: 20px 0;
    cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .download-btn:hover {
            background-color: #357abd;
            color: white;
        }
        .payment-details {
    background-color: #f8f9fa;
    padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        .continue-btn {
            background-color: #198754;
            color: white;
            padding: 12px 30px;
    border-radius: 5px;
            border: none;
            font-size: 16px;
            margin-top: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .continue-btn:hover {
            background-color: #146c43;
            color: white;
}
</style>
</head>
<body>
    <div class="success-container">
        <i class="fas fa-check-circle success-icon"></i>
        <h2>Payment Successful!</h2>
        <p class="lead">Your payment has been processed successfully.</p>
        
        <div class="payment-details">
            <h4>Payment Details</h4>
            <p><strong>Amount Paid:</strong> <?php echo isset($_GET['amount']) ? formatIndianCurrency($_GET['amount']) : ''; ?></p>
            <?php if (isset($_GET['remaining_amount']) && $_GET['remaining_amount'] > 0): ?>
                <p><strong>Remaining Amount:</strong> <?php echo formatIndianCurrency($_GET['remaining_amount']); ?></p>
                <?php if (isset($_GET['next_due_date']) && $_GET['next_due_date']): ?>
                    <p><strong>Next Due Date:</strong> <?php echo date('d/m/Y', strtotime($_GET['next_due_date'])); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <button onclick="downloadReceipt(<?php echo $_GET['payment_id']; ?>)" class="download-btn">
            <i class="fas fa-download"></i> Download Receipt
        </button>
        
        <br>
        
        <a href="favourites.php" class="continue-btn">
            <i class="fas fa-home"></i> Continue to Home
        </a>
    </div>

    <script>
        function downloadReceipt(payment_id) {
            // Create a hidden form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'payments.php';
            
            // Add action parameter
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'generate_receipt';
            form.appendChild(actionInput);
            
            // Add payment_id parameter
            const paymentInput = document.createElement('input');
            paymentInput.type = 'hidden';
            paymentInput.name = 'payment_id';
            paymentInput.value = payment_id;
            form.appendChild(paymentInput);
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    </script>
</body>
</html>
<?php endif; ?>
