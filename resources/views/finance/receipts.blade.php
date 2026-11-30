@extends('layouts.app')

@section('title', 'Payment Receipts')

@section('content')
@php($statusColors = ['paid' => 'success', 'partial' => 'warning', 'overdue' => 'danger', 'sent' => 'primary', 'draft' => 'secondary', 'cancelled' => 'secondary'])
@php($methodIcons = ['cash' => 'bi-cash-coin', 'bank_transfer' => 'bi-bank', 'card' => 'bi-credit-card', 'mobile_banking' => 'bi-phone', 'other' => 'bi-three-dots'])
@php($money = fn (float $value) => ($value < 0 ? '-$' : '$') . number_format(abs($value), 2))
@php($exportQuery = array_filter(['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'method' => request('method')]))

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h1 class="page-title"><i class="bi bi-receipt text-primary me-1"></i>Payment Receipts</h1>
        <div class="page-subtitle">Money received, grouped as a receipt book: one entry per payment, with the fee lines it settles</div>
    </div>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('receipts.export', $exportQuery) }}" class="btn btn-success">
            <i class="bi bi-file-earmark-excel me-1"></i>Export to Excel
        </a>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="{{ route('invoices.index') }}">Invoices</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('fee-structures.index') }}">Fee Setup</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('payments.index') }}">Payments</a></li>
    <li class="nav-item"><a class="nav-link active" href="{{ route('receipts.index') }}">Receipts</a></li>
</ul>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-value">{{ count($receipts) }}</div><div class="stat-label">Receipts</div></div>
                <i class="bi bi-receipt stat-icon"></i>
            </div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card green h-100"><div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-value">${{ number_format($totals['total'], 2) }}</div><div class="stat-label">Total collected</div></div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card orange h-100"><div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-value">${{ number_format($totals['discount'], 2) }}</div><div class="stat-label">Discount given</div></div>
                <i class="bi bi-tag stat-icon"></i>
            </div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card purple h-100"><div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-value">{{ $lineCount }}</div><div class="stat-label">Payments matched</div></div>
                <i class="bi bi-layers stat-icon"></i>
            </div>
        </div></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Payment method</label>
                <select name="method" class="form-select">
                    <option value="">All methods</option>
                    @foreach(\App\Models\Payment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected(request('method') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">From</label>
                <input type="date" name="from" class="form-control" value="{{ $from->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">To</label>
                <input type="date" name="to" class="form-control" value="{{ $to->format('Y-m-d') }}">
            </div>
            <div class="col-md-5 d-flex flex-wrap gap-2 align-items-center">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply</button>
                <a href="{{ route('receipts.index') }}" class="btn btn-light border">Reset</a>
                <span class="text-muted small ms-1">Jump to</span>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('receipts.index', array_filter(['from' => now()->toDateString(), 'to' => now()->toDateString(), 'method' => request('method')])) }}"
                        class="btn btn-outline-secondary">Today</a>
                    <a href="{{ route('receipts.index', array_filter(['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString(), 'method' => request('method')])) }}"
                        class="btn btn-outline-secondary">This month</a>
                    <a href="{{ route('receipts.index', array_filter(['from' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => now()->subMonthNoOverflow()->endOfMonth()->toDateString(), 'method' => request('method')])) }}"
                        class="btn btn-outline-secondary">Last month</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <span><i class="bi bi-journal-text text-primary me-1"></i>Receipt list</span>
        <span class="text-muted small">{{ $from->format('M d, Y') }} &ndash; {{ $to->format('M d, Y') }}</span>
    </div>

    @forelse($receipts as $receipt)
        <div class="receipt-item">
            <div>
                <div class="receipt-no {{ $receipt['total'] < 0 ? 'neg' : '' }}">{{ $receipt['no'] }}</div>
                <div class="receipt-date">{{ $receipt['date']->format('M d') }}</div>
            </div>
            <div>
                <div class="receipt-student">{{ $receipt['student'] }}</div>
                <div class="receipt-meta">
                    <a href="{{ route('invoices.show', $receipt['invoice_id']) }}" class="fw-semibold text-decoration-none">{{ $receipt['invoice_no'] }}</a>
                    &middot; billed {{ $receipt['invoice_date'] ? $receipt['invoice_date']->format('M d, Y') : '—' }}
                    &middot; {{ $receipt['grade'] }}
                    @if($receipt['receipt_no'])
                        &middot; ref <span class="text-body-secondary">{{ $receipt['receipt_no'] }}</span>
                    @endif
                </div>
                <div class="receipt-lines">
                    @foreach($receipt['lines'] as $line)
                        <span class="receipt-chip">
                            {{ $line['service'] }} <span class="text-muted">&times;{{ $line['quantity'] }}</span>
                            <b>{{ $money($line['total']) }}</b>
                        </span>
                    @endforeach
                </div>
            </div>
            <div class="receipt-side">
                <div class="receipt-amount {{ $receipt['total'] < 0 ? 'neg' : '' }}">{{ $money($receipt['total']) }}</div>
                <div class="receipt-sub">
                    @if(abs($receipt['discount']) > 0.004)
                        less {{ $money($receipt['discount']) }} discount
                    @elseif($receipt['total'] < 0)
                        money returned
                    @else
                        {{ $money($receipt['amount']) }} billed
                    @endif
                </div>
                <div class="mt-2">
                    <span class="method-pill"><i class="bi {{ $methodIcons[$receipt['method_key']] ?? 'bi-cash' }}"></i>{{ $receipt['method'] }}</span>
                </div>
                <div class="mt-2">
                    <span class="badge badge-soft bg-{{ $statusColors[$receipt['status_key']] ?? 'secondary' }}">{{ $receipt['status'] }}</span>
                </div>
            </div>
        </div>
    @empty
        <div class="empty-state">
            <i class="bi bi-receipt"></i>
            <p class="mb-1">No payments recorded between {{ $from->format('M d, Y') }} and {{ $to->format('M d, Y') }}.</p>
            <a href="{{ route('payments.index') }}" class="btn btn-sm btn-outline-primary mt-2">Go to Payments</a>
        </div>
    @endforelse

    @if($receipts !== [])
        <div class="receipt-footer">
            <div><span>Total Amount</span><b>{{ $money($totals['amount']) }}</b></div>
            <div><span>Total Discount</span><b>{{ $money($totals['discount']) }}</b></div>
            <div><span>Total</span><b class="text-success">{{ $money($totals['total']) }}</b></div>
        </div>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-transparent"><i class="bi bi-credit-card-2-front text-primary me-1"></i>Summary by Payment Method</div>
            <div class="card-body py-2">
                @forelse($byMethod as $row)
                    <div class="summary-row">
                        <div class="summary-idx">{{ $row['no'] }}</div>
                        <div>
                            <div class="summary-name">{{ $row['name'] }}</div>
                            <div class="summary-track"><div class="summary-fill" style="width: {{ $totals['amount'] > 0 ? min(100, round($row['total'] / $totals['total'] * 100, 1)) : 0 }}%"></div></div>
                        </div>
                        <div class="summary-amt">{{ $money($row['total']) }}</div>
                        <div class="summary-pct">{{ $totals['total'] != 0 ? round($row['total'] / $totals['total'] * 100, 1) : '0' }}%</div>
                    </div>
                @empty
                    <div class="text-muted small py-2">No payments in this period.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-transparent"><i class="bi bi-collection text-primary me-1"></i>Summary by Service</div>
            <div class="card-body py-2">
                @forelse($byService as $row)
                    <div class="summary-row">
                        <div class="summary-idx">{{ $row['no'] }}</div>
                        <div>
                            <div class="summary-name">{{ $row['name'] }}</div>
                            <div class="summary-track"><div class="summary-fill orange" style="width: {{ $totals['total'] != 0 ? min(100, round($row['total'] / $totals['total'] * 100, 1)) : 0 }}%"></div></div>
                        </div>
                        <div class="summary-amt">{{ $money($row['total']) }}</div>
                        <div class="summary-pct">{{ $totals['total'] != 0 ? round($row['total'] / $totals['total'] * 100, 1) : '0' }}%</div>
                    </div>
                @empty
                    <div class="text-muted small py-2">No fee lines settled in this period.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
