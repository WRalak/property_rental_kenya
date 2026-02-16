<?php
// index.php
require_once 'config/database.php';
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

// Get featured properties
$query = "SELECT p.*, u.name as agent_name, 
          (SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1) as image
          FROM properties p 
          JOIN users u ON p.agent_id = u.id 
          WHERE p.status = 'approved' AND p.is_featured = 1 
          ORDER BY p.created_at DESC 
          LIMIT 6";
$stmt = $db->query($query);
$featured_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent properties
$query = "SELECT p.*, u.name as agent_name,
          (SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1) as image
          FROM properties p 
          JOIN users u ON p.agent_id = u.id 
          WHERE p.status = 'approved' 
          ORDER BY p.created_at DESC 
          LIMIT 9";
$stmt = $db->query($query);
$recent_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get counties for search
$counties = ['Nairobi', 'Mombasa', 'Kisumu', 'Kiambu', 'Machakos', 'Kajiado', 'Nakuru'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Find Your Perfect Home in Kenya</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="index.php" class="text-2xl font-bold text-blue-600">PropertyRent Kenya</a>
                </div>
                
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="text-blue-600 font-semibold">Home</a>
                    <a href="properties.php" class="text-gray-700 hover:text-blue-600">Properties</a>
                    <a href="about.php" class="text-gray-700 hover:text-blue-600">About</a>
                    <a href="contact.php" class="text-gray-700 hover:text-blue-600">Contact</a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="<?php echo $_SESSION['user_role'] == 'admin' ? 'admin/dashboard.php' : ($_SESSION['user_role'] == 'agent' ? 'agent/dashboard.php' : 'user/dashboard.php'); ?>" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            Dashboard
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-700 hover:text-blue-600">Login</a>
                        <a href="agent/register.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            List Property
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section with Search -->
    <section class="relative bg-gradient-to-r from-blue-600 to-blue-800 text-white py-20">
        <div class="absolute inset-0 bg-black opacity-50"></div>
        <div class="relative max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Find Your Dream Home in Kenya</h1>
            <p class="text-xl mb-8">Discover thousands of properties for rent across the country</p>
            
            <!-- Search Form -->
            <form action="properties.php" method="GET" class="max-w-4xl mx-auto bg-white rounded-lg p-2 flex flex-col md:flex-row gap-2">
                <input type="text" name="location" placeholder="Enter location (e.g., Nairobi, Mombasa)" 
                       class="flex-1 px-4 py-3 text-gray-800 rounded-lg md:rounded-r-none focus:outline-none">
                
                <select name="property_type" class="px-4 py-3 text-gray-800 rounded-lg md:rounded-none border-t md:border-t-0 border-l-0 border-r-0 md:border-l md:border-r border-gray-200 focus:outline-none">
                    <option value="">Property Type</option>
                    <option value="apartment">Apartment</option>
                    <option value="house">House</option>
                    <option value="bedsitter">Bedsitter</option>
                    <option value="studio">Studio</option>
                </select>
                
                <select name="min_price" class="px-4 py-3 text-gray-800 rounded-lg md:rounded-none border-t md:border-t-0 border-l-0 border-r-0 md:border-l md:border-r border-gray-200 focus:outline-none">
                    <option value="">Min Price</option>
                    <option value="10000">KES 10,000</option>
                    <option value="20000">KES 20,000</option>
                    <option value="30000">KES 30,000</option>
                    <option value="50000">KES 50,000</option>
                    <option value="100000">KES 100,000</option>
                </select>
                
                <select name="max_price" class="px-4 py-3 text-gray-800 rounded-lg md:rounded-none border-t md:border-t-0 border-l-0 border-r-0 md:border-l md:border-r border-gray-200 focus:outline-none">
                    <option value="">Max Price</option>
                    <option value="20000">KES 20,000</option>
                    <option value="30000">KES 30,000</option>
                    <option value="50000">KES 50,000</option>
                    <option value="100000">KES 100,000</option>
                    <option value="200000">KES 200,000</option>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-8 py-3 rounded-lg md:rounded-l-none hover:bg-blue-700 transition">
                    <i class="fas fa-search mr-2"></i> Search
                </button>
            </form>
            
            <!-- Quick Stats -->
            <div class="flex justify-center space-x-8 mt-12">
                <div>
                    <div class="text-3xl font-bold">500+</div>
                    <div class="text-blue-200">Properties</div>
                </div>
                <div>
                    <div class="text-3xl font-bold">100+</div>
                    <div class="text-blue-200">Verified Agents</div>
                </div>
                <div>
                    <div class="text-3xl font-bold">1000+</div>
                    <div class="text-blue-200">Happy Tenants</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Properties -->
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12">Featured Properties</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($featured_properties as $property): ?>
                <div class="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition">
                    <div class="relative">
                        <img src="<?php echo UPLOAD_URL . 'properties/' . $property['image']; ?>" 
                             alt="<?php echo htmlspecialchars($property['title']); ?>"
                             class="w-full h-48 object-cover">
                        <span class="absolute top-4 right-4 bg-yellow-500 text-white px-3 py-1 rounded-full text-sm">
                            Featured
                        </span>
                    </div>
                    
                    <div class="p-4">
                        <h3 class="font-bold text-xl mb-2"><?php echo htmlspecialchars($property['title']); ?></h3>
                        <p class="text-gray-600 mb-2">
                            <i class="fas fa-map-marker-alt text-blue-600 mr-1"></i> 
                            <?php echo htmlspecialchars($property['location']); ?>, <?php echo $property['county']; ?>
                        </p>
                        
                        <div class="flex items-center text-sm text-gray-500 mb-3">
                            <span class="mr-4"><i class="fas fa-bed mr-1"></i> <?php echo $property['bedrooms']; ?> Beds</span>
                            <span><i class="fas fa-bath mr-1"></i> <?php echo $property['bathrooms']; ?> Baths</span>
                        </div>
                        
                        <div class="flex justify-between items-center">
                            <span class="text-blue-600 font-bold text-xl">KES <?php echo number_format($property['price']); ?>/mo</span>
                            <a href="property-details.php?id=<?php echo $property['id']; ?>" 
                               class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="py-16 bg-gray-100">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12">How It Works</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bg-blue-600 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-search text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Search Properties</h3>
                    <p class="text-gray-600">Browse through thousands of properties across Kenya</p>
                </div>
                
                <div class="text-center">
                    <div class="bg-blue-600 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-calendar-check text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Schedule Viewing</h3>
                    <p class="text-gray-600">Book appointments to view properties that interest you</p>
                </div>
                
                <div class="text-center">
                    <div class="bg-blue-600 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-hand-holding-usd text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Move In</h3>
                    <p class="text-gray-600">Complete the rental process and move into your new home</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Properties -->
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12">Recently Added Properties</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($recent_properties as $property): ?>
                <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                    <img src="<?php echo UPLOAD_URL . 'properties/' . $property['image']; ?>" 
                         alt="<?php echo htmlspecialchars($property['title']); ?>"
                         class="w-full h-48 object-cover">
                    
                    <div class="p-4">
                        <h3 class="font-bold text-lg mb-2"><?php echo htmlspecialchars($property['title']); ?></h3>
                        <p class="text-gray-600 text-sm mb-2">
                            <i class="fas fa-map-marker-alt text-blue-600 mr-1"></i> 
                            <?php echo htmlspecialchars($property['location']); ?>
                        </p>
                        
                        <div class="flex justify-between items-center">
                            <span class="text-blue-600 font-bold">KES <?php echo number_format($property['price']); ?>/mo</span>
                            <a href="property-details.php?id=<?php echo $property['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800">
                                View <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-8">
                <a href="properties.php" class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700">
                    View All Properties
                </a>
            </div>
        </div>
    </section>

    <!-- Call to Action for Agents -->
    <section class="py-16 bg-blue-600 text-white">
        <div class="max-w-4xl mx-auto text-center px-4">
            <h2 class="text-3xl font-bold mb-4">Are You a Property Owner or Agent?</h2>
            <p class="text-xl mb-8">List your properties and reach thousands of potential tenants</p>
            <a href="agent/register.php" class="inline-block bg-white text-blue-600 px-8 py-3 rounded-lg hover:bg-gray-100 font-semibold">
                Become an Agent Today
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">PropertyRent Kenya</h3>
                    <p class="text-gray-400">Your trusted platform for finding rental properties across Kenya.</p>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="about.php" class="text-gray-400 hover:text-white">About Us</a></li>
                        <li><a href="contact.php" class="text-gray-400 hover:text-white">Contact</a></li>
                        <li><a href="faq.php" class="text-gray-400 hover:text-white">FAQ</a></li>
                        <li><a href="terms.php" class="text-gray-400 hover:text-white">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Popular Counties</h4>
                    <ul class="space-y-2">
                        <?php foreach (array_slice($counties, 0, 4) as $county): ?>
                        <li><a href="properties.php?county=<?php echo urlencode($county); ?>" class="text-gray-400 hover:text-white"><?php echo $county; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Contact Info</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><i class="fas fa-phone mr-2"></i> +254 700 000 000</li>
                        <li><i class="fas fa-envelope mr-2"></i> info@propertyrent.co.ke</li>
                        <li><i class="fas fa-map-marker-alt mr-2"></i> Nairobi, Kenya</li>
                    </ul>
                </div>
            </div>
            
            <hr class="border-gray-700 my-8">
            
            <div class="text-center text-gray-400">
                <p>&copy; 2024 PropertyRent Kenya. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>