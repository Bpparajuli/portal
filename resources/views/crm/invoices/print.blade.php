@php
    $companyName = \App\Models\Setting::getValue('site_name', config('app.name', 'IDEA Consultancy'));
    $companyLogo = \App\Models\Setting::getValue('site.logo', '');
    $companyEmail = \App\Models\Setting::getValue('site_email', '');
    $companyPhone = \App\Models\Setting::getValue('site_phone', '');
    $companyAddress = \App\Models\Setting::getValue('address', '');
    $logoUrl = $companyLogo ? \App\Models\Setting::resolveImageUrl($companyLogo) : null;
    $forPdf = $forPdf ?? false;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $invoice->invoice_number }} — {{ $companyName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 24px; color: #1f2937; }
        .invoice { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.08); overflow: hidden; }
        .bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 16px; background: #f8fafc; border-bottom: 1px solid #eef0f3; }
        .bar .btns { display: flex; gap: 8px; }
        .bar button { font-size: 12px; font-weight: 600; padding: 6px 12px; border-radius: 20px; border: 1px solid #e5e7eb; background: #fff; color: #1a0262; cursor: pointer; }
        .bar button.primary { background: #1a0262; color: #fff; border-color: #1a0262; }
        .inv-head { display: flex; justify-content: space-between; align-items: flex-start; padding: 28px 30px 18px; border-bottom: 3px solid #1a0262; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { height: 46px; width: 46px; object-fit: contain; border-radius: 8px; }
        .brand .logo-fallback { width: 46px; height: 46px; border-radius: 8px; background: #1a0262; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; }
        .brand h1 { font-size: 18px; margin: 0; color: #1a0262; }
        .brand small { display: block; font-size: 11px; color: #6b7280; }
        .inv-title { text-align: right; }
        .inv-title .t { font-size: 22px; font-weight: 800; letter-spacing: .06em; color: #1a0262; }
        .inv-title .meta { font-size: 12px; color: #4b5563; margin-top: 4px; }
        .inv-body { padding: 22px 30px; }
        .section-label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: #9ca3af; margin: 0 0 6px; }
        .parties { display: flex; justify-content: space-between; gap: 30px; flex-wrap: wrap; }
        .party { font-size: 13px; line-height: 1.5; }
        .party .name { font-weight: 700; color: #111827; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 22px; font-size: 13px; }
        table.items th { background: #f3f0fb; color: #1a0262; text-align: left; padding: 9px 10px; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; }
        table.items td { padding: 10px; border-bottom: 1px solid #eef0f3; vertical-align: top; }
        table.items td.right, table.items th.right { text-align: right; }
        .summary { margin-top: 18px; display: flex; justify-content: flex-end; }
        .summary table { font-size: 13px; min-width: 300px; }
        .summary td { padding: 5px 10px; }
        .summary .label { color: #6b7280; }
        .summary .total td { border-top: 2px solid #1a0262; padding-top: 9px; font-size: 16px; font-weight: 800; color: #1a0262; }
        .remarks { margin-top: 18px; font-size: 12px; color: #4b5563; }
        .signature { margin-top: 46px; display: flex; justify-content: space-between; align-items: flex-end; }
        .signature .line { border-top: 1px solid #9ca3af; width: 200px; text-align: center; font-size: 11px; color: #6b7280; padding-top: 6px; }
        .inv-foot { padding: 16px 30px 24px; border-top: 1px solid #eef0f3; font-size: 11px; color: #6b7280; text-align: center; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice { box-shadow: none; border-radius: 0; max-width: 100%; }
            .bar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="invoice">
        @unless ($forPdf)
            <div class="bar">
                <span style="font-size:12px;color:#6b7280;">{{ $invoice->invoice_number }}</span>
                <div class="btns">
                    <button class="primary" onclick="window.print()">🖨️ Print / Save PDF</button>
                    <button onclick="window.close()">Close</button>
                </div>
            </div>
        @endunless

        <div class="inv-head">
            <div class="brand">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo">
                @else
                    <div class="logo-fallback">{{ strtoupper(substr($companyName, 0, 2)) }}</div>
                @endif
                <div>
                    <h1>{{ $companyName }}</h1>
                    <small>IDEA Consultancy Services Pvt. Ltd.</small>
                </div>
            </div>
            <div class="inv-title">
                <div class="t">CONSULTANCY INVOICE</div>
                <div class="meta"><strong>Invoice #:</strong> {{ $invoice->invoice_number }}</div>
                <div class="meta"><strong>Date:</strong> {{ $invoice->invoice_date?->format('d M Y') ?? '—' }}</div>
            </div>
        </div>

        <div class="inv-body">
            <div class="parties">
                <div class="party">
                    <p class="section-label">Billed To</p>
                    <div class="name">{{ $invoice->student?->full_name ?? '—' }}</div>
                    @if ($invoice->student?->email)
                        <div>{{ $invoice->student->email }}</div>
                    @endif
                    @if ($invoice->student?->phone_number)
                        <div>{{ $invoice->student->phone_number }}</div>
                    @endif
                </div>
                <div class="party" style="text-align:right;">
                    <p class="section-label">From</p>
                    <div class="name">{{ $companyName }}</div>
                    @if ($companyAddress)
                        <div>{{ $companyAddress }}</div>
                    @endif
                    @if ($companyPhone)
                        <div>{{ $companyPhone }}</div>
                    @endif
                    @if ($companyEmail)
                        <div>{{ $companyEmail }}</div>
                    @endif
                </div>
            </div>

            <table class="items">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>University</th>
                        <th>Course / Intake</th>
                        <th class="right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>Consultancy Services</strong>
                            @if ($invoice->consultancy_percentage)
                                <div style="font-size:11px;color:#6b7280;">{{ rtrim(rtrim(number_format((float) $invoice->consultancy_percentage, 2), '0'), '.') }}% of university payment</div>
                            @endif
                        </td>
                        <td>{{ $invoice->university?->name ?? '—' }}</td>
                        <td>
                            <span style="color:#111827;">{{ $invoice->course?->title ?? '—' }}</span>
                            @if ($invoice->intake)
                                <div style="font-size:11px;color:#6b7280;">Intake: {{ $invoice->intake }}</div>
                            @endif
                        </td>
                        <td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->invoice_amount, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="summary">
                <table>
                    <tr>
                        <td class="label">University Payment</td>
                        <td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->university_payment_amount, 2) }}</td>
                    </tr>
                    @if ($invoice->consultancy_percentage)
                        <tr>
                            <td class="label">Consultancy Rate</td>
                            <td class="right">{{ rtrim(rtrim(number_format((float) $invoice->consultancy_percentage, 2), '0'), '.') }}%</td>
                        </tr>
                    @endif
                    <tr class="total">
                        <td>Total Payable</td>
                        <td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->invoice_amount, 2) }}</td>
                    </tr>
                </table>
            </div>

            @if ($invoice->payment?->description || $invoice->payment?->reference_number)
                <div class="remarks">
                    @if ($invoice->payment?->reference_number)
                        <div><strong>University Reference:</strong> {{ $invoice->payment->reference_number }}</div>
                    @endif
                    @if ($invoice->payment?->description)
                        <div><strong>Remarks:</strong> {{ $invoice->payment->description }}</div>
                    @endif
                </div>
            @endif

            <div class="signature">
                <div style="font-size:11px;color:#6b7280;">Issued by: {{ $invoice->creator?->name ?? $companyName }}</div>
                <div class="line">Authorized Signature</div>
            </div>
        </div>

        <div class="inv-foot">
            {{ $companyName }}
            @if ($companyAddress) · {{ $companyAddress }} @endif
            @if ($companyPhone) · {{ $companyPhone }} @endif
            @if ($companyEmail) · {{ $companyEmail }} @endif
            <br>This is a system-generated consultancy invoice.
        </div>
    </div>
</body>
</html>
