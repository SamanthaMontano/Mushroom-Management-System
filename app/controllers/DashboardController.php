<?php
class DashboardController extends Controller
{
    public function weather()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

        if (!$this->isOwner()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Weather is available to owners only.']);
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            $weather = $this->model('Weather')->current(($_GET['refresh'] ?? '') === '1');
            echo json_encode($weather, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        } catch (Throwable $error) {
            error_log('Dashboard weather endpoint failed: ' . $error->getMessage());
            http_response_code(503);
            echo json_encode([
                'success' => false,
                'message' => 'Live weather is currently unavailable. Try refreshing in a moment.',
            ]);
        }
    }

    public function index()
    {
        $dashboard = $this->model('Dashboard');
        $isOwner = $this->isOwner();

        $data = [
            'pageTitle'         => 'Dashboard',
            'isOwner'            => $isOwner,
            'productSalesOverview' => $this->model('Sale')->productSalesOverview(),
        ];

        if ($isOwner) {
            $data += [
                'activeBatches'      => $dashboard->activeBatches(),
                'totalHarvest'       => $dashboard->totalHarvestThisMonth(),
                'lowStockCount'      => $dashboard->lowStockCount(),
                'pendingDeliveries'  => $dashboard->pendingDeliveries(),
                'recentHarvests'     => $dashboard->recentHarvests(),
                'lowStockItems'      => $dashboard->lowStockItems(),
                'harvestByVariety'   => $dashboard->harvestByVariety(),
                'productionOverview' => $dashboard->productionOverview(),
                'upcomingHarvests'   => $dashboard->upcomingHarvests(),
                'recentActivities'   => $dashboard->recentActivities(true),
            ];
            $data['salesThisMonth'] = $dashboard->salesThisMonth();
            $data['expensesThisMonth'] = $dashboard->expensesThisMonth();
            $data['activeEmployees'] = $dashboard->activeEmployees();
            $data['salesTrend'] = $dashboard->salesLast6Months();
        } else {
            $data += [
                'salesThisMonth'     => $dashboard->salesThisMonth(),
                'salesCountThisMonth'=> $dashboard->salesCountThisMonth(),
                'pendingDeliveries'  => $dashboard->pendingDeliveries(),
                'recentSales'        => $dashboard->recentSales(),
                'recentDeliveries'   => $dashboard->recentDeliveries(),
            ];
        }

        $this->view('dashboard/index', $data);
    }
}
