<?php
// property-details.php
require_once 'config/database.php';
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

$property_id = $_GET['id'] ?? 0;

// Update view count
$query = "UPDATE properties SET views = views + 1 WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$property_id]);

// Get property details
$query = "SELECT p.*, u.name as agent_name, u.phone as agent_phone, u.email as agent_email,
          u.profile_image as agent_image
          FROM properties p 
          JOIN users u ON p.agent_id = u.id 
          WHERE p.id = ? AND p.status = 'approved'";
$stmt = $db->prepare($query);
$stmt->execute([$property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    header("Location: properties.php");
    exit();
}

// Get property images
$query = "SELECT * FROM property_images WHERE property_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$property_id]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get property amenities
$query = "SELECT a.* FROM amenities a 
          JOIN property_amenities pa ON a.id = pa.amenity_id 
          WHERE pa.property_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$property_id]);
$amenities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle inquiry submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_inquiry'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $message = $_POST['message'];
    $user_id = $_SESSION['user_id'] ?? null;
    
    $query = "INSERT INTO inquiries (property_id, user_id, name, email, phone, message) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$property_id, $user_id, $name, $email, $phone, $message])) {
        $success = "Your inquiry has been sent successfully!";
    } else {
        $error = "Failed to send inquiry. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
</head>
<body class="bg-gray-50">
    <!-- Navigation (same as index.php) -->
    
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Property Images Gallery -->
        <div class="mb-8">
            <div class="swiper mySwiper">
                <div class="swiper-wrapper">
                    <?php if (!empty($images)): ?>
                        <?php foreach ($images as $image): ?>
                        <div class="swiper-slide">
                            <img src="<?php echo UPLOAD_URL . 'properties/' . $image['image_path']; ?>" 
                                 alt="Property Image" class="w-full h-96 object-cover rounded-lg">
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="swiper-slide">
                            <img src="<?php echo UPLOAD_URL . 'properties/' . $property['featured_image']; ?>" 
                                 alt="Property Image" class="w-full h-96 object-cover rounded-lg">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                    <h1 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($property['title']); ?></h1>
                    
                    <div class="flex items-center text-gray-600 mb-4">
                        <i class="fas fa-map-marker-alt text-blue-600 mr-2"></i>
                        <span><?php echo htmlspecialchars($property['location']); ?>, <?php echo $property['county']; ?></span>
                    </div>
                    
                    <div class="flex items-center space-x-6 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-bed text-gray-400 mr-2"></i>
                            <span><?php echo $property['bedrooms']; ?> Bedrooms</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-bath text-gray-400 mr-2"></i>
                            <span><?php echo $property['bathrooms']; ?> Bathrooms</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-vector-square text-gray-400 mr-2"></i>
                            <span><?php echo $property['size_sqft'] ?? 'N/A'; ?> sq ft</span>
                        </div>
                    </div>
                    
                    <div class="border-t pt-6">
                        <h2 class="text-xl font-bold mb-4">Description</h2>
                        <p class="text-gray-700 whitespace-pre-line"><?php echo nl2br(htmlspecialchars($property['description'])); ?></p>
                    </div>
                    
                    <?php if (!empty($amenities)): ?>
                    <div class="border-t pt-6 mt-6">
                        <h2 class="text-xl font-bold mb-4">Amenities</h2>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            <?php foreach ($amenities as $amenity): ?>
                            <div class="flex items-center text-gray-700">
                                <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                <?php echo $amenity['name']; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Price Card -->
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6 sticky top-20">
                    <div class="text-3xl font-bold text-blue-600 mb-4">
                        KES <?php echo number_format($property['price']); ?>/mo
                    </div>
                    
                    <!-- Agent Info -->
                    <div class="flex items-center mb-6 pb-6 border-b">
                        <img src="<?php echo UPLOAD_URL . 'agents/' . ($property['agent_image'] ?? 'default.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($property['agent_name']); ?>"
                             class="w-12 h-12 rounded-full object-cover mr-4">
                        <div>
                            <p class="font-semibold"><?php echo htmlspecialchars($property['agent_name']); ?></p>
                            <p class="text-sm text-gray-600">Verified Agent</p>
                        </div>
                    </div>
                    
                    <!-- Contact Form -->
                    <form method="POST" class="space-y-4">
                        <h3 class="font-bold text-lg mb-4">Request More Info</h3>
                        
                        <?php if (isset($success)): ?>
                            <div class="bg-green-100 text-green-700 p-3 rounded"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="bg-red-100 text-red-700 p-3 rounded"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <div>
                            <input type="text" name="name" placeholder="Your Name" required
                                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <input type="email" name="email" placeholder="Your Email" required
                                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <input type="tel" name="phone" placeholder="Phone Number" required
                                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <textarea name="message" rows="3" placeholder="I'm interested in this property..." required
                                      class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <button type="submit" name="submit_inquiry" 
                                class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-paper-plane mr-2"></i> Send Inquiry
                        </button>
                        
                        <button type="button" onclick="window.location.href='tel:<?php echo $property['agent_phone']; ?>'"
                                class="w-full border-2 border-blue-600 text-blue-600 py-3 rounded-lg hover:bg-blue-50 transition">
                            <i class="fas fa-phone mr-2"></i> Call Agent
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer (same as index.php) -->
    
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
    const swiper = new Swiper('.mySwiper', {
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
        loop: true,
    });
    </script>
</body>
</html>