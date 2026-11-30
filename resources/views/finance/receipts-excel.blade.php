<html xmlns:x="urn:schemas-microsoft-com:office:excel">
@php($money = fn (float $value) => ($value < 0 ? '-$' : '$') . number_format(abs($value), 2, '.', ''))
<head>
    <meta charset="utf-8">
@verbatim
    <!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
    <x:Name>@endverbatimPayment Receipt Report@verbatim</x:Name>
    <x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
    </x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->
@endverbatim
    <style>
        table { border-collapse: collapse; }
        td, th { border: 1px solid #000; padding: 2px 4px; font-family: Calibri; font-size: 11pt; vertical-align: bottom; }
        th { text-align: center; font-weight: bold; }
        .title { border: none; text-align: center; font-size: 14pt; font-weight: bold; }
        .period { border: none; font-weight: bold; }
        .no { text-align: center; font-weight: bold; }
        .date { text-align: center; }
        .status { text-align: center; }
        .money { text-align: right; }
        .qty { text-align: right; }
        .strong { font-weight: bold; }
        .head { text-align: center; font-weight: bold; }
        .label { text-align: left; font-weight: bold; }
        .sign { border: none; padding-top: 18pt; }
    </style>
</head>
<body>
<table>
    <colgroup>
        <col style="width: 40px;"><col style="width: 123px;"><col style="width: 106px;"><col style="width: 139px;">
        <col style="width: 106px;"><col style="width: 280px;"><col style="width: 200px;"><col style="width: 73px;">
        <col style="width: 139px;"><col style="width: 189px;"><col style="width: 73px;"><col style="width: 90px;">
        <col style="width: 90px;"><col style="width: 123px;">
    </colgroup>

    <tr>
        <td colspan="13" class="title">PAYMENT RECEIPT REPORT</td>
        <td class="title"></td>
    </tr>
    <tr>
        <td colspan="13" class="period">Date: {{ $from->format('d-m-Y') }} - {{ $to->format('d-m-Y') }}</td>
        <td class="period"></td>
    </tr>
    <tr>
        <th>№</th><th>Invoice Date</th><th>Invoice No</th><th>Tax Invoice No</th><th>Receipt No</th>
        <th>Student Name</th><th>Grade</th><th>Status</th><th>Payment Method</th><th>Service</th>
        <th>Amount</th><th>Quantity</th><th>Discount</th><th>Total Amount</th>
    </tr>

    @forelse($receipts as $receipt)
        <tr>
            <td class="no">{{ $receipt['no'] }}</td>
            <td class="date">{{ $receipt['invoice_date'] ? $receipt['invoice_date']->format('d-M-Y') : '' }}</td>
            <td>{{ $receipt['invoice_no'] }}</td>
            <td></td>
            <td>{{ $receipt['receipt_no'] }}</td>
            <td>{{ $receipt['student'] }}</td>
            <td>{{ $receipt['grade'] }}</td>
            <td class="status">{{ $receipt['status'] }}</td>
            <td>{{ $receipt['method'] }}</td>
            <td colspan="4"></td>
            <td class="money strong">{{ $money((float) $receipt['total']) }}</td>
        </tr>
        @foreach($receipt['lines'] as $line)
            <tr>
                <td colspan="9"></td>
                <td>{{ $line['service'] }}</td>
                <td class="money">{{ $money((float) $line['amount']) }}</td>
                <td class="qty">{{ number_format($line['quantity'], 1, '.', '') }}</td>
                <td class="money">{{ $money((float) $line['discount']) }}</td>
                <td class="money">{{ $money((float) $line['total']) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="13"></td>
            <td></td>
        </tr>
    @empty
        <tr>
            <td colspan="14" class="head">No payments recorded in this period.</td>
        </tr>
    @endforelse

    <tr>
        <td colspan="12" class="label">Total Amount:</td>
        <td colspan="2" class="money strong">{{ $money((float) $totals['amount']) }}</td>
    </tr>
    <tr>
        <td colspan="12" class="label">Total Discount:</td>
        <td colspan="2" class="money strong">{{ $money((float) $totals['discount']) }}</td>
    </tr>
    <tr>
        <td colspan="12" class="label">Total:</td>
        <td colspan="2" class="money strong">{{ $money((float) $totals['total']) }}</td>
    </tr>

    <tr><td colspan="14"></td></tr>

    <tr>
        <td colspan="6" class="head">Summary by Payment Method</td>
        <td></td>
        <td colspan="6" class="head">Summary by Service</td>
        <td></td>
    </tr>
    <tr>
        <td class="head">No</td>
        <td colspan="3" class="head">Payment Method</td>
        <td colspan="2" class="head">Total</td>
        <td></td>
        <td class="head">No</td>
        <td colspan="4" class="head">Service Name</td>
        <td colspan="2" class="head">Total</td>
    </tr>
    @php($rows = max(count($byMethod), count($byService)))
    @for($i = 0; $i < $rows; $i++)
        <tr>
            <td class="no">{{ $byMethod[$i]['no'] ?? '' }}</td>
            <td colspan="3">{{ $byMethod[$i]['name'] ?? '' }}</td>
            <td colspan="2" class="money">{{ isset($byMethod[$i]) ? $money((float) $byMethod[$i]['total']) : '' }}</td>
            <td></td>
            <td class="no">{{ $byService[$i]['no'] ?? '' }}</td>
            <td colspan="4">{{ $byService[$i]['name'] ?? '' }}</td>
            <td colspan="2" class="money">{{ isset($byService[$i]) ? $money((float) $byService[$i]['total']) : '' }}</td>
        </tr>
    @endfor

    <tr><td colspan="14"></td></tr>

    <tr>
        <td colspan="2" class="sign">Prepared by:</td>
        <td colspan="5"></td>
        <td colspan="2" class="sign">Checked by:</td>
        <td colspan="5"></td>
    </tr>
</table>
</body>
</html>
