<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Stock;
use App\Models\BranchCost;
use App\Models\CompanyCost;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\ProductReturn;
use App\Models\ReturnItem;
use App\Models\Bonus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
  public function index(Request $request)
  {
    $user = $request->user();
    $role = $user->role;
    $data = [];

    $currentMonth = now()->month;
    $currentYear  = now()->year;
    $data['monthName'] = now()->format('F');

    // Statuses that count as real completed sales
    $completedStatuses = ['complete', 'delivered'];

    if ($role === 'admin' || $role === 'editor') {

      // 1. Total Company Stock Value across all branches
      $data['totalStockValue'] = Stock::join('products', 'stocks.product_id', '=', 'products.id')
        ->sum(DB::raw('stocks.quantity * COALESCE(products.purchase_price, 0)'));

      // 2. Current Month Total Sales (completed orders only)
      $data['currentMonthSales'] = Order::whereIn('status', $completedStatuses)
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->sum('net_total');

      // 3. Current Month Net Comprehensive Profit
      //    Logic mirrors ReportController "NET COMPREHENSIVE PROFIT (III - C)":
      //    Step A: Gross Profit from order_items (all non-rejected orders)
      $currentMonthStart = Carbon::create($currentYear, $currentMonth, 1)->startOfDay();
      $currentMonthEnd   = Carbon::create($currentYear, $currentMonth, 1)->endOfMonth()->endOfDay();
      $currentMonthStartStr = $currentMonthStart->toDateString();
      $currentMonthEndStr   = $currentMonthEnd->toDateString();

      $allOrderIds = Order::where('status', '!=', 'rejected')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->pluck('id');

      $itemStats = OrderItem::whereIn('order_id', $allOrderIds)
        ->selectRaw('SUM(profit) as total_profit')
        ->first();
      $grossProfitBeforeRet = (float) ($itemStats->total_profit ?? 0);

      //    Step B: Deduct approved return profit loss
      $returnIds = ProductReturn::whereBetween('created_at', [$currentMonthStart, $currentMonthEnd])
        ->where('status', 'approved')
        ->pluck('id');

      $returnItemStats  = ReturnItem::whereIn('product_return_id', $returnIds)
        ->selectRaw('SUM(profit) as total_return_profit')
        ->first();
      $returnProfitLoss = (float) ($returnItemStats->total_return_profit ?? 0);

      $realizedGrossProfit = max(0, $grossProfitBeforeRet - $returnProfitLoss);

      //    Step C: Deduct OPEX (branch costs + company costs)
      $totalBranchCosts  = (float) BranchCost::whereBetween('cost_date', [$currentMonthStartStr, $currentMonthEndStr])->sum('amount');
      $totalCompanyCosts = (float) CompanyCost::whereBetween('cost_date', [$currentMonthStartStr, $currentMonthEndStr])->sum('amount');
      $totalOpex         = $totalBranchCosts + $totalCompanyCosts;

      $operatingProfit = $realizedGrossProfit - $totalOpex;

      //    Step D: Add Company Bonuses (supplier incentives, cashbacks, etc.)
      $totalBonuses = (float) Bonus::whereBetween('bonus_date', [$currentMonthStartStr, $currentMonthEndStr])->sum('amount');

      //    Final: NET COMPREHENSIVE PROFIT = operatingProfit + bonuses
      $data['currentMonthProfit'] = $operatingProfit + $totalBonuses;

      // 4. Current Month Cost = company_costs + all branch_costs
      $companyCost = CompanyCost::whereMonth('cost_date', $currentMonth)
        ->whereYear('cost_date', $currentYear)
        ->sum('amount');

      $branchCostTotal = BranchCost::whereMonth('cost_date', $currentMonth)
        ->whereYear('cost_date', $currentYear)
        ->sum('amount');

      $data['currentMonthCost'] = $companyCost + $branchCostTotal;

      // 5. Yearly Sales Data (Monthly breakdown)
      $yearlySales = Order::whereIn('status', $completedStatuses)
        ->whereYear('created_at', $currentYear)
        ->select(
          DB::raw('MONTH(created_at) as month'),
          DB::raw('SUM(net_total) as total_sales')
        )
        ->groupBy('month')
        ->orderBy('month')
        ->get()
        ->pluck('total_sales', 'month')
        ->toArray();

      $months = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Aug',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dec'
      ];

      $chartData = [];
      foreach ($months as $num => $name) {
        $chartData[] = [
          'month' => $name,
          'sales' => $yearlySales[$num] ?? 0
        ];
      }
      $data['yearlySalesChart'] = $chartData;
    } elseif ($role === 'manager') {

      $branchId = $user->branch_id;

      // 1. Branch Stock Value only
      $data['totalStockValue'] = Stock::where('stocks.branch_id', $branchId)
        ->join('products', 'stocks.product_id', '=', 'products.id')
        ->sum(DB::raw('stocks.quantity * products.purchase_price'));

      // 2. Branch Monthly Sales (completed orders for this manager)
      $data['currentMonthSales'] = Order::where('manager_id', $user->id)
        ->whereIn('status', $completedStatuses)
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->sum('net_total');

      // 3. Branch Total Customer Due
      $data['branchTotalDue'] = Customer::where('branch_id', $branchId)->sum('due');

      // 4. Branch Monthly Cost
      $data['currentMonthCost'] = BranchCost::where('branch_id', $branchId)
        ->whereMonth('cost_date', $currentMonth)
        ->whereYear('cost_date', $currentYear)
        ->sum('amount');

      // 5. Yearly Branch Sales Data
      $yearlySales = Order::where('manager_id', $user->id)
        ->whereIn('status', $completedStatuses)
        ->whereYear('created_at', $currentYear)
        ->select(
          DB::raw('MONTH(created_at) as month'),
          DB::raw('SUM(net_total) as total_sales')
        )
        ->groupBy('month')
        ->orderBy('month')
        ->get()
        ->pluck('total_sales', 'month')
        ->toArray();

      $months = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Aug',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dec'
      ];

      $chartData = [];
      foreach ($months as $num => $name) {
        $chartData[] = [
          'month' => $name,
          'sales' => $yearlySales[$num] ?? 0
        ];
      }
      $data['yearlySalesChart'] = $chartData;
    } elseif ($role === 'sr') {

      $srId     = $user->id;
      $branchId = $user->branch_id;

      // 1. SR's own current-month order amount
      $data['srMonthlyOrderAmount'] = Order::where('sr_id', $srId)
        ->where('status', '!=', 'rejected')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->sum('net_total');

      // 2. Total customers in the SR's branch
      $data['branchCustomerCount'] = Customer::where('branch_id', $branchId)->count();

      // 3. Daily sales chart for current month
      $dailySalesRaw = Order::where('sr_id', $srId)
        ->where('status', '!=', 'rejected')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->select(
          DB::raw('DAY(created_at) as day'),
          DB::raw('SUM(net_total) as total_sales')
        )
        ->groupBy('day')
        ->orderBy('day')
        ->get()
        ->pluck('total_sales', 'day')
        ->toArray();

      $daysInMonth = now()->daysInMonth;
      $dailyChartData = [];
      for ($d = 1; $d <= $daysInMonth; $d++) {
        $dailyChartData[] = [
          'day'   => $d,
          'sales' => $dailySalesRaw[$d] ?? 0,
        ];
      }
      $data['srDailyChart'] = $dailyChartData;
    } elseif ($role === 'dso') {

      $dsoId    = $user->id;
      $branchId = $user->branch_id;

      // 1. Lifetime delivered orders total amount & count
      $data['dsoLifetimeDeliveredAmount'] = Order::where('delivered_by', $dsoId)
        ->where('status', 'delivered')
        ->sum('net_total');

      $data['dsoLifetimeDeliveredCount'] = Order::where('delivered_by', $dsoId)
        ->where('status', 'delivered')
        ->count();

      // Current-month delivered orders total amount & count
      $data['dsoMonthlyDeliveredAmount'] = Order::where('delivered_by', $dsoId)
        ->where('status', 'delivered')
        ->whereMonth('delivered_at', $currentMonth)
        ->whereYear('delivered_at', $currentYear)
        ->sum('net_total');

      $data['dsoMonthlyDeliveredCount'] = Order::where('delivered_by', $dsoId)
        ->where('status', 'delivered')
        ->whereMonth('delivered_at', $currentMonth)
        ->whereYear('delivered_at', $currentYear)
        ->count();

      // 2. Today's delivered orders count
      $data['dsoTodayDeliveredCount'] = Order::where('delivered_by', $dsoId)
        ->where('status', 'delivered')
        ->whereDate('delivered_at', Carbon::today())
        ->count();

      // 3. Ready to deliver orders in branch
      $data['branchPendingDeliveryCount'] = Order::where('branch_id', $branchId)
        ->where('status', 'complete')
        ->count();

      // 4. Daily delivered orders count chart for current month
      $dailyOrdersRaw = Order::where('delivered_by', $dsoId)
        ->where('status', 'delivered')
        ->whereMonth('delivered_at', $currentMonth)
        ->whereYear('delivered_at', $currentYear)
        ->select(
          DB::raw('DAY(delivered_at) as day'),
          DB::raw('COUNT(*) as total_orders')
        )
        ->groupBy('day')
        ->orderBy('day')
        ->get()
        ->pluck('total_orders', 'day')
        ->toArray();

      $daysInMonth = now()->daysInMonth;
      $dailyChartData = [];
      for ($d = 1; $d <= $daysInMonth; $d++) {
        $dailyChartData[] = [
          'day'    => $d,
          'orders' => (int) ($dailyOrdersRaw[$d] ?? 0),
        ];
      }
      $data['dsoDailyChart'] = $dailyChartData;
    } elseif ($role === 'customer') {

      $customerId = $user->customer_id;

      // 1. Current-month total order amount
      $data['customerMonthlyOrders'] = Order::where('customer_id', $customerId)
        ->where('status', '!=', 'rejected')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->sum('net_total');

      // 2. Current-month total payments
      $data['customerMonthlyPayments'] = Transaction::where('customer_id', $customerId)
        ->where('type', 'pay')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->sum('amount');

      // 3. Latest due
      $latestTransaction = Transaction::where('customer_id', $customerId)
        ->latest()
        ->first();
      $data['customerCurrentDue'] = Customer::find($customerId)?->due ?? 0;

      // 4. Running order
      $runningStatuses = ['pending_sr', 'pending_manager', 'approved'];
      $data['runningOrder'] = Order::where('customer_id', $customerId)
        ->whereIn('status', $runningStatuses)
        ->latest()
        ->first();

      // 5. Daily order chart
      $dailyOrdersRaw = Order::where('customer_id', $customerId)
        ->where('status', '!=', 'rejected')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->select(
          DB::raw('DAY(created_at) as day'),
          DB::raw('SUM(net_total) as total_amount')
        )
        ->groupBy('day')
        ->orderBy('day')
        ->get()
        ->pluck('total_amount', 'day')
        ->toArray();

      $daysInMonth = now()->daysInMonth;
      $customerDailyChart = [];
      for ($d = 1; $d <= $daysInMonth; $d++) {
        $customerDailyChart[] = [
          'day'    => $d,
          'amount' => $dailyOrdersRaw[$d] ?? 0,
        ];
      }
      $data['customerDailyChart'] = $customerDailyChart;
    }

    // Role-based dashboard view
    $view = match ($role) {
      'admin', 'editor' => 'pages.dashboard.admin',
      'manager'         => 'pages.dashboard.manager',
      'sr'              => 'pages.dashboard.sr',
      'dso'             => 'pages.dashboard.dso',
      'customer'        => 'pages.dashboard.customer',
      default           => 'dashboards',
    };

    return view($view, $data);
  }
}
