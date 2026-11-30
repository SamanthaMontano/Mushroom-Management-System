<?php
class QualityController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireOwner();
    }

    public function index()
    {
        $quality = $this->model('Quality');
        $this->view('quality/index', [
            'pageTitle' => 'Quality & Losses',
            'rejected' => $quality->rejected(),
            'returns' => $quality->returns(),
            'losses' => $quality->losses(),
            'sales' => $this->model('Sale')->forDropdown(),
            'employees' => $this->model('Employee')->activeEmployees(),
        ]);
    }

    public function rejectedStore()
    {
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            if ($qty <= 0 || trim((string) $this->input('product_name')) === '') {
                $this->setFlash('danger', 'Enter a product name and rejected quantity greater than zero.');
            } else {
                $db = Database::getConnection();
                $stmt = $db->prepare(
                    "INSERT INTO rejected_products (product_name,quantity,unit,date_rejected,reason,recorded_by,remarks)
                     VALUES (:name,:qty,:unit,:date,:reason,:by,:remarks)"
                );
                $stmt->execute([
                    'name' => $this->input('product_name'), 'qty' => $qty, 'unit' => $this->input('unit', 'kg'),
                    'date' => $this->input('date_rejected'), 'reason' => $this->input('reason'),
                    'by' => $_SESSION['employee_id'], 'remarks' => $this->input('remarks'),
                ]);
                $this->setFlash('success', 'Rejected product recorded.');
            }
        }
        $this->redirect('quality');
    }

    public function returnStore()
    {
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $action = $this->input('action_taken', 'Pending');
            $inspection = $this->input('inspection_status', 'Pending');
            if ($qty <= 0) {
                $this->setFlash('danger', 'Return quantity must be greater than zero.');
            } else {
                $db = Database::getConnection();
                $db->beginTransaction();
                try {
                    $stmt = $db->prepare(
                        "INSERT INTO customer_returns (customer_name,sale_id,product_name,quantity,unit,date_returned,reason,product_condition,inspection_status,action_taken,remarks,recorded_by)
                         VALUES (:customer,:sale,:name,:qty,:unit,:date,:reason,:condition,:inspection,:action,:remarks,:by)"
                    );
                    $stmt->execute([
                        'customer' => $this->input('customer_name'), 'sale' => $this->input('sale_id') ?: null,
                        'name' => $this->input('product_name'), 'qty' => $qty, 'unit' => $this->input('unit', 'kg'),
                        'date' => $this->input('date_returned'), 'reason' => $this->input('reason'),
                        'condition' => $this->input('product_condition'), 'inspection' => $inspection,
                        'action' => $action, 'remarks' => $this->input('remarks'), 'by' => $_SESSION['employee_id'],
                    ]);
                    $returnId = (int) $db->lastInsertId();
                    if ($action === 'Restock' && $inspection === 'Approved') {
                        $fp = $db->prepare("SELECT * FROM finished_products WHERE LOWER(product_name)=LOWER(:name)");
                        $fp->execute(['name' => $this->input('product_name')]);
                        $row = $fp->fetch();
                        if (!$row) throw new RuntimeException('Product not found in finished inventory.');
                        $next = (float) $row['quantity'] + $qty;
                        $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $row['reorder_level']) ? 'Low Stock' : 'In Stock');
                        $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                            ->execute(['q' => $next, 's' => $status, 'id' => $row['finished_id']]);
                        $this->model('Inventory')->recordAdjustment('Finished', (int) $row['finished_id'], $row['product_name'], $qty, $row['unit'], 'Customer Return Restock', 'Customer Return', $returnId, 'Approved customer return restocked');
                    }
                    $db->commit();
                    $this->setFlash('success', 'Customer return recorded.');
                } catch (Throwable $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $this->setFlash('danger', 'Could not record return: ' . $e->getMessage());
                }
            }
        }
        $this->redirect('quality');
    }

    public function lossStore()
    {
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $inventoryType = $this->input('inventory_type', 'Raw');
            if ($qty <= 0) {
                $this->setFlash('danger', 'Loss quantity must be greater than zero.');
                $this->redirect('quality');
            }
            $db = Database::getConnection();
            $db->beginTransaction();
            try {
                $itemName = trim((string) $this->input('item_name'));
                $inventoryId = null;
                if ($inventoryType === 'Raw') {
                    $row = $db->prepare("SELECT * FROM inventory WHERE LOWER(item_name)=LOWER(:name)");
                    $row->execute(['name' => $itemName]);
                    $found = $row->fetch();
                    if (!$found) throw new RuntimeException('Raw inventory item not found.');
                    $inventoryId = (int) $found['inventory_id'];
                    $next = (float) $found['quantity'] - $qty;
                    if ($next < 0) throw new RuntimeException('Loss quantity exceeds available stock.');
                    $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $found['reorder_level']) ? 'Low Stock' : 'In Stock');
                    $db->prepare("UPDATE inventory SET quantity=:q,status=:s WHERE inventory_id=:id")
                        ->execute(['q' => $next, 's' => $status, 'id' => $inventoryId]);
                } else {
                    $row = $db->prepare("SELECT * FROM finished_products WHERE LOWER(product_name)=LOWER(:name)");
                    $row->execute(['name' => $itemName]);
                    $found = $row->fetch();
                    if (!$found) throw new RuntimeException('Finished product not found.');
                    $inventoryId = (int) $found['finished_id'];
                    $next = (float) $found['quantity'] - $qty;
                    if ($next < 0) throw new RuntimeException('Loss quantity exceeds available stock.');
                    $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $found['reorder_level']) ? 'Low Stock' : 'In Stock');
                    $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                        ->execute(['q' => $next, 's' => $status, 'id' => $inventoryId]);
                }
                $loss = $db->prepare(
                    "INSERT INTO farm_losses (item_name,quantity,unit,inventory_type,inventory_id,date_lost,category,reason,recorded_by,remarks)
                     VALUES (:name,:qty,:unit,:type,:inventory_id,:date,:category,:reason,:by,:remarks)"
                );
                $loss->execute([
                    'name' => $itemName, 'qty' => $qty, 'unit' => $this->input('unit', 'kg'),
                    'type' => $inventoryType, 'inventory_id' => $inventoryId, 'date' => $this->input('date_lost'),
                    'category' => $this->input('category', 'Other'), 'reason' => $this->input('reason'),
                    'by' => $_SESSION['employee_id'], 'remarks' => $this->input('remarks'),
                ]);
                $lossId = (int) $db->lastInsertId();
                $this->model('Inventory')->recordAdjustment($inventoryType, $inventoryId, $itemName, -$qty, $this->input('unit', 'kg'), 'Farm Loss', 'Farm Loss', $lossId, $this->input('reason'));
                $db->commit();
                $this->setFlash('success', 'Farm loss recorded and inventory updated.');
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not record loss: ' . $e->getMessage());
            }
        }
        $this->redirect('quality');
    }
}
