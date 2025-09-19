<?php
// customer/order.php
require_once '../config/config.php';

// بررسی ورود کاربر
if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

// بررسی نقش مشتری
if (get_user_role() != 'customer') {
    redirect(SITE_URL . 'admin/');
}

$product = new Product($db);
$category = new Category($db);
$orderRule = new OrderRule($db);
$wallet = new Wallet($db);

// دریافت محصولات
$products = $product->getAll();
$categories = $category->getAll();

// دریافت موجودی کیف پول
$wallet_balance = $wallet->getBalance($_SESSION['user_id']);

// حداقل مبلغ سفارش
$min_order_amount = $settings->get('min_order_amount') ?: 150000000;

$customer_type = get_customer_type();
$page_title = 'ثبت سفارش جدید';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- سایدبار دسته‌بندی‌ها -->
        <nav class="col-md-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <h6 class="sidebar-heading px-3 mt-2 mb-1 text-muted">
                    <span>دسته‌بندی‌ها</span>
                </h6>
                <ul class="nav flex-column mb-2">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" onclick="filterByCategory('all')">
                            <i class="fas fa-list"></i> همه محصولات
                        </a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="filterByCategory(<?php echo $cat['id']; ?>)">
                                <i class="fas fa-tag"></i>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>

        <!-- محتوای اصلی -->
        <main class="col-md-10 ms-sm-auto px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">ثبت سفارش جدید</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-outline-info" onclick="clearOrder()">
                            <i class="fas fa-trash me-1"></i>پاک کردن سفارش
                        </button>
                    </div>
                </div>
            </div>

            <!-- جستجو -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <label class="form-label">جستجو در محصولات</label>
                            <input type="text" class="form-control" id="product_search" 
                                   placeholder="نام محصول، کد یا توضیحات...">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-primary" onclick="searchProducts()">
                                <i class="fas fa-search me-1"></i>جستجو
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- جدول سفارش -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-shopping-cart me-2"></i>سفارش شما
                    </h5>
                </div>
                <div class="card-body">
                    <div id="order-items-container">
                        <div class="table-responsive">
                            <table class="table table-hover" id="order-table">
                                <thead>
                                    <tr>
                                        <th>تصویر</th>
                                        <th>عنوان محصول</th>
                                        <th>کد محصول</th>
                                        <th>قیمت واحد (ریال)</th>
                                        <th>تعداد</th>
                                        <th>جمع (ریال)</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody id="order-items">
                                    <tr id="empty-order-row">
                                        <td colspan="7" class="text-center text-muted py-5">
                                            <i class="fas fa-cart-plus fa-3x mb-3"></i>
                                            <br>هیچ محصولی به سفارش اضافه نشده است
                                            <br><small>از لیست زیر محصولات خود را انتخاب کنید</small>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot id="order-summary" style="display: none;">
                                    <tr class="table-info">
                                        <td colspan="5" class="text-end"><strong>مجموع:</strong></td>
                                        <td><strong id="order-total">0</strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- نمایش حداقل مبلغ سفارش -->
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>حداقل مبلغ سفارش:</strong> <?php echo format_price($min_order_amount); ?>
                    </div>
                </div>
            </div>

            <!-- امتیازات سفارش -->
            <div class="card mb-4" id="order-benefits-card" style="display: none;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-gift me-2"></i>امتیازات این سفارش
                    </h5>
                </div>
                <div class="card-body">
                    <div id="benefits-container"></div>
                </div>
            </div>

            <!-- تشویق برای سفارش بیشتر -->
            <div class="card mb-4" id="encouragement-card" style="display: none;">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-arrow-up me-2"></i>فرصت استثنایی!
                    </h5>
                </div>
                <div class="card-body">
                    <div id="encouragement-container"></div>
                </div>
            </div>

            <!-- کیف پول -->
            <?php if ($wallet_balance > 0): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-wallet me-2"></i>کیف پول شما
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <p class="mb-2">
                                <strong>موجودی کیف پول:</strong> <?php echo format_price($wallet_balance); ?>
                            </p>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="use_wallet" onchange="toggleWalletUsage()">
                                <label class="form-check-label" for="use_wallet">
                                    استفاده از موجودی کیف پول
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <input type="number" class="form-control" id="wallet_amount" 
                                   max="<?php echo $wallet_balance; ?>" min="0" step="1000" 
                                   placeholder="مبلغ مورد نظر" disabled onchange="updateOrderTotal()">
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- دکمه مشاهده فاکتور -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <button type="button" class="btn btn-success btn-lg" id="view-invoice-btn" 
                            onclick="viewInvoice()" disabled>
                        <i class="fas fa-file-invoice me-2"></i>مشاهده فاکتور
                    </button>
                    <div class="mt-2">
                        <small class="text-muted">حداقل مبلغ سفارش: <?php echo format_price($min_order_amount); ?></small>
                    </div>
                </div>
            </div>

            <!-- لیست محصولات -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-box me-2"></i>محصولات موجود
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row" id="products-container">
                        <?php foreach ($products as $prod): ?>
                            <?php 
                            $price = $product->getPrice($prod['id'], $customer_type);
                            $categories_list = $product->getProductCategories($prod['id']);
                            $category_names = implode(', ', array_column($categories_list, 'name'));
                            $category_ids = array_column($categories_list, 'id');
                            ?>
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4 product-item" 
                                 data-product-id="<?php echo $prod['id']; ?>"
                                 data-categories="<?php echo implode(',', $category_ids); ?>">
                                <div class="card h-100">
                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                         style="height: 200px;">
                                        <?php if (!empty($prod['main_image_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($prod['main_image_url']); ?>" 
                                                 class="img-fluid" style="max-height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <i class="fas fa-image fa-3x text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($prod['name']); ?></h6>
                                        <p class="card-text">
                                            <small class="text-muted">
                                                کد: <?php echo htmlspecialchars($prod['code']); ?>
                                            </small><br>
                                            <small class="text-muted">
                                                دسته: <?php echo htmlspecialchars($category_names); ?>
                                            </small>
                                        </p>
                                        <div class="price-display mb-3">
                                            <strong><?php echo format_price($price); ?></strong>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <button type="button" class="btn btn-primary btn-sm w-100" 
                                                onclick="addToOrder(<?php echo $prod['id']; ?>, '<?php echo addslashes($prod['name']); ?>', '<?php echo $prod['code']; ?>', <?php echo $price; ?>)">
                                            <i class="fas fa-cart-plus me-1"></i>افزودن به سفارش
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal انتخاب اکسسوری -->
<div class="modal fade" id="accessoryModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">انتخاب اکسسوری رایگان</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-gift me-2"></i>
                    می‌توانید تا <strong id="max-accessory-value">0</strong> ریال اکسسوری انتخاب کنید.
                    <br><small>مبلغ انتخاب شده: <span id="selected-accessory-value">0</span> ریال</small>
                </div>
                <div class="row" id="accessory-products"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary" onclick="confirmAccessorySelection()">تایید انتخاب</button>
            </div>
        </div>
    </div>
</div>

<style>
.product-item {
    transition: transform 0.2s ease;
}

.product-item:hover {
    transform: translateY(-5px);
}

.sidebar .nav-link {
    color: #495057;
    padding: 0.75rem 1rem;
    border-radius: 0.375rem;
    margin-bottom: 0.25rem;
    transition: all 0.3s ease;
}

.sidebar .nav-link:hover,
.sidebar .nav-link.active {
    background-color: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.price-display {
    font-size: 1.1rem;
    font-weight: 600;
    color: #28a745;
}

#order-table tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.benefit-option {
    border: 2px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.benefit-option:hover {
    border-color: #28a745;
    background-color: rgba(40, 167, 69, 0.05);
}

.benefit-option.selected {
    border-color: #28a745;
    background-color: rgba(40, 167, 69, 0.1);
}

.encouragement-progress {
    height: 20px;
    border-radius: 10px;
    background-color: #e9ecef;
    overflow: hidden;
}

.encouragement-progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 0.5s ease;
}
</style>

<script>
let orderItems = {};
let selectedBenefit = null;
let selectedAccessories = {};
let currentRule = null;

// داده‌های محصولات
const productsData = <?php echo json_encode($products); ?>;
const customerType = '<?php echo $customer_type; ?>';
const minOrderAmount = <?php echo $min_order_amount; ?>;
const walletBalance = <?php echo $wallet_balance; ?>;

document.addEventListener('DOMContentLoaded', function() {
    updateOrderDisplay();
});

// افزودن محصول به سفارش
function addToOrder(productId, productName, productCode, unitPrice) {
    if (orderItems[productId]) {
        orderItems[productId].quantity += 1;
        orderItems[productId].totalPrice = orderItems[productId].quantity * unitPrice;
    } else {
        orderItems[productId] = {
            productId: productId,
            productName: productName,
            productCode: productCode,
            unitPrice: unitPrice,
            quantity: 1,
            totalPrice: unitPrice
        };
    }
    
    updateOrderDisplay();
    showNotification('محصول به سفارش اضافه شد', 'success');
}

// بروزرسانی نمایش سفارش
function updateOrderDisplay() {
    const tbody = document.getElementById('order-items');
    const emptyRow = document.getElementById('empty-order-row');
    const orderSummary = document.getElementById('order-summary');
    
    // پاک کردن آیتم‌های قبلی
    tbody.innerHTML = '';
    
    if (Object.keys(orderItems).length === 0) {
        tbody.appendChild(emptyRow);
        orderSummary.style.display = 'none';
        document.getElementById('view-invoice-btn').disabled = true;
    } else {
        orderSummary.style.display = '';
        
        Object.values(orderItems).forEach(item => {
            const row = createOrderItemRow(item);
            tbody.appendChild(row);
        });
    }
    
    updateOrderTotal();
}

// ایجاد ردیف آیتم سفارش
function createOrderItemRow(item) {
    const row = document.createElement('tr');
    
    // یافتن تصویر محصول
    const product = productsData.find(p => p.id == item.productId);
    const imageUrl = product?.main_image_url || '';
    
    row.innerHTML = `
        <td>
            <div style="width: 60px; height: 60px;" class="bg-light d-flex align-items-center justify-content-center rounded">
                ${imageUrl ? 
                    `<img src="${imageUrl}" class="img-fluid rounded" style="max-width: 100%; max-height: 100%; object-fit: cover;">` :
                    `<i class="fas fa-image text-muted"></i>`
                }
            </div>
        </td>
        <td>
            <strong>${item.productName}</strong>
        </td>
        <td>
            <code>${item.productCode}</code>
        </td>
        <td>
            ${formatPrice(item.unitPrice)}
        </td>
        <td>
            <div class="input-group" style="width: 120px;">
                <button class="btn btn-outline-secondary btn-sm" type="button" onclick="changeQuantity(${item.productId}, -1)">
                    <i class="fas fa-minus"></i>
                </button>
                <input type="number" class="form-control form-control-sm text-center" 
                       value="${item.quantity}" min="1" 
                       onchange="setQuantity(${item.productId}, this.value)">
                <button class="btn btn-outline-secondary btn-sm" type="button" onclick="changeQuantity(${item.productId}, 1)">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </td>
        <td>
            <strong>${formatPrice(item.totalPrice)}</strong>
        </td>
        <td>
            <button class="btn btn-outline-danger btn-sm" onclick="removeFromOrder(${item.productId})">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    
    return row;
}

// تغییر تعداد محصول
function changeQuantity(productId, change) {
    if (orderItems[productId]) {
        const newQuantity = orderItems[productId].quantity + change;
        if (newQuantity <= 0) {
            removeFromOrder(productId);
        } else {
            orderItems[productId].quantity = newQuantity;
            orderItems[productId].totalPrice = newQuantity * orderItems[productId].unitPrice;
            updateOrderDisplay();
        }
    }
}

// تنظیم مستقیم تعداد
function setQuantity(productId, quantity) {
    quantity = parseInt(quantity);
    if (quantity <= 0) {
        removeFromOrder(productId);
    } else if (orderItems[productId]) {
        orderItems[productId].quantity = quantity;
        orderItems[productId].totalPrice = quantity * orderItems[productId].unitPrice;
        updateOrderDisplay();
    }
}

// حذف محصول از سفارش
function removeFromOrder(productId) {
    delete orderItems[productId];
    updateOrderDisplay();
    showNotification('محصول از سفارش حذف شد', 'warning');
}

// پاک کردن کل سفارش
function clearOrder() {
    if (Object.keys(orderItems).length > 0) {
        if (confirm('آیا از پاک کردن کل سفارش اطمینان دارید؟')) {
            orderItems = {};
            selectedBenefit = null;
            selectedAccessories = {};
            updateOrderDisplay();
            showNotification('سفارش پاک شد', 'info');
        }
    }
}

// محاسبه و بروزرسانی مجموع سفارش
function updateOrderTotal() {
    const total = Object.values(orderItems).reduce((sum, item) => sum + item.totalPrice, 0);
    
    document.getElementById('order-total').textContent = formatPrice(total);
    
    // بررسی حداقل مبلغ سفارش
    const viewInvoiceBtn = document.getElementById('view-invoice-btn');
    if (total >= minOrderAmount) {
        viewInvoiceBtn.disabled = false;
        viewInvoiceBtn.classList.remove('btn-secondary');
        viewInvoiceBtn.classList.add('btn-success');
    } else {
        viewInvoiceBtn.disabled = true;
        viewInvoiceBtn.classList.remove('btn-success');
        viewInvoiceBtn.classList.add('btn-secondary');
    }
    
    // بررسی قوانین و امتیازات
    checkOrderBenefits(total);
}

// بررسی امتیازات سفارش
function checkOrderBenefits(total) {
    fetch('../ajax/get_order_benefits.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            amount: total,
            user_id: <?php echo $_SESSION['user_id']; ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayBenefits(data.benefits, data.rule);
            displayEncouragement(data.next_rule, total);
        }
    })
    .catch(error => {
        console.error('خطا در دریافت امتیازات:', error);
    });
}

// نمایش امتیازات
function displayBenefits(benefits, rule) {
    const benefitsCard = document.getElementById('order-benefits-card');
    const container = document.getElementById('benefits-container');
    
    if (!benefits || benefits.length === 0) {
        benefitsCard.style.display = 'none';
        return;
    }
    
    currentRule = rule;
    benefitsCard.style.display = 'block';
    
    let html = '<div class="row">';
    benefits.forEach((benefit, index) => {
        html += `
            <div class="col-md-6 mb-3">
                <div class="benefit-option ${selectedBenefit === benefit.type ? 'selected' : ''}" 
                     onclick="selectBenefit('${benefit.type}', ${index})">
                    <div class="d-flex align-items-center">
                        <div class="form-check me-3">
                            <input class="form-check-input" type="radio" name="benefit" 
                                   value="${benefit.type}" ${selectedBenefit === benefit.type ? 'checked' : ''}>
                        </div>
                        <div>
                            <h6 class="mb-1">${benefit.title}</h6>
                            <p class="mb-0 text-muted">${benefit.description}</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
}

// انتخاب امتیاز
function selectBenefit(type, index) {
    selectedBenefit = type;
    
    // بروزرسانی نمایش
    document.querySelectorAll('.benefit-option').forEach(option => {
        option.classList.remove('selected');
    });
    
    document.querySelectorAll('.benefit-option')[index].classList.add('selected');
    document.querySelectorAll('input[name="benefit"]')[index].checked = true;
    
    // اگر اکسسوری انتخاب شد، نمایش محصولات اکسسوری
    if (type === 'accessories') {
        showAccessoryModal();
    }
}

// نمایش تشویق برای سفارش بیشتر
function displayEncouragement(nextRule, currentTotal) {
    const encouragementCard = document.getElementById('encouragement-card');
    const container = document.getElementById('encouragement-container');
    
    if (!nextRule) {
        encouragementCard.style.display = 'none';
        return;
    }
    
    const needed = nextRule.min_amount - currentTotal;
    const progress = (currentTotal / nextRule.min_amount) * 100;
    
    encouragementCard.style.display = 'block';
    
    container.innerHTML = `
        <p class="mb-3">
            <strong>فقط ${formatPrice(needed)} دیگر اضافه کنید تا از امتیازات فوق‌العاده بهره‌مند شوید!</strong>
        </p>
        <div class="encouragement-progress mb-3">
            <div class="encouragement-progress-bar" style="width: ${Math.min(progress, 100)}%"></div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <small class="text-muted">مبلغ فعلی: ${formatPrice(currentTotal)}</small>
            </div>
            <div class="col-md-6 text-end">
                <small class="text-muted">هدف: ${formatPrice(nextRule.min_amount)}</small>
            </div>
        </div>
        <hr>
        <h6>امتیازات در انتظار شما:</h6>
        <p class="text-success mb-0">
            <i class="fas fa-gift me-1"></i>
            ${nextRule.benefit_description}
        </p>
    `;
}

// فرمت کردن قیمت
function formatPrice(price) {
    return new Intl.NumberFormat('fa-IR').format(price) + ' ریال';
}

// نمایش اعلان
function showNotification(message, type) {
    const alertClass = {
        'success': 'alert-success',
        'error': 'alert-danger', 
        'warning': 'alert-warning',
        'info': 'alert-info'
    }[type] || 'alert-info';
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 80px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.parentNode.removeChild(alertDiv);
        }
    }, 5000);
}

// مشاهده فاکتور
function viewInvoice() {
    const total = Object.values(orderItems).reduce((sum, item) => sum + item.totalPrice, 0);
    
    if (total < minOrderAmount) {
        showNotification('مبلغ سفارش کمتر از حداقل مجاز است', 'error');
        return;
    }
    
    // ذخیره اطلاعات سفارش در sessionStorage
    const orderData = {
        items: orderItems,
        selectedBenefit: selectedBenefit,
        selectedAccessories: selectedAccessories,
        currentRule: currentRule,
        walletUsed: document.getElementById('use_wallet')?.checked ? 
                    (document.getElementById('wallet_amount')?.value || 0) : 0
    };
    
    sessionStorage.setItem('orderData', JSON.stringify(orderData));
    
    // انتقال به صفحه فاکتور
    window.location.href = 'invoice.php';
}

// فیلتر بر اساس دسته‌بندی
function filterByCategory(categoryId) {
    const products = document.querySelectorAll('.product-item');
    
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    
    event.target.classList.add('active');
    
    products.forEach(product => {
        if (categoryId === 'all') {
            product.style.display = 'block';
        } else {
            const categories = product.dataset.categories.split(',');
            if (categories.includes(categoryId.toString())) {
                product.style.display = 'block';
            } else {
                product.style.display = 'none';
            }
        }
    });
}

// جستجو در محصولات
function searchProducts() {
    const searchTerm = document.getElementById('product_search').value.toLowerCase();
    const products = document.querySelectorAll('.product-item');
    
    products.forEach(product => {
        const productName = product.querySelector('.card-title').textContent.toLowerCase();
        const productCode = product.querySelector('.card-text').textContent.toLowerCase();
        
        if (productName.includes(searchTerm) || productCode.includes(searchTerm)) {
            product.style.display = 'block';
        } else {
            product.style.display = 'none';
        }
    });
}

// تغییر وضعیت استفاده از کیف پول
function toggleWalletUsage() {
    const useWallet = document.getElementById('use_wallet').checked;
    const walletAmountInput = document.getElementById('wallet_amount');
    
    if (useWallet) {
        walletAmountInput.disabled = false;
        walletAmountInput.focus();
    } else {
        walletAmountInput.disabled = true;
        walletAmountInput.value = '';
    }
    
    updateOrderTotal();
}

// نمایش modal اکسسوری
function showAccessoryModal() {
    if (!currentRule || currentRule.benefit_type !== 'accessories') {
        return;
    }
    
    // دریافت محصولات اکسسوری
    fetch('../ajax/get_accessories.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayAccessoryProducts(data.products, currentRule.benefit_value);
            document.getElementById('max-accessory-value').textContent = formatPrice(currentRule.benefit_value);
            updateSelectedAccessoryValue();
            
            const modal = new bootstrap.Modal(document.getElementById('accessoryModal'));
            modal.show();
        }
    })
    .catch(error => {
        console.error('خطا در دریافت اکسسوری‌ها:', error);
    });
}

// نمایش محصولات اکسسوری
function displayAccessoryProducts(products, maxValue) {
    const container = document.getElementById('accessory-products');
    
    let html = '';
    products.forEach(product => {
        const price = product.price;
        const isSelected = selectedAccessories[product.id];
        
        html += `
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card ${isSelected ? 'border-success' : ''}">
                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                         style="height: 150px;">
                        ${product.main_image_url ? 
                            `<img src="${product.main_image_url}" class="img-fluid" style="max-height: 100%; object-fit: cover;">` :
                            `<i class="fas fa-image fa-2x text-muted"></i>`
                        }
                    </div>
                    <div class="card-body">
                        <h6 class="card-title">${product.name}</h6>
                        <p class="card-text">
                            <small class="text-muted">کد: ${product.code}</small><br>
                            <strong class="text-success">${formatPrice(price)}</strong>
                        </p>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" 
                                   id="acc_${product.id}" ${isSelected ? 'checked' : ''}
                                   onchange="toggleAccessory(${product.id}, '${product.name.replace(/'/g, "\\'")}', '${product.code}', ${price})">
                            <label class="form-check-label" for="acc_${product.id}">
                                انتخاب
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// تغییر وضعیت انتخاب اکسسوری
function toggleAccessory(productId, productName, productCode, price) {
    if (selectedAccessories[productId]) {
        delete selectedAccessories[productId];
    } else {
        const currentTotal = Object.values(selectedAccessories).reduce((sum, item) => sum + item.totalPrice, 0);
        
        if (currentTotal + price <= currentRule.benefit_value) {
            selectedAccessories[productId] = {
                productId: productId,
                productName: productName,
                productCode: productCode,
                unitPrice: price,
                quantity: 1,
                totalPrice: price
            };
        } else {
            document.getElementById(`acc_${productId}`).checked = false;
            showNotification('مجموع اکسسوری‌های انتخابی از حد مجاز تجاوز می‌کند', 'error');
        }
    }
    
    updateSelectedAccessoryValue();
}

// بروزرسانی مقدار اکسسوری انتخاب شده
function updateSelectedAccessoryValue() {
    const total = Object.values(selectedAccessories).reduce((sum, item) => sum + item.totalPrice, 0);
    document.getElementById('selected-accessory-value').textContent = formatPrice(total);
}

// تایید انتخاب اکسسوری
function confirmAccessorySelection() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('accessoryModal'));
    modal.hide();
    
    showNotification('اکسسوری‌های انتخابی به سفارش اضافه شدند', 'success');
}

// اضافه کردن event listener برای جستجو
document.getElementById('product_search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchProducts();
    }
});

// اضافه کردن event listener برای sidebar در موبایل
document.addEventListener('click', function(e) {
    const sidebar = document.querySelector('.sidebar');
    if (window.innerWidth < 768 && sidebar && !sidebar.contains(e.target)) {
        sidebar.classList.remove('show');
    }
});
</script>

<?php include '../includes/footer.php'; ?>