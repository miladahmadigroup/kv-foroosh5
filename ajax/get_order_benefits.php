<?php
// ajax/get_order_benefits.php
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
$amount = floatval($input['amount'] ?? 0);
$user_id = intval($input['user_id'] ?? 0);

if ($amount <= 0 || $user_id != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'اطلاعات نامعتبر']);
    exit;
}

try {
    $orderRule = new OrderRule($db);
    $order = new Order($db);
    
    // بررسی اولین سفارش
    $is_first_order = $order->isFirstOrder($user_id);
    
    // یافتن قانون مناسب
    $applicable_rule = $orderRule->findApplicableRule($amount);
    
    // دریافت امتیازات قابل انتخاب
    $benefits = $orderRule->getAvailableBenefits($applicable_rule, $is_first_order);
    
    // یافتن قانون بعدی برای تشویق
    $next_rule = $orderRule->getNextRule($amount);
    
    $response = [
        'success' => true,
        'benefits' => $benefits,
        'rule' => $applicable_rule,
        'next_rule' => $next_rule,
        'is_first_order' => $is_first_order
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطا در پردازش درخواست'
    ]);
}
?>