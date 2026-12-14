<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Deduction;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
  public function index()
  {
    $user = auth()->user();
    $query = Order::with(['customer', 'sr']);

    if ($user->role == 'sr') $query->where('sr_id', $user->id);
    if ($user->role == 'manager') $query->where('manager_id', $user->id);

    $orders = $query->latest()->paginate(15);
    return view("pages." . auth()->user()->role . ".order.index", compact('orders'));
  }

  public function indexForPendingAdmin()
  {
    $query = Order::with(['customer', 'sr']);

    $orders = $query->where('status', 'pending_manager')->latest()->paginate(15);
    return view("pages.admin.orders.index", compact('orders'));
  }


  public function getProductData($id)
  {
    $product = Product::with('supplier.deductions')->findOrFail($id);
    $today = Carbon::today();

    $offer = Offer::where('product_id', $id)
      ->where('status', 1)
      ->where('customer_type', 'wholesale')
      ->whereDate('start_date', '<=', $today)
      ->whereDate('end_date', '>=', $today)
      ->first();

    $deductionSetting = null;
    if ($product->supplier) {
      $deductionSetting = $product->supplier->deductions->where('type', 'main')->first()
        ?? $product->supplier->deductions->first();
    }
    if (!$deductionSetting) {
      $deductionSetting = Deduction::where('type', 'main')->first()
        ?? Deduction::first();
    }

    return response()->json([
      'price'              => $product->price,
      'discount'           => $offer ? $offer->discount_amount : 0,
      'discount_type'      => $offer ? $offer->type : 'fixed',
      'customer_deduction' => (float) ($deductionSetting->customer_deduction ?? 0),
    ]);
  }

  public function searchProducts(Request $request)
  {
    $rawSearch = $_GET['search'] ?? $request->search ?? '';
    $search = trim($rawSearch);
    $supplierId = $request->supplier_id;
    $isAll = $request->boolean('all') || (strlen($rawSearch) >= 2 && $search === '');

    if (!$isAll) {
      if (strlen($rawSearch) < 2 || strlen($search) < 2) {
        return response()->json([]);
      }
    }

    $branchId = auth()->user()?->branch_id;

    $query = Stock::with('product')
      ->whereHas('product', function ($q) use ($supplierId) {
        if ($supplierId) {
          $q->where('supplier_id', $supplierId);
        }
      });

    if ($branchId) {
      $query->where('branch_id', $branchId);
    }

    if (!$isAll && $search !== '') {
      $query->whereHas('product', function ($q) use ($search, $supplierId) {
        $q->where('name', 'like', "%{$search}%");
        if ($supplierId) {
          $q->where('supplier_id', $supplierId);
        }
      });
    }

    $stocks = $query->limit(20)->get();

    if ($stocks->count() > 0) {
      $products = $stocks->map(fn($s) => [
        'id'            => $s->product_id,
        'name'          => $s->product?->name ?? '',
        'image'         => $s->product?->image,
        'available_qty' => $s->quantity ?? 0,
      ]);
      return response()->json($products);
    }

    $prodQuery = Product::query();
    if ($supplierId) {
      $prodQuery->where('supplier_id', $supplierId);
    }
    if (!$isAll && $search !== '') {
      $prodQuery->where('name', 'like', "%{$search}%");
    }

    $products = $prodQuery->limit(20)->get()->map(fn($p) => [
      'id'            => $p->id,
      'name'          => $p->name ?? '',
      'image'         => $p->image,
      'available_qty' => 0,
    ]);

    return response()->json($products);
  }

  public function searchCustomers(Request $request)
  {
    $rawSearch = $_GET['search'] ?? $request->search ?? '';
    $search = trim($rawSearch);
    $isAll = $request->boolean('all') || (strlen($rawSearch) >= 2 && $search === '');

    if (!$isAll) {
      if (strlen($rawSearch) < 2 || strlen($search) < 2) {
        return response()->json([]);
      }
    }

    $branchId = auth()->user()?->branch_id;

    $query = Customer::query();

    if ($branchId) {
      $query->where('branch_id', $branchId);
    }

    if (!$isAll && $search !== '') {
      $query->where(function ($q) use ($search) {
        $q->where('shop_name', 'like', "%{$search}%")
          ->orWhere('phone', 'like', "%{$search}%")
          ->orWhere('manager', 'like', "%{$search}%");
      });
    }

    $customers = $query->orderBy('shop_name', 'asc')
      ->limit(50)
      ->get()
      ->map(fn($c) => [
        'id'        => $c->id,
        'shop_name' => $c->shop_name,
        'due'       => (float) ($c->due ?: 0),
      ]);

    return response()->json($customers);
  }


  public function showForManager($id)
  {
    $order = Order::with(['customer', 'sr', 'supplier', 'items.product'])->findOrFail($id);

    return view('pages.manager.order.show', compact('order'));
  }

  public function showForAdmin($id)
  {
    $order = Order::with(['customer', 'sr', 'supplier', 'items.product', 'branch'])->findOrFail($id);
    $branches = \App\Models\Branch::select('id', 'name')->orderBy('name', 'asc')->get();

    return view('pages.admin.orders.show', compact('order', 'branches'));
  }


  public function edit($id)
  {
    $order = Order::with(['items.product.stock', 'customer', 'supplier'])->findOrFail($id);

    if ($order->sr && $order->sr->branch_id != auth()->user()->branch_id) {
      return redirect()->back()->with('error', 'Unauthorized access.');
    }

    $branchId = auth()->user()->branch_id;
    $suppliers = \App\Models\Supplier::with('deductions')->orderBy('company_name', 'asc')->get();
    $customers = Customer::orderBy('shop_name', 'asc')->where('branch_id', $branchId)->get();

    // Fetch deduction matching order's supplier
    $deductionSettings = null;
    if ($order->supplier_id) {
      $deductionSettings = Deduction::where('supplier_id', $order->supplier_id)->where('type', 'main')->first()
        ?? Deduction::where('supplier_id', $order->supplier_id)->first();
    }
    if (!$deductionSettings) {
      $deductionSettings = Deduction::where('type', 'main')->first() ?? Deduction::first();
    }

    $products = Stock::with('product')
      ->where('branch_id', $branchId)
      ->where('quantity', '>', 0)
      ->get()
      ->map(function ($stock) {
        return [
          'id' => $stock->product_id,
          'name' => $stock->product->name,
          'price' => $stock->product->price,
          'image' => $stock->product->image,
          'available_qty' => $stock->quantity
        ];
      });

    return view("pages." . auth()->user()->role . ".order.edit", compact('order', 'customers', 'suppliers', 'products', 'deductionSettings'));
  }






  public function update(Request $request, $id)
{
    $request->validate([
        'customer_id' => ['required', 'exists:customers,id'],
        'supplier_id' => ['nullable', 'exists:suppliers,id'],
        'products'    => ['required', 'array', 'min:1'],
        'net_total'   => ['required', 'numeric', 'min:0'],
    ]);

    $order = Order::with('sr')->findOrFail($id);

    /*
     * ---------------------------------------------------------
     * Authorization
     * ---------------------------------------------------------
     */
    if ($order->branch_id !== auth()->user()->branch_id) 
      {
        return redirect()
            ->back()
            ->with('error', 'Unauthorized access.');
    }

    try {

        DB::transaction(function () use ($request, $order) {

            /*
             * ---------------------------------------------------------
             * 1. Get deduction settings for supplier
             * ---------------------------------------------------------
             */
            $supplierId = $request->supplier_id ?? $order->supplier_id;
            $deductionSettings = null;
            if ($supplierId) {
                $deductionSettings = Deduction::where('supplier_id', $supplierId)->where('type', 'main')->first()
                    ?? Deduction::where('supplier_id', $supplierId)->first();
            }
            if (!$deductionSettings) {
                $deductionSettings = Deduction::where('type', 'main')->first() ?? Deduction::first();
            }

            $globalRate = $request->boolean('apply_global')
                ? ($deductionSettings->customer_deduction ?? 0)
                : 0;

            $customRate = (float) ($request->applied_custom_deduction ?? 0);

            $totalDeductionPercent = $globalRate + $customRate;


            /*
             * ---------------------------------------------------------
             * 2. Get all product IDs
             * ---------------------------------------------------------
             */
            $productIds = collect($request->products)
                ->pluck('product_id')
                ->filter()
                ->unique()
                ->values();


            /*
             * ---------------------------------------------------------
             * 3. Fetch products in ONE query
             * ---------------------------------------------------------
             */
            $products = Product::with('supplier.deductions')
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');


            /*
             * Make sure every requested product exists.
             */
            if ($products->count() !== $productIds->count()) {
                throw new \RuntimeException(
                    'One or more selected products no longer exist.'
                );
            }

            $hasPerItemDeduction = collect($request->products)->contains(function ($item) {
                return isset($item['deduction_percent']) && $item['deduction_percent'] !== '' && $item['deduction_percent'] !== null;
            });

            /*
             * ---------------------------------------------------------
             * 4. Update Order
             * ---------------------------------------------------------
             */
            $order->update([
                'supplier_id'                => $supplierId,
                'status'                     => 'pending_sr',
                'special_discount'           => $request->special_discount ?? 0,
                'discount_amount'            => $request->total_discount ?? 0,
                'net_total'                  => (int) round($request->net_total),
                'applied_deduction_percent'  => $hasPerItemDeduction ? null : $totalDeductionPercent,
                'note'                       => $request->note,
            ]);


            /*
             * ---------------------------------------------------------
             * 5. Delete old Order Items
             *
             * Since the update form represents the complete
             * current order, rebuilding the items is safe.
             * ---------------------------------------------------------
             */
            $order->items()->delete();


            /*
             * ---------------------------------------------------------
             * 6. Create new Order Items
             * ---------------------------------------------------------
             */
            $specialDiscount = (float) ($request->special_discount ?? 0);
            $totalQty = collect($request->products)->sum(function ($item) {
                return max(0, (int) ($item['qty'] ?? 0));
            });
            $unitSpecialDiscount = ($specialDiscount > 0 && $totalQty > 0)
                ? round($specialDiscount / $totalQty, 2)
                : 0.0;
            $remainingSpecialDiscount = $specialDiscount;
            $itemCount = count($request->products);
            $loopIndex = 0;

            foreach ($request->products as $item) {
                $loopIndex++;

                $productId = $item['product_id'];

                /** @var Product $product */
                $product = $products->get($productId);

                /*
                 * Quantity validation
                 */
                $qty = (int) ($item['qty'] ?? 0);

                if ($qty <= 0) {
                    throw new \RuntimeException(
                        "Invalid quantity for product ID: {$productId}"
                    );
                }


                /*
                 * -----------------------------------------------------
                 * Base selling price
                 * -----------------------------------------------------
                 */
                $basePrice = (float) ($item['price'] ?? 0);

                if ($basePrice < 0) {
                    throw new \RuntimeException(
                        "Invalid price for product ID: {$productId}"
                    );
                }


                /*
                 * -----------------------------------------------------
                 * Per-product Deduction
                 * -----------------------------------------------------
                 */
                if (isset($item['deduction_percent']) && $item['deduction_percent'] !== '' && $item['deduction_percent'] !== null) {
                    $itemDeductionPercent = max(0, min(100, (float) $item['deduction_percent']));
                } elseif ($hasPerItemDeduction) {
                    $prodDed = $product->supplier
                        ? ($product->supplier->deductions->where('type', 'main')->first() ?? $product->supplier->deductions->first())
                        : null;
                    $itemDeductionPercent = (float) ($prodDed->customer_deduction ?? ($deductionSettings->customer_deduction ?? 0));
                } else {
                    $itemDeductionPercent = (float) $totalDeductionPercent;
                }

                $deductionAmount = round(
                    $basePrice * $itemDeductionPercent / 100,
                    2
                );


                /*
                 * Selling rate after deduction
                 * -----------------------------------------------------
                 */
                $sellingRate = (int) round(
                    $basePrice - $deductionAmount
                );


                /*
                 * -----------------------------------------------------
                 * Offer discount
                 * -----------------------------------------------------
                 */
                $offerDiscount = (float) ($item['discount'] ?? 0);

                if ($offerDiscount < 0) {
                    throw new \RuntimeException(
                        "Invalid discount for product ID: {$productId}"
                    );
                }

                if ($specialDiscount > 0 && $totalQty > 0) {
                    if ($loopIndex === $itemCount) {
                        $itemSpecialDiscount = round($remainingSpecialDiscount, 2);
                    } else {
                        $itemSpecialDiscount = round($unitSpecialDiscount * $qty, 2);
                        $remainingSpecialDiscount = round($remainingSpecialDiscount - $itemSpecialDiscount, 2);
                    }
                } else {
                    $itemSpecialDiscount = 0.0;
                }


                /*
                 * -----------------------------------------------------
                 * Final item net amount
                 * -----------------------------------------------------
                 */
                $itemNetTotal = round(
                    ($sellingRate - $offerDiscount) * $qty,
                    2
                );


                /*
                 * Prevent negative item total
                 */
                if ($itemNetTotal < 0) {
                    throw new \RuntimeException(
                        "Discount cannot exceed selling price for product ID: {$productId}"
                    );
                }


                /*
                 * -----------------------------------------------------
                 * Purchase Cost
                 * -----------------------------------------------------
                 */
                $purchasePrice = (float) $product->purchase_price;

                $totalPurchaseCost = round(
                    $purchasePrice * $qty,
                    2
                );


                /*
                 * -----------------------------------------------------
                 * PROFIT
                 *
                 * Net Profit = Revenue - Purchase Cost - Proportional Special Discount
                 * -----------------------------------------------------
                 */
                $profit = round(
                    $itemNetTotal - $totalPurchaseCost - $itemSpecialDiscount,
                    2
                );


                /*
                 * -----------------------------------------------------
                 * Create Order Item
                 * -----------------------------------------------------
                 */
                OrderItem::create([
                    'order_id'              => $order->id,
                    'product_id'            => $product->id,
                    'quantity'              => $qty,

                    'price'                 => $basePrice,

                    'deduction_percent'     => $itemDeductionPercent,

                    'unit_deduction_amount' => $deductionAmount,

                    'selling_rate'          => $sellingRate,

                    'discount_amount'       => $offerDiscount,

                    'net_total'             => $itemNetTotal,

                    'profit'                => $profit,
                ]);
            }
        });

        return redirect()
            ->route(auth()->user()->role . '.order.index')
            ->with(
                'success',
                'Order BRS' . $order->id . ' updated successfully.'
            );

    } catch (\Throwable $e) {

        report($e);

        return back()
            ->with(
                'error',
                'Something went wrong while updating the order.'
            )
            ->withInput();
    }
}


  public function reject($id)
  {
    $order = Order::findOrFail($id);

    $order->update([
      'status' => 'rejected'
    ]);

    return back()->with('success', "Order BRS{$id} has been rejected.");
  }

  public function approve($id)
  {
    $order = Order::with('customer')->findOrFail($id);

    $updateData = [
      'status' => 'approved'
    ];

    if (empty($order->branch_id) && !empty($order->customer?->branch_id)) {
      $updateData['branch_id'] = $order->customer->branch_id;
    }

    $order->update($updateData);

    $branchId = $order->branch_id ?? $order->customer?->branch_id;
    if ($branchId) {
      $managers = User::where('role', 'manager')
        ->where('branch_id', $branchId)
        ->get();

      $orderLabel = $order->order_id ?? ('BRS' . $order->id);
      $notificationData = [
        'title'   => ($order->order_type === 'online') ? 'New Online Order Approved' : 'Order Approved',
        'message' => [
          'text' => ($order->order_type === 'online')
            ? 'An online order has been approved for your branch. Order ID:'
            : 'An order has been approved for your branch. Order ID:',
          'from' => $orderLabel,
        ],
        'url'     => route('manager.order.show', $order->id),
        'type'    => 'new_order',
      ];

      foreach ($managers as $manager) {
        $manager->notify(new \App\Notifications\SystemNotification($notificationData));
      }
    }

    $orderLabel = $order->order_id ?? ("BRS" . $order->id);
    return back()->with('success', "Order #{$orderLabel} has been approved successfully.");
  }



  public function viewInvoice(Order $order)
  {
    $order->load(['items.product.category', 'items.product.supplier', 'customer', 'sr']);

    $items = $order->items->sortBy(function ($item) {
      return $item->product->category->name ?? 'General';
    });

    $hasDiscount = $items->contains(function ($item) {
      return (float) $item->discount_amount > 0;
    });

    $transactionOrder = Transaction::where('order_id', $order->id)
      ->where('type', 'buy')
      ->latest('id')
      ->first();

    if ($transactionOrder) {
      $previousDue = round((float) ($transactionOrder->due_before_transaction ?? 0), 2);
      $currentDue = round((float) ($transactionOrder->due_after_transaction ?? 0), 2);
    } else {
      $currentDue = round(
            (float) ($order->customer->due ?? 0),
            2
        );

        $previousDue = round(
            $currentDue - (float) $order->net_total,
            2
        );
    }

    $customerData = [
      'details' => $order->customer,
      'previous_due' => $previousDue,
      'current_due' => $currentDue
    ];

    // ─── Dynamic Invoice Header Logic ────────────────────────────────────────
    // Collect unique, non-null suppliers across all order items.
    $suppliers = $items
        ->map(fn($item) => $item->product?->supplier)
        ->filter()
        ->unique('id')
        ->values();

    $appName = config('app.name'); 

    if ($suppliers->count() === 1) {
        // All items share one supplier — use that supplier's logo & name.
        $supplier      = $suppliers->first();
        $invoiceHeader = [
            'logo'     => $supplier->image
                            ? asset($supplier->image)
                            : asset('image/relectric-logo.png'),
            'subtitle' => "Authorized Distributor of {$supplier->company_name}",
        ];
    } else {
        // Mixed or unknown suppliers — fall back to the default company logo.
        $invoiceHeader = [
            'logo'     => asset('image/relectric-logo.png'),
            'subtitle' => "Multi-Brand Authorized Distributor",
        ];
    }
    // ─────────────────────────────────────────────────────────────────────────

    return view("pages.manager.order.invoice", compact(
      'order',
      'customerData',
      'items',
      'hasDiscount',
      'invoiceHeader'
    ));
  }

  public function viewOnlineInvoice(Order $order)
  {
    $order->load(['items.product.category', 'items.product.supplier', 'customer', 'branch', 'manager', 'sr']);

    $items = $order->items->sortBy(function ($item) {
      return $item->product->category->name ?? 'General';
    });

    $hasDiscount = $items->contains(function ($item) {
      return (float) $item->discount_amount > 0 || !empty($item->offer);
    });

    return view("pages.manager.order.online-invoice", compact(
      'order',
      'items',
      'hasDiscount'
    ));
  }
}
