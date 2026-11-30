<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Supplier Ledger Report</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'DejaVu Sans', Arial, sans-serif;
      font-size: 11px;
      color: #1e293b;
      background: #fff;
      padding: 24px;
    }

    /* ── Header ── */
    .report-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2.5px solid #3131ff;
      padding-bottom: 14px;
      margin-bottom: 16px;
    }
    .company-name {
      font-size: 20px;
      font-weight: 700;
      color: #3131ff;
      letter-spacing: -0.5px;
    }
    .report-title {
      font-size: 13px;
      font-weight: 600;
      color: #475569;
      margin-top: 2px;
    }
    .report-meta {
      text-align: right;
      color: #64748b;
      font-size: 10px;
      line-height: 1.6;
    }
    .report-meta strong {
      color: #1e293b;
    }

    /* ── Filters Applied ── */
    .filter-bar {
      background: #f1f5f9;
      border: 1px solid #e2e8f0;
      border-radius: 6px;
      padding: 8px 12px;
      margin-bottom: 14px;
      font-size: 10px;
      color: #475569;
    }
    .filter-bar strong {
      color: #1e293b;
    }
    .filter-pill {
      display: inline-block;
      background: #dbeafe;
      color: #1d4ed8;
      border-radius: 20px;
      padding: 2px 8px;
      margin: 2px 3px 2px 0;
      font-size: 9.5px;
      font-weight: 600;
    }

    /* ── Table ── */
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 10px;
    }
    thead tr {
      background: #3131ff;
      color: #fff;
    }
    thead th {
      padding: 8px 10px;
      text-align: left;
      font-weight: 600;
      font-size: 9.5px;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
    tbody tr {
      border-bottom: 1px solid #f1f5f9;
    }
    tbody tr:nth-child(even) {
      background: #f8fafc;
    }
    tbody tr:last-child {
      border-bottom: none;
    }
    td {
      padding: 7px 10px;
      vertical-align: middle;
      color: #334155;
    }

    .type-payment  { color: #15803d; font-weight: 700; }
    .type-purchase { color: #7c3aed; font-weight: 700; }
    .type-return   { color: #b91c1c; font-weight: 700; }
    .type-opening  { color: #0369a1; font-weight: 700; }

    .amount-col { font-weight: 700; text-align: right; }

    /* ── Total Row ── */
    tfoot tr {
      background: #1e293b;
      color: #fff;
    }
    tfoot td {
      padding: 8px 10px;
      font-weight: 700;
      font-size: 10.5px;
      color: #fff;
    }

    /* ── Footer ── */
    .report-footer {
      margin-top: 20px;
      padding-top: 10px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      font-size: 9px;
      color: #94a3b8;
    }

    @media print {
      .page-break { page-break-after: always; }
    }
  </style>
</head>
<body>

  {{-- Header --}}
  <div class="report-header">
    <div>
      <div class="company-name">&#9679; Supplier Ledger Report</div>
      <div class="report-title">Purchase / Payment / Return Ledger Entries</div>
    </div>
    <div class="report-meta">
      <div><strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}</div>
      <div><strong>Total Entries:</strong> {{ $transactions->count() }}</div>
      @if(!empty($filterLabel))
      <div style="margin-top: 3px; color: #3131ff; font-weight: 600;">{{ $filterLabel }}</div>
      @endif
    </div>
  </div>

  {{-- Filters Applied --}}
  @if($hasFilters)
  <div class="filter-bar">
    <strong>Applied Filters:</strong>
    @if($filters['search'])   <span class="filter-pill">Search: {{ $filters['search'] }}</span>     @endif
    @if($filters['branch'])   <span class="filter-pill">Branch: {{ $filters['branch'] }}</span>     @endif
    @if($filters['supplier']) <span class="filter-pill">Supplier: {{ $filters['supplier'] }}</span> @endif
    @if($filters['type'])     <span class="filter-pill">Type: {{ $filters['type'] === 'buy' ? 'Purchase' : ($filters['type'] === 'pay' ? 'Payment' : ucfirst(str_replace('_', ' ', $filters['type']))) }}</span> @endif
    @if($filters['from'])     <span class="filter-pill">From: {{ $filters['from'] }}</span>         @endif
    @if($filters['to'])       <span class="filter-pill">To: {{ $filters['to'] }}</span>             @endif
  </div>
  @endif

  {{-- Table --}}
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Txn ID</th>
        <th>Supplier</th>
        <th>Branch</th>
        <th>Type</th>
        <th style="text-align:right;">Amount</th>
        <th>Date &amp; Time</th>
      </tr>
    </thead>
    <tbody>
      @forelse($transactions as $i => $tx)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td><strong>BRST00{{ $tx->id }}</strong></td>
        <td>{{ $tx->supplier?->company_name ?? 'N/A' }}</td>
        <td>{{ $tx->branch?->name ?? 'N/A' }}</td>
        <td>
          @if($tx->type == 'buy')
            <span class="type-purchase">Purchase</span>
          @elseif($tx->type == 'pay')
            <span class="type-payment">Payment</span>
          @elseif($tx->type == 'return')
            <span class="type-return">Return</span>
          @elseif($tx->type == 'opening_balance')
            <span class="type-opening">Opening Bal.</span>
          @else
            <span>{{ ucfirst($tx->type) }}</span>
          @endif
        </td>
        <td class="amount-col">{{ number_format($tx->amount, 2) }} TK</td>
        <td>{{ $tx->created_at->format('d M Y, h:i A') }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="7" style="text-align:center; color:#94a3b8; padding: 20px;">No supplier transactions found.</td>
      </tr>
      @endforelse
    </tbody>
    @if($transactions->count() > 0)
    <tfoot>
      <tr>
        <td colspan="5" style="text-align:right;">TOTAL AMOUNT</td>
        <td class="amount-col">{{ number_format($transactions->sum('amount'), 2) }} TK</td>
        <td></td>
      </tr>
    </tfoot>
    @endif
  </table>

  {{-- Footer --}}
  <div class="report-footer">
    <span>Supplier Ledger &mdash; Confidential</span>
    <span>Generated by System &mdash; {{ now()->format('d M Y, h:i A') }}</span>
  </div>

</body>
</html>
