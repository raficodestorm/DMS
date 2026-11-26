@forelse($payments as $payment)
<div class="manage-card">
  <div class="card-body">
    <div><span>S.No</span>
      <p>{{ $payments->firstItem() ? $payments->firstItem() + $loop->index : $loop->iteration }}</p>
    </div>
    <div><span>Transaction ID</span>
      <p>BRT00{{ $payment->id }}</p>
    </div>
    <div><span>Type</span>
      <p>
        @if($payment->type == 'pay')
        <span style="color:var(--primary); font-weight:600;">Payment</span>
        @elseif($payment->type == 'return')
        <span style="color:#dc2626; font-weight:600;">Return</span>
        @else
        <span style="color:#7c3aed; font-weight:600;">Purchase</span>
        @endif
      </p>
    </div>
    <div><span>Amount</span>
      <p>{{ number_format($payment->amount, 2) }} TK</p>
    </div>
    <div><span>Status</span>
      <p>
        @if($payment->status == 'complete')
        <span style="color:#16a34a;">● {{ in_array($payment->type, ['buy', 'purchase']) || !in_array($payment->type, ['pay', 'return', 'opening_balance']) ? 'Delivered' : 'Completed' }}</span>
        @else
        <span style="color:#f59e0b;">● Pending</span>
        @endif
      </p>
    </div>
    <div><span>Date</span>
      <p>{{ $payment->created_at->format('d M Y') }}</p>
    </div>
  </div>
  <div class="card-actions">
    <a href="{{ route('customer.payments.show', $payment->id) }}" class="icon-btn view-icon">
      <i class="fa-solid fa-eye"></i>
    </a>
  </div>
</div>
@empty
<p class="text-center text-muted">No transaction records found.</p>
@endforelse
