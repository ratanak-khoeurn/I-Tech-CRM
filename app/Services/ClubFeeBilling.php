<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SchoolClub;
use App\Models\Student;
use App\Models\StudentCourse;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;

/**
 * Turns club memberships into money on the student's bill.
 *
 * A club carries its own price, currency and billing period, but the only automatic invoicing in
 * the CRM runs off a course's fee structure, so a ticked club used to cost the centre nothing.
 */
class ClubFeeBilling
{
    /**
     * Make the student's bill carry exactly one fee line per club they belong to.
     *
     * A line is added the first time a club is ticked and never repriced afterwards, because the
     * amount a family was told to pay must not move when an administrator edits the club.
     *
     * @return Invoice|null the bill the club fees ended up on, so callers can report it
     */
    public function sync(Student $student, ?StudentCourse $enrollment = null): ?Invoice
    {
        $clubs = $student->schoolClubs()->where('price', '>', 0)->get();
        $invoice = $this->openInvoice($student, $enrollment);

        if ($invoice && $this->collected($invoice) <= 0.009) {
            // Nothing has been paid yet, so a club that was unticked comes back off the bill.
            // Once money is in, the line stays: payments are spent over lines in order and the
            // printed receipts are rebuilt from them, so deleting a settled line rewrites history.
            $invoice->items()->whereNotNull('school_club_id')
                ->whereNotIn('school_club_id', $clubs->pluck('id')->all() ?: [0])
                ->delete();
        }

        $unbilled = $clubs->reject(fn (SchoolClub $club) => $this->isBilled($student, $club));

        if ($unbilled->isEmpty()) {
            $invoice?->syncStatus();

            return $invoice;
        }

        $invoice ??= $this->raiseInvoice($student, $enrollment);

        foreach ($unbilled as $club) {
            $invoice->items()->create($this->line($club));
        }
        $invoice->syncStatus();

        return $invoice;
    }

    /**
     * The bill to put club fees on: this enrollment's own invoice first, then the student's
     * newest unsettled one, so joining a club does not open a second invoice for no reason.
     */
    private function openInvoice(Student $student, ?StudentCourse $enrollment): ?Invoice
    {
        $open = fn () => Invoice::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereNotIn('status', ['cancelled', 'paid'])
            ->orderByDesc('id');

        return ($enrollment ? $open()->where('student_course_id', $enrollment->id)->first() : null)
            ?? $open()->first();
    }

    /**
     * Whether this club is already on any live invoice of the student.
     *
     * Checked across all their invoices rather than the current one, because a second course
     * enrollment raises a second invoice and must not bill the same membership twice.
     */
    private function isBilled(Student $student, SchoolClub $club): bool
    {
        return InvoiceItem::query()
            ->where('school_club_id', $club->id)
            ->whereIn('invoice_id', Invoice::withoutGlobalScopes()
                ->where('student_id', $student->id)
                ->where('status', '!=', 'cancelled')
                ->pluck('id'))
            ->exists();
    }

    /** @return array<string, mixed> */
    private function line(SchoolClub $club): array
    {
        $currency = $club->currency ?: 'USD';
        $typed = round((float) $club->price, 2);
        $usd = Money::toUsd($typed, $currency);

        return [
            'description' => $this->describe($club),
            'school_club_id' => $club->id,
            'currency' => $currency,
            'quantity' => 1,
            'unit_price' => $usd,
            // The ledger keeps dollars; this remembers the riels the fee was quoted in.
            'entered_unit_price' => Money::isRiel($currency) ? $typed : null,
            'payment_method' => 'cash',
            'discount' => 0,
            'entered_discount' => null,
            'discount_type' => 'amount',
            'amount' => $usd,
        ];
    }

    private function describe(SchoolClub $club): string
    {
        $period = $club->billing_period
            ? ' (' . ucwords(str_replace('_', ' ', $club->billing_period)) . ')'
            : '';

        return $club->name . ' club fee' . $period;
    }

    private function raiseInvoice(Student $student, ?StudentCourse $enrollment): Invoice
    {
        $invoice = new Invoice([
            'student_id' => $student->id,
            'student_course_id' => $enrollment?->id,
            'issue_date' => now()->toDateString(),
            'status' => 'draft',
            'notes' => 'Auto-generated for club membership',
        ]);
        $invoice->invoice_number = Invoice::nextNumber();
        $invoice->created_by = Auth::id();
        $invoice->save();

        return $invoice;
    }

    private function collected(Invoice $invoice): float
    {
        return (float) $invoice->payments()->sum('amount');
    }
}
