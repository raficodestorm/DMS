<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DatabaseCleanupController extends Controller
{
    /**
     * Tables that are PERMANENTLY PROTECTED and can NEVER be cleaned.
     */
    private const PROTECTED_TABLES = [
        'users', 'employees', 'deductions', 'customers', 'suppliers',
        'branches', 'categories', 'products', 'product_images', 'offers',
        'wishlists', 'shipping_rates', 'slides', 'offer_slide', 'admin_cashes',
        'stocks', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'password_reset_tokens', 'migrations', 'personal_access_tokens',
    ];

    /**
     * All cleanable table groups with metadata.
     * Order within each group matters for FK safety.
     */
    private function getTableGroups(): array
    {
        return [
            'customer_orders' => [
                'label'       => 'Customer Orders & Invoices',
                'icon'        => 'fa-shopping-cart',
                'color'       => '#3131ff',
                'description' => 'Orders and all related records (items, status logs, invoices). Only completed/rejected orders are deleted.',
                'warning'     => 'Customer due balances are stored separately and will NOT be affected.',
                'tables'      => [
                    'transactions'      => ['label' => 'Customer Ledger (Transactions)',   'date_col' => 'created_at'],
                    'return_items'      => ['label' => 'Return Items',                      'date_col' => 'created_at'],
                    'product_returns'   => ['label' => 'Product Returns',                   'date_col' => 'created_at'],
                    'invoices'          => ['label' => 'Invoices',                          'date_col' => 'created_at'],
                    'order_status_logs' => ['label' => 'Order Status Logs',                 'date_col' => 'created_at'],
                    'order_items'       => ['label' => 'Order Items',                       'date_col' => 'created_at'],
                    'orders'            => ['label' => 'Orders (completed/rejected only)',   'date_col' => 'created_at'],
                ],
            ],
            'supplier_stock' => [
                'label'       => 'Supplier Ledger & Stock History',
                'icon'        => 'fa-boxes-stacked',
                'color'       => '#7c3aed',
                'description' => 'Supplier transactions, stock-in requests, stock cuts and transfer history.',
                'warning'     => 'Supplier due balances are stored separately and will NOT be affected.',
                'tables'      => [
                    'supplier_transactions' => ['label' => 'Supplier Ledger (Transactions)',         'date_col' => 'created_at'],
                    'stock_in_items'        => ['label' => 'Stock In Items',                          'date_col' => 'created_at'],
                    'stock_in_requests'     => ['label' => 'Stock In Requests (approved/rejected)',   'date_col' => 'created_at'],
                    'stock_cut_items'       => ['label' => 'Stock Cut Items',                         'date_col' => 'created_at'],
                    'stock_cuts'            => ['label' => 'Stock Cuts',                              'date_col' => 'created_at'],
                    'stock_transfer_items'  => ['label' => 'Stock Transfer Items',                    'date_col' => 'created_at'],
                    'stock_transfers'       => ['label' => 'Stock Transfers (received/rejected)',     'date_col' => 'created_at'],
                    'stock_transactions'    => ['label' => 'Stock Movement History',                  'date_col' => 'created_at'],
                ],
            ],
            'finance_costs' => [
                'label'       => 'Finance, Cash & Cost Records',
                'icon'        => 'fa-money-bill-wave',
                'color'       => '#059669',
                'description' => 'Operating costs, cash transfers, daily closings and bonus records.',
                'warning'     => null,
                'tables'      => [
                    'costs'                => ['label' => 'General Costs',              'date_col' => 'created_at'],
                    'branch_costs'         => ['label' => 'Branch Expenses',            'date_col' => 'created_at'],
                    'company_costs'        => ['label' => 'Company Expenses',           'date_col' => 'created_at'],
                    'bonuses'              => ['label' => 'Bonus Records',              'date_col' => 'created_at'],
                    'cash_transfers'       => ['label' => 'Cash Transfers',             'date_col' => 'created_at'],
                    'daily_cash_closings'  => ['label' => 'Daily Cash Closings',        'date_col' => 'created_at'],
                    'admin_cash_ledgers'   => ['label' => 'Admin Cash Ledger Entries',  'date_col' => 'created_at'],
                ],
            ],
            'system_logs' => [
                'label'       => 'System Logs & Notifications',
                'icon'        => 'fa-bell',
                'color'       => '#d97706',
                'description' => 'App notifications, active sessions and failed background jobs.',
                'warning'     => null,
                'tables'      => [
                    'notifications' => ['label' => 'Notifications',    'date_col' => 'created_at'],
                    'sessions'      => ['label' => 'User Sessions',     'date_col' => 'last_activity'],
                    'failed_jobs'   => ['label' => 'Failed Jobs',       'date_col' => 'failed_at'],
                ],
            ],
        ];
    }

    /**
     * Show the cleanup dashboard with real-time record counts.
     */
    public function index()
    {
        $groups     = $this->getTableGroups();
        $timeframes = $this->getTimeframes();
        $preview    = $this->buildPreview($groups, '1_year');

        return view('pages.admin.database-cleanup.index', compact('groups', 'timeframes', 'preview'));
    }

    /**
     * AJAX: return updated preview counts for a given timeframe.
     */
    public function preview(Request $request)
    {
        $request->validate(['timeframe' => 'required|string']);

        $groups  = $this->getTableGroups();
        $preview = $this->buildPreview($groups, $request->timeframe);

        return response()->json(['success' => true, 'preview' => $preview]);
    }

    /**
     * Execute the cleanup for the selected group + timeframe.
     */
    public function cleanup(Request $request)
    {
        $request->validate([
            'group'     => 'required|string',
            'timeframe' => 'required|string',
            'password'  => 'required|string',
        ]);

        // Verify admin password
        if (!Hash::check($request->password, Auth::user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password. Cleanup cancelled.',
            ], 403);
        }

        $groups    = $this->getTableGroups();
        $groupKey  = $request->group;

        if ($groupKey !== 'all' && !isset($groups[$groupKey])) {
            return response()->json(['success' => false, 'message' => 'Invalid group.'], 422);
        }

        $cutoffDate = $this->getCutoffDate($request->timeframe);
        if (!$cutoffDate) {
            return response()->json(['success' => false, 'message' => 'Invalid timeframe.'], 422);
        }

        $results = [];
        $totalDeleted = 0;

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            $groupsToProcess = ($groupKey === 'all') ? $groups : [$groupKey => $groups[$groupKey]];

            foreach ($groupsToProcess as $gKey => $group) {
                foreach ($group['tables'] as $table => $meta) {
                    $deleted = $this->deleteFromTable($table, $meta['date_col'], $cutoffDate);
                    $results[$table] = $deleted;
                    $totalDeleted += $deleted;
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1');

        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            return response()->json([
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success'      => true,
            'total_deleted' => $totalDeleted,
            'results'      => $results,
            'message'      => number_format($totalDeleted) . ' records deleted successfully.',
        ]);
    }

    // ─────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────

    private function buildPreview(array $groups, string $timeframe): array
    {
        $cutoffDate = $this->getCutoffDate($timeframe);
        $preview    = [];

        foreach ($groups as $groupKey => $group) {
            $groupTotal = 0;
            $preview[$groupKey] = ['tables' => [], 'total' => 0];

            foreach ($group['tables'] as $table => $meta) {
                try {
                    $col   = $meta['date_col'];
                    $field = ($col === 'last_activity') ? 'FROM_UNIXTIME(last_activity)' : $col;

                    $count = ($col === 'last_activity')
                        ? DB::table($table)->whereRaw("FROM_UNIXTIME({$col}) < ?", [$cutoffDate])->count()
                        : DB::table($table)->where($col, '<', $cutoffDate)->count();

                    $total = DB::table($table)->count();

                } catch (\Exception $e) {
                    $count = 0;
                    $total = 0;
                }

                $preview[$groupKey]['tables'][$table] = [
                    'deletable' => $count,
                    'total'     => $total,
                ];
                $groupTotal += $count;
            }

            $preview[$groupKey]['total'] = $groupTotal;
        }

        return $preview;
    }

    private function deleteFromTable(string $table, string $dateCol, Carbon $cutoff): int
    {
        // Safety guard — never touch protected tables
        if (in_array($table, self::PROTECTED_TABLES)) {
            return 0;
        }

        $deleted = 0;

        // Special scoped deletes for certain tables
        if ($table === 'orders') {
            // Only delete non-active orders
            $deleted = DB::table('orders')
                ->where('created_at', '<', $cutoff)
                ->whereIn('status', ['complete', 'delivered', 'rejected', 'cancelled'])
                ->delete();
            return $deleted;
        }

        if ($table === 'stock_in_requests') {
            $deleted = DB::table('stock_in_requests')
                ->where('created_at', '<', $cutoff)
                ->whereIn('status', ['approved', 'rejected'])
                ->delete();
            return $deleted;
        }

        if ($table === 'stock_transfers') {
            $deleted = DB::table('stock_transfers')
                ->where('created_at', '<', $cutoff)
                ->whereIn('status', ['received', 'rejected'])
                ->delete();
            return $deleted;
        }

        if ($table === 'sessions') {
            // sessions.last_activity is a Unix timestamp
            $deleted = DB::table('sessions')
                ->whereRaw('FROM_UNIXTIME(last_activity) < ?', [$cutoff->toDateTimeString()])
                ->delete();
            return $deleted;
        }

        if ($table === 'failed_jobs') {
            $deleted = DB::table('failed_jobs')
                ->where('failed_at', '<', $cutoff)
                ->delete();
            return $deleted;
        }

        // Generic delete in chunks of 1000 to avoid timeouts
        do {
            $chunk = DB::table($table)
                ->where($dateCol, '<', $cutoff)
                ->limit(1000)
                ->delete();
            $deleted += $chunk;
        } while ($chunk > 0);

        return $deleted;
    }

    private function getCutoffDate(string $timeframe): ?Carbon
    {
        return match ($timeframe) {
            '6_months'  => Carbon::now()->subMonths(6),
            '1_year'    => Carbon::now()->subYear(),
            '2_years'   => Carbon::now()->subYears(2),
            '3_years'   => Carbon::now()->subYears(3),
            default     => null,
        };
    }

    private function getTimeframes(): array
    {
        return [
            '6_months' => 'Older than 6 Months',
            '1_year'   => 'Older than 1 Year',
            '2_years'  => 'Older than 2 Years',
            '3_years'  => 'Older than 3 Years',
        ];
    }
}
