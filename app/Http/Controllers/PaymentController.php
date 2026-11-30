<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentController extends Controller
{

  public function indexForSr(Request $request)
  {
    return view('pages.sr.payment.index');
  }

  /**
   * Fetch SR payments data via AJAX with filters.
   */
  public function fetchSrPaymentsData(Request $request)
  {
    $sr = auth()->user();

    $query = Transaction::with(['customer', 'sr'])
      ->whereHas('customer', function ($q) use ($sr) {
        $q->where('sr_id', $sr->id);
      })
      ->latest();

    if ($request->filled('search')) {
      $search = trim($request->search);
      $query->where(function ($q) use ($search) {
        if (preg_match('/^BRT00(\d+)$/i', $search, $match)) {
          $q->where('id', $match[1]);
          return;
        }
        $q->where('id', $search)
          ->orWhereHas('customer', function ($customer) use ($search) {
            $customer->where('shop_name', 'like', "%{$search}%");
          });
      });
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

    $totalCount = $query->count();
    $payments = $query->paginate(15)->withQueryString();

    return response()->json([
      'table'       => view('pages.sr.payment.table', compact('payments'))->render(),
      'mobile'      => view('pages.sr.payment.mtable', compact('payments'))->render(),
      'pagination'  => $payments->links()->toHtml(),
      'total_count' => $totalCount,
    ]);
  }



  public function indexForManager(Request $request)
  {
    return view('pages.manager.payment.index');
  }

  private function applyManagerLedgerFilters($query, Request $request): void
  {
    if ($request->filled('search')) {
      $search = trim($request->search);
      $query->where(function ($q) use ($search) {
        // BRT00123 → Transaction ID
        if (preg_match('/^BRT00(\d+)$/i', $search, $match)) {
          $q->where('id', $match[1]);
          return;
        }
        // BRC2001 → Customer ID (BRC200 + customers.id)
        if (preg_match('/^BRC200(\d+)$/i', $search, $match)) {
          $q->where('customer_id', $match[1]);
          return;
        }
        if (is_numeric($search)) {
          $q->where('id', $search)
            ->orWhereHas('customer', function ($customer) use ($search) {
              $customer->where('shop_name', 'like', "%{$search}%");
            })
            ->orWhereHas('sr', function ($sr) use ($search) {
              $sr->where('fullname', 'like', "%{$search}%");
            });
        } else {
          $q->whereHas('customer', function ($customer) use ($search) {
            $customer->where('shop_name', 'like', "%{$search}%");
          })
          ->orWhereHas('sr', function ($sr) use ($search) {
            $sr->where('fullname', 'like', "%{$search}%");
          });
        }
      });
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
   * Fetch manager payments data via AJAX with filters.
   */
  public function fetchManagerPaymentsData(Request $request)
  {
    $manager = auth()->user();

    $query = Transaction::with(['customer', 'sr'])
      ->whereHas('customer', function ($q) use ($manager) {
        $q->where('branch_id', $manager->branch_id);
      })
      ->latest();

    $this->applyManagerLedgerFilters($query, $request);

    $payments = $query->paginate(15)->withQueryString();

    return response()->json([
      'table'      => view('pages.manager.payment.table',  compact('payments'))->render(),
      'mobile'     => view('pages.manager.payment.mtable', compact('payments'))->render(),
      'total'      => $payments->total(),
      'pagination' => (string) $payments->links(),
    ]);
  }

  public function downloadManagerLedgerPdf(Request $request)
  {
    $manager = auth()->user();

    $query = Transaction::with(['customer', 'sr', 'branch'])
      ->whereHas('customer', function ($q) use ($manager) {
        $q->where('branch_id', $manager->branch_id);
      })
      ->latest();

    $this->applyManagerLedgerFilters($query, $request);

    $payments = $query->get();

    $filters = [
      'search' => $request->search,
      'branch' => $manager->branch?->name,
      'type'   => $request->type,
      'status' => null,
      'from'   => $request->from_date,
      'to'     => $request->to_date,
    ];

    $hasFilters  = collect($filters)->except(['branch'])->filter()->isNotEmpty();
    $filterLabel = $hasFilters ? 'Filtered Report' : 'Full Ledger Report';

    $pdf = Pdf::loadView('pages.admin.transaction.pdf', compact('payments', 'filters', 'hasFilters', 'filterLabel'))
      ->setPaper('a4', 'landscape');

    $filename = 'customer-ledger-' . now()->format('Y-m-d-His') . '.pdf';
    return $pdf->download($filename);
  }









  public function indexForAdmin(Request $request)
  {
    $branches = \App\Models\Branch::orderBy('name', 'asc')->get();
    return view('pages.admin.transaction.index', compact('branches'));
  }

  private function applyLedgerFilters($query, Request $request): void
  {
    if ($request->filled('search')) {
      $search = trim($request->search);

      $query->where(function ($q) use ($search) {
        // BRT00123 → Transaction ID
        if (preg_match('/^BRT00(\d+)$/i', $search, $match)) {
          $q->where('id', $match[1]);
          return;
        }

        // BRC2001 → Customer ID (BRC200 + customers.id)
        if (preg_match('/^BRC200(\d+)$/i', $search, $match)) {
          $q->where('customer_id', $match[1]);
          return;
        }

        if (is_numeric($search)) {
          $q->where('id', $search)
            ->orWhereHas('customer', function ($customer) use ($search) {
              $customer->where('shop_name', 'like', "%{$search}%");
            })
            ->orWhereHas('sr', function ($sr) use ($search) {
              $sr->where('fullname', 'like', "%{$search}%");
            });
        } else {
          $q->whereHas('customer', function ($customer) use ($search) {
            $customer->where('shop_name', 'like', "%{$search}%");
          })
          ->orWhereHas('sr', function ($sr) use ($search) {
            $sr->where('fullname', 'like', "%{$search}%");
          });
        }
      });
    }

    if ($request->filled('branch_id')) {
      $query->where('branch_id', $request->branch_id);
    }

    if ($request->filled('type')) {
      $query->where('type', $request->type);
    }

    if ($request->filled('status')) {
      $query->where('status', $request->status);
    }

    if ($request->filled('from_date')) {
      $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
      $query->whereDate('created_at', '<=', $request->to_date);
    }
  }

  public function fetchPaymentsIndexData(Request $request)
  {
    $query = Transaction::with(['customer', 'sr', 'branch'])->latest();
    $this->applyLedgerFilters($query, $request);

    $payments = $query->paginate(15)->withQueryString();

    return response()->json([
      'table'      => view('pages.admin.transaction.table', compact('payments'))->render(),
      'mobile'     => view('pages.admin.transaction.mtable', compact('payments'))->render(),
      'pagination' => (string) $payments->links(),
      'total'      => $payments->total(),
    ]);
  }


  public function downloadLedgerPdf(Request $request)
  {
    $query = Transaction::with(['customer', 'sr', 'branch'])->latest();
    $this->applyLedgerFilters($query, $request);

    $payments = $query->get();

    $filters = [
      'search' => $request->search,
      'branch' => $request->filled('branch_id') ? (Branch::find($request->branch_id)?->name ?? $request->branch_id) : null,
      'type'   => $request->type,
      'status' => $request->status,
      'from'   => $request->from_date,
      'to'     => $request->to_date,
    ];

    $hasFilters   = collect($filters)->filter()->isNotEmpty();
    $filterLabel  = $hasFilters ? 'Filtered Report' : 'Full Ledger Report';

    $pdf = Pdf::loadView('pages.admin.transaction.pdf', compact('payments', 'filters', 'hasFilters', 'filterLabel'))
      ->setPaper('a4', 'landscape');

    $filename = 'customer-ledger-' . now()->format('Y-m-d-His') . '.pdf';
    return $pdf->download($filename);
  }

  public function indexForCustomer()
  {
    $customerId = auth()->user()->customer_id;

    $payments = Transaction::with(['customer', 'sr'])
      ->where('customer_id', $customerId)
      ->latest()
      ->paginate(20);

    return view(
      'pages.customer.payment.index',
      compact('payments')
    );
  }

  public function fetchCustomerPaymentsData(Request $request)
  {
    $customerId = auth()->user()->customer_id;

    $query = Transaction::with(['customer', 'sr'])
      ->where('customer_id', $customerId)
      ->latest();

    if ($request->filled('search')) {
      $search = trim($request->search);
      $query->where(function ($q) use ($search) {
        $q->where('id', ltrim($search, 'BRT0'))
          ->orWhere('id', 'like', "%{$search}%");
      });
    }

    if ($request->filled('type')) {
      $query->where('type', $request->type);
    }

    if ($request->filled('status')) {
      $query->where('status', $request->status);
    }

    if ($request->filled('from_date')) {
      $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
      $query->whereDate('created_at', '<=', $request->to_date);
    }

    $payments = $query->paginate(20)->withQueryString();

    return response()->json([
      'table'       => view('pages.customer.payment.table', compact('payments'))->render(),
      'mobile'      => view('pages.customer.payment.mtable', compact('payments'))->render(),
      'pagination'  => $payments->links()->toHtml(),
      'total_count' => $payments->total(),
    ]);
  }

  public function create()
  {
    $srId = auth()->user()->id;
    $branchId = auth()->user()->branch_id;
    if(auth()->user()->role == 'sr'){
      $customers = Customer::where('sr_id', $srId)->where('due', '>', 0)->orderBy('shop_name', 'asc')->get();
    }else{
      $customers = Customer::where('branch_id', $branchId)->where('due', '>', 0)->orderBy('shop_name', 'asc')->get();
    }
    return view('pages.' . auth()->user()->role . '.payment.create', compact('customers'));
  }

  





  public function store(Request $request)
{
    $validated = $request->validate([
        'customer_id' => ['required', 'exists:customers,id'],
        'amount'      => ['required', 'numeric', 'min:0.01'],
        'note'        => ['nullable', 'string', 'max:1000'],
        'payment_method' => ['required', 'string', 'max:50'],
    ]);

    $user = auth()->user();
    $branchId = $user->branch_id;

    try {

        DB::transaction(function () use ($validated, $user, $branchId) {

            /*
             * ---------------------------------------------------------
             * 1. Get customer with row lock
             * ---------------------------------------------------------
             */
            $customer = Customer::query()
                ->whereKey($validated['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * ---------------------------------------------------------
             * 2. Current due snapshot
             *
             * Payment is still pending, so customer due is NOT
             * changed here.
             * ---------------------------------------------------------
             */
            $dueBeforeTransaction = round(
                (float) ($customer->due ?? 0),
                2
            );

            $paymentAmount = round(
                (float) $validated['amount'],
                2
            );

            /*
             * ---------------------------------------------------------
             * 3. Prevent payment request greater than customer due
             * ---------------------------------------------------------
             */
            if ($paymentAmount > $dueBeforeTransaction) {
                throw new \RuntimeException(
                    'Payment amount cannot be greater than customer due.'
                );
            }

            /*
             * ---------------------------------------------------------
             * 4. Since payment is pending, due_after_transaction
             * is the expected due after approval.
             * ---------------------------------------------------------
             */
            $dueAfterTransaction = round(
                $dueBeforeTransaction - $paymentAmount,
                2
            );

            /*
             * ---------------------------------------------------------
             * 5. Create payment transaction
             * ---------------------------------------------------------
             */
            $payment = Transaction::create([
                'customer_id'            => $customer->id,
                'order_id'               => null,
                'sr_id'                  => $user->id,
                'branch_id'              => $branchId,

                'type'                   => 'pay',
                'amount'                 => $paymentAmount,

                'due_before_transaction' => $dueBeforeTransaction,
                'due_after_transaction'  => $dueAfterTransaction,
                'payment_method'         => $validated['payment_method'],
                'status'                 => 'pending',
                'note'                   => $validated['note'] ?? null,
            ]);

            /*
             * ---------------------------------------------------------
             * 6. Get branch managers
             * ---------------------------------------------------------
             */
            $managers = User::query()
                ->where('role', 'manager')
                ->where('branch_id', $branchId)
                ->get();

            /*
             * ---------------------------------------------------------
             * 7. Notification
             * ---------------------------------------------------------
             */
            $notificationData = [
                'title'   => 'New Payment Request',

                'message' => [
                    'text' => 'A new payment request has been submitted by',
                    'from' => $user->username,
                ],

                'url' => route(
                    'manager.payments.show',
                    $payment->id
                ),

                'type' => 'new_payment',
            ];

            foreach ($managers as $manager) {
                $manager->notify(
                    new SystemNotification($notificationData)
                );
            }
        });

        return redirect()
            ->route('sr.payments.index')
            ->with(
                'success',
                'Payment request sent to manager for approval.'
            );

    } catch (\Throwable $e) {

        report($e);

        return back()
            ->withInput()
            ->with(
                'error',
                'Something went wrong while submitting the payment request.'
            );
    }
}







public function managerStore(Request $request)
{
    $validated = $request->validate([
        'customer_id' => [
            'required',
            'exists:customers,id',
        ],

        'amount' => [
            'required',
            'numeric',
            'min:0.01',
        ],

        'payment_method' => ['required', 'string', 'max:50'],

        'note' => [
            'nullable',
            'string',
            'max:500',
        ],
    ]);

    try {

        DB::transaction(function () use ($validated) {

            $user = auth()->user();
            $branchId = auth()->user()->branch_id;

            $branch = Branch::query()
                ->whereKey($branchId)
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * ---------------------------------------------------------
             * 1. Get customer with row lock
             * ---------------------------------------------------------
             */
            $customer = Customer::query()
                ->whereKey($validated['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * ---------------------------------------------------------
             * 2. Calculate payment and due
             * ---------------------------------------------------------
             */
            $paymentAmount = round(
                (float) $validated['amount'],
                2
            );

            $dueBeforeTransaction = round(
                (float) ($customer->due ?? 0),
                2
            );

            /*
             * Payment cannot be greater than current customer due.
             */
            if ($paymentAmount > $dueBeforeTransaction) {
                throw new \RuntimeException(
                    'Payment amount of ৳' .
                    number_format($paymentAmount, 2) .
                    ' cannot be greater than customer due of ৳' .
                    number_format($dueBeforeTransaction, 2) .
                    '.'
                );
            }

            /*
             * Calculate remaining due.
             */
            $dueAfterTransaction = round(
                $dueBeforeTransaction - $paymentAmount,
                2
            );

            $dueAfterTransaction = max(
                0,
                $dueAfterTransaction
            );

            /*
             * ---------------------------------------------------------
             * 3. Create completed payment transaction
             * ---------------------------------------------------------
             */
            $payment = Transaction::create([
                'customer_id'            => $customer->id,
                'order_id'               => null,
                'sr_id'                  => $user->id,
                'branch_id'              => $user->branch_id,

                'type'                   => 'pay',
                'amount'                 => $paymentAmount,

                'due_before_transaction' => $dueBeforeTransaction,
                'due_after_transaction'  => $dueAfterTransaction,
                'payment_method'         => $validated['payment_method'],
                'status'                 => 'complete',

                'note'                   => $validated['note'] ?? null,
            ]);

            /*
             * ---------------------------------------------------------
             * 4. Update customer's actual due
             * ---------------------------------------------------------
             */
            $customer->update([
                'due' => $dueAfterTransaction,
            ]);

            $branch->increment('cash', $paymentAmount);

            /*
             * ---------------------------------------------------------
             * 4-A. AUTO-SETTLEMENT: Distribute the payment across
             *      this customer's oldest unpaid/partial orders (FIFO).
             *      Updates each order's payment_amount and
             *      payment_status atomically within this transaction.
             * ---------------------------------------------------------
             */
            $this->settleOrdersWithPayment($customer->id, $paymentAmount, $validated['payment_method']);

            /*
             * ---------------------------------------------------------
             * 5. Customer notification
             * ---------------------------------------------------------
             */
            $notificationData = [
                'title'   => 'Payment Received',

                'message' => [
                    'text' =>
                        'আপনার ' .
                        number_format($paymentAmount, 2) .
                        ' TK পেমেন্ট সফলভাবে গ্রহণ করা হয়েছে। বর্তমান ডিউ: ' .
                        number_format($dueAfterTransaction, 2) .
                        ' TK',

                    'from' => $user->username,
                ],

                'url' => route(
                    'payments.slip',
                    $payment->id
                ),

                'type' => 'payment_completed',
            ];

            $theCustomer = User::query()
                ->where('role', 'customer')
                ->where('customer_id', $customer->id)
                ->first();

            if ($theCustomer) {
                $theCustomer->notify(
                    new SystemNotification($notificationData)
                );
            }

            /*
             * ---------------------------------------------------------
             * 6. Admin notification
             * ---------------------------------------------------------
             */
            $admins = User::query()
                ->where('role', 'admin')
                ->get();

            $branchName = $user->branch?->name ?? 'Branch';

            $adminNotification = [
                'title' => 'Customer Payment Received',

                'message' => [
                    'text' =>
                        $customer->shop_name .
                        ' paid ' .
                        number_format($paymentAmount, 2) .
                        ' TK. Remaining due: ' .
                        number_format($dueAfterTransaction, 2) .
                        ' TK.',

                    'from' => $branchName,
                ],

                'url' => route(
                    'admin.payments.show',
                    $payment->id
                ),

                'type' => 'customer_payment_received',
            ];

            foreach ($admins as $admin) {
                $admin->notify(
                    new SystemNotification($adminNotification)
                );
            }
        });

        return redirect()
            ->route('manager.payments.index')
            ->with(
                'success',
                'Payment completed successfully.'
            );

    } catch (\Throwable $e) {

        report($e);

        return back()
            ->withInput()
            ->with(
                'error',
                'Payment processing failed: ' . $e->getMessage()
            );
    }
}


  


  public function approve(Transaction $payment)
{
    try {

        DB::transaction(function () use ($payment) {

            /*
             * ---------------------------------------------------------
             * 1. Lock payment transaction
             * ---------------------------------------------------------
             */
            $payment = Transaction::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * Prevent double approval.
             */
            if ($payment->status === 'complete') {
                throw new \RuntimeException(
                    'Payment has already been approved.'
                );
            }

            

            /*
             * ---------------------------------------------------------
             * 2. Lock customer
             * ---------------------------------------------------------
             */
            $customer = Customer::query()
                ->whereKey($payment->customer_id)
                ->lockForUpdate()
                ->firstOrFail();


            $branchId = $payment->branch_id
                ?? $customer->branch_id
                ?? auth()->user()->branch_id;

            $branch = Branch::query()
                ->whereKey($branchId)
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * ---------------------------------------------------------
             * 3. Calculate actual due
             * ---------------------------------------------------------
             */
            $dueBeforeTransaction = round(
                (float) ($customer->due ?? 0),
                2
            );

            $paymentAmount = round(
                (float) $payment->amount,
                2
            );

            /*
             * A customer cannot pay more than current due.
             */
            if ($paymentAmount > $dueBeforeTransaction) {
                throw new \RuntimeException(
                    'Payment amount of ৳' .
                    number_format($paymentAmount, 2) .
                    ' is greater than the customer current due of ৳' .
                    number_format($dueBeforeTransaction, 2) .
                    '.'
                );
            }

            /*
             * ---------------------------------------------------------
             * 4. Calculate new due
             * ---------------------------------------------------------
             */
            $dueAfterTransaction = round(
                $dueBeforeTransaction - $paymentAmount,
                2
            );

            /*
             * Safety guard against negative floating-point values.
             */
            $dueAfterTransaction = max(
                0,
                $dueAfterTransaction
            );

            /*
             * ---------------------------------------------------------
             * 5. Update Customer Due
             * ---------------------------------------------------------
             */
            $customer->update([
                'due' => $dueAfterTransaction,
            ]);

            /*
             * ---------------------------------------------------------
             * 5-A. Update Branch Cash
             *      Approved customer payment increases branch cash.
             * ---------------------------------------------------------
             */

                $branch->increment('cash', $paymentAmount);

            /*
             * ---------------------------------------------------------
             * 5-A. AUTO-SETTLEMENT: Distribute the approved payment
             *      across this customer's oldest unpaid/partial orders
             *      (FIFO). Updates each order's payment_amount and
             *      payment_status atomically within this transaction.
             * ---------------------------------------------------------
             */
            $this->settleOrdersWithPayment($customer->id, $paymentAmount, $payment->payment_method );




            /*
             * ---------------------------------------------------------
             * 6. Complete Payment Transaction
             * ---------------------------------------------------------
             */
            $payment->update([
                'status'                 => 'complete',
                'branch_id'              => $branch->id,
                'due_before_transaction' => $dueBeforeTransaction,
                'due_after_transaction'  => $dueAfterTransaction,
            ]);
            

            /*
             * ---------------------------------------------------------
             * 7. Customer notification
             * ---------------------------------------------------------
             */
            $notificationData = [
                'title'   => 'Payment Approved',

                'message' => [
                    'text' =>
                        'আপনার ' .
                        number_format($paymentAmount, 2) .
                        ' TK পেমেন্ট সফলভাবে গ্রহণ করা হয়েছে। বর্তমান ডিউ: ' .
                        number_format($dueAfterTransaction, 2) .
                        ' TK',

                    'from' => auth()->user()->username,
                ],

                'url' => route(
                    'payments.slip',
                    $payment->id
                ),

                'type' => 'payment_approved',
            ];

            $theCustomer = User::query()
                ->where('role', 'customer')
                ->where('customer_id', $customer->id)
                ->first();

            if ($theCustomer) {
                $theCustomer->notify(
                    new SystemNotification($notificationData)
                );
            }

            /*
             * ---------------------------------------------------------
             * 8. Admin notification
             * ---------------------------------------------------------
             */
            $admins = User::query()
                ->where('role', 'admin')
                ->get();

            $branchName = auth()->user()->branch?->name
                ?? 'Branch';

            $adminNotification = [
                'title' => 'Customer Payment Received',

                'message' => [
                    'text' =>
                        $customer->shop_name .
                        ' paid ' .
                        number_format($paymentAmount, 2) .
                        ' TK. Remaining due: ' .
                        number_format($dueAfterTransaction, 2) .
                        ' TK.',

                    'from' => $branchName,
                ],

                'url' => route(
                    'admin.payments.show',
                    $payment->id
                ),

                'type' => 'customer_payment_received',
            ];

            foreach ($admins as $admin) {
                $admin->notify(
                    new SystemNotification($adminNotification)
                );
            }
        });
 
        return back()->with(
            'success',
            'Payment approved successfully.'
        );

    } catch (\Throwable $e) {

        report($e);

        return back()->with(
            'error',
            'Payment approval failed: ' . $e->getMessage()
        );
    }
}


  public function show(Transaction $payment)
  {
    $payment->load(['customer', 'sr']);

    return view('pages.' . auth()->user()->role . '.payment.show', compact('payment'));
  }

  public function showForAdmin(Transaction $payment)
  {
    $payment->load(['customer', 'sr']);

    return view('pages.admin.transaction.show', compact('payment'));
  }

  public function publicShow(Transaction $payment)
  {
    $payment->load(['customer', 'sr']);

    return view('pages.common.payment.show', compact('payment'));
  }

  public function edit(Transaction $payment)
  {
    if ($payment->status === 'complete') {
      return back()->with('error', 'Completed payment cannot edit.');
    }

    $branchId = auth()->user()->branch_id;
    $user = auth()->user();

    if($user->role == 'sr'){
        $customers = Customer::where('sr_id', $user->id)
        ->where(function($q) use ($payment) {
            $q->where('due', '>', 0)
              ->orWhere('id', $payment->customer_id);
        })
        ->orderBy('shop_name')
        ->get();

    } else{
        $customers = Customer::where('branch_id', $branchId)
        ->where(function($q) use ($payment) {
            $q->where('due', '>', 0)
              ->orWhere('id', $payment->customer_id);
        })
        ->orderBy('shop_name')
        ->get();
    }

    return view('pages.sr.payment.edit', compact('payment', 'customers'));
  }

  /**
   * 9. Update: Payment details update kora
   */
  public function update(Request $request, Transaction $payment)
{
    /*
     * ---------------------------------------------------------
     * 1. Only pending payment can be edited
     * ---------------------------------------------------------
     */
    if ($payment->status !== 'pending') {
        return back()->with(
            'error',
            'Only pending payment requests can be updated.'
        );
    }

    /*
     * ---------------------------------------------------------
     * 2. Authorization
     *
     * SR can edit only his own payment request.
     * ---------------------------------------------------------
     */
    if ($payment->sr_id !== auth()->id()) {
        return back()->with(
            'error',
            'Unauthorized access.'
        );
    }

    /*
     * ---------------------------------------------------------
     * 3. Validate
     * ---------------------------------------------------------
     */
    $validated = $request->validate([
        'customer_id' => [
            'required',
            'exists:customers,id',
        ],

        'amount' => [
            'required',
            'numeric',
            'min:0.01',
        ],

        'payment_method' => [ 'required', 'string', 'max:50', ],

        'note' => [
            'nullable',
            'string',
            'max:1000',
        ],
    ]);

    try {

        DB::transaction(function () use (
            $validated,
            $payment
        ) {

            /*
             * Lock payment row.
             */
            $payment = Transaction::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * Prevent editing if it was approved
             * while this request was being processed.
             */
            if ($payment->status !== 'pending') {
                throw new \RuntimeException(
                    'Payment is no longer pending and cannot be updated.'
                );
            }

            /*
             * -----------------------------------------------------
             * Customer
             * -----------------------------------------------------
             */
            $customer = Customer::query()
                ->whereKey($validated['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * -----------------------------------------------------
             * Payment amount
             * -----------------------------------------------------
             */
            $amount = round(
                (float) $validated['amount'],
                2
            );

            $currentDue = round(
                (float) ($customer->due ?? 0),
                2
            );

            /*
             * A payment request cannot exceed current customer due.
             */
            if ($amount > $currentDue) {
                throw new \RuntimeException(
                    'Payment amount cannot be greater than customer due.'
                );
            }

            /*
             * -----------------------------------------------------
             * Update payment
             * -----------------------------------------------------
             *
             * Since this is still pending, we don't change
             * customer's actual due here.
             *
             * Due snapshot is recalculated for the edited request.
             */
            $dueAfterTransaction = round(
                $currentDue - $amount,
                2
            );

            $payment->update([
                'customer_id'            => $customer->id,
                'amount'                 => $amount,
                'payment_method'         => $validated['payment_method'],
                'due_before_transaction' => $currentDue,
                'due_after_transaction'  => $dueAfterTransaction,
                'note'                   => $validated['note'] ?? null,
            ]);
        });

        return redirect()
            ->route('sr.payments.index')
            ->with(
                'success',
                'Payment updated successfully.'
            );

    } catch (\Throwable $e) {

        report($e);

        return back()
            ->withInput()
            ->with(
                'error',
                'Something went wrong while updating the payment.'
            );
    }
}


  public function viewSlip(Transaction $payment)
  {
    // Ensure only completed payments can have a slip
    if ($payment->status !== 'complete') {
      return back()->with('error', 'Slip is only available for completed payments.');
    }

    // Load necessary relationships
    $payment->load(['customer', 'sr']);

    return view('pages.common.payment.slip', compact('payment'));
  }





public function destroy(Transaction $payment)
{
    try {

        DB::transaction(function () use ($payment) {

            
            $payment = Transaction::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            

            /*
             * ---------------------------------------------------------
             * 3. Pending payment
             *
             * Pending payment has not changed customer due,
             * so simply deleting it is safe.
             * ---------------------------------------------------------
             */
            if (
                $payment->type === 'pay' &&
                $payment->status === 'pending'
            ) {
                $payment->delete();

                return;
            }

            /*
             * ---------------------------------------------------------
             * 4. Completed payment
             *
             * A completed payment already reduced customer due.
             * Therefore, deleting it must restore that amount.
             * ---------------------------------------------------------
             */
            if (
                $payment->type === 'pay' &&
                $payment->status === 'complete'
            ) {

                $customer = Customer::query()
                    ->whereKey($payment->customer_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $amount = round(
                    (float) $payment->amount,
                    2
                );

                $customer->increment('due', $amount);
            }

            /*
             * ---------------------------------------------------------
             * 5. Delete transaction
             * ---------------------------------------------------------
             */
            $payment->delete();
        });

        return redirect()
            ->route(
                auth()->user()->role . '.payments.index'
            )
            ->with(
                'success',
                'Transaction deleted successfully.'
            );

    } catch (\Throwable $e) {

        report($e);

        return back()->with(
            'error',
            'Unable to delete this transaction: ' . $e->getMessage()
        );
    }
}


    /**
     * =========================================================
     * FIFO ORDER AUTO-SETTLEMENT
     * =========================================================
     *
     * Distributes a payment amount across a customer's oldest
     * unpaid / partial orders in FIFO order.
     *
     * How it works:
     *   1. Fetch all 'unpaid' and 'partial' orders for the
     *      customer that are in an approved/active status,
     *      ordered oldest-first.
     *   2. Walk the list, crediting each order's `payment_amount`
     *      until the credit is exhausted:
     *        - Full cover  → payment_status = 'paid'
     *        - Partial cover → payment_status = 'partial'
     *        - No credit left → stop (remaining orders untouched)
     *
     * Why `payment_amount` column?
     *   - O(1) read vs. O(n) SUM(transactions) per order
     *   - Always-consistent, updated atomically inside the same
     *     DB::transaction as the payment approval.
     *   - Zero extra queries during settlement — one read + one
     *     update per affected order only.
     *
     * MUST be called inside an active DB::transaction() block.
     *
     * @param  int   $customerId     The customer whose orders to settle
     * @param  float $creditAmount   The payment amount to distribute
     * @return void
     */
    private function settleOrdersWithPayment(int $customerId, float $creditAmount, string $paymentMethod ): void
    {
        if ($creditAmount <= 0) {
            return;
        }

        $remainingCredit = round($creditAmount, 2);

        /*
         * Fetch all unsettled orders for this customer:
         *   - Only orders that have been approved/active
         *     (pending or rejected orders are excluded).
         *   - Lock rows for update to prevent race conditions
         *     when two payments are approved concurrently.
         *   - Oldest first (FIFO).
         */
        $pendingOrders = \App\Models\Order::query()
            ->where('customer_id', $customerId)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereIn('status', ['approved', 'complete', 'delivered'])
            ->orderBy('created_at', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($pendingOrders as $order) {

            if ($remainingCredit <= 0) {
                break;
            }

            // How much of this order is still unpaid?
            $alreadyPaid   = round((float) $order->payment_amount, 2);
            $orderTotal    = round((float) $order->net_total, 2);
            $orderRemaining = round($orderTotal - $alreadyPaid, 2);

            // Skip if already fully covered (defensive guard).
            if ($orderRemaining <= 0) {
                $order->update(['payment_status' => 'paid']);
                continue;
            }

            if ($remainingCredit >= $orderRemaining) {
                /*
                 * This order is FULLY covered by the remaining credit.
                 * Mark it as paid and carry the surplus forward.
                 */
                $order->update([
                    'payment_amount' => $orderTotal,  // cap at net_total
                    'payment_status' => 'paid',
                    'payment_method' => $paymentMethod,
                ]);

                $remainingCredit = round($remainingCredit - $orderRemaining, 2);

            } else {
                /*
                 * Remaining credit covers only part of this order.
                 * Mark it as partial and exhaust the credit.
                 */
                $order->update([
                    'payment_amount' => round($alreadyPaid + $remainingCredit, 2),
                    'payment_status' => 'partial',
                    'payment_method' => $paymentMethod,
                ]);

                $remainingCredit = 0;
            }
        }
    }
}
