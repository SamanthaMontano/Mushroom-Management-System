<?php
class Sale extends Model
{
    protected string $table = 'sales';
    protected string $primaryKey = 'sale_id';

    public function allWithSeller(): array
    {
        return $this->query(
            "SELECT s.*, DATE_ADD(s.sale_date, INTERVAL 1 MONTH) AS next_payment_due,
                    CONCAT(e.first_name,' ',e.last_name) AS seller_name
             FROM sales s LEFT JOIN employees e ON e.employee_id = s.sold_by
             ORDER BY s.sale_date DESC, s.sale_id DESC"
        );
    }

    public function productSalesOverview(): array
    {
        return $this->query(
            "SELECT product_group,
                    SUM(quantity) AS quantity_sold,
                    SUM(total_amount) AS total_sales,
                    SUM(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE 0 END) AS paid_sales,
                    SUM(CASE WHEN payment_status IN ('Pending','Partial') THEN total_amount ELSE 0 END) AS unpaid_sales,
                    COUNT(*) AS transaction_count
             FROM (
                 SELECT CASE
                            WHEN LOWER(product_name) LIKE '%fruiting bag%' THEN 'Fruiting Bags'
                            WHEN LOWER(product_name) LIKE '%oyster mushroom%' THEN 'Oyster Mushroom'
                        END AS product_group,
                        quantity, total_amount, payment_status
                 FROM sales
             ) AS categorized_sales
             WHERE product_group IS NOT NULL
             GROUP BY product_group
             ORDER BY product_group ASC"
        );
    }

    public function financialOverview(): array
    {
        return $this->queryOne(
            "SELECT COALESCE(SUM(total_amount),0) AS total_sales,
                    COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE 0 END),0) AS paid_sales,
                    COALESCE(SUM(CASE WHEN payment_status IN ('Pending','Partial') THEN total_amount ELSE 0 END),0) AS unpaid_sales
             FROM sales"
        ) ?: ['total_sales' => 0, 'paid_sales' => 0, 'unpaid_sales' => 0];
    }

    public function receiptById(int $id)
    {
        return $this->queryOne(
            "SELECT s.*, DATE_ADD(s.sale_date, INTERVAL 1 MONTH) AS next_payment_due,
                    CONCAT(e.first_name,' ',e.last_name) AS seller_name
             FROM sales s LEFT JOIN employees e ON e.employee_id = s.sold_by
             WHERE s.sale_id = :sale_id
             LIMIT 1",
            ['sale_id' => $id]
        );
    }

    public function generateInvoiceNo(): string
    {
        $year = date('Y');
        $count = (int) $this->scalar("SELECT COUNT(*) FROM sales WHERE invoice_no LIKE :p", ['p' => "INV-{$year}-%"]);
        return sprintf('INV-%s-%04d', $year, $count + 1);
    }

    public function forDropdown(): array
    {
        return $this->query("SELECT sale_id, invoice_no, customer_name, product_name FROM sales ORDER BY sale_date DESC");
    }
}
