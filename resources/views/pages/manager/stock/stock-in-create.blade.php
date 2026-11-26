@extends('layouts.managerlayout')

@section('content')
<div class="container justify-center">
  <div class="form-card">
    <h2><i class="fas fa-file-invoice"></i> Create Stock-in Request</h2>
    @include('components.alert')

    <form method="POST" action="{{ route('manager.stock.store') }}" id="stockForm"
          onsubmit="return validateProducts(event)"
    >
      @csrf
      
      <div class="row align-items-center">

    <div class="col-12 col-md-6 mb-2">
        <label>Select Supplier</label>
        <select name="supplier_id" class="input-form" required>
            <option value="">--Choose a Supplier--</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}">{{ $supplier->company_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12 col-md-6 mb-2">
        <div style="display: flex; align-items: center; gap: 15px; background: var(--background); padding: 8px 15px; border-radius: 10px; border: 1px solid var(--border-color); min-height: 42px; margin-top: 32px;">

            <label style="margin: 0; font-weight: 600; color: var(--primary); font-size: 0.95rem;">
                Do you want to add Tree Deduction :
            </label>

            <div style="display: flex; align-items: center; gap: 15px;">
                <label style="margin: 0; cursor: pointer; display: flex; align-items: center; gap: 6px; font-weight: 600; color: var(--text-main);">
                    <input type="radio" name="has_tree_deduction" value="yes" style="accent-color: var(--primary); width: 16px; height: 16px; cursor: pointer;"> Yes
                </label>

                <label style="margin: 0; cursor: pointer; display: flex; align-items: center; gap: 6px; font-weight: 600; color: var(--text-main);">
                    <input type="radio" name="has_tree_deduction" value="no" checked style="accent-color: var(--primary); width: 16px; height: 16px; cursor: pointer;"> No
                </label>
            </div>

        </div>
    </div>

</div>

        <div class="barcode-search-box mb-3">
          <i class="fas fa-barcode barcode-icon"></i>
          <input type="text"
                 id="barcodeScannerInput"
                 class="input-form barcode-scanner-input"
                 placeholder="Scan Barcode or SKU & press Enter..."
                 autocomplete="off"
                 disabled>
        </div>

      <div class="product-table-header" style="grid-template-columns: 2.5fr 1fr 1fr 1fr 1.2fr 50px;">
        <span>Product</span>
        <span>Rate</span>
        <span>Qty</span>
        <span>Tree Deduct</span>
        <span>Subtotal</span>
        <span></span>
      </div>

      <div id="product-wrapper">
      </div>

      <button type="button" class="p-add-more-btn" id="addMoreBtn" onclick="addRow()" disabled>
        <i class="fas fa-plus-circle"></i> Add New Product Row
      </button>

      

      <div class="p-summary-card">
        <div class="p-net-total-box">
          <span>Total Amount (Estimated)</span>
          <h3 id="netTotalDisplay">0.00</h3>
          <input type="hidden" name="net_total" id="netTotalInput">
        </div>
      </div>

      <button type="submit" class="btn-submit">
        Send Stock Request <i class="fas fa-paper-plane"></i>
      </button>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<style>
  /* ── Compact & Balanced Form Fields ───────────────────────────── */
  .input-form {
    padding: 0.5rem 0.75rem !important;
    font-size: 0.88rem !important;
    border-radius: 8px !important;
  }

  

  .product-table-header {
    padding: 6px 12px !important;
    font-size: 0.78rem !important;
    margin-bottom: 6px !important;
  }

  .product-row {
    position: relative;
    z-index: 1;
    padding: 5px 8px !important;
    margin-bottom: 5px !important;
    gap: 8px !important;
    border-radius: 10px !important;
  }
  .product-row:focus-within,
  .product-row.active-row {
    z-index: 99999 !important;
  }

  .p-add-more-btn {
    padding: 8px 16px !important;
    font-size: 0.875rem !important;
    border-radius: 8px !important;
  }

  /* ── Action Bar: Barcode Search + Add Row Button ────────────── */
  .stock-action-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 10px;
    margin-bottom: 10px;
  }
  .barcode-search-box {
    position: relative;
    flex: 1;
  }
  .barcode-search-box .barcode-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary);
    font-size: 1.15rem;
    pointer-events: none;
    z-index: 2;
  }
  .barcode-scanner-input {
    width: 100% !important;
    padding-left: 38px !important;
    height: 40px !important;
    border-radius: 8px !important;
    border: 1.5px solid var(--border-color) !important;
    background: var(--background) !important;
    color: var(--text-main) !important;
    font-size: 0.88rem !important;
    transition: all 0.2s ease;
  }
  .barcode-scanner-input:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 3px rgba(108, 71, 255, 0.15) !important;
    background: #fff !important;
  }
  .barcode-scanner-input:disabled {
    background: var(--background) !important;
    opacity: 0.6;
    cursor: not-allowed;
  }
  .stock-action-bar .p-add-more-btn {
    width: auto !important;
    white-space: nowrap !important;
    height: 40px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    flex-shrink: 0 !important;
  }
  .p-summary-card {
    margin-top: 18px !important;
    padding: 12px 18px !important;
    border-radius: 10px !important;
  }
  .p-net-total-box h3 {
    font-size: 1.5rem !important;
  }

  /* ── Live Product Search Dropdown ─────────────────────────────── */
  .product-search-wrapper {
    position: relative;
    z-index: 2;
  }
  .product-search-input {
    width: 100%;
    cursor: text;
  }
  .product-search-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    min-width: 100%;
    max-height: 220px;
    overflow-y: auto;
    background: var(--section-bg, #fff);
    border: 1.5px solid var(--border-color, #e0e0e0);
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
    z-index: 99999;
    padding: 4px 0;
    animation: dropIn .15s ease;
  }
  @keyframes dropIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  .product-search-dropdown.open { display: block; }
  .ps-option {
    padding: 6px 10px;
    cursor: pointer;
    font-size: .875rem;
    color: var(--text-main, #222);
    transition: background .12s;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .ps-option:hover, .ps-option.active {
    background: var(--primary, #6c47ff);
    color: #ffffff;
    font-weight: 600;
  }
  .ps-no-result {
    padding: 10px 14px;
    color: var(--text-muted, #999);
    font-size: .85rem;
    text-align: center;
  }

  /* ── Mobile Product Row Card Layout ───────────────────────────── */
  @media (max-width: 768px) {
    .product-table-header {
      display: none !important;
    }
    .product-row {
      display: grid !important;
      grid-template-columns: 1fr 1fr !important;
      grid-template-areas:
        "product  product"
        "rate     qty"
        "tree     subtotal" !important;
      gap: 12px !important;
      padding: 14px !important;
      padding-top: 48px !important;
      position: relative !important;
      background: var(--background) !important;
      border: 1px solid var(--border-color) !important;
      border-radius: 12px !important;
      margin-bottom: 14px !important;
      width: 100% !important;
      box-sizing: border-box !important;
    }

    .product-row > div:nth-child(6) {
      position: absolute !important;
      top: 10px !important;
      right: 10px !important;
      margin: 0 !important;
      padding: 0 !important;
    }

    .product-row > div:nth-child(1) { grid-area: product !important; width: 100% !important; }
    .product-row > div:nth-child(2) { grid-area: rate !important;    width: 100% !important; }
    .product-row > div:nth-child(3) { grid-area: qty !important;     width: 100% !important; }
    .product-row > div:nth-child(4) { grid-area: tree !important;    width: 100% !important; }
    .product-row > div:nth-child(5) { grid-area: subtotal !important;width: 100% !important; }

    .product-row .product-search-wrapper,
    .product-row .product-search-input,
    .product-row .input-form {
      width: 100% !important;
      max-width: 100% !important;
      box-sizing: border-box !important;
      margin-bottom: 0 !important;
    }

    .product-row > div:nth-child(1)::before { content: "Product";        color: var(--primary);    }
    .product-row > div:nth-child(2)::before { content: "Rate";           color: var(--text-muted); }
    .product-row > div:nth-child(3)::before { content: "Quantity";       color: var(--text-muted); }
    .product-row > div:nth-child(4)::before { content: "Tree Deduction"; color: var(--text-muted); }
    .product-row > div:nth-child(5)::before { content: "Subtotal";       color: var(--text-muted); }

    .product-row > div:nth-child(1)::before,
    .product-row > div:nth-child(2)::before,
    .product-row > div:nth-child(3)::before,
    .product-row > div:nth-child(4)::before,
    .product-row > div:nth-child(5)::before {
      display: block !important;
      font-size: 11px !important;
      font-weight: 700 !important;
      text-transform: uppercase !important;
      letter-spacing: .5px !important;
      margin-bottom: 5px !important;
    }

    .stock-action-bar {
      flex-direction: column !important;
      align-items: stretch !important;
    }
    .stock-action-bar .p-add-more-btn {
      width: 100% !important;
      justify-content: center !important;
    }
  }
</style>

<script type="module">
  /*
   * ── Dynamic Deduction percentages from PurchasePriceCalculator ─────────────
   * Mirrors: Step 1 → base_price
   *          Step 2 → after_customer_cut = base × (1 - customer_deduction%)
   *          Step 3 → after_tree_cut    = after_customer × (1 - tree_deduction%)
   *          Step 4 → purchase_price    = after_tree × (1 - my_deduction%)
   */
  let customerDeductionPct = {{ (float) ($deduction->customer_deduction ?? 0) }};
  let myDeductionPct       = {{ (float) ($deduction->my_deduction ?? 0) }};

  let index = 0;
  let currentSupplierProducts = [];

  $(document).ready(function () {
    /* ── Tree Deduction Toggle Init & Listener ────── */
    toggleTreeDeductionInputs();

    $(document).on('change', 'input[name="has_tree_deduction"]', function () {
      toggleTreeDeductionInputs();
    });

    /* ── Supplier change → fetch products & deduction ─── */
    $('select[name="supplier_id"]').on('change', function () {
      const supplierId = $(this).val();
      const productWrapper = $('#product-wrapper');

      if (supplierId) {
        $.ajax({
          url: '/manager/stock/get-products/' + supplierId,
          type: 'GET',
          success: function (data) {
            const products = Array.isArray(data) ? data : (data.products || []);
            if (data && data.deduction) {
              customerDeductionPct = parseFloat(data.deduction.customer_deduction) || 0;
              myDeductionPct       = parseFloat(data.deduction.my_deduction) || 0;
            }

            currentSupplierProducts = products;
            productWrapper.empty();
            index = 0;

            if (products.length > 0) {
              $('#addMoreBtn').prop('disabled', false);
              $('#barcodeScannerInput').prop('disabled', false).val('');
              window.addRow();
              setTimeout(() => {
                $('#barcodeScannerInput').focus();
              }, 150);
            } else {
              $('#addMoreBtn').prop('disabled', true);
              $('#barcodeScannerInput').prop('disabled', true).val('');
              alert('This supplier has no products available!');
            }
            window.calculateNetTotal();
          },
          error: function (xhr) {
            console.error(xhr.responseText);
            $('#addMoreBtn').prop('disabled', true);
            $('#barcodeScannerInput').prop('disabled', true).val('');
            alert('Error loading products.');
          }
        });
      } else {
        productWrapper.empty();
        $('#addMoreBtn').prop('disabled', true);
        $('#barcodeScannerInput').prop('disabled', true).val('');
        window.calculateNetTotal();
      }
    });

    /* ── Barcode Scanner Keydown (Enter to scan & add) ─ */
    $('#barcodeScannerInput').on('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        const code = $(this).val().trim();
        if (!code) return;

        handleBarcodeScan(code);
      }
    });

    /* ── Focus & input listener to elevate active row ─────── */
    $(document).on('focus input', '.product-search-input', function () {
      $('.product-row').removeClass('active-row').css('z-index', '');
      $(this).closest('.product-row').addClass('active-row').css('z-index', 99999);
    });

    /* ── Global click: close any open dropdowns ──────── */
    $(document).on('click', function (e) {
      if (!$(e.target).closest('.product-search-wrapper').length) {
        $('.product-search-dropdown').removeClass('open');
        $('.product-row').removeClass('active-row').css('z-index', '');
      }
    });
  });

  /* ── Tree Deduction Toggle Logic ───────────────────── */
  function toggleTreeDeductionInputs() {
    const isYes = $('input[name="has_tree_deduction"]:checked').val() === 'yes';
    $('.tree-ded').each(function () {
      if (isYes) {
        $(this).prop('readonly', false)
               .css({ opacity: 1, pointerEvents: 'auto', background: '' });
      } else {
        $(this).val(0)
               .prop('readonly', true)
               .css({ opacity: 0.6, pointerEvents: 'none', background: 'var(--background)' });
      }
    });
  }

  /* ── Build one product-search widget ──────────────── */
  function buildSearchWidget(idx) {
    return `
      <div class="product-search-wrapper">
        <input type="hidden"
               name="products[${idx}][product_id]"
               class="ps-hidden-id">
        <input type="text"
               class="input-form product-search-input"
               placeholder="-- Choose Product --"
               autocomplete="off"
               data-idx="${idx}">
        <div class="product-search-dropdown">
          <div class="ps-no-result">Type 2 chars or 2 spaces to search…</div>
        </div>
      </div>`;
  }

  /* ── Helper to get already selected product IDs ──── */
  function getSelectedProductIds($currentHidden) {
    const selected = [];
    $('.ps-hidden-id').not($currentHidden).each(function () {
      const val = $(this).val();
      if (val) selected.push(val.toString());
    });
    return selected;
  }

  /* ── Render dropdown options ─────────────────────── */
  function renderOptions($dropdown, query) {
    const $wrapper  = $dropdown.closest('.product-search-wrapper');
    const isShowAll = query === '  ';               // two spaces → show all
    const trimmed   = query.trim().toLowerCase();
    const results   = isShowAll
      ? currentSupplierProducts
      : (trimmed.length >= 2
          ? currentSupplierProducts.filter(p =>
              p.name.toLowerCase().includes(trimmed) ||
              (p.barcode && p.barcode.toString().toLowerCase().includes(trimmed)) ||
              (p.sku && p.sku.toString().toLowerCase().includes(trimmed))
            )
          : null);

    $dropdown.empty();

    if (results === null) {
      $dropdown.append('<div class="ps-no-result">Type at least 2 characters…</div>');
      return;
    }
    if (results.length === 0) {
      $dropdown.append('<div class="ps-no-result">No products found.</div>');
      return;
    }

    const selectedIds = getSelectedProductIds($wrapper.find('.ps-hidden-id'));

    results.forEach(p => {
      const isAlreadyAdded = selectedIds.includes(p.id.toString());
      if (isAlreadyAdded) {
        $dropdown.append(
          `<div class="ps-option ps-already-added"
                data-id="${p.id}"
                data-price="${p.price || 0}"
                data-name="${p.name}"
                style="opacity: 0.6; cursor: not-allowed; background: #fff0f0; color: #dc3545;">
            ${p.name} <small style="font-weight: 700; float: right; color: #dc3545;">(Already Added)</small>
           </div>`
        );
      } else {
        $dropdown.append(
          `<div class="ps-option"
                data-id="${p.id}"
                data-price="${p.price || 0}"
                data-name="${p.name}">${p.name}</div>`
        );
      }
    });
  }

  /* ── Live-search events (delegated) ─────────────── */
  $(document).on('input', '.product-search-input', function () {
    const $input    = $(this);
    const $wrapper  = $input.closest('.product-search-wrapper');
    const $dropdown = $wrapper.find('.product-search-dropdown');
    const query     = $input.val();                  // raw, preserve spaces

    renderOptions($dropdown, query);
    $dropdown.addClass('open');
  });

  $(document).on('focus', '.product-search-input', function () {
    const $wrapper  = $(this).closest('.product-search-wrapper');
    const $dropdown = $wrapper.find('.product-search-dropdown');
    // Only open if already has content (re-opened after typing before)
    if ($wrapper.find('.ps-option').length) $dropdown.addClass('open');
  });

  /* ── PurchasePriceCalculator (client-side mirror) ────────────────────────
   *  Exact same formula as App\Services\PurchasePriceCalculator::calculate()
   *  Step 1 → base_price         = product.price
   *  Step 2 → after_customer_cut = base_price × (1 − customer_deduction%)
   *  Step 3 → after_tree_cut     = after_customer × (1 − tree_deduction%)
   *  Step 4 → purchase_price     = after_tree × (1 − my_deduction%)
   */
  function calculatePurchaseRate(basePrice, treePct) {
    const afterCustomer = basePrice * (1 - customerDeductionPct / 100);
    const afterTree     = afterCustomer * (1 - treePct / 100);
    const purchasePrice = afterTree * (1 - myDeductionPct / 100);
    return Math.max(0, Math.round(purchasePrice * 100) / 100);
  }

  /* ── Option selected ─────────────────────────────── */
  $(document).on('click', '.ps-option', function () {
    const $option   = $(this);
    const $wrapper  = $option.closest('.product-search-wrapper');
    const $row      = $option.closest('.product-row');

    const id        = $option.data('id');
    const basePrice = parseFloat($option.data('price')) || 0;
    const name      = $option.data('name') || $option.text();

    // Prevent selecting duplicate products
    if ($option.hasClass('ps-already-added')) {
      alert(`"${name}" is already added in another row!`);
      return;
    }

    const currentHidden = $wrapper.find('.ps-hidden-id');
    const selectedIds = getSelectedProductIds(currentHidden);
    if (selectedIds.includes(id.toString())) {
      alert(`"${name}" is already added in another row!`);
      return;
    }

    // Set hidden id + display input
    currentHidden.val(id);
    $wrapper.find('.product-search-input').val(name).css('border', '');

    // Store the base price on the row so tree-deduction changes can recalculate
    $row.data('base-price', basePrice);

    // Calculate purchase rate using same formula as PurchasePriceCalculator
    const treePct     = parseFloat($row.find('.tree-ded').val()) || 0;
    const rate        = calculatePurchaseRate(basePrice, treePct);
    const qty         = parseFloat($row.find('.qty').val()) || 0;

    $row.find('.rate').val(rate.toFixed(2));
    $row.find('.subtotal').val((rate * qty).toFixed(2));

    $wrapper.find('.product-search-dropdown').removeClass('open');
    window.calculateNetTotal();
  });

  /* ── Tree deduction changed → recalculate rate for that row ─────────────── */
  $(document).on('input change', '.tree-ded', function () {
    const $row      = $(this).closest('.product-row');
    const basePrice = parseFloat($row.data('base-price')) || 0;
    if (basePrice === 0) return;            // no product selected yet

    const treePct = parseFloat($(this).val()) || 0;
    const rate    = calculatePurchaseRate(basePrice, treePct);
    const qty     = parseFloat($row.find('.qty').val()) || 0;

    $row.find('.rate').val(rate.toFixed(2));
    $row.find('.subtotal').val((rate * qty).toFixed(2));
    window.calculateNetTotal();
  });

  /* ── Handle Barcode / SKU Scan ────────────────────── */
  function handleBarcodeScan(code) {
    if (!currentSupplierProducts || currentSupplierProducts.length === 0) {
      alert('Please select a supplier first!');
      return;
    }

    const cleanCode = code.toLowerCase();

    // 1. Exact match on barcode
    let product = currentSupplierProducts.find(p =>
      p.barcode && p.barcode.toString().trim().toLowerCase() === cleanCode
    );

    // 2. Exact match on SKU
    if (!product) {
      product = currentSupplierProducts.find(p =>
        p.sku && p.sku.toString().trim().toLowerCase() === cleanCode
      );
    }

    // 3. Exact match on ID
    if (!product) {
      product = currentSupplierProducts.find(p =>
        p.id && p.id.toString() === code.trim()
      );
    }

    // 4. Exact match on Product Name (case-insensitive)
    if (!product) {
      product = currentSupplierProducts.find(p =>
        p.name && p.name.trim().toLowerCase() === cleanCode
      );
    }

    // 5. Partial match on Product Name (if single match)
    if (!product) {
      const partialMatches = currentSupplierProducts.filter(p =>
        p.name && p.name.toLowerCase().includes(cleanCode)
      );
      if (partialMatches.length === 1) {
        product = partialMatches[0];
      }
    }

    if (!product) {
      alert(`Product with barcode/SKU "${code}" not found for this supplier!`);
      $('#barcodeScannerInput').select().focus();
      return;
    }

    addProductToTable(product);
    $('#barcodeScannerInput').val('').focus();
  }

  /* ── Add Scanned Product into Table Row ───────────── */
  function addProductToTable(product) {
    // 1. If product is already in an existing row -> increment quantity by 1
    let $existingRow = null;
    $('.product-row').each(function () {
      const rowProdId = $(this).find('.ps-hidden-id').val();
      if (rowProdId && rowProdId.toString() === product.id.toString()) {
        $existingRow = $(this);
        return false;
      }
    });

    if ($existingRow) {
      const $qtyInput = $existingRow.find('.qty');
      const currentQty = parseFloat($qtyInput.val()) || 0;
      $qtyInput.val(currentQty + 1);
      window.updateRow($qtyInput[0]);

      // Flash highlight
      $existingRow.css('transition', 'background-color 0.3s ease')
                  .css('background-color', 'rgba(108, 71, 255, 0.15)');
      setTimeout(() => {
        $existingRow.css('background-color', '');
      }, 700);
      return;
    }

    // 2. Check if there is an unselected/empty row
    let $targetRow = null;
    $('.product-row').each(function () {
      const rowProdId = $(this).find('.ps-hidden-id').val();
      if (!rowProdId) {
        $targetRow = $(this);
        return false;
      }
    });

    // 3. If no empty row exists, add a new row
    if (!$targetRow) {
      window.addRow();
      $targetRow = $('#product-wrapper .product-row').last();
    }

    // 4. Populate $targetRow with the product data
    const $wrapper = $targetRow.find('.product-search-wrapper');
    $wrapper.find('.ps-hidden-id').val(product.id);
    $wrapper.find('.product-search-input').val(product.name).css('border', '');
    $wrapper.find('.product-search-dropdown').removeClass('open');

    // Store base price
    const basePrice = parseFloat(product.price) || 0;
    $targetRow.data('base-price', basePrice);

    // Calculate purchase rate
    const treePct = parseFloat($targetRow.find('.tree-ded').val()) || 0;
    const rate    = calculatePurchaseRate(basePrice, treePct);

    const $qtyInput = $targetRow.find('.qty');
    if (!$qtyInput.val() || parseFloat($qtyInput.val()) <= 0) {
      $qtyInput.val(1);
    }
    const qty = parseFloat($qtyInput.val()) || 1;

    $targetRow.find('.rate').val(rate.toFixed(2));
    $targetRow.find('.subtotal').val((rate * qty).toFixed(2));

    window.calculateNetTotal();

    // Flash highlight
    $targetRow.css('transition', 'background-color 0.3s ease')
              .css('background-color', 'rgba(108, 71, 255, 0.15)');
    setTimeout(() => {
      $targetRow.css('background-color', '');
    }, 700);
  }

  /* ── addRow ──────────────────────────────────────── */
  window.addRow = function () {
    if (currentSupplierProducts.length === 0) {
      alert('Please select a supplier first!');
      return;
    }

    const html = `
    <div class="product-row animate__animated animate__fadeIn"
         style="grid-template-columns: 2.5fr 1fr 1fr 1fr 1.2fr 50px;">
      <div>${buildSearchWidget(index)}</div>
      <div>
        <input type="number" class="input-form rate"
               placeholder="0.00" readonly tabindex="-1">
      </div>
      <div>
        <input type="number" name="products[${index}][qty]"
               class="input-form qty" placeholder="Qty"
               min="1" required oninput="updateRow(this)">
      </div>
      <div>
        <input type="number" name="products[${index}][tree_deduction]"
               class="input-form tree-ded" placeholder="0.00"
               min="0" step="0.01" value="0">
      </div>
      <div>
        <input type="number" class="input-form subtotal"
               placeholder="0.00" readonly tabindex="-1">
      </div>
      <div>
        <button type="button" class="icon-btn delete-icon"
                onclick="removeRow(this)">
          <i class="fas fa-trash"></i>
        </button>
      </div>
    </div>`;

    $('#product-wrapper').append(html);
    index++;
    toggleTreeDeductionInputs();
  };

  /* ── updateRow (qty changed) ─────────────────────── */
  window.updateRow = function (el) {
    const $row  = $(el).closest('.product-row');
    // Rate already holds the calculated purchase price — just recompute subtotal
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const qty  = parseFloat($row.find('.qty').val())  || 0;
    $row.find('.subtotal').val((rate * qty).toFixed(2));
    window.calculateNetTotal();
  };

  /* ── removeRow ───────────────────────────────────── */
  window.removeRow = function (btn) {
    if ($('.product-row').length > 1) {
      $(btn).closest('.product-row').remove();
      window.calculateNetTotal();
    } else {
      alert('At least one product is required.');
    }
  };

  /* ── calculateNetTotal ───────────────────────────── */
  window.calculateNetTotal = function () {
    let total = 0;
    $('.subtotal').each(function () {
      total += parseFloat($(this).val()) || 0;
    });
    $('#netTotalDisplay').text(
      total.toLocaleString(undefined, { minimumFractionDigits: 2 })
    );
    $('#netTotalInput').val(total.toFixed(2));
  };
  /* ── validateProducts ────────────────────────────── */
  window.validateProducts = function (e) {
    let valid = true;
    let hasDuplicate = false;
    const seenIds = new Set();

    $('.ps-hidden-id').each(function () {
      const val = $(this).val();
      const $input = $(this).siblings('.product-search-input');
      
      if (!val) {
        valid = false;
        $input.css({ border: '1.5px solid red' }).attr('placeholder', '⚠ Please select a product');
      } else if (seenIds.has(val)) {
        valid = false;
        hasDuplicate = true;
        $input.css({ border: '1.5px solid red' });
      } else {
        seenIds.add(val);
        $input.css({ border: '' });
      }
    });

    if (!valid) {
      e.preventDefault();
      if (hasDuplicate) {
        alert('Duplicate products detected! Each product can only be added once.');
      } else {
        alert('Please select a product for every row before submitting.');
      }
      return false;
    }
    return true;
  };
</script>
@endpush