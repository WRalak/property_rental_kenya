<?php
// mpesa/callback.php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get callback data
$callbackJSONData = file_get_contents('php://input');
$callbackData = json_decode($callbackJSONData, true);

// Log callback for debugging
$logFile = fopen("mpesa_callback.log", "a");
fwrite($logFile, date("Y-m-d H:i:s") . " - " . $callbackJSONData . "\n");
fclose($logFile);

// Process the callback
if (isset($callbackData['Body']['stkCallback'])) {
    $result = $callbackData['Body']['stkCallback'];
    $checkout_id = $result['CheckoutRequestID'];
    $result_code = $result['ResultCode'];
    $result_desc = $result['ResultDesc'];
    
    if ($result_code == 0) {
        // Successful payment
        $metadata = $result['CallbackMetadata']['Item'];
        
        $amount = '';
        $mpesa_receipt = '';
        $phone = '';
        
        foreach ($metadata as $item) {
            if ($item['Name'] == 'Amount') {
                $amount = $item['Value'];
            } elseif ($item['Name'] == 'MpesaReceiptNumber') {
                $mpesa_receipt = $item['Value'];
            } elseif ($item['Name'] == 'PhoneNumber') {
                $phone = $item['Value'];
            }
        }
        
        // Extract user_id from AccountReference (stored in initial request)
        $account_ref = $result['AccountReference'];
        $user_id = str_replace('AgentReg', '', $account_ref);
        
        // Update payment record
        $query = "UPDATE payments SET 
                  status = 'completed',
                  transaction_code = ?,
                  mpesa_receipt = ?,
                  payment_date = NOW(),
                  expiry_date = DATE_ADD(NOW(), INTERVAL 1 YEAR)
                  WHERE user_id = ? AND status = 'pending'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$mpesa_receipt, $mpesa_receipt, $user_id]);
        
        // Update user status
        $query = "UPDATE users SET status = 'active' WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
        
        // Update agent application
        $query = "UPDATE agent_applications SET status = 'approved' WHERE user_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
        
    } else {
        // Failed payment
        $account_ref = $result['AccountReference'];
        $user_id = str_replace('AgentReg', '', $account_ref);
        
        $query = "UPDATE payments SET status = 'failed' WHERE user_id = ? AND status = 'pending'";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
    }
}

// Return response to Safaricom
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
?>