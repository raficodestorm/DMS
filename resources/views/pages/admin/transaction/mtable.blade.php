@forelse($payments as $payment)

<div class="manage-card">

  <div class="card-body">

    <div>
      <span>S.No</span>
      <p>
        {{ $payments->firstItem() ? $payments->firstItem() + $loop->index : $loop->iteration }}
      </p>
    </div>

    <div>
      <span>Transaction ID</span>
      <p>BRT00{{ $payment->id }}</p>
    </div>

    <div>
      <span>Customer</span>
      <p>{{ $payment->customer?->shop_name ?? 'N/A' }}</p>
    </div>

    <div>
      <span>Type</span>
      <p>
        @if($payment->type == 'pay')
        Payment
        @elseif($payment->type == 'return')
        Return
        @else
        Purchase
        @endif
      </p>
    </div>

    <div>
      <span>Amount</span>
      <p>{{ number_format($payment->amount, 2) }} TK</p>
    </div>

    <div>
      <span>Status</span>
      <p>
        @if($payment->status == 'delivered')

    <span class="status-active-badge" style="background:#ecfdf5; color:#15803d; border:1px solid #bbf7d0;">
   Delivered
    </span>

    @elseif($payment->status == 'complete')

    <span class="status-active-badge" style="background:#ecfdf5; color:#15803d; border:1px solid #bbf7d0;">
 Completed
    </span>

    @else

    <span class="status-inactive-badge" style="background:#fffbeb; color:#d97706; border:1px solid #fde68a;">
      Pending
    </span>

    @endif
      </p>
    </div>

    <div>
      <span>Date</span>
      <p>
        {{ $payment->created_at->format('d M Y') }}
      </p>
    </div>

  </div>

  <div class="card-actions">
    <a href="{{ route('admin.payments.show', $payment->id) }}" class="icon-btn view-icon">
      <i class="fa-solid fa-eye"></i>
    </a>
  </div>

</div>

@empty
<p class="text-center text-muted">No transaction records found.</p>
@endforelse