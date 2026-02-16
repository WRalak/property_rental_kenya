<?php
// agent/register.php
require_once '../config/database.php';
require_once '../config/config.php';

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['step']) && $_POST['step'] == '1') {
        // Step 1: Basic registration
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // Check if user exists
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        
        if ($check->rowCount() > 0) {
            $error = "Email already registered";
        } else {
            // Insert user
            $query = "INSERT INTO users (name, email, phone, password, role, status) 
                      VALUES (?, ?, ?, ?, 'agent', 'pending')";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$name, $email, $phone, $password])) {
                $_SESSION['temp_user_id'] = $db->lastInsertId();
                header("Location: register.php?step=2");
                exit();
            }
        }
    } elseif (isset($_POST['step']) && $_POST['step'] == '2') {
        // Step 2: Agent application
        $user_id = $_SESSION['temp_user_id'];
        $business_name = $_POST['business_name'];
        $id_number = $_POST['id_number'];
        $kra_pin = $_POST['kra_pin'];
        $business_reg = $_POST['business_reg'];
        $address = $_POST['address'];
        
        $query = "INSERT INTO agent_applications (user_id, business_name, id_number, kra_pin, 
                  business_registration, physical_address) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$user_id, $business_name, $id_number, $kra_pin, $business_reg, $address])) {
            header("Location: register.php?step=3");
            exit();
        }
    } elseif (isset($_POST['step']) && $_POST['step'] == '3') {
        // Step 3: Payment
        $user_id = $_SESSION['temp_user_id'];
        $phone = $_POST['phone'];
        $amount = 1000; // Agent registration fee
        
        // Initiate M-Pesa STK Push
        $result = initiateMpesaPayment($phone, $amount, $user_id);
        
        if ($result['success']) {
            $_SESSION['payment_ref'] = $result['checkout_id'];
            $success = "Please check your phone and enter PIN to complete payment";
        } else {
            $error = "Payment initiation failed: " . $result['message'];
        }
    }
}

function initiateMpesaPayment($phone, $amount, $user_id) {
    // M-Pesa API integration
    $url = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
    
    $timestamp = date('YmdHis');
    $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array(
        'Authorization: Bearer ' . getMpesaAccessToken(),
        'Content-Type: application/json'
    ));
    
    $curl_post_data = array(
        'BusinessShortCode' => MPESA_SHORTCODE,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => $amount,
        'PartyA' => $phone,
        'PartyB' => MPESA_SHORTCODE,
        'PhoneNumber' => $phone,
        'CallBackURL' => SITE_URL . '/mpesa/callback.php',
        'AccountReference' => 'AgentReg' . $user_id,
        'TransactionDesc' => 'Agent Registration'
    );
    
    $data_string = json_encode($curl_post_data);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
    
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    if ($http_code == 200) {
        $response_data = json_decode($response, true);
        return ['success' => true, 'checkout_id' => $response_data['CheckoutRequestID']];
    }
    
    return ['success' => false, 'message' => 'Payment failed'];
}

function getMpesaAccessToken() {
    $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array('Authorization: Basic ' . $credentials));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    $result = json_decode($response, true);
    return $result['access_token'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Become an Agent - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="../index.php" class="text-2xl font-bold text-blue-600">PropertyRent Kenya</a>
                </div>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="../index.php" class="text-gray-700 hover:text-blue-600">Home</a>
                    <a href="../properties.php" class="text-gray-700 hover:text-blue-600">Properties</a>
                    <a href="../contact.php" class="text-gray-700 hover:text-blue-600">Contact</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Registration Form -->
    <div class="max-w-4xl mx-auto px-4 py-12">
        <!-- Progress Steps -->
        <div class="mb-12">
            <div class="flex justify-between items-center">
                <div class="flex-1 text-center">
                    <div class="w-10 h-10 mx-auto <?php echo (!isset($_GET['step']) || $_GET['step'] == '1') ? 'bg-blue-600' : 'bg-green-600'; ?> rounded-full text-white flex items-center justify-center font-bold">1</div>
                    <p class="mt-2 text-sm font-medium">Account</p>
                </div>
                <div class="flex-1 text-center">
                    <div class="w-10 h-10 mx-auto <?php echo (isset($_GET['step']) && $_GET['step'] == '2') ? 'bg-blue-600' : (isset($_GET['step']) && $_GET['step'] > '2' ? 'bg-green-600' : 'bg-gray-300'); ?> rounded-full text-white flex items-center justify-center font-bold">2</div>
                    <p class="mt-2 text-sm font-medium">Application</p>
                </div>
                <div class="flex-1 text-center">
                    <div class="w-10 h-10 mx-auto <?php echo (isset($_GET['step']) && $_GET['step'] == '3') ? 'bg-blue-600' : (isset($_GET['step']) && $_GET['step'] > '3' ? 'bg-green-600' : 'bg-gray-300'); ?> rounded-full text-white flex items-center justify-center font-bold">3</div>
                    <p class="mt-2 text-sm font-medium">Payment</p>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (!isset($_GET['step']) || $_GET['step'] == '1'): ?>
            <!-- Step 1: Account Creation -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h2 class="text-2xl font-bold mb-6">Create Your Agent Account</h2>
                <form method="POST" action="">
                    <input type="hidden" name="step" value="1">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                            <input type="text" name="name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <input type="email" name="email" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                            <input type="tel" name="phone" required placeholder="254..." class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                            <input type="password" name="password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div class="mt-6">
                        <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                            Continue to Application
                        </button>
                    </div>
                </form>
            </div>

        <?php elseif ($_GET['step'] == '2'): ?>
            <!-- Step 2: Agent Application -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h2 class="text-2xl font-bold mb-6">Agent Application Details</h2>
                <form method="POST" action="">
                    <input type="hidden" name="step" value="2">
                    
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Business Name (if any)</label>
                            <input type="text" name="business_name" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">ID/Passport Number</label>
                                <input type="text" name="id_number" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">KRA PIN</label>
                                <input type="text" name="kra_pin" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Business Registration (if any)</label>
                            <input type="text" name="business_reg" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Physical Address</label>
                            <textarea name="address" rows="3" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <h3 class="font-semibold mb-2">Required Documents:</h3>
                            <p class="text-sm text-gray-600">You'll need to upload:</p>
                            <ul class="list-disc list-inside text-sm text-gray-600 mt-2">
                                <li>Copy of ID/Passport</li>
                                <li>KRA PIN Certificate</li>
                                <li>Business Registration (if applicable)</li>
                                <li>Passport Photo</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex space-x-4">
                        <a href="register.php" class="w-1/3 bg-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-400 transition text-center">
                            Back
                        </a>
                        <button type="submit" class="w-2/3 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                            Continue to Payment
                        </button>
                    </div>
                </form>
            </div>

        <?php elseif ($_GET['step'] == '3'): ?>
            <!-- Step 3: Payment -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h2 class="text-2xl font-bold mb-6">Complete Payment</h2>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                    <h3 class="font-semibold text-lg mb-2">Registration Fee: KES 1,000</h3>
                    <p class="text-gray-600">This one-time fee covers:</p>
                    <ul class="list-disc list-inside text-gray-600 mt-2">
                        <li>Agent account verification</li>
                        <li>First 10 property listings</li>
                        <li>30 days of premium features</li>
                        <li>Priority support</li>
                    </ul>
                </div>
                
                <form method="POST" action="" id="paymentForm">
                    <input type="hidden" name="step" value="3">
                    
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">M-Pesa Phone Number</label>
                        <div class="flex">
                            <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500">
                                +254
                            </span>
                            <input type="tel" name="phone" required placeholder="712345678" 
                                   class="flex-1 px-4 py-2 border rounded-r-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <p class="text-sm text-gray-500 mt-1">You will receive an STK push on this number</p>
                    </div>
                    
                    <button type="submit" id="payButton" class="w-full bg-green-600 text-white py-3 rounded-lg hover:bg-green-700 transition">
                        <i class="fas fa-mobile-alt mr-2"></i> Pay with M-Pesa
                    </button>
                </form>
                
                <div id="paymentStatus" class="hidden mt-4 p-4 rounded-lg"></div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const button = document.getElementById('payButton');
        const statusDiv = document.getElementById('paymentStatus');
        
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
        statusDiv.className = 'mt-4 p-4 rounded-lg bg-yellow-100 text-yellow-700';
        statusDiv.innerHTML = 'Sending payment request to your phone...';
        statusDiv.classList.remove('hidden');
        
        // Simulate payment processing (replace with actual AJAX)
        setTimeout(() => {
            statusDiv.className = 'mt-4 p-4 rounded-lg bg-green-100 text-green-700';
            statusDiv.innerHTML = 'Payment initiated! Please check your phone and enter PIN to complete.';
            button.innerHTML = '<i class="fas fa-check mr-2"></i> Payment Sent';
        }, 2000);
        
        // Actually submit the form after simulation
        setTimeout(() => {
            this.submit();
        }, 2500);
    });
    </script>
</body>
</html>