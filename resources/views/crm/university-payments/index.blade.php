@extends('layouts.crm')

@section('title', 'University Payments')

@push('styles')
    <style>
        .up-page { padding: 16px 20px; }
        .up-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
        .up-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px; }
        .up-head h4 { font-size: 18px; font-weight: 700; margin: 0; color: #1a0262; }
        .up-filters { display: flex; flex-wrap: wrap; gap: 8px; padding: 12px; border-bottom: 1px solid #eef0f3; background: #fafbfc; }
        .up-filters input, .up-filters select { font-size: 12px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 6px 8px; }
        .up-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .up-table th { background: #f9fafb; text-align: left; padding: 8px 10px; font-weight: 600; color: #6b7280; white-space: nowrap; }
        .up-table td { padding: 8px 10px; border-top: 1px solid #f1f3f5; vertical-align: middle; }
        .up-table tr:hover td { background: #faf9fc; }
        .up-badge { font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 20px; background: #eef2ff; color: #4f46e5; }
        .up-badge.green { background: #ecfdf5; color: #059669; }
        .up-btn { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 20px; border: 1px solid #e5e7eb; background: #fff; color: #1a0262; text-decoration: none; cursor: pointer; }
        .up-btn:hover { border-color: #1a0262; }
        .up-empty { text-align: center; color: #9ca3af; padding: 40px; font-size: 13px; }
        @media (max-width: 768px) { .up-table { display: block; overflow-x: auto; white-space: nowrap; } }
    </style>
@endpush

@section('content')
    @php $isAdmin = auth()->user()->is_admin; @endphp
    <div class="up-page">
        <div class="up-head">
            <h4><i class="fas fa-building-columns"></i> University Payments</h4>
            <a href="{{ route('crm.dashboard') }}" class="up-btn"><i class="fas fa-arrow-left"></i> Back to CRM</a>
        </div>

        <div class="up-card">
            <form method="GET" action="{{ route('crm.university-payments.index') }}" class="up-filters">
                <input type="text" name="search" placeholder="Search student / reference…" value="{{ request('search') }}" style="min-width:180px;">
                <select name="student_id">
                    <option value="">All Students</option>
                    @foreach ($students as $s)
                        <option value="{{ $s->id }}" @selected(request('student_id') == $s->id)>{{ $s->full_name }}</option>
                    @endforeach
                </select>
                <select name="university_id">
                    <option value="">All Universities</option>
                    @foreach ($universities as $u)
                        <option value="{{ $u->id }}" @selected(request('university_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <select name="course_id">
                    <option value="">All Courses</option>
                    @foreach ($courses as $c)
                        <option value="{{ $c->id }}" @selected(request('course_id') == $c->id)>{{ $c->title }}</option>
                    @endforeach
                </select>
                <select name="intake">
                    <option value="">All Intakes</option>
                    @foreach ($intakes as $it)
                        <option value="{{ $it }}" @selected(request('intake') == $it)>{{ $it }}</option>
                    @endforeach
                </select>
                <select name="currency">
                    <option value="">All Currencies</option>
                    @foreach ($currencies as $cur)
                        <option value="{{ $cur }}" @selected(request('currency') == $cur)>{{ $cur }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ request('date_from') }}" title="From date">
                <input type="date" name="date_to" value="{{ request('date_to') }}" title="To date">
                <input type="number" step="0.01" name="amount_min" placeholder="Min amount" value="{{ request('amount_min') }}" style="width:110px;">
                <input type="number" step="0.01" name="amount_max" placeholder="Max amount" value="{{ request('amount_max') }}" style="width:110px;">
                @if ($isAdmin)
                    <select name="invoice_status">
                        <option value="">All Invoices</option>
                        <option value="with_invoice" @selected(request('invoice_status') === 'with_invoice')>With Invoice</option>
                        <option value="without_invoice" @selected(request('invoice_status') === 'without_invoice')>Without Invoice</option>
                    </select>
                @endif
                <button type="submit" class="up-btn" style="background:#1a0262;color:#fff;border-color:#1a0262;">Filter</button>
                <a href="{{ route('crm.university-payments.index') }}" class="up-btn">Clear</a>
            </form>

            <div style="overflow-x:auto;">
                <table class="up-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>University</th>
                            <th>Course</th>
                            <th>Intake</th>
                            <th>Amount</th>
                            <th>Date</th>
                            @if ($isAdmin)
                                <th>Invoice #</th>
                                <th>Invoice Amount</th>
                            @endif
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $p)
                            <tr>
                                <td>#{{ $p->id }}</td>
                                <td>{{ $p->student?->full_name ?? '—' }}</td>
                                <td>{{ $p->university?->name ?? '—' }}</td>
                                <td>{{ $p->course?->title ?? '—' }}</td>
                                <td>{{ $p->intake ?? '—' }}</td>
                                <td class="fw-semibold">{{ $p->currency }} {{ number_format((float) $p->amount, 2) }}</td>
                                <td>{{ $p->payment_date?->format('d M Y') ?? '—' }}</td>
                                @if ($isAdmin)
                                    <td>
                                        @if ($p->invoice)
                                            <span class="up-badge green">{{ $p->invoice->invoice_number }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($p->invoice)
                                            {{ $p->invoice->currency }} {{ number_format((float) $p->invoice->invoice_amount, 2) }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endif
                                <td>{{ $p->creator?->name ?? '—' }}</td>
                                <td>
                                    <a href="{{ route('crm.university-payments.detail', $p) }}" class="up-btn"><i class="fas fa-eye"></i> View</a>
                                    <button type="button" class="up-btn" onclick="openUpEdit({{ $p->student_id }}, {{ $p->id }})"><i class="fas fa-pen"></i> Edit</button>
                                    @if ($isAdmin && $p->invoice)
                                        <a href="{{ route('crm.invoices.print', $p->invoice) }}" target="_blank" class="up-btn"><i class="fas fa-file-invoice"></i></a>
                                        <a href="{{ route('crm.invoices.pdf', $p->invoice) }}" class="up-btn"><i class="fas fa-file-pdf"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isAdmin ? 11 : 9 }}" class="up-empty">No university payments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $payments->links() }}</div>
    </div>

    {{-- EDIT MODAL --}}
    <div class="modal fade" id="upEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="upEditForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="application_id" id="upe_application_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-pen me-2"></i>Edit University Payment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="upe_alert" class="alert alert-danger py-2" style="display:none;"></div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label small fw-semibold">Student</label>
                                <input type="text" id="upe_student" class="form-control" readonly></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Application</label>
                                <input type="text" id="upe_application" class="form-control" readonly></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">University</label>
                                <input type="text" id="upe_university" class="form-control" readonly></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Course</label>
                                <input type="text" id="upe_course" class="form-control" readonly></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Intake</label>
                                <input type="text" id="upe_intake" class="form-control" readonly></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Payment Date *</label>
                                <input type="date" name="payment_date" id="upe_payment_date" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Amount *</label>
                                <input type="number" step="0.01" min="0" name="amount" id="upe_amount" class="form-control" required></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Currency *</label>
                                <select name="currency" id="upe_currency" class="form-select">
                                    @foreach (['NPR', 'USD', 'EUR', 'GBP', 'AUD', 'CAD'] as $cur)
                                        <option value="{{ $cur }}">{{ $cur }}</option>
                                    @endforeach
                                </select></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Reference Number</label>
                                <input type="text" name="reference_number" id="upe_reference" class="form-control"></div>
                            <div class="col-12"><label class="form-label small fw-semibold">Description / Remarks</label>
                                <textarea name="description" id="upe_description" rows="2" class="form-control"></textarea></div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Receipt</label>
                                <input type="file" name="receipt_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                <div class="form-check mt-1">
                                    <input type="checkbox" class="form-check-input" name="remove_receipt" value="1" id="upe_remove_receipt">
                                    <label class="form-check-label small" for="upe_remove_receipt">Remove current receipt</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="upe_save_btn">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('upEditModal');
    const form = document.getElementById('upEditForm');
    const alertBox = document.getElementById('upe_alert');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function setVal(id, v) { document.getElementById(id).value = v ?? ''; }

    window.openUpEdit = async function (studentId, paymentId) {
        if (alertBox) alertBox.style.display = 'none';
        form.action = `/crm/students/${studentId}/university-payments/${paymentId}`;
        try {
            const res = await fetch(form.action, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const p = await res.json();
            if (!p || !p.id) { alert('Unable to load this payment.'); return; }
            setVal('upe_application_id', p.application_id);
            setVal('upe_student', p.student_name || '');
            setVal('upe_application', p.application_number || '—');
            setVal('upe_university', p.university || '');
            setVal('upe_course', p.course || '');
            setVal('upe_intake', p.intake || '');
            setVal('upe_payment_date', p.payment_date || '');
            setVal('upe_amount', p.amount);
            const curSel = document.getElementById('upe_currency');
            const cur = p.currency || 'NPR';
            if (!Array.from(curSel.options).some(o => o.value === cur)) {
                curSel.appendChild(new Option(cur, cur, true, true));
            }
            curSel.value = cur;
            setVal('upe_reference', p.reference_number || '');
            setVal('upe_description', p.description || '');
            document.getElementById('upe_remove_receipt').checked = false;
            form.querySelector('input[name="receipt_file"]').value = '';
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } catch (e) {
            alert('Unable to load this payment.');
        }
    };

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = document.getElementById('upe_save_btn');
        btn.disabled = true;
        btn.innerText = 'Saving...';
        fetch(form.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form)
        })
            .then(r => r.json().then(data => ({ ok: r.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data.success) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    window.location.reload();
                    return;
                }
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Failed to update payment.');
                alertBox.textContent = msg;
                alertBox.style.display = 'block';
            })
            .catch(() => { alertBox.textContent = 'Error updating payment.'; alertBox.style.display = 'block'; })
            .finally(() => { btn.disabled = false; btn.innerText = 'Save Changes'; });
    });
});
</script>
@endpush
