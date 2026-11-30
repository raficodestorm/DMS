<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdminCash;
use App\Models\Branch;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Barryvdh\DomPDF\Facade\Pdf;

class SupplierTransactionController extends Controller
{

  public function indexForManager(Request $request)
  {
    $suppliers = Supplier::orderBy('company_name', 'asc')->get();
    return view('pages.manager.supplier-transaction.index', compact('suppliers'));
  }

  private function applyManagerLedgerFilters($query, Request $request): void
  {
    if ($request->filled('search')) {
      $search = trim($request->search);

      $query->where(function ($q) use ($search) {
        if (preg_match('/^BRST00(\d+)$/i', $search, $match) || preg_match('/^SBT(\d+)$/i', $search, $match)) {
          $q->where('id', $match[1]);
          return;
        }

        $q->where('id', 'like', "%{$search}%")
          ->orWhereHas('supplier', function ($supplier) use ($search) {
            $supplier->where('company_name', 'like', "%{$search}%");
          });
      });
    }

    if ($request->filled('supplier_id')) {
      $query->where('supplier_id', $request->supplier_id);
    }

    if ($request->filled('type')) {
      $query->where('type', $request->type);
    }

    if ($request->filled('from_date')) {
      $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
      $query->whereDate('created_at', '<=', $request->to_date);
    }
  }

  /**
   * Fetch Supplier transactions data for Manager via AJAX with filters.
   */
  public function fetchManagerSupplierTransactionsData(Request $request)
  {
    $manager = auth()->user();

    $query = SupplierTransaction::with(['supplier', 'branch', 'stock_in_request', 'stockCut'])
      ->where('branch_id', $manager->branch_id)
      ->latest();

    $this->applyManagerLedgerFilters($query, $request);

    $totalCount   = $query->count();
    $transactions = $query->paginate(15)->withQueryString();

    return response()->json([
      'table'       => view('pages.manager.supplier-transaction.table', compact('transactions'))->render(),
      'mobile'      => view('pages.manager.supplier-transaction.mtable', compact('transactions'))->render(),
      'pagination'  => (string) $transactions->links(),
      'total'       => $totalCount,
    ]);
  }

  public function downloadManagerLedgerPdf(Request $request)
  {
    $manager = auth()->user();

    $query = SupplierTransaction::with(['supplier', 'branch', 'stock_in_request', 'stockCut'])
      ->where('branch_id', $manager->branch_id)
      ->latest();

    $this->applyManagerLedgerFilters($query, $request);

    $transactions = $query->get();

    $filters = [
      'search'   => $request->search,
      'branch'   => $manager->branch?->name,
      'supplier' => $request->filled('supplier_id') ? (Supplier::find($request->supplier_id)?->company_name ?? $request->supplier_id) : null,
      'type'     => $request->type,
      'from'     => $request->from_date,
      'to'       => $request->to_date,
    ];

    $hasFilters  = collect($filters)->except(['branch'])->filter()->isNotEmpty();
    $filterLabel = $hasFilters ? 'Filtered Report' : 'Full Ledger Report';

    $pdf = Pdf::loadView('pages.admin.supplier-transaction.pdf', compact('transactions', 'filters', 'hasFilters', 'filterLabel'))
      ->setPaper('a4', 'landscape');

    $filename = 'supplier-ledger-' . now()->format('Y-m-d-His') . '.pdf';
    return $pdf->download($filename);
  }

  public function showForManager($id)
  {
    $manager = auth()->user();
    $transaction = SupplierTransaction::with(['supplier', 'branch', 'stock_in_request', 'stockCut'])
      ->where('branch_id', $manager->branch_id)
      ->findOrFail($id);
    return view('pages.manager.supplier-transaction.show', compact('transaction'));
  }



 




  public function indexForAdmin(Request $request)
  {
    $branches  = \App\Models\Branch::orderBy('name', 'asc')->get();
    $suppliers = \App\Models\Supplier::orderBy('company_name', 'asc')->get();
    return view('pages.admin.supplier-transaction.index', compact('branches', 'suppliers'));
  }

  private function applyAdminLedgerFilters($query, Request $request): void
  {
    if ($request->filled('search')) {
      $search = trim($request->search);

      $query->where(function ($q) use ($search) {
        if (preg_match('/^BRST00(\d+)$/i', $search, $match)) {
          $q->where('id', $match[1]);
          return;
        }

        $q->where('id', 'like', "%{$search}%")
          ->orWhereHas('supplier', function ($supplier) use ($search) {
            $supplier->where('company_name', 'like', "%{$search}%");
          })
          ->orWhereHas('branch', function ($branch) use ($search) {
            $branch->where('name', 'like', "%{$search}%");
          });
      });
    }

    if ($request->filled('branch_id')) {
      $query->where('branch_id', $request->branch_id);
    }

    if ($request->filled('supplier_id')) {
      $query->where('supplier_id', $request->supplier_id);
    }

    if ($request->filled('type')) {
      $query->where('type', $request->type);
    }

    if ($request->filled('payment_method')) {
      $query->where('payment_method', $request->payment_method);
    }

    if ($request->filled('from_date')) {
      $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
      $query->whereDate('created_at', '<=', $request->to_date);
    }
  }

  public function fetchSupplierTransactionsIndexData(Request $request)
  {
    $query = SupplierTransaction::with(['supplier', 'branch', 'stock_in_request', 'stockCut'])->latest();
    $this->applyAdminLedgerFilters($query, $request);

    $totalCount  = $query->count();
    $transactions = $query->paginate(15)->withQueryString();

    // Get the latest transaction id for each supplier
    $latestTxIds = SupplierTransaction::groupBy('supplier_id')
      ->selectRaw('MAX(id) as max_id')
      ->pluck('max_id')
      ->toArray();

    return response()->json([
      'table'       => view('pages.admin.supplier-transaction.table', compact('transactions', 'latestTxIds'))->render(),
      'mobile'      => view('pages.admin.supplier-transaction.mtable', compact('transactions', 'latestTxIds'))->render(),
      'pagination'  => (string) $transactions->links(),
      'total'       => $totalCount,
    ]);
  }

  public function downloadLedgerPdf(Request $request)
  {
    $query = SupplierTransaction::with(['supplier', 'branch', 'stock_in_request', 'stockCut'])->latest();
    $this->applyAdminLedgerFilters($query, $request);

    $transactions = $query->get();

    $filters = [
      'search'   => $request->search,
      'branch'   => $request->filled('branch_id') ? (Branch::find($request->branch_id)?->name ?? $request->branch_id) : null,
      'supplier' => $request->filled('supplier_id') ? (Supplier::find($request->supplier_id)?->company_name ?? $request->supplier_id) : null,
      'type'     => $request->type,
      'from'     => $request->from_date,
      'to'       => $request->to_date,
    ];

    $hasFilters  = collect($filters)->filter()->isNotEmpty();
    $filterLabel = $hasFilters ? 'Filtered Report' : 'Full Ledger Report';

    $pdf = Pdf::loadView('pages.admin.supplier-transaction.pdf', compact('transactions', 'filters', 'hasFilters', 'filterLabel'))
      ->setPaper('a4', 'landscape');

    $filename = 'supplier-ledger-' . now()->format('Y-m-d-His') . '.pdf';
    return $pdf->download($filename);
  }

  public function showForAdmin($id)
  {
    $transaction = SupplierTransaction::with(['supplier', 'branch', 'stock_in_request', 'stockCut'])->findOrFail($id);

    $hasLaterTransaction = SupplierTransaction::where('supplier_id', $transaction->supplier_id)
      ->where('id', '>', $transaction->id)
      ->exists();

    return view('pages.admin.supplier-transaction.show', compact('transaction', 'hasLaterTransaction'));
  }

  /**
   * Get or create the AdminCash record.
   * Locks for update to prevent concurrent race conditions.
   * NOTE: Cash is allowed to go negative (like overdraft) so that
   * supplier payments can always be recorded; incoming cash later
   * will automatically offset the negative balance.
   */
  protected function getAdminCashRecord(): AdminCash
  {
    $adminId = Auth::id();

    // 1. Try to find the record belonging to the authenticated admin
    $adminCash = AdminCash::where('admin_id', $adminId)->lockForUpdate()->first();

    // 2. Fallback: any existing admin cash record
    if (!$adminCash) {
      $adminCash = AdminCash::lockForUpdate()->first();
    }

    // 3. If no record exists at all, create one (with 0 starting balance)
    if (!$adminCash) {
      $adminCash = AdminCash::create([
        'admin_id' => $adminId,
        'cash'     => 0,
      ]);
    }

    return $adminCash;
  }

  public function createForAdmin()
  {
    $suppliers = Supplier::orderBy('company_name', 'asc')->get();
    $branches  = Branch::orderBy('name', 'asc')->get();
    $totalAdminCash = (float) AdminCash::sum('cash');
    return view('pages.admin.supplier-transaction.create', compact('suppliers', 'branches', 'totalAdminCash'));
  }

  public function storeForAdmin(Request $request)
  {
    $validated = $request->validate([
      'supplier_id'    => ['required', 'exists:suppliers,id'],
      'branch_id'      => ['nullable', 'exists:branches,id'],
      'amount'         => ['required', 'numeric', 'min:0.01'],
      'payment_method' => ['required', 'string', 'max:50'],
      'note'           => ['nullable', 'string', 'max:500'],
    ]);

    try {
      DB::transaction(function () use ($validated) {
        $supplier = Supplier::lockForUpdate()->findOrFail($validated['supplier_id']);

        $paymentAmount = round((float) $validated['amount'], 2);
        $dueBeforeTransaction = round((float) ($supplier->due ?? 0), 2);
        $dueAfterTransaction  = round($dueBeforeTransaction - $paymentAmount, 2);

        // 1. Update supplier due
        $supplier->update([
          'due' => $dueAfterTransaction,
        ]);

        // 2. Deduct payment amount from Admin Cash
        $adminCash = $this->getAdminCashRecord();
        $adminCashBefore = (float) $adminCash->cash;
        $adminCash->decrement('cash', $paymentAmount);
        $adminCashAfter = round($adminCashBefore - $paymentAmount, 2);

        // 3. Create Supplier Transaction record
        $st = SupplierTransaction::create([
          'supplier_id'            => $supplier->id,
          'stock_in_request_id'    => null,
          'stock_cut_id'           => null,
          'branch_id'              => $validated['branch_id'] ?? null,
          'type'                   => 'pay',
          'amount'                 => $paymentAmount,
          'due_before_transaction' => $dueBeforeTransaction,
          'due_after_transaction'  => $dueAfterTransaction,
          'payment_method'         => $validated['payment_method'],
          'note'                   => $validated['note'] ?? 'Supplier Payment',
        ]);

        // 4. Log in Admin Cash Ledger
        if (\Illuminate\Support\Facades\Schema::hasTable('admin_cash_ledgers')) {
          \App\Models\AdminCashLedger::create([
            'admin_id'       => Auth::id(),
            'type'           => 'supplier_payment',
            'amount'         => $paymentAmount,
            'cash_before'    => $adminCashBefore,
            'cash_after'     => $adminCashAfter,
            'payment_method' => $validated['payment_method'],
            'status'         => 'complete',
            'reference_type' => 'SupplierTransaction',
            'reference_id'   => $st->id,
            'note'           => "Supplier payment to " . ($supplier->company_name ?? 'Supplier'),
          ]);
        }
      });

      return redirect()
        ->route('admin.supplier-transactions.index')
        ->with('success', 'Supplier payment of ৳' . number_format($validated['amount'], 2) . ' recorded successfully. Admin cash balance has been updated.');
    } catch (\Exception $e) {
      return back()->withInput()->with('error', 'Error recording supplier payment: ' . $e->getMessage());
    }
  }

  public function editForAdmin($id)
  {
    $transaction = SupplierTransaction::with(['supplier', 'branch'])->findOrFail($id);

    // Check if subsequent transactions exist
    $hasLaterTransaction = SupplierTransaction::where('supplier_id', $transaction->supplier_id)
      ->where('id', '>', $transaction->id)
      ->exists();

    if ($hasLaterTransaction) {
      return redirect()->route('admin.supplier-transactions.index')
        ->with('error', 'Cannot edit this transaction because subsequent transactions already exist for this supplier.');
    }

    if ($transaction->type !== 'pay') {
      return redirect()->route('admin.supplier-transactions.index')
        ->with('error', 'Only direct supplier payment transactions can be edited here.');
    }

    $branches = Branch::orderBy('name', 'asc')->get();
    $totalAdminCash = (float) AdminCash::sum('cash');
    return view('pages.admin.supplier-transaction.edit', compact('transaction', 'branches', 'totalAdminCash'));
  }

  public function updateForAdmin(Request $request, $id)
  {
    $transaction = SupplierTransaction::findOrFail($id);

    // Check if subsequent transactions exist
    $hasLaterTransaction = SupplierTransaction::where('supplier_id', $transaction->supplier_id)
      ->where('id', '>', $transaction->id)
      ->exists();

    if ($hasLaterTransaction) {
      return redirect()->route('admin.supplier-transactions.index')
        ->with('error', 'Cannot update this transaction because subsequent transactions already exist for this supplier.');
    }

    if ($transaction->type !== 'pay') {
      return redirect()->route('admin.supplier-transactions.index')
        ->with('error', 'Only direct supplier payment transactions can be edited here.');
    }

    $validated = $request->validate([
      'amount'         => ['required', 'numeric', 'min:0.01'],
      'payment_method' => ['required', 'string', 'max:50'],
      'branch_id'      => ['nullable', 'exists:branches,id'],
      'note'           => ['nullable', 'string', 'max:500'],
    ]);

    try {
      DB::transaction(function () use ($transaction, $validated) {
        $supplier = Supplier::lockForUpdate()->findOrFail($transaction->supplier_id);

        $dueBeforeTransaction = (float) $transaction->due_before_transaction;
        $newPaymentAmount     = round((float) $validated['amount'], 2);
        $oldPaymentAmount     = round((float) $transaction->amount, 2);
        $newDueAfter          = round($dueBeforeTransaction - $newPaymentAmount, 2);

        // 1. Update supplier balance
        $supplier->update(['due' => $newDueAfter]);

        // 2. Adjust Admin Cash by difference (newAmount - oldAmount)
        $diff = round($newPaymentAmount - $oldPaymentAmount, 2);
        if ($diff != 0) {
          $adminCash = $this->getAdminCashRecord();
          if ($diff > 0) {
            // Paid more: deduct additional difference from admin cash
            $adminCash->decrement('cash', $diff);
          } else {
            // Paid less: refund difference back to admin cash
            $adminCash->increment('cash', abs($diff));
          }
        }

        // 3. Update transaction record
        $transaction->update([
          'amount'                => $newPaymentAmount,
          'due_after_transaction' => $newDueAfter,
          'payment_method'        => $validated['payment_method'],
          'branch_id'             => $validated['branch_id'] ?? null,
          'note'                  => $validated['note'] ?? $transaction->note,
        ]);
      });

      return redirect()->route('admin.supplier-transactions.index')
        ->with('success', 'Supplier payment BRST00' . $transaction->id . ' updated successfully and Admin Cash adjusted.');
    } catch (\Exception $e) {
      return back()->withInput()->with('error', 'Error updating supplier payment: ' . $e->getMessage());
    }
  }

  public function destroyForAdmin($id)
  {
    $transaction = SupplierTransaction::findOrFail($id);

    // Check if subsequent transactions exist
    $hasLaterTransaction = SupplierTransaction::where('supplier_id', $transaction->supplier_id)
      ->where('id', '>', $transaction->id)
      ->exists();

    if ($hasLaterTransaction) {
      return back()->with('error', 'Cannot delete this transaction because subsequent transactions already exist for this supplier.');
    }

    if ($transaction->type !== 'pay') {
      return back()->with('error', 'Only direct supplier payment transactions can be deleted here.');
    }

    try {
      DB::transaction(function () use ($transaction) {
        $supplier = Supplier::lockForUpdate()->findOrFail($transaction->supplier_id);

        // 1. Revert payment amount back to supplier due
        $restoredDue = round((float) ($supplier->due ?? 0) + (float) $transaction->amount, 2);
        $supplier->update(['due' => $restoredDue]);

        // 2. Refund/Restore payment amount back to Admin Cash
        $refundAmount = round((float) $transaction->amount, 2);
        if ($refundAmount > 0) {
          $adminCash = $this->getAdminCashRecord();
          $adminCash->increment('cash', $refundAmount);
        }

        // 3. Delete transaction
        $transaction->delete();
      });

      return redirect()->route('admin.supplier-transactions.index')
        ->with('success', 'Supplier payment BRST00' . $id . ' deleted, supplier due balance restored, and ৳' . number_format($transaction->amount, 2) . ' refunded to Admin Cash successfully.');
    } catch (\Exception $e) {
      return back()->with('error', 'Error deleting supplier payment: ' . $e->getMessage());
    }
  }

  public function viewSlip($id)
  {
    $transaction = SupplierTransaction::with(['supplier', 'branch'])->findOrFail($id);

    if ($transaction->type !== 'pay') {
      return back()->with('error', 'Payment slip is only available for payment transactions.');
    }

    return view('pages.common.supplier-transaction.slip', compact('transaction'));
  }

  public function publicShow($id)
  {
    $transaction = SupplierTransaction::with(['supplier', 'branch'])->findOrFail($id);

    return view('pages.common.supplier-transaction.public-show', compact('transaction'));
  }

}
