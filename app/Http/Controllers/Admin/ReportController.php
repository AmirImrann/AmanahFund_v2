<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationTransaction;
use App\Models\FundAllocation;
use App\Models\FundRequest;
use App\Models\Proof;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    private const TYPES = [
        'donations' => 'Donation Records',
        'fund-requests' => 'Fund Requests',
        'allocations' => 'Fund Allocations',
        'utilization' => 'Fund Utilization Proof',
    ];

    public function index(Request $request)
    {
        $report = $this->build($request);

        return view('administrator.reports.index', $report + ['types' => self::TYPES]);
    }

    public function export(Request $request)
    {
        $report = $this->build($request);

        $filename = "amanahfund-{$report['type']}-{$report['from']->format('Ymd')}-{$report['to']->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($report) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF"); // Lets Excel read UTF-8 names.
            fputcsv($output, $report['columns']);

            foreach ($report['rows'] as $row) {
                fputcsv($output, array_map(
                    // Stop spreadsheet programs from running text as a formula.
                    fn ($cell) => preg_match('/^[=+\-@\t\r]/', (string) $cell)
                        ? "'" . $cell
                        : $cell,
                    $row
                ));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Build the selected report for the selected dates.
     */
    private function build(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:' . implode(',', array_keys(self::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $type = $validated['type'] ?? 'donations';
        $to = Carbon::parse($validated['to'] ?? now())->endOfDay();
        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : $to->copy()->startOfYear();

        $period = [$from, $to];
        $money = fn ($value) => number_format((float) $value, 2, '.', '');
        $date = fn ($value) => $value?->format('d M Y') ?? '-';

        [$columns, $rows] = match ($type) {
            'donations' => [
                ['Reference', 'Date', 'Donor', 'Organization', 'Tabung', 'Slots', 'Donation (RM)', 'Operating cost (RM)', 'Support tip (RM)'],
                DonationTransaction::successful()
                    ->with(['donor', 'tabung.organization'])
                    ->whereBetween('paid_at', $period)->orderBy('paid_at')->get()
                    ->map(fn ($d) => [
                        $d->transaction_reference, $date($d->paid_at), $d->donor?->name ?? '-',
                        $d->tabung?->organization?->organization_name ?? '-', $d->tabung?->tabung_name ?? '-',
                        $d->slot_quantity, $money($d->total_amount), $money($d->operating_cost_amount), $money($d->support_amount),
                    ]),
            ],
            'fund-requests' => [
                ['Request ID', 'Date', 'Organization', 'Tabung', 'Title', 'Category', 'Status', 'Requested (RM)', 'Approved (RM)'],
                FundRequest::with(['organization', 'tabung', 'category'])
                    ->whereBetween('request_date', $period)->orderBy('request_date')->get()
                    ->map(fn ($f) => [
                        'FR' . $f->fund_request_id, $date($f->request_date), $f->organization?->organization_name ?? '-',
                        $f->tabung?->tabung_name ?? '-', $f->title, $f->category?->name ?? '-', $f->approval_status,
                        $money($f->amount_requested), $f->amount_approved === null ? '-' : $money($f->amount_approved),
                    ]),
            ],
            'allocations' => [
                ['Allocation ID', 'Date', 'Request', 'Organization', 'Tabung', 'Slots used', 'Allocated (RM)'],
                FundAllocation::with(['fundRequest.organization', 'tabung'])->withCount('slotAllocations')
                    ->whereBetween('allocated_at', $period)->orderBy('allocated_at')->get()
                    ->map(fn ($a) => [
                        $a->allocation_id, $date($a->allocated_at),
                        'FR' . $a->fund_request_id . ' ' . $a->fundRequest?->title,
                        $a->fundRequest?->organization?->organization_name ?? '-', $a->tabung?->tabung_name ?? '-',
                        $a->slot_allocations_count, $money($a->allocated_amount),
                    ]),
            ],
            'utilization' => [
                ['Proof ID', 'Uploaded', 'Request', 'Organization', 'Description', 'File check', 'Allocated (RM)'],
                Proof::with(['fundRequest.organization', 'fundRequest.allocation'])
                    ->whereBetween('uploaded_at', $period)->orderBy('uploaded_at')->get()
                    ->map(fn ($p) => [
                        $p->proof_id, $date($p->uploaded_at),
                        'FR' . $p->fund_request_id . ' ' . $p->fundRequest?->title,
                        $p->fundRequest?->organization?->organization_name ?? '-', $p->description,
                        match ($p->isUnchanged()) { true => 'Unchanged', false => 'Changed or missing', null => 'Not recorded' },
                        $money($p->fundRequest?->allocation?->allocated_amount ?? 0),
                    ]),
            ],
        };

        return [
            'type' => $type,
            'title' => self::TYPES[$type],
            'from' => $from,
            'to' => $to,
            'columns' => $columns,
            'rows' => $rows,
            'summary' => [
                'Donations received' => 'RM ' . number_format((float) DonationTransaction::successful()->whereBetween('paid_at', $period)->sum('total_amount'), 2),
                'Fund requests' => number_format(FundRequest::whereBetween('request_date', $period)->count()),
                'Funds allocated' => 'RM ' . number_format((float) FundAllocation::whereBetween('allocated_at', $period)->sum('allocated_amount'), 2),
                'Proof photos' => number_format(Proof::whereBetween('uploaded_at', $period)->count()),
            ],
        ];
    }
}
