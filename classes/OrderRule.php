<?php
// classes/OrderRule.php
class OrderRule {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ایجاد قانون جدید
    public function create($data) {
        try {
            $query = "INSERT INTO order_rules (name, min_amount, max_amount, benefit_type, 
                     benefit_value, benefit_description, sort_order) 
                     VALUES (:name, :min_amount, :max_amount, :benefit_type, 
                     :benefit_value, :benefit_description, :sort_order)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':name', $data['name']);
            $stmt->bindParam(':min_amount', $data['min_amount']);
            $stmt->bindParam(':max_amount', $data['max_amount']);
            $stmt->bindParam(':benefit_type', $data['benefit_type']);
            $stmt->bindParam(':benefit_value', $data['benefit_value']);
            $stmt->bindParam(':benefit_description', $data['benefit_description']);
            $stmt->bindParam(':sort_order', $data['sort_order'] ?? 0);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // دریافت همه قوانین
    public function getAll($active_only = false) {
        try {
            $where_clause = $active_only ? "WHERE is_active = 1" : "";
            
            $query = "SELECT * FROM order_rules $where_clause ORDER BY sort_order ASC, min_amount ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت قانون بر اساس ID
    public function getById($id) {
        try {
            $query = "SELECT * FROM order_rules WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    // بروزرسانی قانون
    public function update($id, $data) {
        try {
            $fields = [];
            $params = [':id' => $id];
            
            foreach ($data as $key => $value) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            
            if (empty($fields)) return false;
            
            $query = "UPDATE order_rules SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            return false;
        }
    }

    // حذف قانون
    public function delete($id) {
        try {
            $query = "DELETE FROM order_rules WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // یافتن قانون مناسب بر اساس مبلغ
    public function findApplicableRule($amount) {
        try {
            $query = "SELECT * FROM order_rules 
                     WHERE :amount >= min_amount AND :amount <= max_amount 
                     AND is_active = 1 
                     ORDER BY sort_order ASC 
                     LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':amount', $amount);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    // دریافت قانون بعدی برای تشویق مشتری
    public function getNextRule($amount) {
        try {
            $query = "SELECT * FROM order_rules 
                     WHERE min_amount > :amount AND is_active = 1 
                     ORDER BY min_amount ASC 
                     LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':amount', $amount);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    // محاسبه تخفیف بر اساس قانون
    public function calculateDiscount($rule, $amount, $is_first_order = false) {
        if (!$rule) return 0;
        
        $discount = 0;
        
        // تخفیف اولین سفارش (10%)
        if ($is_first_order) {
            $discount = $amount * 0.1;
        }
        
        // تخفیف قانون (فقط اگر قانون شامل تخفیف نقدی باشد)
        if ($rule['benefit_type'] == 'discount' && !$is_first_order) {
            $discount = $amount * ($rule['benefit_value'] / 100);
        }
        
        return $discount;
    }

    // دریافت امتیازات قابل انتخاب
    public function getAvailableBenefits($rule, $is_first_order = false) {
        $benefits = [];
        
        if (!$rule) {
            // فقط تخفیف اولین سفارش
            if ($is_first_order) {
                $benefits[] = [
                    'type' => 'first_order_discount',
                    'title' => 'تخفیف اولین سفارش',
                    'description' => '10 درصد تخفیف ویژه اولین سفارش',
                    'value' => 10
                ];
            }
            return $benefits;
        }
        
        // امتیازات بر اساس قانون
        switch ($rule['benefit_type']) {
            case 'check':
                $benefits[] = [
                    'type' => 'check',
                    'title' => 'خرید چکی',
                    'description' => "پرداخت چک {$rule['benefit_value']} روزه",
                    'value' => $rule['benefit_value']
                ];
                break;
                
            case 'accessories':
                $benefits[] = [
                    'type' => 'accessories',
                    'title' => 'اکسسوری رایگان',
                    'description' => "انتخاب اکسسوری تا " . number_format($rule['benefit_value']) . " ریال",
                    'value' => $rule['benefit_value']
                ];
                break;
                
            case 'discount':
                // اگر اولین سفارش است، گزینه تخفیف نمایش داده نشود
                if (!$is_first_order) {
                    $benefits[] = [
                        'type' => 'discount',
                        'title' => 'تخفیف نقدی',
                        'description' => "{$rule['benefit_value']} درصد تخفیف برای پرداخت نقدی",
                        'value' => $rule['benefit_value']
                    ];
                }
                break;
        }
        
        // اضافه کردن تخفیف اولین سفارش (اگر قانون شامل تخفیف نباشد)
        if ($is_first_order && $rule['benefit_type'] != 'discount') {
            $benefits[] = [
                'type' => 'first_order_discount', 
                'title' => 'تخفیف اولین سفارش',
                'description' => '10 درصد تخفیف ویژه اولین سفارش',
                'value' => 10
            ];
        }
        
        return $benefits;
    }

    // ترجمه نوع امتیاز
    public static function translateBenefitType($type) {
        $types = [
            'check' => 'چک',
            'accessories' => 'اکسسوری رایگان',
            'discount' => 'تخفیف نقدی'
        ];
        return $types[$type] ?? $type;
    }

    // تبدیل مقدار امتیاز به متن
    public static function formatBenefitValue($type, $value) {
        switch ($type) {
            case 'check':
                return $value . ' روز';
            case 'accessories':
                return number_format($value) . ' ریال';
            case 'discount':
                return $value . ' درصد';
            default:
                return $value;
        }
    }

    // بررسی تداخل محدوده با قوانین موجود
    public function hasRangeConflict($min_amount, $max_amount, $exclude_id = null) {
        try {
            $query = "SELECT COUNT(*) as count FROM order_rules 
                     WHERE ((min_amount <= :min_amount AND max_amount >= :min_amount) OR
                            (min_amount <= :max_amount AND max_amount >= :max_amount) OR
                            (min_amount >= :min_amount AND max_amount <= :max_amount))
                     AND is_active = 1";
            
            $params = [
                ':min_amount' => $min_amount,
                ':max_amount' => $max_amount
            ];
            
            if ($exclude_id) {
                $query .= " AND id != :exclude_id";
                $params[':exclude_id'] = $exclude_id;
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    // تغییر وضعیت فعال/غیرفعال
    public function toggleStatus($id) {
        try {
            $query = "UPDATE order_rules SET is_active = !is_active WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>