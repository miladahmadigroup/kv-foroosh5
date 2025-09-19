<?php
// ajax/get_accessories.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in() || get_user_role() != 'customer') {
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

try {
    $product = new Product($db);
    $category = new Category($db);
    
    // یافتن دسته‌بندی اکسسوری
    $accessory_category = null;
    $categories = $category->getAll(true);
    
    foreach ($categories as $cat) {
        if (stripos($cat['name'], 'اکسسوری') !== false || 
            stripos($cat['name'], 'accessory') !== false) {
            $accessory_category = $cat['id'];
            break;
        }
    }
    
    if (!$accessory_category) {
        echo json_encode([
            'success' => false,
            'message' => 'دسته‌بندی اکسسوری یافت نشد'
        ]);
        exit;
    }
    
    // دریافت محصولات اکسسوری
    $accessories = $product->getAll(100, 0, '', $accessory_category);
    
    // محاسبه قیمت برای هر محصول
    $customer_type = get_customer_type();
    $products_with_prices = [];
    
    foreach ($accessories as $accessory) {
        $price = $product->getPrice($accessory['id'], $customer_type);
        
        $products_with_prices[] = [
            'id' => $accessory['id'],
            'name' => $accessory['name'],
            'code' => $accessory['code'],
            'price' => $price,
            'main_image_url' => $accessory['main_image_url'],
            'description' => $accessory['description']
        ];
    }
    
    // مرتب‌سازی بر اساس قیمت
    usort($products_with_prices, function($a, $b) {
        return $a['price'] <=> $b['price'];
    });
    
    echo json_encode([
        'success' => true,
        'products' => $products_with_prices
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطا در دریافت محصولات اکسسوری'
    ]);
}
?>