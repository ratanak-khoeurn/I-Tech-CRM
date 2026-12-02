<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PaymentReceiptController extends Controller
{
    public function index(Request $request)
    {
        return view('finance.receipts', $this->report($request));
    }

    public function export(Request $request)
    {
        $report = $this->report($request);
        AuditLog::record('export', 'payment', null,
            'Exported PAYMENT RECEIPT REPORT ' . $report['from']->format('Y-m-d') . ' to ' . $report['to']->format('Y-m-d'));

        $html = view('finance.receipts-excel', $report)->render();
        $filename = 'payment_receipt_report_' . $report['from']->format('d-m-Y') . '-' . $report['to']->format('d-m-Y');

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.xls"',
            'Content-Length' => strlen($html),
            'Accept-Ranges' => 'none',
        ]);
    }

    /**
     * Receipts for the filtered period, plus the totals and summaries the exported sheet prints.
     *
     * @return array<string, mixed>
     */
    private function report(Request $request): array
    {
        [$from, $to] = $this->range($request);

        $payments = Payment::query()
            ->with([
                'invoice:id,invoice_number,student_id,student_course_id,issue_date,status',
                'invoice.student:id,student_code,name_english,name_khmer',
                'invoice.studentCourse:id,grade',
                'invoice.items',
            ])
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->when($request->filled('method'), fn ($query) => $query->where('method', $request->input('method')))
            ->orderBy('payment_date')->orderBy('invoice_id')->orderBy('id')
            ->get();

        $receipts = [];
        $byMethod = [];
        $byService = [];
        $totals = ['amount' => 0.0, 'discount' => 0.0, 'total' => 0.0];
        $pools = [];

        // A receipt is one cashier entry: the money an invoice took through one channel on one day
        // under one reference. Splitting a payment over channels yields one receipt per channel.
        $groups = $payments->groupBy(fn (Payment $payment) => implode('|', [
            $payment->invoice_id, $payment->payment_date->toDateString(), $payment->method ?: 'cash', $payment->reference,
        ]));

        foreach ($groups as $group) {
            $payment = $group->first();
            $invoice = $payment->invoice;
            if ($invoice === null) {
                continue;
            }

            $received = round((float) $group->sum('amount'), 2);
            $lines = $this->settledLines($pools, $invoice, $payment->method ?: 'cash', $received);

            foreach ($lines as $line) {
                $totals['amount'] += $line['amount'];
                $totals['discount'] += $line['discount'];
                $totals['total'] += $line['total'];
                $byService[$line['service']] = round(($byService[$line['service']] ?? 0) + $line['total'], 2);
            }

            $methodLabel = Payment::METHODS[$payment->method] ?? ucfirst((string) $payment->method);
            $byMethod[$methodLabel] = round(($byMethod[$methodLabel] ?? 0) + $received, 2);

            $receipts[] = [
                'no' => count($receipts) + 1,
                'date' => $payment->payment_date,
                'invoice_date' => $invoice->issue_date,
                'invoice_id' => $invoice->id,
                'invoice_no' => $invoice->invoice_number,
                'receipt_no' => $group->pluck('reference')->filter()->unique()->implode(', '),
                'student' => $this->studentLabel($invoice),
                'grade' => $invoice->studentCourse->grade ?? '—',
                'status' => Invoice::STATUS_LABELS[$invoice->status] ?? $invoice->status,
                'status_key' => $invoice->status,
                'method' => $methodLabel,
                'method_key' => (string) $payment->method,
                'lines' => $lines,
                'amount' => round(array_sum(array_column($lines, 'amount')), 2),
                'discount' => round(array_sum(array_column($lines, 'discount')), 2),
                'total' => $received,
            ];
        }

        return [
            'from' => $from,
            'to' => $to,
            'receipts' => $receipts,
            'totals' => array_map(fn (float $value) => round($value, 2), $totals),
            'byMethod' => $this->summary($byMethod),
            'byService' => $this->summary($byService),
            'lineCount' => count($payments),
        ];
    }

    /**
     * The fee lines this receipt settles, cut off at the money actually received.
     *
     * Lines are consumed in billing order across the receipts of an invoice, so a part-payment
     * takes the front of a line and the next receipt picks up what is left of it.
     *
     * @param  array<string, list<array<string, mixed>>>  $pools  unpaid balance per invoice & channel
     * @return list<array{service: string, amount: float, quantity: int, discount: float, total: float}>
     */
    private function settledLines(array &$pools, Invoice $invoice, string $method, float $received): array
    {
        $poolKey = $invoice->id . '|' . $method;
        $pools[$poolKey] ??= $this->billedLines($invoice, $method);

        $lines = [];
        $remaining = $received;

        foreach ($pools[$poolKey] as &$slot) {
            if ($remaining <= 0.009) {
                break;
            }
            if ($slot['left'] <= 0.009) {
                continue;
            }

            $take = round(min($slot['left'], $remaining), 2);
            $gross = round($slot['gross_left'] * ($take / $slot['left']), 2);
            if ($gross < $take) {
                $gross = $take;
            }
            $discount = round($gross - $take, 2);

            $lines[] = [
                'service' => $slot['service'],
                'amount' => $gross,
                'quantity' => $slot['quantity'],
                'discount' => $discount,
                'total' => round($gross - $discount, 2),
            ];

            $slot['left'] = round($slot['left'] - $take, 2);
            $slot['gross_left'] = round(max(0, $slot['gross_left'] - $gross), 2);
            $remaining = round($remaining - $take, 2);
        }
        unset($slot);

        $covered = round(array_sum(array_column($lines, 'total')), 2);
        if (abs($received - $covered) > 0.009) {
            // A refund, money billed through another channel, or more than the lines are worth:
            // the receipt still has to carry every cent it moved.
            $balance = round($received - $covered, 2);
            $service = match (true) {
                $balance < 0 => 'Refund / adjustment',
                $lines === [] => $this->firstService($invoice) ?: 'Payment adjustment',
                default => 'Payment adjustment',
            };

            $lines[] = [
                'service' => $service,
                'amount' => $balance,
                'quantity' => 1,
                'discount' => 0.0,
                'total' => $balance,
            ];
        }

        return $lines;
    }

    /** The first fee line of an invoice, used when money arrives outside the billed channels. */
    private function firstService(Invoice $invoice): ?string
    {
        return $invoice->items->first()?->description;
    }

    /**
     * What this invoice bills through one channel, in the order the lines were entered.
     *
     * @return list<array{service: string, quantity: int, gross_left: float, left: float}>
     */
    private function billedLines(Invoice $invoice, string $method): array
    {
        $slots = [];
        foreach ($invoice->items as $item) {
            if ((string) ($item->payment_method ?: 'cash') !== $method || $item->net() <= 0.009) {
                continue;
            }
            $slots[] = [
                'service' => $item->description,
                'quantity' => (int) $item->quantity,
                'gross_left' => (float) $item->amount,
                'left' => $item->net(),
            ];
        }

        return $slots;
    }

    private function studentLabel(Invoice $invoice): string
    {
        $student = $invoice->student;
        if ($student === null) {
            return '—';
        }

        $name = $student->name_english ?: $student->name_khmer;
        $khmer = $student->name_khmer && $student->name_khmer !== $name ? ' (' . $student->name_khmer . ')' : '';

        return trim($student->student_code . ' - ' . $name) . $khmer;
    }

    /** @return list<array{no: int, name: string, total: float}> */
    private function summary(array $totals): array
    {
        arsort($totals);
        $rows = [];
        foreach ($totals as $name => $total) {
            $rows[] = ['no' => count($rows) + 1, 'name' => $name, 'total' => $total];
        }

        return $rows;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now();

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
