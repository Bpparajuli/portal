@php
    $__payments = $student->universityPayments ?? collect();
    $__isAdmin = auth()->user()->is_admin;
    $__canInvoice = $__isAdmin;
@endphp

<div id="universityPaymentsSection" class="sd-fin-block">
    <div class="sd-fin-sub sd-fin-sub-action">
        <span><i class="fa-solid fa-building-columns"></i> University Payments</span>
    </div>

    <div class="university-payment-list">
        @forelse ($__payments as $p)
            <div class="university-payment-item" data-payment-id="{{ $p->id }}"
                style="border-bottom:1px solid #f1f0f5;padding:.45rem .6rem;">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div style="min-width:0;">
                        <div class="text-truncate" style="font-size:.72rem;font-weight:700;color:#1f2937;">
                            {{ $p->university?->name ?? 'University' }}
                        </div>
                        <div class="text-truncate" style="font-size:.64rem;color:#64748b;">
                            {{ $p->course?->title ?? '—' }} • {{ $p->intake ?? '—' }}
                        </div>
                    </div>
                    <strong style="font-size:.82rem;color:#1a0262;white-space:nowrap;">
                        {{ $p->currency }} {{ number_format((float) $p->amount, 2) }}
                    </strong>
                </div>

                <div style="font-size:.64rem;color:#64748b;">
                    {{ $p->payment_date?->format('d M Y') ?? '—' }}
                    @if ($p->reference_number)
                        • Ref: {{ $p->reference_number }}
                    @endif
                </div>

                @if ($__isAdmin && $p->invoice)
                    <div style="font-size:.64rem;color:#059669;margin-top:2px;">
                        Invoice {{ $p->invoice->invoice_number }} — {{ $p->invoice->currency }}
                        {{ number_format((float) $p->invoice->invoice_amount, 2) }}
                    </div>
                @endif

                <div class="d-flex gap-1 mt-1 flex-wrap">
                    <a href="{{ route('crm.university-payments.detail', $p) }}" target="_blank"
                        style="background:#ede5f8;color:#1a0262;border:1px solid #d4c4ec;border-radius:6px;font-size:.62rem;padding:1px 10px;text-decoration:none;">
                        View
                    </a>
                    <button type="button" onclick="openUniversityPaymentModal({{ $p->id }})"
                        style="background:#fff;color:#820b5c;border:1px solid #d4c4ec;border-radius:6px;font-size:.62rem;padding:1px 10px;cursor:pointer;">
                        <i class="fa-solid fa-pen"></i> Edit
                    </button>

                    @if ($__isAdmin)
                        @if ($p->invoice)
                            <a href="{{ route('crm.invoices.print', $p->invoice) }}" target="_blank"
                                style="background:#1a0262;color:#fff;border-radius:6px;font-size:.62rem;padding:1px 10px;text-decoration:none;font-weight:600;">
                                View Invoice
                            </a>
                            <a href="{{ route('crm.invoices.pdf', $p->invoice) }}"
                                style="background:#fff;color:#1a0262;border:1px solid #d4c4ec;border-radius:6px;font-size:.62rem;padding:1px 10px;text-decoration:none;">
                                PDF
                            </a>
                        @else
                            <button type="button"
                                onclick="openGenerateInvoiceModal({{ $student->id }}, {{ $p->id }}, {{ (float) $p->amount }}, '{{ $p->currency }}')"
                                style="background:#059669;color:#fff;border:none;border-radius:6px;font-size:.62rem;padding:1px 10px;cursor:pointer;">
                                Generate Invoice
                            </button>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="text-muted text-center py-3" style="font-size:.75rem">No university payments yet.</div>
        @endforelse
    </div>
</div>
