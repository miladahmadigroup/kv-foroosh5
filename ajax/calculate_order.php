<?php
// ajax/calculate_order.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in() || get_user_role() != 'customer') {
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'روش درخواست نامعتبر']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$items = $input['items'] ?? [];
$selected_benefit = $input['selected_benefit'] ?? null;
$wallet_used = floatval($input['wallet_used'] ?? 0);
$user_id = intval($input['user_id'] ?? 0);

if ($user_id != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'اطلاعات نامعتبر']);
    exit;
}

try {
    $orderRule = new OrderRule($db);
    $order = new Order($db);
    $wallet = new Wallet($db);
    
    // محاسبه مجموع کل
    $total_amount = 0;
    foreach ($items as $item) {
        $total_amount += floatval($item['totalPrice'] ?? 0);
    }
    
    // بررسی اولین سفارش
    $is_first_order = $order->isFirstOrder($user_id);
    
    // یافتن قانون مناسب
    $applicable_rule = $orderRule->findApplicableRule($total_amount);
    
    // محاسبه تخفیف
    $discount = 0;
    
    // تخفیف اولین سفارش
    if ($is_first_order && (!$applicable_rule || $applicable_rule['benefit_type'] != 'discount')) {
        $discount = $total_amount * 0.1; // 10 درصد
    }
    
    // تخفیف قانون
    if ($selected_benefit === 'discount' && $applicable_rule && $applicable_rule['benefit_type'] === 'discount') {
        $discount = $total_amount * ($applicable_rule['benefit_value'] / 100);
    }
    
    // تخفیف اولین سفارش در صورت عدم انتخاب گزینه دیگر
    if ($selected_benefit === 'first_order_discount') {
        $discount = $total_amount * 0.1;
    }
    
    // بررسی موجودی کیف پول
    $wallet_balance = $wallet->getBalance($user_id);
    if ($wallet_used > $wallet_balance) {
        $wallet_used = $wallet_balance;
    }
    
    // محاسبه مبلغ نهایی
    $amount_after_discount = $total_amount - $discount;
    $final_amount = $amount_after_discount - $wallet_used;
    
    if ($final_amount < 0) {
        $wallet_used = $amount_after_discount;
        $final_amount = 0;
    }
    
    // محاسبه سود مشتری
    $profit_details = [
        'price_difference' => 0,
        'accessories_value' => 0,
        'wallet_used' => $wallet_used,
        'discount_amount' => $discount,
        'total_profit' => 0
    ];
    
    // محاسبه تفاوت قیمت با مصرف‌کننده
    $product = new Product($db);
    foreach ($items as $item) {
        if (!($item['is_accessory'] ?? false)) {
            $consumer_price = $product->getPrice($item['productId'], 'consumer');
            $customer_price = floatval($item['unitPrice']);
            $quantity = intval($item['quantity']);
            
            $profit_details['price_difference'] += ($consumer_price - $customer_price) * $quantity;
        }
    }
    
    // اضافه کردن ارزش اکسسوری‌ها
    if (isset($input['accessories'])) {
        foreach ($input['accessories'] as $accessory) {
            $profit_details['accessories_value'] += floatval($accessory['totalPrice'] ?? 0);
        }
    }
    
    $profit_details['total_profit'] = $profit_details['price_difference'] + 
                                     $profit_details['accessories_value'] + 
                                     $profit_details['wallet_used'] +
                                     $profit_details['discount_amount'];
    
    $response = [
        'success' => true,
        'total_amount' => $total_amount,
        'discount_amount' => $discount,
        'wallet_used' => $wallet_used,
        'final_amount' => $final_amount,
        'profit_details' => $profit_details,
        'applicable_rule' => $applicable_rule,
        'is_first_order' => $is_first_order,
        'wallet_balance' => $wallet_balance
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطا در محاسبه سفارش',
        'error' => $e->getMessage()
    ]);
}
?>