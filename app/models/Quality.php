<?php
class Quality extends Model
{
    public function rejected(): array
    {
        return $this->query(
            "SELECT r.*, CONCAT(e.first_name,' ',e.last_name) AS recorder
             FROM rejected_products r LEFT JOIN employees e ON e.employee_id=r.recorded_by
             ORDER BY r.date_rejected DESC,r.rejected_id DESC"
        );
    }

    public function returns(): array
    {
        return $this->query(
            "SELECT r.*, s.invoice_no, CONCAT(e.first_name,' ',e.last_name) AS recorder
             FROM customer_returns r
             LEFT JOIN sales s ON s.sale_id=r.sale_id
             LEFT JOIN employees e ON e.employee_id=r.recorded_by
             ORDER BY r.date_returned DESC,r.return_id DESC"
        );
    }

    public function losses(): array
    {
        return $this->query(
            "SELECT l.*, CONCAT(e.first_name,' ',e.last_name) AS recorder
             FROM farm_losses l LEFT JOIN employees e ON e.employee_id=l.recorded_by
             ORDER BY l.date_lost DESC,l.loss_id DESC"
        );
    }
}
