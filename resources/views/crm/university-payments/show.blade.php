@extends('layouts.crm')

@section('title', 'University Payment #' . $payment->id)

@push('styles')
    <style>
        .upd-page { padding: 16px 20px; max-width: 1000px; }
        .upd-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; margin-bottom: 14px; }
        .upd-card h5 { font-size: 14px; font-weight: 700; color: #1a0262; margin-bottom: 12px; }
        .upd-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 20px; }
        .upd-field label { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; font-weight: 700; }
        .upd-field .val { font-size: 13px; color: #1f2937; }
        .upd-btn { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 600; padding: 6px 12px; border-radius: 20px; border: 1px solid #e5e7eb; background: #fff; color: #1a0262; text-decoration: none; cursor: pointer; }
        .upd-btn.dark { background: #1a0262; color: #fff; border-color: #1a0262; }
        .upd-btn.green { background: #059669; color: #fff; border-color: #059669; }
        .upd-btn.danger { color: #ef4444; border-color: #fecaca; }
        @media (max-width: 640px) { .upd-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
    @php
        $u = auth()->user();
        $canDelete = $u->is_admin;
        $receiptView = $payment->receipt_file ? route('receipt.view', ['path' => $payment->receipt_file]) : null;
    @endphp

    <div class="upd-page">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h4 style="font-size:18px;font-weight:700;color:#1a0262;margin:0;">
                <i class="fas fa-building-columns"></i> University Payment #{{ $payment->id }}
            </h4>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('crm.students.show', $payment->student_id) }}" class="upd-btn"><i class="fas fa-arrow-left"></i> Student</a>
                <a href="{{ route('crm.students.show', $payment->student_id) }}?edit_payment={{ $payment->id }}" class="upd-btn"><i class="fas fa-pen"></i> Edit</a>
                @if ($canDelete)
                    <button type="button" class="upd-btn danger" onclick="deleteUniversityPayment()"><i class="fas fa-trash"></i> Delete</button>
                @endif
            </div>
        </div>

        <div class="upd-card">
            <h5>Student &amp; Academic</h5>
            <div class="upd-grid">
                <div class="upd-field"><label>Student</label><div class="val">{{ $payment->student?->full_name ?? '—' }}</div></div>
                <div class="upd-field"><label>Application</label><div class="val">{{ $payment->application?->application_number ?? '—' }}</div></div>
                <div class="upd-field"><label>University</label><div class="val">{{ $payment->university?->name ?? '—' }}</div></div>
                <div class="upd-field"><label>Course</label><div class="val">{{ $payment->course?->title ?? '—' }}</div></div>
                <div class="upd-field"><label>Intake</label><div class="val">{{ $payment->intake ?? '—' }}</div></div>
            </div>
        </div>

        <div class="upd-card">
            <h5>Payment Details</h5>
            <div class="upd-grid">
                <div class="upd-field"><label>Amount</label><div class="val fw-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</div></div>
                <div class="upd-field"><label>Payment Date</label><div class="val">{{ $payment->payment_date?->format('d M Y') ?? '—' }}</div></div>
                <div class="upd-field"><label>Reference Number</label><div class="val">{{ $payment->reference_number ?? '—' }}</div></div>
                <div class="upd-field"><label>Created By</label><div class="val">{{ $payment->creator?->name ?? '—' }}</div></div>
                <div class="upd-field" style="grid-column:1/-1;"><label>Description / Remarks</label><div class="val">{{ $payment->description ?? '—' }}</div></div>
                <div class="upd-field" style="grid-column:1/-1;">
                    <label>Receipt Attachment</label>
                    <div class="val">
                        @if ($receiptView)
                            <a href="{{ $receiptView }}" target="_blank" class="upd-btn"><i class="fas fa-eye"></i> View</a>
                            <a href="{{ route('crm.student.university-payments.download', ['student' => $payment->student_id, 'payment' => $payment->id]) }}" class="upd-btn"><i class="fas fa-download"></i> Download</a>
                        @else
                            <span class="text-muted">No receipt uploaded</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($u->is_admin)
        <div class="upd-card">
            <h5>Consultancy Invoice</h5>
            @if ($invoice)
                <div class="upd-grid">
                    <div class="upd-field"><label>Invoice Number</label><div class="val fw-semibold">{{ $invoice->invoice_number }}</div></div>
                    <div class="upd-field"><label>Invoice Date</label><div class="val">{{ $invoice->invoice_date?->format('d M Y') ?? '—' }}</div></div>
                    <div class="upd-field"><label>Invoice Amount</label><div class="val fw-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->invoice_amount, 2) }}</div></div>
                    <div class="upd-field"><label>Status</label><div class="val">{{ ucfirst($invoice->status) }}</div></div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <a href="{{ route('crm.invoices.print', $invoice) }}" target="_blank" class="upd-btn dark"><i class="fas fa-print"></i> Print Invoice</a>
                    <a href="{{ route('crm.invoices.pdf', $invoice) }}" class="upd-btn"><i class="fas fa-file-pdf"></i> Download PDF</a>
                </div>
            @else
                <form id="inlineInvoiceForm" method="POST"
                    action="{{ route('crm.student.university-payments.invoice', ['student' => $payment->student_id, 'payment' => $payment->id]) }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Consultancy %</label>
                            <input type="number" step="0.01" min="0" max="100" name="consultancy_percentage" id="upd_pct" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Invoice Amount *</label>
                            <input type="number" step="0.01" min="0" name="invoice_amount" id="upd_amount" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Invoice Date *</label>
                            <input type="date" name="invoice_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="upd-btn green w-100 justify-content-center"><i class="fas fa-file-invoice"></i> Generate Invoice</button>
                        </div>
                    </div>
                    <small class="text-muted">Enter a percentage to auto-calculate, or type the amount manually.</small>
                </form>
            @endif
        </div>
        @endif
    </div>

    <script>
        function updCsrf() {
            return document.querySelector('meta[name="csrf-token"]')?.content || '';
        }

        function deleteUniversityPayment() {
            if (!confirm('Delete this payment? Generated invoices are preserved.')) return;
            fetch("{{ route('crm.student.university-payments.destroy', ['student' => $payment->student_id, 'payment' => $payment->id]) }}", {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': updCsrf(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(r => r.json())
                .then(d => {
                    if (d.success) { window.location.href = "{{ route('crm.students.show', $payment->student_id) }}"; }
                    else { alert(d.message || 'Failed to delete'); }
                })
                .catch(() => alert('Error deleting payment'));
        }

        (function () {
            const base = {{ (float) $payment->amount }};
            const pct = document.getElementById('upd_pct');
            if (pct) {
                pct.addEventListener('input', function () {
                    const v = parseFloat(this.value);
                    if (!isNaN(v) && v > 0) {
                        document.getElementById('upd_amount').value = (base * v / 100).toFixed(2);
                    }
                });
            }

            const form = document.getElementById('inlineInvoiceForm');
            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const btn = form.querySelector('button[type="submit"]');
                    btn.disabled = true;
                    fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': updCsrf(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form)
                    })
                        .then(r => r.json())
                        .then(d => {
                            btn.disabled = false;
                            if (d.success) { window.location.reload(); }
                            else { alert(d.message || 'Failed to generate invoice'); }
                        })
                        .catch(() => { btn.disabled = false; alert('Error generating invoice'); });
                });
            }
        })();
    </script>
@endsection
