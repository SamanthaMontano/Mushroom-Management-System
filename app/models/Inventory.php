<?php
class Inventory extends Model
{
    protected string $table = 'inventory';
    protected string $primaryKey = 'inventory_id';

    public function all(string $orderBy = 'item_name ASC'): array
    {
        return parent::all($orderBy);
    }

    public static function deriveStatus(float $quantity, float $reorderLevel): string
    {
        if ($quantity <= 0) return 'Out of Stock';
        if ($quantity <= $reorderLevel) return 'Low Stock';
        return 'In Stock';
    }

    public function findFinished(string $productName)
    {
        return $this->queryOne(
            "SELECT * FROM finished_products WHERE LOWER(product_name) = LOWER(:name) LIMIT 1",
            ['name' => trim($productName)]
        );
    }

    public function ensureFinished(string $productName, float $quantity = 0, string $unit = 'kg', ?string $date = null): int
    {
        $existing = $this->findFinished($productName);
        if ($existing) {
            $id = (int) $existing['finished_id'];
            $next = (float) $existing['quantity'] + $quantity;
            $reorder = (float) $existing['reorder_level'];
            $stmt = $this->db->prepare("UPDATE finished_products SET quantity=:q, unit=:u, production_date=COALESCE(production_date,:d), status=:s WHERE finished_id=:id");
            $stmt->execute(['q' => $next, 'u' => $unit, 'd' => $date, 's' => self::deriveStatus($next, $reorder), 'id' => $id]);
            return $id;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO finished_products (product_name,quantity,unit,production_date,reorder_level,status)
             VALUES (:name,:q,:u,:d,0,:s)"
        );
        $stmt->execute([
            'name' => trim($productName),
            'q' => $quantity,
            'u' => $unit,
            'd' => $date,
            's' => self::deriveStatus($quantity, 0),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function adjustFinished(int $finishedId, float $change, string $unit, string $type, ?string $referenceType = null, ?int $referenceId = null, string $notes = ''): bool
    {
        $this->db->beginTransaction();
        try {
            $row = $this->queryOne("SELECT * FROM finished_products WHERE finished_id=:id FOR UPDATE", ['id' => $finishedId]);
            if (!$row) throw new RuntimeException('Finished product not found.');
            $next = (float) $row['quantity'] + $change;
            if ($next < 0) throw new RuntimeException('Insufficient finished product stock.');

            $stmt = $this->db->prepare("UPDATE finished_products SET quantity=:q,status=:s,unit=:u WHERE finished_id=:id");
            $stmt->execute([
                'q' => $next,
                's' => self::deriveStatus($next, (float) $row['reorder_level']),
                'u' => $unit,
                'id' => $finishedId,
            ]);
            $this->recordAdjustment('Finished', $finishedId, $row['product_name'], $change, $unit, $type, $referenceType, $referenceId, $notes);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function adjustRaw(int $inventoryId, float $change, string $type, ?string $referenceType = null, ?int $referenceId = null, string $notes = ''): bool
    {
        $this->db->beginTransaction();
        try {
            $row = $this->queryOne("SELECT * FROM inventory WHERE inventory_id=:id FOR UPDATE", ['id' => $inventoryId]);
            if (!$row) throw new RuntimeException('Raw inventory item not found.');
            $next = (float) $row['quantity'] + $change;
            if ($next < 0) throw new RuntimeException('Insufficient raw material stock.');
            $stmt = $this->db->prepare("UPDATE inventory SET quantity=:q,status=:s WHERE inventory_id=:id");
            $stmt->execute(['q' => $next, 's' => self::deriveStatus($next, (float) $row['reorder_level']), 'id' => $inventoryId]);
            $this->recordAdjustment('Raw', $inventoryId, $row['item_name'], $change, $row['unit'], $type, $referenceType, $referenceId, $notes);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function allFinished(): array
    {
        $order = "CASE status WHEN 'Out of Stock' THEN 0 WHEN 'Low Stock' THEN 1 ELSE 2 END, production_date DESC, finished_id DESC";
        return $this->query("SELECT * FROM finished_products ORDER BY {$order}");
    }

    public function allRaw(): array
    {
        $order = "CASE status WHEN 'Out of Stock' THEN 0 WHEN 'Low Stock' THEN 1 ELSE 2 END, created_at DESC, inventory_id DESC";
        return $this->query("SELECT * FROM inventory ORDER BY {$order}");
    }

    public function allAdjustments(): array
    {
        return $this->query(
            "SELECT ia.*, CONCAT(e.first_name,' ',e.last_name) AS adjusted_name
             FROM inventory_adjustments ia LEFT JOIN employees e ON e.employee_id=ia.adjusted_by
             ORDER BY ia.created_at DESC, ia.adjustment_id DESC"
        );
    }

    public function recordAdjustment(string $type, int $inventoryId, string $itemName, float $change, string $unit, string $adjustmentType, ?string $referenceType, ?int $referenceId, string $notes): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO inventory_adjustments (inventory_type,inventory_id,item_name,quantity_change,unit,adjustment_type,reference_type,reference_id,adjusted_by,notes)
             VALUES (:type,:id,:name,:change,:unit,:adjustment,:ref_type,:ref_id,:by,:notes)"
        );
        $stmt->execute([
            'type' => $type, 'id' => $inventoryId, 'name' => $itemName, 'change' => $change, 'unit' => $unit,
            'adjustment' => $adjustmentType, 'ref_type' => $referenceType, 'ref_id' => $referenceId,
            'by' => $_SESSION['employee_id'] ?? null, 'notes' => $notes,
        ]);
    }
}
