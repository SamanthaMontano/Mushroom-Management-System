<?php
class Delivery extends Model
{
    protected string $table = 'delivery';
    protected string $primaryKey = 'delivery_id';

    public function allWithSale(): array
    {
        return $this->query(
            "SELECT d.*, s.invoice_no, s.customer_name, s.product_name
             FROM delivery d JOIN sales s ON s.sale_id = d.sale_id
            ORDER BY
               CASE
                   WHEN d.delivery_method = 'Pick up by the customer' THEN d.pickup_date
                   ELSE d.delivery_date
               END DESC,
               d.delivery_id DESC"
        );
    }
}
