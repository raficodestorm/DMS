@extends('layouts.adminlayout')

@section('title', 'Database Cleanup')

@section('content')
<div class="page-content">

  {{-- ── Page Header ──────────────────────────────────────────────── --}}
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div>
      <h3 class="fw-bold mb-0 text-danger">
        <i class="fa-solid fa-trash-can-arrow-up me-2"></i>Database Cleanup
      </h3>
      <p class="text-muted mb-0 small">Permanently delete old historical records to keep the database lean and fast.</p>
    </div>

    {{-- Timeframe Selector --}}
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <label class="fw-semibold text-muted small mb-0">Delete records older than:</label>
      <select id="timeframeSelect" class="form-select form-select-sm" style="min-width:180px;">
        @foreach($timeframes as $key => $label)
          <option value="{{ $key }}" {{ $key === '1_year' ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
      <button id="refreshPreviewBtn" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-rotate-right me-1"></i>Refresh Preview
      </button>
    </div>
  </div>

  {{-- ── Global Warning Banner ──────────────────────────────────────── --}}
  <div class="alert alert-danger border-danger d-flex align-items-start gap-3 mb-4" role="alert">
    <i class="fa-solid fa-triangle-exclamation fa-lg mt-1 text-danger"></i>
    <div>
      <strong>Warning: This action is irreversible!</strong><br>
      Deleted records <strong>cannot be recovered</strong>. Protected tables (customers, suppliers, products, users, etc.)
      are <span class="text-success fw-semibold">never touched</span>. Only historical log data is removed.
      Your admin password is required to confirm every deletion.
    </div>
  </div>

  {{-- ── Clean ALL button ───────────────────────────────────────────── --}}
  <div class="d-flex justify-content-end mb-3">
    <button class="btn btn-danger btn-clean-group fw-semibold px-4"
            data-group="all"
            data-label="All Groups (Full Cleanup)"
            id="cleanAllBtn">
      <i class="fa-solid fa-fire me-2"></i>Clean ALL Groups
    </button>
  </div>

  {{-- ── Group Cards ────────────────────────────────────────────────── --}}
  <div class="row g-4" id="groupCardsContainer">
    @foreach($groups as $groupKey => $group)
      @php $gPreview = $preview[$groupKey] ?? ['total' => 0, 'tables' => []]; @endphp
      <div class="col-12">
        <div class="card shadow-sm border-0 group-card" id="card-{{ $groupKey }}"
             style="border-left: 4px solid {{ $group['color'] }} !important;">
          <div class="card-body">

            {{-- Card Header --}}
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
              <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center"
                     style="width:46px;height:46px;background:{{ $group['color'] }}18;">
                  <i class="fa-solid {{ $group['icon'] }} fa-lg" style="color:{{ $group['color'] }};"></i>
                </div>
                <div>
                  <h5 class="fw-bold mb-0">{{ $group['label'] }}</h5>
                  <p class="text-muted small mb-0">{{ $group['description'] }}</p>
                </div>
              </div>
              <div class="d-flex align-items-center gap-3">
                <div class="text-end">
                  <div class="fs-4 fw-bold text-danger group-total" data-group="{{ $groupKey }}">
                    {{ number_format($gPreview['total']) }}
                  </div>
                  <div class="text-muted small">records to delete</div>
                </div>
                <button class="btn btn-outline-danger btn-sm btn-clean-group fw-semibold px-3"
                        data-group="{{ $groupKey }}"
                        data-label="{{ $group['label'] }}"
                        {{ $gPreview['total'] == 0 ? 'disabled' : '' }}>
                  <i class="fa-solid fa-trash-can me-1"></i>Clean
                </button>
              </div>
            </div>

            @if($group['warning'])
              <div class="alert alert-warning py-2 small mb-3 d-flex align-items-center gap-2">
                <i class="fa-solid fa-shield-halved text-warning"></i>
                {{ $group['warning'] }}
              </div>
            @endif

            {{-- Table breakdown --}}
            <div class="table-responsive">
              <table class="table table-sm table-borderless mb-0 align-middle" style="font-size:.875rem;">
                <thead class="table-light">
                  <tr>
                    <th class="text-muted fw-semibold">Table</th>
                    <th class="text-muted fw-semibold text-end">Total Records</th>
                    <th class="text-muted fw-semibold text-end">Will Delete</th>
                    <th class="text-muted fw-semibold text-end">Remaining</th>
                    <th class="text-end" style="width:120px;"></th>
                  </tr>
                </thead>
                <tbody id="tbody-{{ $groupKey }}">
                  @foreach($group['tables'] as $table => $meta)
                    @php
                      $tp = $gPreview['tables'][$table] ?? ['deletable' => 0, 'total' => 0];
                      $deletable  = $tp['deletable'];
                      $total      = $tp['total'];
                      $remaining  = $total - $deletable;
                    @endphp
                    <tr data-table="{{ $table }}" data-group="{{ $groupKey }}">
                      <td>
                        <span class="font-monospace text-dark small">{{ $table }}</span>
                        <span class="text-muted small ms-1">— {{ $meta['label'] }}</span>
                      </td>
                      <td class="text-end text-muted small tbl-total">{{ number_format($total) }}</td>
                      <td class="text-end small tbl-deletable">
                        @if($deletable > 0)
                          <span class="badge bg-danger-subtle text-danger fw-semibold">{{ number_format($deletable) }}</span>
                        @else
                          <span class="text-muted">0</span>
                        @endif
                      </td>
                      <td class="text-end text-muted small tbl-remaining">{{ number_format($remaining) }}</td>
                      <td class="text-end">
                        @if($deletable > 0)
                          <span class="badge bg-danger rounded-pill tbl-badge">{{ number_format($deletable) }} old</span>
                        @else
                          <span class="badge bg-success-subtle text-success tbl-badge">Clean ✓</span>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

          </div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- ── Spacer ─────────────────────────────────────────────────────── --}}
  <div class="mb-5"></div>

</div>{{-- /page-content --}}


{{-- ══════════════════════════════════════════════════════════════════
     CONFIRM MODAL
══════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="confirmCleanupModal" tabindex="-1" aria-labelledby="confirmCleanupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">

      <div class="modal-header bg-danger text-white border-0">
        <h5 class="modal-title fw-bold" id="confirmCleanupModalLabel">
          <i class="fa-solid fa-triangle-exclamation me-2"></i>Confirm Cleanup
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body px-4 py-4">

        {{-- Summary --}}
        <div class="alert alert-danger border-danger mb-3 py-3">
          <div class="fw-semibold mb-1">You are about to permanently delete:</div>
          <div id="modalSummary" class="small text-danger fw-bold fs-6"></div>
        </div>

        {{-- Timeframe reminder --}}
        <p class="text-muted small mb-3">
          <i class="fa-solid fa-clock me-1"></i>
          Timeframe: <strong id="modalTimeframeLabel"></strong>
        </p>

        {{-- Password --}}
        <div class="mb-2">
          <label class="form-label fw-semibold">Enter Your Admin Password to Confirm</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
            <input type="password" id="adminPassword" class="form-control"
                   placeholder="Admin password…" autocomplete="current-password">
            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
              <i class="fa-solid fa-eye"></i>
            </button>
          </div>
          <div id="passwordError" class="text-danger small mt-1 d-none"></div>
        </div>

      </div>

      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger fw-semibold px-4" id="confirmDeleteBtn">
          <span class="spinner-border spinner-border-sm me-2 d-none" id="deleteSpinner"></span>
          <i class="fa-solid fa-trash-can me-2" id="deleteIcon"></i>Yes, Delete Permanently
        </button>
      </div>

    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
  'use strict';

  // ── State ─────────────────────────────────────────────────────────
  let pendingGroup    = null;
  let pendingLabel    = null;
  let pendingCount    = 0;

  const previewUrl    = "{{ route('admin.database-cleanup.preview') }}";
  const cleanupUrl    = "{{ route('admin.database-cleanup.cleanup') }}";
  const csrfToken     = "{{ csrf_token() }}";

  // ── Helpers ───────────────────────────────────────────────────────
  function getTimeframe() {
    return document.getElementById('timeframeSelect').value;
  }

  function getTimeframeLabel() {
    const sel = document.getElementById('timeframeSelect');
    return sel.options[sel.selectedIndex].text;
  }

  function fmt(n) {
    return parseInt(n, 10).toLocaleString();
  }

  function showToast(message, type = 'success') {
    // Reuse existing toast if available, else create
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;';
      document.body.appendChild(container);
    }
    const id    = 'toast_' + Date.now();
    const color = type === 'success' ? 'bg-success' : 'bg-danger';
    container.insertAdjacentHTML('beforeend', `
      <div id="${id}" class="toast align-items-center text-white ${color} border-0 show mb-2" role="alert">
        <div class="d-flex">
          <div class="toast-body fw-semibold">${message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>`);
    setTimeout(() => { const el = document.getElementById(id); if (el) el.remove(); }, 5000);
  }

  // ── Modal Helpers (works even when window.bootstrap is not global) ─
  function openModal(modalEl) {
    if (!modalEl) return;
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
      return;
    }
    if (window.$ && typeof window.$.fn.modal === 'function') {
      window.$(modalEl).modal('show');
      return;
    }
    modalEl.style.display = 'block';
    modalEl.classList.add('show');
    modalEl.removeAttribute('aria-hidden');
    modalEl.setAttribute('aria-modal', 'true');
    document.body.classList.add('modal-open');

    let backdrop = document.querySelector('.modal-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'modal-backdrop fade show';
      document.body.appendChild(backdrop);
    }
  }

  function closeModal(modalEl) {
    if (!modalEl) return;
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
      const inst = bootstrap.Modal.getInstance(modalEl);
      if (inst) {
        inst.hide();
        return;
      }
    }
    if (window.$ && typeof window.$.fn.modal === 'function') {
      window.$(modalEl).modal('hide');
      return;
    }
    modalEl.style.display = 'none';
    modalEl.classList.remove('show');
    modalEl.setAttribute('aria-hidden', 'true');
    modalEl.removeAttribute('aria-modal');
    document.body.classList.remove('modal-open');
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
  }

  // ── Refresh Preview ───────────────────────────────────────────────
  function refreshPreview() {
    const btn = document.getElementById('refreshPreviewBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Loading…';

    fetch(previewUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({ timeframe: getTimeframe() }),
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) throw new Error(data.message || 'Preview failed.');
      applyPreview(data.preview);
    })
    .catch(err => showToast('Preview error: ' + err.message, 'error'))
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i>Refresh Preview';
    });
  }

  function applyPreview(preview) {
    let grandTotal = 0;
    Object.entries(preview).forEach(([groupKey, gData]) => {
      grandTotal += (gData.total || 0);
      // Update group total
      const totalEl = document.querySelector(`.group-total[data-group="${groupKey}"]`);
      if (totalEl) totalEl.textContent = fmt(gData.total);

      // Enable / disable clean button
      const cleanBtn = document.querySelector(`.btn-clean-group[data-group="${groupKey}"]:not(#cleanAllBtn)`);
      if (cleanBtn) cleanBtn.disabled = (gData.total === 0);

      // Update each row
      const tbody = document.getElementById('tbody-' + groupKey);
      if (!tbody || !gData.tables) return;

      Object.entries(gData.tables).forEach(([table, tData]) => {
        const row = tbody.querySelector(`tr[data-table="${table}"]`);
        if (!row) return;
        const deletable  = tData.deletable;
        const total      = tData.total;
        const remaining  = total - deletable;

        row.querySelector('.tbl-total').textContent     = fmt(total);
        row.querySelector('.tbl-remaining').textContent = fmt(remaining);

        const delCell  = row.querySelector('.tbl-deletable');
        const badgeEl  = row.querySelector('.tbl-badge');

        if (deletable > 0) {
          delCell.innerHTML  = `<span class="badge bg-danger-subtle text-danger fw-semibold">${fmt(deletable)}</span>`;
          badgeEl.className  = 'badge bg-danger rounded-pill tbl-badge';
          badgeEl.textContent = fmt(deletable) + ' old';
        } else {
          delCell.innerHTML  = `<span class="text-muted">0</span>`;
          badgeEl.className  = 'badge bg-success-subtle text-success tbl-badge';
          badgeEl.textContent = 'Clean ✓';
        }
      });
    });

    const cleanAllBtn = document.getElementById('cleanAllBtn');
    if (cleanAllBtn) cleanAllBtn.disabled = (grandTotal === 0);
  }

  // ── Open Confirm Modal ────────────────────────────────────────────
  function openConfirmModal(group, label) {
    pendingGroup = group;
    pendingLabel = label;

    // Compute count to display
    if (group === 'all') {
      let total = 0;
      document.querySelectorAll('.group-total').forEach(el => {
        total += parseInt(el.textContent.replace(/,/g, ''), 10) || 0;
      });
      pendingCount = total;
    } else {
      const el = document.querySelector(`.group-total[data-group="${group}"]`);
      pendingCount = el ? parseInt(el.textContent.replace(/,/g, ''), 10) : 0;
    }

    if (pendingCount === 0) {
      showToast('No old records to delete for this selection.', 'error');
      return;
    }

    document.getElementById('modalSummary').textContent =
      fmt(pendingCount) + ' records from "' + label + '"';
    document.getElementById('modalTimeframeLabel').textContent = getTimeframeLabel();
    document.getElementById('adminPassword').value = '';
    document.getElementById('passwordError').classList.add('d-none');

    const modalEl = document.getElementById('confirmCleanupModal');
    openModal(modalEl);
    setTimeout(() => document.getElementById('adminPassword')?.focus(), 150);
  }

  // ── Execute Cleanup ───────────────────────────────────────────────
  function executeCleanup() {
    const password = document.getElementById('adminPassword').value.trim();
    if (!password) {
      document.getElementById('passwordError').textContent = 'Password is required.';
      document.getElementById('passwordError').classList.remove('d-none');
      return;
    }

    // Show loading
    document.getElementById('confirmDeleteBtn').disabled = true;
    document.getElementById('deleteSpinner').classList.remove('d-none');
    document.getElementById('deleteIcon').classList.add('d-none');
    document.getElementById('passwordError').classList.add('d-none');

    fetch(cleanupUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({
        group:     pendingGroup,
        timeframe: getTimeframe(),
        password:  password,
      }),
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        document.getElementById('passwordError').textContent = data.message || 'Cleanup failed.';
        document.getElementById('passwordError').classList.remove('d-none');
        return;
      }
      // Success
      closeModal(document.getElementById('confirmCleanupModal'));
      showToast('✅ ' + data.message, 'success');
      // Refresh preview after short delay
      setTimeout(refreshPreview, 600);
    })
    .catch(err => {
      document.getElementById('passwordError').textContent = 'Error: ' + err.message;
      document.getElementById('passwordError').classList.remove('d-none');
    })
    .finally(() => {
      document.getElementById('confirmDeleteBtn').disabled = false;
      document.getElementById('deleteSpinner').classList.add('d-none');
      document.getElementById('deleteIcon').classList.remove('d-none');
    });
  }

  // ── Event Listeners ───────────────────────────────────────────────
  function init() {

    // Timeframe change → auto refresh
    document.getElementById('timeframeSelect').addEventListener('change', refreshPreview);

    // Refresh button
    document.getElementById('refreshPreviewBtn').addEventListener('click', refreshPreview);

    // Clean group / clean all buttons (event delegation)
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.btn-clean-group');
      if (!btn || btn.disabled) return;
      openConfirmModal(btn.dataset.group, btn.dataset.label);
    });

    // Fallback close handlers for modal dismiss buttons & backdrop
    const modalEl = document.getElementById('confirmCleanupModal');
    modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach(btn => {
      btn.addEventListener('click', () => closeModal(modalEl));
    });
    modalEl.addEventListener('click', function (e) {
      if (e.target === modalEl) closeModal(modalEl);
    });

    // Toggle password visibility
    document.getElementById('togglePassword').addEventListener('click', function () {
      const inp = document.getElementById('adminPassword');
      const ico = this.querySelector('i');
      if (inp.type === 'password') {
        inp.type = 'text';
        ico.classList.replace('fa-eye', 'fa-eye-slash');
      } else {
        inp.type = 'password';
        ico.classList.replace('fa-eye-slash', 'fa-eye');
      }
    });

    // Confirm delete button
    document.getElementById('confirmDeleteBtn').addEventListener('click', executeCleanup);

    // Enter key in password field
    document.getElementById('adminPassword').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') executeCleanup();
    });

  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();
</script>

<style>
  .group-card {
    border-left-width: 4px !important;
    border-left-style: solid !important;
    transition: box-shadow .2s;
  }
  .group-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,.08) !important; }
  .btn-clean-group:disabled { opacity: .4; cursor: not-allowed; }
  #confirmCleanupModal .modal-content { border-radius: 12px; overflow: hidden; }
  .tbl-deletable .badge { font-size: .78rem; padding: .3em .55em; }
</style>
@endpush
