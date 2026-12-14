<?php

namespace App\Http\Controllers\Sr;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Services\OrderIdGeneratorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderSrController extends Controller
{

  public function index(Request $request)
  {
    $user = auth()->user();

    $query = Order::with(['customer', 'sr'])
      ->where('sr_id', $user->id)
      ->latest();

    if ($request->filled('search')) {
      $search = trim($request->search);
      $query->where(function ($q) use ($search) {
        $q->where('order_id', 'like', "%{$search}%")
          ->orWhere('id', $search)
          ->orWhereHas('customer', function ($customer) use ($search) {
            $customer->where('shop_name', 'like', "%{$search}%");
          });
      });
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

    $orders = $query->paginate(20)->withQueryString();

    if ($request->ajax()) {
      return response()->json([
        'table'  => view('pages.sr.order.table', compact('orders'))->render(),
        'mobile' => view('pages.sr.order.mtable', compact('orders'))->render(),
      ]);
    }

    return view('pages.sr.order.index', compact('orders'));
  }

  public function fetchOrdersData(Request $request)
  {
    $user = auth()->user();

    $query = Order::with(['customer', 'sr'])
      ->where('sr_id', $user->id)
      ->latest();

    if ($request->filled('search')) {
      $search = trim($request->search);
      $query->where(function ($q) use ($search) {
        $q->where('order_id', 'like', "%{$search}%")
          ->orWhere('id', $search)
          ->orWhereHas('customer', function ($customer) use ($search) {
            $customer->where('shop_name', 'like', "%{$search}%");
          });
      });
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

    $orders = $query->paginate(20)->withQueryString();

    return response()->json([
      'table'       => view('pages.sr.order.table', compact('orders'))->render(),
      'mobile'      => view('pages.sr.order.mtable', compact('orders'))->render(),
      'pagination'  => $orders->links()->toHtml(),
      'total_count' => $orders->total(),
    ]);
  }

  /**
   * Show the Online Order Search UI for SR.
   */
  public function onlineOrderIndex()
  {
    return view('pages.sr.order.onlineindex');
  }

  /**
   * AJAX: Search orders for SR.
   * - online orders: search across all branches
   * - field_order: only from SR's own branch
   */
  public function onlineOrderSearch(Request $request)
  {
    $user   = auth()->user();
    $search = trim($request->input('search', ''));

    if (empty($search)) {
      return response()->json(['orders' => [], 'message' => 'Enter an Order ID to search.']);
    }

    // Online orders: all branches — search by order_id only
    $onlineQuery = Order::with(['customer', 'branch'])
      ->where('order_type', 'online')
      ->where(function ($q) use ($search) {
        $q->where('order_id', 'like', "%{$search}%")
          ->orWhere('id', $search);
      });

    // Field orders: only SR's branch — search by order_id only
    $fieldQuery = Order::with(['customer', 'branch'])
      ->where('order_type', 'field_order')
      ->where('branch_id', $user->branch_id)
      ->where(function ($q) use ($search) {
        $q->where('order_id', 'like', "%{$search}%")
          ->orWhere('id', $search);
      });

    $onlineOrders = $onlineQuery->latest()->limit(15)->get();
    $fieldOrders  = $fieldQuery->latest()->limit(15)->get();

    $orders = $onlineOrders->merge($fieldOrders)->sortByDesc('created_at')->values();

    $result = $orders->map(function ($order) {
      return [
        'id'               => $order->id,
        'order_id'         => $order->order_id ?? ('BRS' . $order->id),
        'order_type'       => $order->order_type,
        'customer_id'      => $order->customer_id,
        'customer_name'    => $order->customer_name ?? ($order->customer->shop_name ?? ($order->customer->name ?? 'N/A')),
        'customer_phone'   => $order->customer_phone ?? ($order->customer->phone ?? 'N/A'),
        'country'          => $order->country ?? ($order->customer->country ?? 'N/A'),
        'city'             => $order->city ?? ($order->customer->city ?? 'N/A'),
        'address'          => $order->address ?? ($order->customer->address ?? 'N/A'),
        'note'             => $order->note,
        'branch'           => $order->branch->name ?? 'N/A',
        'net_total'        => number_format($order->net_total, 2),
        'payment_amount'   => number_format($order->payment_amount ?? 0, 2),
        'discount_amount'  => number_format($order->discount_amount ?? 0, 2),
        'special_discount' => number_format($order->special_discount ?? 0, 2),
        'payment_method'   => $order->payment_method ?? 'Cash on Delivery',
        'status'           => $order->status,
        'payment_status'   => $order->payment_status ?? 'unpaid',
        'date'             => $order->created_at->format('d M Y, h:i A'),
        'show_url'         => route('sr.order.show', $order->id),
        'delivered_url'    => route('sr.order.delivered', $order->id),
        'is_delivered'     => $order->status === 'delivered',
      ];
    });

    return response()->json([
      'orders'  => $result,
      'message' => $orders->isEmpty() ? 'No orders found for "' . $search . '".' : null,
    ]);
  }


  public function indexForCustomer()
  {
      $user = auth()->user();

      $orders = Order::with(['customer', 'sr'])
          ->where('customer_id', $user->customer_id)
          ->latest()
          ->paginate(15);

      return view('pages.customer.order.index', compact('orders'));
  }

  public function fetchCustomerOrdersData(Request $request)
  {
      $user = auth()->user();

      $query = Order::with(['customer', 'sr'])
          ->where('customer_id', $user->customer_id)
          ->latest();

      if ($request->filled('search')) {
          $search = trim($request->search);
          $query->where(function ($q) use ($search) {
              $q->where('order_id', 'like', "%{$search}%")
                ->orWhere('id', $search);
          });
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

      $orders = $query->paginate(15)->withQueryString();

      return response()->json([
          'table'       => view('pages.customer.order.table', compact('orders'))->render(),
          'mobile'      => view('pages.customer.order.mtable', compact('orders'))->render(),
          'pagination'  => $orders->links()->toHtml(),
          'total_count' => $orders->total(),
      ]);
  }

  public function showForCustomer($id)
  {
      $user = auth()->user();

      $order = Order::with(['customer', 'sr', 'items.product'])
          ->where('customer_id', $user->customer_id)
          ->findOrFail($id);

      return view('pages.customer.order.show', compact('order'));
  }

  public function allOrders()
  {
    $customers = Customer::with(['orders' => function ($query) {
      $query->where('status', '!=', 'rejected')->where('sr_id', auth()->user()->id);
    }])->get()->map(function ($customer) {
      $customer->total_order_amount = $customer->orders->sum('net_total');
      return $customer;
    });

    return view('pages.sr.order.all-orders', compact('customers'));
  }

  public function customerOrders($id)
  {
    $customer = Customer::findOrFail($id);

    $orders = Order::where('customer_id', $id)
      ->where('status', '!=', 'rejected')
      ->latest()
      ->paginate(15);

    return view('pages.sr.order.specific-index', compact('customer', 'orders'));
  }


  public function showForSr($id)
  {
    $order = Order::with(['customer', 'sr', 'supplier', 'items.product'])->findOrFail($id);

    return view('pages.sr.order.show', compact('order'));
  }

  public function delivered(Request $request, $id)
{
    $order = Order::with('customer')->findOrFail($id);

    $updateData = [
        'status'       => 'delivered',
        'delivered_by' => auth()->id(),
        'delivered_at' => now(),
    ];

    // Customer নেই OR customer type is retail
    if (is_null($order->customer_id) || $order->customer?->customer_type === 'retail') 
    {
        $updateData += [
            'payment_status' => 'paid',
            'payment_amount' => $order->net_total,
        ];
    }

    $order->update($updateData);

    $orderNumber = $order->order_id ?? "BRS{$id}";

    if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
            'success' => true,
            'message' => "Order {$orderNumber} has been delivered successfully.",
            'status'  => 'delivered',
        ]);
    }

    return back()->with(
        'success',
        "Order {$orderNumber} has been delivered successfully."
    );
}



  public function pos()
  {
    $branchId = auth()->user()->branch_id;
    $today = Carbon::today();

    $suppliers = \App\Models\Supplier::with('deductions')->orderBy('company_name', 'asc')->get();
    $categories = \App\Models\Category::pluck('name', 'id');
    $branchStocks = Stock::where('branch_id', $branchId)->pluck('quantity', 'product_id');

    $activeOffers = Offer::where('status', 1)
      ->where('customer_type', 'wholesale')
      ->whereDate('start_date', '<=', $today)
      ->whereDate('end_date', '>=', $today)
      ->get()
      ->keyBy('product_id');

    $products = Product::with(['supplier.deductions'])
      ->get()
      ->map(function ($product) use ($branchStocks, $activeOffers) {
        $basePrice = (float) $product->price;

        $supplier = $product->supplier;
        $customerDeduction = 0;
        if ($supplier) {
          $deduction = $supplier->deductions->first();
          $customerDeduction = (float) ($deduction->customer_deduction ?? 0);
        }

        $deductionAmount = round($basePrice * $customerDeduction / 100, 2);
        $sellingRate = (int) round($basePrice - $deductionAmount);
        if ($sellingRate < 0) {
          $sellingRate = 0;
        }

        $offer = $activeOffers->get($product->id);
        $offerDisc = 0;
        $offerText = null;
        $offerType = 'fixed';
        if ($offer) {
          $offerType = $offer->type;
          if ($offer->type === 'percentage') {
            $offerDisc = round($sellingRate * $offer->discount_amount / 100, 2);
            $offerText = ((float) $offer->discount_amount) . '% OFF';
          } else {
            $offerDisc = (float) $offer->discount_amount;
            $offerText = '৳' . ((float) $offer->discount_amount) . ' OFF';
          }
        }

        return [
          'id'                 => $product->id,
          'name'               => $product->name,
          'image'              => $product->image,
          'price'              => $basePrice,
          'customer_deduction' => $customerDeduction,
          'selling_rate'       => $sellingRate,
          'category_id'        => $product->category_id,
          'supplier_id'        => $product->supplier_id,
          'supplier_name'      => $supplier?->company_name ?? ($supplier?->name ?? 'N/A'),
          'available_qty'      => (int) ($branchStocks->get($product->id) ?? 0),
          'has_offer'          => $offer ? true : false,
          'offer_text'         => $offerText,
          'offer_discount'     => $offerDisc,
          'offer_type'         => $offerType,
        ];
      });

    return view('pages.sr.order.pos', compact('suppliers', 'categories', 'products'));
  }

  public function posCart()
  {
    $srId = auth()->user()->id;
    $branchId = auth()->user()->branch_id;

    $customers = Customer::where('sr_id', $srId)
      ->where('branch_id', $branchId)
      ->where(function ($q) {
        $q->whereNull('customer_type')
          ->orWhere('customer_type', 'wholesale');
      })
      ->orderBy('shop_name', 'asc')
      ->get();

    if ($customers->isEmpty()) {
      $customers = Customer::where('branch_id', $branchId)->orderBy('shop_name', 'asc')->get();
    }

    $suppliers = \App\Models\Supplier::with('deductions')->orderBy('company_name', 'asc')->get();
    $deductionSettings = \App\Models\Deduction::where('type', 'main')->first() ?? \App\Models\Deduction::first();

    return view('pages.sr.order.cart', compact('customers', 'suppliers', 'deductionSettings'));
  }

  public function create()
  {
    $srId = auth()->user()->id;
    $branchId = auth()->user()->branch_id;
    $suppliers = \App\Models\Supplier::with('deductions')->orderBy('company_name', 'asc')->get();
    $deductionSettings = \App\Models\Deduction::where('type', 'main')->first() ?? \App\Models\Deduction::first();
    $customers = Customer::orderBy('shop_name', 'asc')->where('sr_id', $srId)->get();
    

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

    return view('pages.sr.order.create', compact('customers', 'suppliers', 'products', 'deductionSettings'));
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

    $srId = auth()->user()->id;

    $query = Customer::where('sr_id', $srId);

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
        'manager'   => $c->manager,
        'phone'     => $c->phone,
        'due'       => (float) ($c->due ?: 0),
      ]);

    return response()->json($customers);
  }

  // discount check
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
      $deductionSetting = \App\Models\Deduction::where('type', 'main')->first()
        ?? \App\Models\Deduction::first();
    }

    return response()->json([
      'price'              => $product->price,
      'discount'           => $offer ? $offer->discount_amount : 0,
      'discount_type'      => $offer ? $offer->type : 'fixed',
      'customer_deduction' => (float) ($deductionSetting->customer_deduction ?? 0),
    ]);
  }




  public function store(Request $request)
{
    $request->validate([
        'customer_id' => ['required', 'exists:customers,id'],
        'supplier_id' => ['nullable', 'exists:suppliers,id'],
        'products'    => ['required', 'array', 'min:1'],
        'net_total'   => ['required', 'numeric', 'min:0'],
    ]);

    try {
        return DB::transaction(function () use ($request) {

            $user = auth()->user();

            $branchId = $user->branch_id;

            /*
             * ---------------------------------------------------------
             * 1. Get manager
             * ---------------------------------------------------------
             */
            $manager = User::query()
                ->where('branch_id', $branchId)
                ->where('role', 'manager')
                ->first();

            $managers = User::query()
                ->where('branch_id', $branchId)
                ->where('role', 'manager')
                ->get();

            /*
             * ---------------------------------------------------------
             * 1-B. Get Customer (to snapshot contact info into order)
             * ---------------------------------------------------------
             */
            $customer = Customer::query()
                ->whereKey($request->customer_id)
                ->firstOrFail();

            /*
             * ---------------------------------------------------------
             * 2. Get fallback deduction settings
             * ---------------------------------------------------------
             */
            $supplierId = $request->supplier_id;
            $fallbackDeduction = null;
            if ($supplierId) {
                $fallbackDeduction = \App\Models\Deduction::where('supplier_id', $supplierId)->where('type', 'main')->first()
                    ?? \App\Models\Deduction::where('supplier_id', $supplierId)->first();
            }
            if (!$fallbackDeduction) {
                $fallbackDeduction = \App\Models\Deduction::where('type', 'main')->first()
                    ?? \App\Models\Deduction::first();
            }
            $defaultSupplierDeduction = (float) ($fallbackDeduction->customer_deduction ?? 0);

            /*
             * ---------------------------------------------------------
             * 3. Get all product IDs from request
             * ---------------------------------------------------------
             */
            $productIds = collect($request->products)
                ->pluck('product_id')
                ->filter()
                ->unique()
                ->values();

            /*
             * ---------------------------------------------------------
             * 4. Fetch all products with supplier deductions in ONE query.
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

            /*
             * ---------------------------------------------------------
             * 5. Create Order
             * ---------------------------------------------------------
             */
            $orderId = app(OrderIdGeneratorService::class)->generate();

            $order = Order::create([
                'order_id'                    => $orderId,
                'customer_id'                 => $request->customer_id,
                'supplier_id'                 => $supplierId,
                'sr_id'                       => $user->id,
                'manager_id'                  => $manager?->id,
                'branch_id'                   => $branchId,
                'status'                      => 'pending_sr',
                'special_discount'            => $request->special_discount ?? 0,
                'discount_amount'             => $request->total_discount ?? 0,
                'net_total'                   => (int) round($request->net_total),
                'applied_deduction_percent'   => null,
                'note'                        => $request->note,
                'order_type'                  => 'field_order',
                // Snapshot customer info at time of order
                'customer_name'               => $customer->shop_name,
                'customer_phone'              => $customer->phone,
                'country'                     => $customer->country,
                'city'                        => $customer->city,
                'address'                     => $customer->address,
            ]);

            /*
             * ---------------------------------------------------------
             * 6. Create Order Items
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

                $qty = (int) $item['qty'];

                if ($qty <= 0) {
                    throw new \RuntimeException(
                        "Invalid quantity for product ID: {$productId}"
                    );
                }

                /*
                 * Base selling price
                 */
                $basePrice = (float) $item['price'];

                /*
                 * Per-product deduction percent (editable per product card)
                 */
                if (isset($item['deduction_percent']) && $item['deduction_percent'] !== '' && $item['deduction_percent'] !== null) {
                    $itemDeductionPercent = max(0, min(100, (float) $item['deduction_percent']));
                } else {
                    $prodDed = $product->supplier
                        ? ($product->supplier->deductions->where('type', 'main')->first() ?? $product->supplier->deductions->first())
                        : null;
                    $itemDeductionPercent = (float) ($prodDed->customer_deduction ?? $defaultSupplierDeduction);
                }

                /*
                 * Deduction amount per unit
                 */
                $deductionAmount = round(
                    $basePrice * $itemDeductionPercent / 100,
                    2
                );

                /*
                 * Selling rate after deduction
                 */
                $sellingRate = (int) round(
                    $basePrice - $deductionAmount
                );

                /*
                 * Offer discount (per unit)
                 */
                $offerDiscount = (float) ($item['discount'] ?? 0);

                /*
                 * Proportional special discount for this item (deducted from profit only)
                 */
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
                 * Final item net amount
                 */
                $itemNetTotal = round(
                    ($sellingRate - $offerDiscount) * $qty,
                    2
                );

                /*
                 * -----------------------------------------------------
                 * Purchase cost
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
                 * Standard formula:
                 *
                 * Net Profit = Revenue - Cost - Proportional Special Discount
                 * -----------------------------------------------------
                 */
                $profit = round(
                    $itemNetTotal - $totalPurchaseCost - $itemSpecialDiscount,
                    2
                );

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

            /*
             * ---------------------------------------------------------
             * 7. Manager notification
             * ---------------------------------------------------------
             */
            foreach ($managers as $manager) {

                $notificationData = [
                    'title'   => 'New Order Received',
                    'message' => [
                        'text' => 'A new order has been placed by',
                        'from' => $user->username,
                    ],
                    'url'     => route(
                        'manager.order.show',
                        $order->id
                    ),
                    'type'    => 'new_order',
                ];

                $manager->notify(
                    new \App\Notifications\SystemNotification(
                        $notificationData
                    )
                );
            }

            return redirect()
                ->route('sr.order.index')
                ->with('success', 'Order requested successfully!');
        });

    } catch (\Throwable $e) {

        report($e);

        return redirect()
            ->back()
            ->with(
                'error',
                'Something went wrong while creating the order.'
            );
    }
}

}
