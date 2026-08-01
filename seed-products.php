<?php
// Sample Products Seeder
// Run this to add sample products to the database

require_once __DIR__ . '/config/database.php';

$conn = getDBConnection();

// Sample products data
$products = [
    ['Paracetamol 500mg', 'medicines', 'Pain relief and fever reducer', 'Paracetamol Tablets IP 500mg - Pack of 10 strips, each containing 10 tablets. Used for fever, headache, body ache, and mild to moderate pain relief.', 25.00, 20.00, 100, 'Cipla Ltd', 0, 1, 'paracetamol.jpg'],
    ['Azithromycin 500mg', 'medicines', 'Antibiotic for bacterial infections', 'Azithromycin Tablets IP 500mg - 5 tablets per strip. Broad-spectrum antibiotic used to treat various bacterial infections including respiratory tract infections.', 120.00, 99.00, 50, 'Sun Pharma', 1, 1, 'azithromycin.jpg'],
    ['Vitamin D3 60K', 'vitamins-supplements', 'Vitamin D deficiency supplement', 'Vitamin D3 Cholecalciferol 60,000 IU - 4 softgel capsules. Treats vitamin D deficiency and supports bone health, immune system function.', 85.00, null, 75, 'HealthVit', 0, 1, 'vitamin-d3.jpg'],
    ['Multivitamin Tablets', 'vitamins-supplements', 'Complete daily nutrition', 'Multivitamin and Multimineral Tablets - 30 tablets pack. Contains essential vitamins A, C, D, E, B-complex and minerals for daily nutritional support.', 180.00, 149.00, 60, 'Centrum', 0, 0, 'multivitamin.jpg'],
    ['Digital Thermometer', 'health-devices', 'Accurate temperature measurement', 'Digital Clinical Thermometer with LCD display - Fast and accurate temperature readings in 60 seconds. Memory function, fever alarm, auto shut-off.', 199.00, 159.00, 40, 'Omron', 0, 1, 'thermometer.jpg'],
    ['Blood Pressure Monitor', 'health-devices', 'Home BP monitoring device', 'Automatic Blood Pressure Monitor with arm cuff - Large LCD display, stores 60 readings, irregular heartbeat detection. Includes 4 AA batteries.', 1850.00, 1599.00, 25, 'Dr. Morepen', 0, 1, 'bp-monitor.jpg'],
    ['Hand Sanitizer 500ml', 'personal-care', 'Germ protection on the go', 'Alcohol-based Hand Sanitizer 500ml - Kills 99.9% germs instantly. Contains 70% ethyl alcohol, vitamin E, and aloe vera. Flip-top bottle for easy use.', 95.00, 75.00, 200, 'Lifebuoy', 0, 0, 'sanitizer.jpg'],
    ['N95 Face Masks (Pack of 10)', 'personal-care', 'Protection against airborne particles', 'N95 Certified Face Masks - Pack of 10. 5-layer filtration protection, comfortable ear loops, breathable material. Suitable for daily use.', 299.00, 249.00, 150, '3M', 0, 1, 'n95-masks.jpg'],
    ['Baby Diapers Medium', 'baby-care', 'Comfortable baby diapers', 'Baby Diapers Medium Size (7-12kg) - Pack of 44. 12-hour absorption, wetness indicator, soft cotton feel, leak guard protection. Dermatologically tested.', 450.00, 399.00, 80, 'Pampers', 0, 0, 'diapers.jpg'],
    ['Baby Lotion 200ml', 'baby-care', 'Gentle baby skin care', 'Baby Moisturizing Lotion 200ml - Mild and gentle formula with natural ingredients. Keeps baby skin soft, smooth, and hydrated. Hypoallergenic and pH balanced.', 185.00, 159.00, 60, 'Johnson & Johnson', 0, 0, 'baby-lotion.jpg'],
    ['Chyawanprash 500g', 'ayurveda', 'Immunity booster', 'Chyawanprash - Ayurvedic immunity booster 500g. Enriched with 41 Ayurvedic herbs including Amla, Ashwagandha, and Giloy. Strengthens immune system.', 240.00, 210.00, 45, 'Dabur', 0, 1, 'chyawanprash.jpg'],
    ['Ashwagandha Capsules', 'ayurveda', 'Stress relief supplement', 'Ashwagandha Extract Capsules - 60 capsules. Helps reduce stress and anxiety, improves energy levels, supports cognitive function. 500mg per capsule.', 320.00, 289.00, 35, 'Himalaya', 0, 0, 'ashwagandha.jpg'],
    ['ORS Sachets (Pack of 5)', 'medicines', 'Oral rehydration solution', 'Oral Rehydration Salts (ORS) - Pack of 5 sachets. Prevents and treats dehydration from diarrhea and vomiting. Restores essential electrolytes.', 35.00, 30.00, 300, 'WHO Formulation', 0, 0, 'ors.jpg'],
    ['Cough Syrup 100ml', 'medicines', 'Relief from dry and wet cough', 'Cough Syrup 100ml - Provides relief from both dry and productive cough. Non-drowsy formula suitable for adults and children above 6 years.', 78.00, 65.00, 90, 'Benadryl', 0, 0, 'cough-syrup.jpg'],
    ['Protein Powder 1kg', 'vitamins-supplements', 'Muscle building supplement', 'Whey Protein Powder 1kg - 24g protein per serving. Low carb, easy to digest. Chocolate flavor. Supports muscle growth and recovery after workouts.', 1499.00, 1299.00, 30, 'Optimum Nutrition', 0, 1, 'protein.jpg'],
];

$inserted = 0;
$errors = [];

foreach ($products as $p) {
    // Get category ID
    $catStmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
    $catStmt->bind_param('s', $p[1]);
    $catStmt->execute();
    $catResult = $catStmt->get_result();
    
    if ($catRow = $catResult->fetch_assoc()) {
        $categoryId = $catRow['id'];
        
        $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9\s]/', '', $p[0])));
        
        // Check if product already exists
        $checkStmt = $conn->prepare("SELECT id FROM products WHERE slug = ?");
        $checkStmt->bind_param('s', $slug);
        $checkStmt->execute();
        
        if ($checkStmt->get_result()->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO products (name, slug, category_id, short_description, description, price, sale_price, stock_quantity, manufacturer, requires_prescription, featured, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $stmt->bind_param('ssissdiissis', $p[0], $slug, $categoryId, $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9], $p[10]);
            
            if ($stmt->execute()) {
                $inserted++;
            } else {
                $errors[] = "Failed to insert: {$p[0]} - " . $conn->error;
            }
        }
    }
}

echo "<h2>Products Seeder</h2>";
echo "<p><strong>Inserted:</strong> $inserted products</p>";

if (!empty($errors)) {
    echo "<h3>Errors:</h3><ul>";
    foreach ($errors as $e) {
        echo "<li>$e</li>";
    }
    echo "</ul>";
}

echo "<p><a href='products.php' class='btn btn-primary'>View Products</a></p>";
echo "<p><small>DELETE this file after use!</small></p>";

$conn->close();
?>
