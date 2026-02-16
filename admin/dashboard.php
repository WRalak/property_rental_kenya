<?php
// admin/dashboard.php
require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Pending agents
$query = "SELECT COUNT(*) as count FROM agent_applications WHERE status = 'pending'";
$stmt = $db->query($query);
$stats['pending_agents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Pending properties
$query = "SELECT COUNT(*) as count FROM properties WHERE status = 'pending'";
$stmt = $db->query($query);
$stats['pending_properties'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total agents
$query = "SELECT COUNT(*) as count FROM users WHERE role = 'agent' AND status = 'active'";
$stmt = $db->query($query);
$stats['total_agents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total properties
$query = "SELECT COUNT(*) as count FROM properties WHERE status = 'approved'";
$stmt = $db->query($query);
$stats['total_properties'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent payments
$query = "SELECT p.*, u.name as agent_name 
          FROM payments p 
          JOIN users u ON p.user_id = u.id 
          ORDER BY p.payment_date DESC 
          LIMIT 5";
$stmt = $db->query($query);
$recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-white shadow-lg">
            <div class="p-6">
                <h2 class="text-2xl font-bold text-blue-600">Admin Panel</h2>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="block py-3 px-6 bg-blue-50 text-blue-600 border-l-4 border-blue-600">
                    <i class="fas fa-dashboard mr-3"></i> Dashboard
                </a>
                <a href="agents.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-users mr-3"></i> Agents
                    <?php if ($stats['pending_agents'] > 0): ?>
                        <span class="float-right bg-red-500 text-white px-2 py-1 rounded-full text-xs"><?php echo $stats['pending_agents']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="properties.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-building mr-3"></i> Properties
                    <?php if ($stats['pending_properties'] > 0): ?>
                        <span class="float-right bg-red-500 text-white px-2 py-1 rounded-full text-xs"><?php echo $stats['pending_properties']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="payments.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-credit-card mr-3"></i> Payments
                </a>
                <a href="settings.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-cog mr-3"></i> Settings
                </a>
                <a href="../logout.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <h1 class="text-3xl font-bold mb-8">Dashboard</h1>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-blue-100 rounded-full">
                                <i class="fas fa-users text-blue-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500">Total Agents</p>
                                <p class="text-2xl font-bold"><?php echo $stats['total_agents']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-green-100 rounded-full">
                                <i class="fas fa-building text-green-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500">Total Properties</p>
                                <p class="text-2xl font-bold"><?php echo $stats['total_properties']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-yellow-100 rounded-full">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500">Pending Agents</p>
                                <p class="text-2xl font-bold"><?php echo $stats['pending_agents']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-red-100 rounded-full">
                                <i class="fas fa-hourglass-half text-red-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500">Pending Properties</p>
                                <p class="text-2xl font-bold"><?php echo $stats['pending_properties']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Payments -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold">Recent Payments</h2>
                    </div>
                    <div class="p-6">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="pb-3">Agent</th>
                                    <th class="pb-3">Amount</th>
                                    <th class="pb-3">Transaction Code</th>
                                    <th class="pb-3">Date</th>
                                    <th class="pb-3">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_payments as $payment): ?>
                                <tr class="border-b">
                                    <td class="py-3"><?php echo htmlspecialchars($payment['agent_name']); ?></td>
                                    <td class="py-3">KES <?php echo number_format($payment['amount']); ?></td>
                                    <td class="py-3"><?php echo $payment['transaction_code']; ?></td>
                                    <td class="py-3"><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
                                            <?php echo $payment['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>