<?php
// customer/invoice.php
require_once '../config/config.php';

// بررسی ورود کاربر
if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

// بررسی نقش مشتری
if (get_user_role() != 'customer') {
    redirect(SITE_URL . 'admin/');
}

$message = '';
$error = '';

// پردازش ثبت سفارش
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_order'])) {
    $order_data = json_decode($_POST['order_data'], true);
    
    if (!$order_data || empty($order_data['items'])) {
        $error = 'اطلاعات سفارش نامعتبر است.';
    } else {
        $order = new Order($db);
        
        $order_id = $order->create([
            'user_id' => $_SESSION['user_id'],
            'total_amount' => $order_data['total_amount'],
            'discount_amount' => $order_data['discount_amount'],
            'wallet_used' => $order_data['wallet_used'],
            'final_amount' => $order_data['final_amount'],
            'payment_method' => $order_data['payment_method'],
            'check_days' => $order_data['check_days'] ?? 0,
            'accessories_value' => $order_data['accessories_value'] ?? 0,
            'applied_rule_id' => $order_data['applied_rule_id'],
            'selected_benefit' => $order_data['selected_benefit'],
            'items' => $order_data['items'],
            'accessories' => $order_data['accessories'] ?? [],
            'notes' => $order_data['notes'] ?? ''
        ]);
        
        if ($order_id) {
            // نمایش پیام تایید
            $confirmation_message = $settings->get('order_confirmation_message') ?: 
                'سفارش شما با موفقیت ثبت گردید. کارشناسان ما در اسرع وقت سفارش شما را بررسی و تایید خواهند کرد.';
            
            $message = $confirmation_message;
            
            // پاک کردن اطلاعات سفارش از session
            unset($_SESSION['order_data']);
            
            // هدایت به صفحه سفارش‌های من بعد از 5 ثانیه
            header("Refresh: 5; url=my_orders.php");
        } else {
            $error = 'خطا در ثبت سفارش. لطفاً مجدداً تلاش کنید.';
        }
    }
}

// دریافت اطلاعات سفارش از JavaScript یا session
$order_data = null;
if (isset($_SESSION['order_data'])) {
    $order_data = $_SESSION['order_data'];
} else {
    // اگر اطلاعاتی در session نیست، هدایت به صفحه سفارش
    if (empty($message)) {
        redirect('order.php');
    }
}

$page_title = 'فاکتور سفارش';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                <h1 class="h2">فاکتور سفارش</h1>
                <div class="btn-toolbar">
                    <a href="order.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-right me-1"></i>بازگشت
                    </a>
                </div>
            </div>

            <!-- نمایش پیغام تایید -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-success text-center" role="alert">
                    <i class="fas fa-check-circle fa-2x mb-3"></i>
                    <h4>سفارش با موفقیت ثبت شد!</h4>
                    <p><?php echo htmlspecialchars($message); ?></p>
                    <hr>
                    <p class="mb-0">
                        <small>در حال هدایت به صفحه سفارش‌های شما...</small>
                        <br>
                        <a href="my_orders.php" class="btn btn-primary mt-2">
                            مشاهده سفارش‌های من
                        </a>
                    </p>
                </div>
            <?php endif; ?>

            <!-- نمایش خطا -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- فاکتور -->
            <?php if ($order_data && empty($message)): ?>
                <div id="invoice-container">
                    <!-- هدر فاکتور -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h5 class="mb-0">
                                        <i class="fas fa-file-invoice me-2"></i>فاکتور پیش‌نمایش
                                    </h5>
                                </div>
                                <div class="col-auto">
                                    <small>تاریخ: <?php echo date('Y/m/d'); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>مشخصات مشتری:</h6>
                                    <address>
                                        <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong><br>
                                        نوع مشتری: <?php echo translate_customer_type(get_customer_type()); ?><br>
                                        نام کاربری: <?php echo htmlspecialchars($_SESSION['username']); ?>
                                    </address>
                                </div>
                                <div class="col-md-6">
                                    <h6>اطلاعات شرکت:</h6>
                                    <address>
                                        <strong><?php echo $settings->get('company_name'); ?></strong><br>
                                        <?php if ($settings->get('contact_phone')): ?>
                                            تلفن: <?php echo htmlspecialchars($settings->get('contact_phone')); ?><br>
                                        <?php endif; ?>
                                        <?php if ($settings->get('contact_email')): ?>
                                            ایمیل: <?php echo htmlspecialchars($settings->get('contact_email')); ?>
                                        <?php endif; ?>
                                    </address>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- آیتم‌های سفارش -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">جزئیات سفارش</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ردیف</th>
                                            <th>نام محصول</th>
                                            <th>کد محصول</th>
                                            <th>قیمت واحد</th>
                                            <th>تعداد</th>
                                            <th>جمع</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoice-items">
                                        <!-- آیتم‌ها توسط JavaScript اضافه می‌شوند -->
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-info">
                                            <td colspan="5" class="text-end"><strong>مجموع کل:</strong></td>
                                            <td><strong id="invoice-subtotal">0</strong></td>
                                        </tr>
                                        <tr id="discount-row" style="display: none;">
                                            <td colspan="5" class="text-end">تخفیف:</td>
                                            <td class="text-success" id="invoice-discount">0</td>
                                        </tr>
                                        <tr id="wallet-row" style="display: none;">
                                            <td colspan="5" class="text-end">استفاده از کیف پول:</td>
                                            <td class="text-info" id="invoice-wallet">0</td>
                                        </tr>
                                        <tr class="table-success">
                                            <td colspan="5" class="text-end"><strong>مبلغ قابل پرداخت:</strong></td>
                                            <td><strong id="invoice-final">0</strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- آیتم‌های اکسسوری -->
                    <div class="card mb-4" id="accessories-card" style="display: none;">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0">
                                <i class="fas fa-gift me-2"></i>اکسسوری‌های رایگان
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>نام محصول</th>
                                            <th>کد محصول</th>
                                            <th>ارزش</th>
                                        </tr>
                                    </thead>
                                    <tbody id="accessories-items">
                                        <!-- اکسسوری‌ها توسط JavaScript اضافه می‌شوند -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- سود مشتری -->
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="mb-0">
                                <i class="fas fa-chart-line me-2"></i>سود شما از این سفارش
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="list-group">
                                        <div class="list-group-item d-flex justify-content-between">
                                            <span>تفاوت قیمت با مصرف‌کننده:</span>
                                            <strong class="text-success" id="price-difference">0</strong>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between">
                                            <span>ارزش اکسسوری‌های رایگان:</span>
                                            <strong class="text-success" id="accessories-value">0</strong>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between">
                                            <span>استفاده از کیف پول:</span>
                                            <strong class="text-success" id="wallet-value">0</strong>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between">
                                            <span>تخفیف‌های دریافتی:</span>
                                            <strong class="text-success" id="discount-value">0</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 d-flex align-items-center justify-content-center">
                                    <div class="text-center">
                                        <div class="display-4 text-success mb-2" id="total-profit">0</div>
                                        <h6 class="text-muted">مجموع سود شما</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- اطلاعات پرداخت -->
                    <div class="card mb-4" id="payment-info-card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-credit-card me-2"></i>اطلاعات پرداخت
                            </h6>
                        </div>
                        <div class="card-body">
                            <div id="payment-details">
                                <!-- جزئیات پرداخت توسط JavaScript تکمیل می‌شود -->
                            </div>
                        </div>
                    </div>

                    <!-- تایید نهایی -->
                    <div class="card">
                        <div class="card-body text-center">
                            <form method="POST" onsubmit="return confirmFinalOrder()">
                                <input type="hidden" name="order_data" id="final-order-data">
                                <div class="form-check d-inline-block mb-3">
                                    <input class="form-check-input" type="checkbox" id="terms-check" required>
                                    <label class="form-check-label" for="terms-check">
                                        تمام اطلاعات را بررسی کردم و با ثبت سفارش موافقم
                                    </label>
                                </div>
                                <br>
                                <button type="submit" name="confirm_order" class="btn btn-success btn-lg">
                                    <i class="fas fa-check me-2"></i>تایید فاکتور و نهایی کردن سفارش
                                </button>
                                <br>
                                <small class="text-muted mt-2 d-block">
                                    با تایید سفارش، امکان تغییر آن وجود ندارد
                                </small>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.list-group-item {
    border-left: none;
    border-right: none;
}

.list-group-item:first-child {
    border-top: none;
}

.list-group-item:last-child {
    border-bottom: none;
}

#invoice-container {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 0 20px rgba(0,0,0,0.1);
}

.table-bordered th,
.table-bordered td {
    border: 1px solid #dee2e6;
}

.display-4 {
    font-size: 2.5rem;
    font-weight: 700;
}

@media print {
    .btn, .card-header, .alert {
        display: none !important;
    }
    
    #invoice-container {
        box-shadow: none;
        padding: 0;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // دریافت اطلاعات سفارش از sessionStorage
    const orderData = sessionStorage.getItem('orderData');
    if (orderData && !<?php echo !empty($message) ? 'true' : 'false'; ?>) {
        const data = JSON.parse(orderData);
        displayInvoice(data);
    } else if (!<?php echo !empty($message) ? 'true' : 'false'; ?>) {
        // اگر اطلاعات سفارش وجود ندارد، هدایت به صفحه سفارش
        window.location.href = 'order.php';
    }
});

async function displayInvoice(orderData) {
    try {
        // محاسبه نهایی سفارش
        const calculationResponse = await fetch('../ajax/calculate_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                items: Object.values(orderData.items),
                accessories: Object.values(orderData.selectedAccessories || {}),
                selected_benefit: orderData.selectedBenefit,
                wallet_used: orderData.walletUsed || 0,
                user_id: <?php echo $_SESSION['user_id']; ?>
            })
        });

        const calculation = await calculationResponse.json();
        
        if (!calculation.success) {
            throw new Error(calculation.message);
        }

        // نمایش آیتم‌های سفارش
        displayOrderItems(Object.values(orderData.items));
        
        // نمایش اکسسوری‌ها
        if (orderData.selectedAccessories && Object.keys(orderData.selectedAccessories).length > 0) {
            displayAccessories(Object.values(orderData.selectedAccessories));
        }
        
        // نمایش مبالغ
        displayAmounts(calculation);
        
        // نمایش سود مشتری
        displayProfit(calculation.profit_details);
        
        // نمایش اطلاعات پرداخت
        displayPaymentInfo(orderData, calculation);
        
        // ذخیره اطلاعات برای ارسال
        document.getElementById('final-order-data').value = JSON.stringify({
            items: Object.values(orderData.items),
            accessories: Object.values(orderData.selectedAccessories || {}),
            selected_benefit: orderData.selectedBenefit,
            wallet_used: calculation.wallet_used,
            total_amount: calculation.total_amount,
            discount_amount: calculation.discount_amount,
            final_amount: calculation.final_amount,
            accessories_value: calculation.profit_details.accessories_value,
            applied_rule_id: calculation.applicable_rule?.id || null,
            payment_method: getPaymentMethod(orderData.selectedBenefit),
            check_days: getCheckDays(orderData.selectedBenefit, orderData.currentRule)
        });

        // ذخیره در session برای استفاده در PHP
        const formData = new FormData();
        formData.append('action', 'save_order_data');
        formData.append('order_data', document.getElementById('final-order-data').value);
        
        fetch('', {
            method: 'POST',
            body: formData
        });

    } catch (error) {
        console.error('خطا در نمایش فاکتور:', error);
        alert('خطا در بارگذاری فاکتور. لطفاً مجدداً تلاش کنید.');
        window.location.href = 'order.php';
    }
}

function displayOrderItems(items) {
    const tbody = document.getElementById('invoice-items');
    tbody.innerHTML = '';
    
    items.forEach((item, index) => {
        const row = tbody.insertRow();
        row.innerHTML = `
            <td>${index + 1}</td>
            <td>${item.productName}</td>
            <td><code>${item.productCode}</code></td>
            <td>${formatPrice(item.unitPrice)}</td>
            <td class="text-center">${item.quantity}</td>
            <td>${formatPrice(item.totalPrice)}</td>
        `;
    });
}

function displayAccessories(accessories) {
    if (accessories.length === 0) return;
    
    const card = document.getElementById('accessories-card');
    const tbody = document.getElementById('accessories-items');
    
    tbody.innerHTML = '';
    accessories.forEach(item => {
        const row = tbody.insertRow();
        row.innerHTML = `
            <td>${item.productName}</td>
            <td><code>${item.productCode}</code></td>
            <td>${formatPrice(item.totalPrice)}</td>
        `;
    });
    
    card.style.display = 'block';
}

function displayAmounts(calculation) {
    document.getElementById('invoice-subtotal').textContent = formatPrice(calculation.total_amount);
    document.getElementById('invoice-final').textContent = formatPrice(calculation.final_amount);
    
    if (calculation.discount_amount > 0) {
        document.getElementById('discount-row').style.display = '';
        document.getElementById('invoice-discount').textContent = '- ' + formatPrice(calculation.discount_amount);
    }
    
    if (calculation.wallet_used > 0) {
        document.getElementById('wallet-row').style.display = '';
        document.getElementById('invoice-wallet').textContent = '- ' + formatPrice(calculation.wallet_used);
    }
}

function displayProfit(profitDetails) {
    document.getElementById('price-difference').textContent = formatPrice(Math.max(0, profitDetails.price_difference));
    document.getElementById('accessories-value').textContent = formatPrice(profitDetails.accessories_value);
    document.getElementById('wallet-value').textContent = formatPrice(profitDetails.wallet_used);
    document.getElementById('discount-value').textContent = formatPrice(profitDetails.discount_amount);
    document.getElementById('total-profit').textContent = formatPrice(profitDetails.total_profit);
}

function displayPaymentInfo(orderData, calculation) {
    const container = document.getElementById('payment-details');
    let html = '';
    
    const paymentMethod = getPaymentMethod(orderData.selectedBenefit);
    
    switch (paymentMethod) {
        case 'cash':
            html = `
                <div class="alert alert-info">
                    <i class="fas fa-money-bill-wave me-2"></i>
                    <strong>پرداخت نقدی</strong>
                    <br><small>مبلغ قابل پرداخت: ${formatPrice(calculation.final_amount)}</small>
                </div>
            `;
            break;
            
        case 'check':
            const checkDays = getCheckDays(orderData.selectedBenefit, orderData.currentRule);
            html = `
                <div class="alert alert-warning">
                    <i class="fas fa-file-invoice me-2"></i>
                    <strong>پرداخت چکی</strong>
                    <br><small>مبلغ: ${formatPrice(calculation.final_amount)}</small>
                    <br><small>مدت تسویه: ${checkDays} روز</small>
                </div>
            `;
            break;
            
        case 'wallet':
            html = `
                <div class="alert alert-success">
                    <i class="fas fa-wallet me-2"></i>
                    <strong>پرداخت از کیف پول</strong>
                    <br><small>مبلغ پرداخت شده: ${formatPrice(calculation.wallet_used)}</small>
                </div>
            `;
            break;
    }
    
    container.innerHTML = html;
}

function getPaymentMethod(selectedBenefit) {
    if (selectedBenefit === 'check') return 'check';
    return 'cash';
}

function getCheckDays(selectedBenefit, currentRule) {
    if (selectedBenefit === 'check' && currentRule && currentRule.benefit_type === 'check') {
        return currentRule.benefit_value;
    }
    return 0;
}

function formatPrice(price) {
    return new Intl.NumberFormat('fa-IR').format(price) + ' ریال';
}

function confirmFinalOrder() {
    return confirm('آیا از نهایی کردن سفارش اطمینان دارید؟ پس از تایید امکان تغییر وجود نخواهد داشت.');
}

// چاپ فاکتور
function printInvoice() {
    window.print();
}
</script>

<?php
// ذخیره اطلاعات سفارش در session برای استفاده در PHP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_order_data') {
    $_SESSION['order_data'] = json_decode($_POST['order_data'], true);
    exit;
}
?>

<?php include '../includes/footer.php'; ?>