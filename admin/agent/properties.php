<?php
// agent/properties.php
require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'agent') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle property submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_property'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $property_type = $_POST['property_type'];
    $bedrooms = $_POST['bedrooms'];
    $bathrooms = $_POST['bathrooms'];
    $location = $_POST['location'];
    $county = $_POST['county'];
    
    // Handle image upload
    $target_dir = UPLOAD_PATH . 'properties/';
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $image_name = time() . '_' . basename($_FILES['featured_image']['name']);
    $target_file = $target_dir . $image_name;
    
    if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $target_file)) {
        $query = "INSERT INTO properties (agent_id, title, description, price, property_type, 
                  bedrooms, bathrooms, location, county, featured_image, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $db->prepare($query);
        if ($stmt->execute([$_SESSION['user_id'], $title, $description, $price, 
                           $property_type, $bedrooms, $bathrooms, $location, $county, $image_name])) {
            $property_id = $db->lastInsertId();
            
            // Upload additional images
            if (!empty($_FILES['additional_images']['name'][0])) {
                $additional_images = $_FILES['additional_images'];
                for ($i = 0; $i < count($additional_images['name']); $i++) {
                    $add_image_name = time() . '_' . $i . '_' . $additional_images['name'][$i];
                    $add_target = $target_dir . $add_image_name;
                    
                    if (move_uploaded_file($additional_images['tmp_name'][$i], $add_target)) {
                        $img_query = "INSERT INTO property_images (property_id, image_path) VALUES (?, ?)";
                        $img_stmt = $db->prepare($img_query);
                        $img_stmt->execute([$property_id, $add_image_name]);
                    }
                }
            }
            
            $success = "Property submitted for approval!";
        }
    }
}

// Get agent's properties
$query = "SELECT p.*, 
          (SELECT COUNT(*) FROM inquiries WHERE property_id = p.id) as inquiry_count 
          FROM properties p 
          WHERE p.agent_id = ? 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Properties - Agent Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-white shadow-lg">
            <div class="p-6">
                <h2 class="text-2xl font-bold text-blue-600">Agent Panel</h2>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-dashboard mr-3"></i> Dashboard
                </a>
                <a href="properties.php" class="block py-3 px-6 bg-blue-50 text-blue-600 border-l-4 border-blue-600">
                    <i class="fas fa-building mr-3"></i> My Properties
                </a>
                <a href="inquiries.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-envelope mr-3"></i> Inquiries
                </a>
                <a href="payments.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-credit-card mr-3"></i> Payments
                </a>
                <a href="profile.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-user mr-3"></i> Profile
                </a>
                <a href="../logout.php" class="block py-3 px-6 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <div class="flex justify-between items-center mb-8">
                    <h1 class="text-3xl font-bold">My Properties</h1>
                    <button onclick="openAddPropertyModal()" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i> Add Property
                    </button>
                </div>

                <?php if (isset($success)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <!-- Properties Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($properties as $property): ?>
                    <div class="bg-white rounded-lg shadow overflow-hidden">
                        <img src="<?php echo UPLOAD_URL . 'properties/' . $property['featured_image']; ?>" 
                             alt="<?php echo htmlspecialchars($property['title']); ?>"
                             class="w-full h-48 object-cover">
                        
                        <div class="p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="font-bold text-lg truncate"><?php echo htmlspecialchars($property['title']); ?></h3>
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php echo $property['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                        ($property['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                    <?php echo ucfirst($property['status']); ?>
                                </span>
                            </div>
                            
                            <p class="text-gray-600 text-sm mb-2"><?php echo htmlspecialchars($property['location']); ?></p>
                            
                            <div class="flex items-center text-sm text-gray-500 mb-3">
                                <span class="mr-3"><i class="fas fa-bed mr-1"></i> <?php echo $property['bedrooms']; ?> Beds</span>
                                <span><i class="fas fa-bath mr-1"></i> <?php echo $property['bathrooms']; ?> Baths</span>
                            </div>
                            
                            <div class="flex justify-between items-center">
                                <span class="text-blue-600 font-bold">KES <?php echo number_format($property['price']); ?>/mo</span>
                                <div class="space-x-2">
                                    <a href="edit-property.php?id=<?php echo $property['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view-inquiries.php?property=<?php echo $property['id']; ?>" 
                                       class="text-green-600 hover:text-green-800 relative">
                                        <i class="fas fa-envelope"></i>
                                        <?php if ($property['inquiry_count'] > 0): ?>
                                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-4 h-4 flex items-center justify-center">
                                                <?php echo $property['inquiry_count']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Property Modal -->
    <div id="addPropertyModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-4xl max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b flex justify-between items-center">
                <h2 class="text-2xl font-bold">Add New Property</h2>
                <button onclick="closeAddPropertyModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" class="p-6">
                <input type="hidden" name="add_property" value="1">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Property Title</label>
                        <input type="text" name="title" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="4" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price (KES)</label>
                        <input type="number" name="price" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Property Type</label>
                        <select name="property_type" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="apartment">Apartment</option>
                            <option value="house">House</option>
                            <option value="bedsitter">Bedsitter</option>
                            <option value="studio">Studio</option>
                            <option value="commercial">Commercial</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bedrooms</label>
                        <input type="number" name="bedrooms" value="0" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bathrooms</label>
                        <input type="number" name="bathrooms" value="1" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Location/Area</label>
                        <input type="text" name="location" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">County</label>
                        <select name="county" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select County</option>
                            <option value="Nairobi">Nairobi</option>
                            <option value="Mombasa">Mombasa</option>
                            <option value="Kisumu">Kisumu</option>
                            <option value="Kiambu">Kiambu</option>
                            <option value="Machakos">Machakos</option>
                            <option value="Kajiado">Kajiado</option>
                            <option value="Nakuru">Nakuru</option>
                        </select>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Featured Image</label>
                        <input type="file" name="featured_image" accept="image/*" required class="w-full px-4 py-2 border rounded-lg">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Additional Images (Optional)</label>
                        <input type="file" name="additional_images[]" accept="image/*" multiple class="w-full px-4 py-2 border rounded-lg">
                        <p class="text-sm text-gray-500 mt-1">You can select multiple images</p>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-4">
                    <button type="button" onclick="closeAddPropertyModal()" class="px-6 py-2 border rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Submit Property
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openAddPropertyModal() {
        document.getElementById('addPropertyModal').style.display = 'flex';
    }
    
    function closeAddPropertyModal() {
        document.getElementById('addPropertyModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('addPropertyModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
</body>
</html>