<?php
class HarvestController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireOwner();
    }

    public function index()
    {
        $data = [
            'pageTitle' => 'Harvest',
            'harvests'  => $this->model('Harvest')->allWithDetails(),
            'batches'   => $this->model('Production')->allForDropdown(),
            'allBatches'=> $this->model('Production')->allForDropdown(),
            'employees' => $this->model('Employee')->activeEmployees(),
            'finishedProducts' => $this->model('Inventory')->allFinished(),
        ];
        $this->view('harvest/index', $data);
    }

    public function store()
    {
        if ($this->isPost()) {
            $productionId = (int) $this->input('production_id', 0);
            $weight = (float) $this->input('weight_kg', 0);
            $grade = $this->input('grade', 'A');
            $manualProduct = trim((string) $this->input('product_name', ''));
            if ($productionId < 1 || $weight <= 0) {
                $this->setFlash('danger', 'Select a batch and enter a quantity greater than zero.');
                $this->redirect('harvest');
            }
            $db = Database::getConnection();
            try {
                $db->beginTransaction();
                $batch = $db->prepare("SELECT mushroom_variety FROM production WHERE production_id=:id");
                $batch->execute(['id' => $productionId]);
                $batchRow = $batch->fetch();
                $productName = $manualProduct !== '' ? $manualProduct : ($batchRow['mushroom_variety'] ?? 'Harvested Product');
                $stmt = $db->prepare(
                    "INSERT INTO harvest (production_id,product_name,harvest_date,weight_kg,grade,harvested_by,notes)
                     VALUES (:production_id,:product_name,:harvest_date,:weight,:grade,:harvested_by,:notes)"
                );
                $stmt->execute([
                    'production_id' => $productionId,
                    'product_name' => $productName,
                    'harvest_date' => $this->input('harvest_date'),
                    'weight' => $weight,
                    'grade' => $grade,
                    'harvested_by' => $this->input('harvested_by') ?: null,
                    'notes' => $this->input('notes'),
                ]);
                $harvestId = (int) $db->lastInsertId();
                if ($grade !== 'Reject') {
                    $finished = $this->model('Inventory')->ensureFinished($productName, $weight, 'kg', $this->input('harvest_date'));
                    $db->prepare("UPDATE harvest SET inventory_id=:inventory_id WHERE harvest_id=:harvest_id")
                        ->execute(['inventory_id' => $finished, 'harvest_id' => $harvestId]);
                    $this->model('Inventory')->recordAdjustment('Finished', $finished, $productName, $weight, 'kg', 'Harvest', 'Harvest', $harvestId, 'Harvest record added');
                } else {
                    $rejected = $db->prepare(
                        "INSERT INTO rejected_products (product_name,quantity,unit,date_rejected,reason,recorded_by,remarks)
                         VALUES (:name,:qty,'kg',:date,'Harvest grade Reject',:by,:remarks)"
                    );
                    $rejected->execute([
                        'name' => $productName, 'qty' => $weight, 'date' => $this->input('harvest_date'),
                        'by' => $_SESSION['employee_id'] ?? null, 'remarks' => $this->input('notes'),
                    ]);
                }
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not record harvest: ' . $e->getMessage());
                $this->redirect('harvest');
            }
            $this->setFlash('success', 'Harvest record added.');
        }
        $this->redirect('harvest');
    }

    public function update($id)
    {
        if ($this->isPost()) {
            $productionId = (int) $this->input('production_id', 0);
            $weight = (float) $this->input('weight_kg', -1);
            if (!ctype_digit((string) $id) || (int) $id < 1) {
                $this->setFlash('danger', 'Invalid harvest record.');
                $this->redirect('harvest');
            }
            if ($productionId < 1) {
                $this->setFlash('danger', 'Please select a production batch.');
                $this->redirect('harvest');
            }
            if ($weight < 0) {
                $this->setFlash('danger', 'Harvest weight cannot be negative.');
                $this->redirect('harvest');
            }
            $db = Database::getConnection();
            try {
                $db->beginTransaction();
                $old = $db->prepare("SELECT * FROM harvest WHERE harvest_id=:id");
                $old->execute(['id' => (int) $id]);
                $oldRow = $old->fetch();
                if (!$oldRow) throw new RuntimeException('Harvest record not found.');
                if ($oldRow['grade'] !== 'Reject' && (int) $oldRow['inventory_id'] > 0) {
                    $finishedId = (int) $oldRow['inventory_id'];
                    $fp = $db->prepare("SELECT * FROM finished_products WHERE finished_id=:id FOR UPDATE");
                    $fp->execute(['id' => $finishedId]);
                    $fpRow = $fp->fetch();
                    if ($fpRow) {
                        $next = max(0, (float) $fpRow['quantity'] - (float) $oldRow['weight_kg']);
                        $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $fpRow['reorder_level']) ? 'Low Stock' : 'In Stock');
                        $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                            ->execute(['q' => $next, 's' => $status, 'id' => $finishedId]);
                        $this->model('Inventory')->recordAdjustment('Finished', $finishedId, $fpRow['product_name'], -(float) $oldRow['weight_kg'], 'kg', 'Harvest Reversal', 'Harvest', (int) $id, 'Harvest record updated');
                    }
                }
                $batch = $db->prepare("SELECT mushroom_variety FROM production WHERE production_id=:id");
                $batch->execute(['id' => $productionId]);
                $batchRow = $batch->fetch();
                $productName = trim((string) $this->input('product_name', '')) ?: ($batchRow['mushroom_variety'] ?? $oldRow['product_name']);
                $grade = $this->input('grade');
                $db->prepare("UPDATE harvest SET production_id=:production_id,product_name=:product_name,harvest_date=:date,weight_kg=:weight,grade=:grade,harvested_by=:by,notes=:notes,inventory_id=NULL WHERE harvest_id=:id")
                    ->execute([
                        'production_id' => $productionId, 'product_name' => $productName, 'date' => $this->input('harvest_date'),
                        'weight' => $weight, 'grade' => $grade, 'by' => $this->input('harvested_by') ?: null,
                        'notes' => $this->input('notes'), 'id' => (int) $id,
                    ]);
                if ($grade !== 'Reject') {
                    $finished = $this->model('Inventory')->ensureFinished($productName, $weight, 'kg', $this->input('harvest_date'));
                    $db->prepare("UPDATE harvest SET inventory_id=:inventory_id WHERE harvest_id=:id")
                        ->execute(['inventory_id' => $finished, 'id' => (int) $id]);
                    $this->model('Inventory')->recordAdjustment('Finished', $finished, $productName, $weight, 'kg', 'Harvest Update', 'Harvest', (int) $id, 'Harvest record updated');
                }
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not update harvest: ' . $e->getMessage());
                $this->redirect('harvest');
            }
            $this->setFlash('success', 'Harvest record updated.');
        }
        $this->redirect('harvest');
    }

    public function delete($id)
    {
        if ($this->isPost()) {
            $db = Database::getConnection();
            try {
                $db->beginTransaction();
                $rowStmt = $db->prepare("SELECT * FROM harvest WHERE harvest_id=:id");
                $rowStmt->execute(['id' => (int) $id]);
                $row = $rowStmt->fetch();
                if ($row && $row['grade'] !== 'Reject' && (int) $row['inventory_id'] > 0) {
                    $fp = $db->prepare("SELECT * FROM finished_products WHERE finished_id=:id FOR UPDATE");
                    $fp->execute(['id' => (int) $row['inventory_id']]);
                    $fpRow = $fp->fetch();
                    if ($fpRow) {
                        $next = max(0, (float) $fpRow['quantity'] - (float) $row['weight_kg']);
                        $status = $next <= 0 ? 'Out of Stock' : (($next <= (float) $fpRow['reorder_level']) ? 'Low Stock' : 'In Stock');
                        $db->prepare("UPDATE finished_products SET quantity=:q,status=:s WHERE finished_id=:id")
                            ->execute(['q' => $next, 's' => $status, 'id' => (int) $row['inventory_id']]);
                        $this->model('Inventory')->recordAdjustment('Finished', (int) $row['inventory_id'], $fpRow['product_name'], -(float) $row['weight_kg'], 'kg', 'Harvest Delete', 'Harvest', (int) $id, 'Harvest record deleted');
                    }
                }
                $db->prepare("DELETE FROM harvest WHERE harvest_id=:id")->execute(['id' => (int) $id]);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                $this->setFlash('danger', 'Could not delete harvest: ' . $e->getMessage());
                $this->redirect('harvest');
            }
            $this->setFlash('success', 'Harvest record deleted.');
        }
        $this->redirect('harvest');
    }
}
