<?php
class DashboardController extends Controller
{
    public function index()
    {
        $dashboard = $this->model('Dashboard');
        $isOwner = $this->isOwner();

        $data = [
            'pageTitle'         => 'Dashboard',
            'isOwner'            => $isOwner,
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
