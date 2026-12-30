@php
    use App\Support\Money;

    // Disisipkan langsung karena Dompdf hanya boleh membaca folder font.
    $logo = 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(public_path('images/logo-white.svg')));

    $lease = $invoice->lease;
    $outstanding = $invoice->outstandingAmount();
    $isPaid = $outstanding === 0;
    $date = fn ($value): string => $value->format('j F Y');

    [$status, $tone] = match (true) {
        $isPaid => ['Paid in full', 'paid'],
        $invoice->isOverdue() => ['Overdue', 'overdue'],
        default => [$invoice->status->getLabel(), 'open'],
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice, room {{ $lease->room->number }}, {{ $invoice->period()->label() }}</title>
    {{-- Dompdf tidak mendukung flex dan grid, jadi tata letaknya memakai tabel. --}}
    <style>
        @page { margin: 18mm 0; }
        body { margin: 0; font-family: '{{ $font }}', sans-serif; font-size: 10pt; line-height: 1.45; color: #17302d; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 0; text-align: left; vertical-align: top; font-weight: normal; }
        .right { text-align: right; }
        .label { font-size: 8.5pt; color: #55706c; }

        .band { margin-top: -18mm; padding: 15mm 20mm 13mm; background: #0f4f49; color: #ffffff; }
        .band .label { color: #b9d8d3; font-size: 10pt; }
        .masthead td { vertical-align: middle; }
        .logo { height: 9mm; }
        h1 { margin: 0; font-size: 13pt; font-weight: normal; }
        .amount { margin-top: 13mm; }
        .amount td { vertical-align: bottom; }
        .amount strong { display: block; font-size: 31pt; line-height: 1.15; }
        .status { display: inline-block; padding: 4pt 11pt 5pt; border-radius: 12pt; font-size: 9.5pt; font-weight: bold; line-height: 1.2; }
        .open { background: #fdecc4; color: #6b4300; }
        .overdue { background: #fddcd8; color: #8a1c12; }
        .paid { background: #cdf0dc; color: #0d5230; }

        .content { padding: 11mm 20mm 0; }
        .facts td { width: 33.33%; padding-right: 12pt; }
        .facts strong { display: block; margin-top: 3pt; font-size: 11pt; line-height: 1.15; }

        .items { margin-top: 12mm; }
        .items th { padding-bottom: 6pt; border-bottom: 1pt solid #17302d; font-size: 9pt; font-weight: bold; }
        .items td { padding: 8pt 0; border-bottom: 0.5pt solid #d3dfdd; }
        .items tr { page-break-inside: avoid; }
        .money { white-space: nowrap; text-align: right; }

        .totals { width: 62%; margin: 7mm 0 0 38%; page-break-inside: avoid; }
        .totals td { padding: 4pt 10pt; }
        .totals .due td { padding: 9pt 10pt 10pt; background: #e4f0ee; font-size: 12pt; font-weight: bold; }
        .totals .gap td { padding: 0; height: 5pt; font-size: 1pt; line-height: 1; }
    </style>
</head>
<body>
    <div class="band">
        <table class="masthead">
            <tr>
                <td><img class="logo" src="{{ $logo }}" alt="{{ config('app.name') }}"></td>
                <td class="right"><h1>Invoice</h1></td>
            </tr>
        </table>
        <table class="amount">
            <tr>
                <td>
                    <span class="label">{{ $isPaid ? 'Total paid' : 'Amount due' }}</span>
                    <strong>{{ Money::rupiah($isPaid ? $invoice->paidAmount() : $outstanding) }}</strong>
                    @unless ($isPaid)
                        <span>{{ $invoice->isOverdue() ? 'Was due on' : 'Please pay by' }} {{ $date($invoice->due_date) }}</span>
                    @endunless
                </td>
                <td class="right"><span class="status {{ $tone }}">{{ $status }}</span></td>
            </tr>
        </table>
    </div>

    <div class="content">
        <table class="facts">
            <tr>
                <td><span class="label">Billed to</span><strong>{{ $lease->tenant->full_name }}</strong></td>
                <td><span class="label">Room</span><strong>{{ $lease->room->number }}</strong></td>
                <td><span class="label">Rental period</span><strong>{{ $invoice->period()->label() }}</strong></td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr><th>Description</th><th class="right">Amount</th></tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr><td>{{ $item->description }}</td><td class="money">{{ Money::rupiah($item->amount) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Total</td><td class="money">{{ Money::rupiah($invoice->totalAmount()) }}</td></tr>
            @foreach ($invoice->payments->sortBy('paid_at') as $payment)
                <tr>
                    <td>Paid {{ $payment->paid_at->format('j M Y') }}, {{ $payment->method->getLabel() }}</td>
                    <td class="money">-{{ Money::rupiah($payment->amount) }}</td>
                </tr>
            @endforeach
            <tr class="gap"><td colspan="2"></td></tr>
            <tr class="due"><td>Amount due</td><td class="money">{{ Money::rupiah($outstanding) }}</td></tr>
        </table>
    </div>
</body>
</html>
