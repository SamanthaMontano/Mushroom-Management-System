<?php
class SalesController extends Controller
{
    public function index()
    {
        $data = [
            'pageTitle' => 'Sales',
            'sales'     => $this->model('Sale')->allWithSeller(),
            'employees' => $this->model('Employee')->activeEmployees(),
            'nextInvoice' => $this->model('Sale')->generateInvoiceNo(),
            'finishedProducts' => $this->model('Inventory')->allFinished(),
            'salesFinancialOverview' => $this->model('Sale')->financialOverview(),
        ];
        $this->view('sales/index', $data);
    }

    public function receipt($id)
    {
        if (!ctype_digit((string) $id) || (int) $id < 1) {
            http_response_code(404);
            $this->bareView('sales/receipt', ['sale' => null]);
            return;
        }

        $sale = $this->model('Sale')->receiptById((int) $id);
        if (!$sale) {
            http_response_code(404);
        }

        $this->bareView('sales/receipt', ['sale' => $sale]);
    }

    public function store()
    {
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $price = (float) $this->input('unit_price', 0);
            $method = $this->input('delivery_method', 'Pick up by the customer');
            if ($qty <= 0) {
                $this->setFlash('danger', 'Sale quantity must be greater than zero.');
                $this->redirect('sales');
            }
            $db = Database::getConnection();
            try {
                $db->beginTransaction();
                $productName = trim((string) $this->input('product_name'));
                $fp = $db->prepare("SELECT * FROM finished_products WHERE LOWER(product_name)=LOWER(:name) LIMIT 1");
                $fp->execute(['name' => $productName]);
                $fpRow = $fp->fetch();
                if (!$fpRow) throw new RuntimeException('The selected product is not in finished inventory.');
                $next = (float) $fpRow['quantity'] - $qty;
                if ($next < 0) throw new RuntimeException('Insufficient finished product stock.');
                $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $fpRow['reorder_level']) ? 'Low Stock' : 'In Stock');
                $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                    ->execute(['q' => $next, 's' => $status, 'id' => $fpRow['finished_id']]);
                $sale = $db->prepare(
                    "INSERT INTO sales (invoice_no,customer_name,customer_contact,product_name,quantity,unit,unit_price,total_amount,sale_date,payment_status,delivery_method,delivery_address,pickup_date,delivery_date,fulfillment_status,sold_by)
                     VALUES (:invoice,:customer,:contact,:product,:quantity,:unit,:price,:total,:sale_date,:payment,:method,:address,:pickup,:delivery,:fulfillment,:sold_by)"
                );
                $sale->execute([
                    'invoice' => $this->input('invoice_no'), 'customer' => $this->input('customer_name'),
                    'contact' => $this->input('customer_contact'), 'product' => $productName, 'quantity' => $qty,
                    'unit' => $this->input('unit', 'kg'), 'price' => $price, 'total' => $qty * $price,
                    'sale_date' => $this->input('sale_date'), 'payment' => $this->input('payment_status', 'Paid'),
                    'method' => $method, 'address' => $this->input('delivery_address') ?: null,
                    'pickup' => $this->input('pickup_date') ?: null, 'delivery' => $this->input('delivery_date') ?: null,
                    'fulfillment' => $method === 'Pick up by the customer' ? 'Pending' : $this->input('owner_status', 'Pending'),
                    'sold_by' => $this->isOwner() ? ($this->input('sold_by') ?: null) : (int) ($_SESSION['employee_id'] ?? 0),
                ]);
                $saleId = (int) $db->lastInsertId();
                $db->prepare(
                    "INSERT INTO delivery (sale_id,delivery_method,pickup_date,delivery_address,delivery_date,delivery_status,delivery_fee,notes)
                     VALUES (:sale,:method,:pickup,:address,:date,:status,0,'Created from sales transaction')"
                )->execute([
                    'sale' => $saleId, 'method' => $method, 'pickup' => $this->input('pickup_date') ?: null,
                    'address' => $this->input('delivery_address') ?: '', 'date' => $this->input('delivery_date') ?: null,
                    'status' => $method === 'Pick up by the customer' ? 'Pending' : $this->input('owner_status', 'Pending'),
                ]);
                $this->model('Inventory')->recordAdjustment('Finished', (int) $fpRow['finished_id'], $productName, -$qty, $this->input('unit', 'kg'), 'Sale', 'Sale', $saleId, 'Sale inventory deduction');
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not record sale: ' . $e->getMessage());
                $this->redirect('sales');
            }
            $this->setFlash('success', 'Sale recorded successfully.');
        }
        $this->redirect('sales');
    }

    public function update($id)
    {
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $price = (float) $this->input('unit_price', 0);
            $db = Database::getConnection();
            try {
                $db->beginTransaction();
                $old = $db->prepare("SELECT * FROM sales WHERE sale_id=:id");
                $old->execute(['id' => (int) $id]);
                $oldRow = $old->fetch();
                if (!$oldRow) throw new RuntimeException('Sale not found.');
                $restore = $db->prepare("SELECT * FROM finished_products WHERE LOWER(product_name)=LOWER(:name)");
                $restore->execute(['name' => $oldRow['product_name']]);
                $restoreRow = $restore->fetch();
                if ($restoreRow) {
                    $restored = (float) $restoreRow['quantity'] + (float) $oldRow['quantity'];
                    $status = $restored <= 0 ? 'Out of Stock' : (($restored <= (float) $restoreRow['reorder_level']) ? 'Low Stock' : 'In Stock');
                    $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                        ->execute(['q' => $restored, 's' => $status, 'id' => $restoreRow['finished_id']]);
                    $this->model('Inventory')->recordAdjustment('Finished', (int) $restoreRow['finished_id'], $restoreRow['product_name'], (float) $oldRow['quantity'], $oldRow['unit'], 'Sale Update Reversal', 'Sale', (int) $id, 'Previous sale quantity restored before update');
                }
                $productName = trim((string) $this->input('product_name'));
                $fp = $db->prepare("SELECT * FROM finished_products WHERE LOWER(product_name)=LOWER(:name)");
                $fp->execute(['name' => $productName]);
                $fpRow = $fp->fetch();
                if (!$fpRow) throw new RuntimeException('The selected product is not in finished inventory.');
                $next = (float) $fpRow['quantity'] - $qty;
                if ($next < 0) throw new RuntimeException('Insufficient finished product stock.');
                $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $fpRow['reorder_level']) ? 'Low Stock' : 'In Stock');
                $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                    ->execute(['q' => $next, 's' => $status, 'id' => $fpRow['finished_id']]);
                $method = $this->input('delivery_method', $oldRow['delivery_method'] ?? 'Pick up by the customer');
                $fulfillment = $method === 'Pick up by the customer' ? 'Pending' : $this->input('owner_status', 'Pending');
                $sellerId = $this->isOwner()
                    ? ($this->input('sold_by') ?: null)
                    : $oldRow['sold_by'];
                $db->prepare(
                    "UPDATE sales SET customer_name=:customer,customer_contact=:contact,product_name=:product,quantity=:quantity,unit=:unit,unit_price=:price,total_amount=:total,sale_date=:sale_date,payment_status=:payment,delivery_method=:method,delivery_address=:address,pickup_date=:pickup,delivery_date=:delivery,fulfillment_status=:fulfillment,sold_by=:sold_by WHERE sale_id=:id"
                )->execute([
                    'customer' => $this->input('customer_name'), 'contact' => $this->input('customer_contact'),
                    'product' => $productName, 'quantity' => $qty, 'unit' => $this->input('unit'),
                    'price' => $price, 'total' => $qty * $price, 'sale_date' => $this->input('sale_date'),
                    'payment' => $this->input('payment_status'), 'method' => $method,
                    'address' => $this->input('delivery_address') ?: null, 'pickup' => $this->input('pickup_date') ?: null,
                    'delivery' => $this->input('delivery_date') ?: null, 'fulfillment' => $fulfillment,
                    'sold_by' => $sellerId, 'id' => (int) $id,
                ]);
                $db->prepare("UPDATE delivery SET delivery_method=:method,pickup_date=:pickup,delivery_address=:address,delivery_date=:date,delivery_status=:status WHERE sale_id=:sale")
                    ->execute([
                        'method' => $method, 'pickup' => $this->input('pickup_date') ?: null,
                        'address' => $this->input('delivery_address') ?: '', 'date' => $this->input('delivery_date') ?: null,
                        'status' => $fulfillment, 'sale' => (int) $id,
                    ]);
                $this->model('Inventory')->recordAdjustment('Finished', (int) $fpRow['finished_id'], $productName, -$qty, $this->input('unit', 'kg'), 'Sale Update', 'Sale', (int) $id, 'Sale quantity updated');
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not update sale: ' . $e->getMessage());
                $this->redirect('sales');
            }
            $this->setFlash('success', 'Sale updated.');
        }
        $this->redirect('sales');
    }

    public function delete($id)
    {
        if ($this->isPost()) {
            $db = Database::getConnection();
            try {
                $db->beginTransaction();
                $old = $db->prepare("SELECT * FROM sales WHERE sale_id=:id");
                $old->execute(['id' => (int) $id]);
                $row = $old->fetch();
                if ($row) {
                    $fp = $db->prepare("SELECT * FROM finished_products WHERE LOWER(product_name)=LOWER(:name)");
                    $fp->execute(['name' => $row['product_name']]);
                    $fpRow = $fp->fetch();
                    if ($fpRow) {
                        $next = (float) $fpRow['quantity'] + (float) $row['quantity'];
                        $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $fpRow['reorder_level']) ? 'Low Stock' : 'In Stock');
                        $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                            ->execute(['q' => $next, 's' => $status, 'id' => $fpRow['finished_id']]);
                        $this->model('Inventory')->recordAdjustment('Finished', (int) $fpRow['finished_id'], $row['product_name'], (float) $row['quantity'], $row['unit'], 'Sale Delete', 'Sale', (int) $id, 'Sale deleted');
                    }
                }
                $db->prepare("DELETE FROM sales WHERE sale_id=:id")->execute(['id' => (int) $id]);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not delete sale: ' . $e->getMessage());
                $this->redirect('sales');
            }
            $this->setFlash('success', 'Sale deleted.');
        }
        $this->redirect('sales');
    }
}
