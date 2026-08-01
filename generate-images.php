<?php
// Generate placeholder product images
// Run this to create placeholder images for all products

require_once __DIR__ . '/config/database.php';

$conn = getDBConnection();

// Get ALL products
$products = $conn->query("SELECT id, name, image FROM products");

$imagesDir = __DIR__ . '/assets/images/products/';

// Ensure directory exists
if (!is_dir($imagesDir)) {
    mkdir($imagesDir, 0755, true);
}

$generated = 0;

while ($product = $products->fetch_assoc()) {
    $productId = $product['id'];
    $productName = $product['name'];
    
    // Create a simple colored placeholder with text
    $width = 400;
    $height = 400;
    
    // Generate a unique color based on product ID
    $hue = ($productId * 35) % 360;
    $bgColor = "hsl($hue, 70%, 80%)";
    $textColor = "hsl($hue, 70%, 30%)";
    
    // Create SVG placeholder
    $svg = <<<SVG
<svg width="$width" height="$height" xmlns="http://www.w3.org/2000/svg">
  <rect width="100%" height="100%" fill="$bgColor"/>
  <rect x="20" y="20" width="360" height="360" fill="none" stroke="$textColor" stroke-width="2" rx="10"/>
  <text x="50%" y="45%" font-family="Arial, sans-serif" font-size="18" fill="$textColor" text-anchor="middle" font-weight="bold">
    OMOS
  </text>
  <text x="50%" y="55%" font-family="Arial, sans-serif" font-size="14" fill="$textColor" text-anchor="middle">
    $productName
  </text>
  <text x="50%" y="70%" font-family="Arial, sans-serif" font-size="12" fill="$textColor" text-anchor="middle">
    Product Image
  </text>
</svg>
SVG;
    
    $filename = 'product_' . $productId . '.svg';
    $filepath = $imagesDir . $filename;
    
    if (file_put_contents($filepath, $svg)) {
        // Update database
        $updateStmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $updateStmt->bind_param('si', $filename, $productId);
        $updateStmt->execute();
        $generated++;
    }
}

// Also create a default placeholder if it doesn't exist
$defaultSvg = <<<SVG
<svg width="400" height="400" xmlns="http://www.w3.org/2000/svg">
  <rect width="100%" height="100%" fill="#e3f2fd"/>
  <rect x="20" y="20" width="360" height="360" fill="none" stroke="#2196f3" stroke-width="2" rx="10"/>
  <text x="50%" y="45%" font-family="Arial, sans-serif" font-size="24" fill="#1976d2" text-anchor="middle" font-weight="bold">
    OMOS
  </text>
  <text x="50%" y="60%" font-family="Arial, sans-serif" font-size="16" fill="#1976d2" text-anchor="middle">
    Medicine Store
  </text>
</svg>
SVG;

file_put_contents($imagesDir . 'default-product.svg', $defaultSvg);
file_put_contents($imagesDir . 'default-product.png', $defaultSvg);

echo "<h2>Image Generator</h2>";
echo "<p><strong>Generated:</strong> $generated product images</p>";
echo "<p><strong>Location:</strong> $imagesDir</p>";

if ($generated > 0) {
    echo "<h3>Preview:</h3>";
    echo "<div style='display:flex;flex-wrap:wrap;gap:15px;margin:20px 0;'>";
    
    $previewProducts = $conn->query("SELECT id, name, image FROM products LIMIT 6");
    while ($p = $previewProducts->fetch_assoc()) {
        echo "<div style='text-align:center;width:120px;'>";
        echo "<img src='assets/images/products/{$p['image']}' width='100' height='100' style='border:1px solid #ddd;border-radius:8px;background:#f5f5f5;'><br>";
        echo "<small style='font-size:11px;color:#666;'>" . htmlspecialchars(substr($p['name'], 0, 20)) . "</small>";
        echo "</div>";
    }
    echo "</div>";
}

echo "<p><a href='products.php' style='display:inline-block;background:#667eea;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>View All Products</a></p>";
echo "<hr><p><small><strong>DELETE this file after use!</strong></small></p>";

$conn->close();
?>
