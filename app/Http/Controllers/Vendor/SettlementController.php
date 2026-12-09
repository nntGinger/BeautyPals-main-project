<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettlementController extends Controller
{
    /**
     * S4-11: List settlements belonging to the authenticated approved vendor.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Settlement::class);

        $vendor = $request->user()->vendor;

        $settlements = Settlement::query()
            ->where('vendor_id', $vendor->id)
            ->withCount('lines')
            ->orderByDesc('period_end')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('vendor.settlements.index', compact('vendor', 'settlements'));
    }

    /**
     * S4-11: View details of a single vendor settlement batch.
     */
    public function show(Settlement $settlement): View
    {
        $this->authorize('view', $settlement);

        $settlement->load(['lines.vendorOrder.order', 'finalizer']);

        return view('vendor.settlements.show', compact('settlement'));
    }

    /**
     * Export a vendor settlement statement as UTF-8 BOM CSV for Excel compatibility.
     */
    public function export(Settlement $settlement): StreamedResponse
    {
        $this->authorize('view', $settlement);

        $settlement->load(['vendor', 'lines.vendorOrder.order']);
        $filename = 'settlement-'.$settlement->id.'.csv';

        return response()->streamDownload(function () use ($settlement): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Microsoft Excel renders Vietnamese diacritics accurately.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Mã kỳ đối soát',
                'Gian hàng',
                'Từ ngày',
                'Đến ngày',
                'Mã kiện hàng',
                'Mã đơn cha',
                'Doanh thu Gross (VND)',
                'Hoa hồng sàn (VND)',
                'Hoàn tiền (VND)',
                'Net thực nhận (VND)',
            ]);

            foreach ($settlement->lines as $line) {
                fputcsv($handle, [
                    '#'.$settlement->id,
                    $settlement->vendor?->store_name ?? '',
                    $settlement->period_start?->format('Y-m-d') ?? '',
                    $settlement->period_end?->format('Y-m-d') ?? '',
                    $line->vendorOrder?->vo_code ?? '',
                    $line->vendorOrder?->order?->order_code ?? '',
                    (int) $line->gross,
                    (int) $line->commission,
                    (int) $line->refund,
                    (int) $line->net,
                ]);
            }

            fputcsv($handle, [
                'TỔNG CỘNG',
                '',
                '',
                '',
                '',
                '',
                (int) $settlement->gross_sales,
                (int) $settlement->commission_total,
                (int) $settlement->refund_total,
                (int) $settlement->net_payout,
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
