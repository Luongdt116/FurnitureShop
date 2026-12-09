<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RevenueReportFilterRequest;
use App\Services\RevenueCalculationService;
use App\Support\CsvSanitizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected RevenueCalculationService $revenueService
    ) {}

    /**
     * Display Revenue Accounting Report with filters, breakdown tables, and
     * paginated (15/page) reconciliation rows.
     */
    public function revenue(RevenueReportFilterRequest $request): View
    {
        Gate::authorize('reports.view');

        [$startDate, $endDate, $period] = $request->resolvedDateRange();

        $categoryBreakdown = $this->revenueService->getCategoryBreakdown($startDate, $endDate);
        $kpi = $this->revenueService->getSummaryMetrics($startDate, $endDate);
        $paymentMethodBreakdown = $this->revenueService->getPaymentMethodBreakdown($startDate, $endDate);
        $monthlyTrend = $this->revenueService->getMonthlyRevenueTrend(6);
        $reconciliationList = $this->revenueService->getOrderReconciliationList($startDate, $endDate);

        $dateFromFormatted = $startDate ? $startDate->format('Y-m-d') : '';
        $dateToFormatted = $endDate ? $endDate->format('Y-m-d') : '';

        return view('admin.reports.revenue', compact(
            'kpi',
            'categoryBreakdown',
            'paymentMethodBreakdown',
            'monthlyTrend',
            'reconciliationList',
            'period',
            'dateFromFormatted',
            'dateToFormatted'
        ));
    }

    /**
     * Stream pure accounting revenue CSV with cursor(), UTF-8 BOM, 366-day
     * guard, CSV-injection protection, dedicated Policy, and audit logging.
     */
    public function exportRevenueCsv(RevenueReportFilterRequest $request): StreamedResponse
    {
        Gate::authorize('reports.export');

        [$startDate, $endDate, $period] = $request->resolvedDateRange();
        $displayTz = (string) config('app.display_timezone', 'Asia/Ho_Chi_Minh');
        $nowDisplay = Carbon::now($displayTz);
        $kpi = $this->revenueService->getSummaryMetrics($startDate, $endDate);

        $safePeriodSlug = preg_replace('/[^a-z0-9_]/i', '', $period) ?: 'this_month';
        $fileName = sprintf('Bao_Cao_Doanh_Thu_AURA_%s_%s.csv', $safePeriodSlug, $nowDisplay->format('Ymd_His'));

        Log::info('Admin exported accounting revenue CSV.', [
            'admin_id' => $request->user()?->getAuthIdentifier(),
            'period' => $period,
            'date_from' => $startDate?->format('Y-m-d'),
            'date_to' => $endDate?->format('Y-m-d'),
            'filename' => $fileName,
            'ip' => $request->ip(),
        ]);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($kpi, $startDate, $endDate, $period, $displayTz, $nowDisplay): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel Vietnamese character support.
            fwrite($handle, "\xEF\xBB\xBF");

            $rangeText = ($startDate ? $startDate->format('d/m/Y') : 'Toàn bộ')
                .' - '
                .($endDate ? $endDate->format('d/m/Y') : 'Hiện tại');

            fputcsv($handle, CsvSanitizer::sanitizeRow(['BÁO CÁO DOANH THU KẾ TOÁN THUẦN TÚY - AURA LIVING']));
            fputcsv($handle, CsvSanitizer::sanitizeRow(['Thời gian xuất báo cáo:', $nowDisplay->format('d/m/Y H:i:s')]));
            fputcsv($handle, CsvSanitizer::sanitizeRow(['Kỳ kế toán:', $period]));
            fputcsv($handle, CsvSanitizer::sanitizeRow(['Khoảng thời gian:', $rangeText]));
            fputcsv($handle, []);

            fputcsv($handle, ['CHỈ TIÊU KẾ TOÁN', 'GIÁ TRỊ (VNĐ)']);
            fputcsv($handle, ['Doanh thu gộp (Gross Revenue - Delivered & Paid):', number_format($kpi['gross_revenue'], 0, ',', '.').'₫']);
            fputcsv($handle, ['Tổng tiền hoàn trả đổi trả đã trừ (Refund Deductions):', number_format($kpi['total_refunds'], 0, ',', '.').'₫']);
            fputcsv($handle, ['DOANH THU THUẦN KẾ TOÁN (Net Accounting Revenue):', number_format($kpi['net_revenue'], 0, ',', '.').'₫']);
            fputcsv($handle, ['Chi phí giảm giá khuyến mãi (Vouchers):', number_format($kpi['voucher_discount_total'], 0, ',', '.').'₫']);
            fputcsv($handle, ['Giá trị đơn hàng trung bình (AOV):', number_format($kpi['aov'], 0, ',', '.').'₫']);
            fputcsv($handle, ['Tỷ lệ hoàn trả (Return Rate):', $kpi['return_rate'].'%']);
            fputcsv($handle, ['Số đơn hoàn thành:', (int) $kpi['delivered_orders_count']]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'STT',
                'Mã Đơn Hàng',
                'Ngày Hoàn Thành',
                'Khách Hàng',
                'Số Điện Thoại',
                'Phương Thức Thanh Toán',
                'Doanh Thu Gộp (₫)',
                'Giảm Giá Voucher (₫)',
                'Tiền Hoàn Trả (₫)',
                'Doanh Thu Ghi Nhận (₫)',
                'Trạng Thái Đơn',
                'Ghi Chú Kế Toán',
            ]);

            $index = 1;
            foreach ($this->revenueService->cursorOrderReconciliation($startDate, $endDate) as $row) {
                $orderDate = $row->completed_at ?? $row->created_at;
                $formattedDate = $orderDate instanceof \DateTimeInterface
                    ? Carbon::instance($orderDate)->setTimezone($displayTz)->format('d/m/Y H:i')
                    : (string) $orderDate;

                $refund = (float) $row->accounting_refund;
                $recognizedRevenue = (float) $row->accounting_revenue;
                $note = $recognizedRevenue > 0 || ((int) $row->is_revenue_eligible === 1 && $refund > 0)
                    ? ($refund > 0 ? 'Trừ hoàn tiền '.number_format($refund, 0, ',', '.').'₫' : 'Đã đối soát ghi nhận')
                    : 'Chưa ghi nhận (chưa hoàn tất hoặc đã huỷ)';

                fputcsv($handle, CsvSanitizer::sanitizeRow([
                    $index++,
                    $row->order_code,
                    $formattedDate,
                    $row->recipient_name,
                    $row->phone,
                    strtoupper((string) $row->payment_method),
                    number_format((float) $row->total + (float) $row->discount_amount, 0, ',', '.'),
                    number_format((float) ($row->discount_amount ?? 0), 0, ',', '.'),
                    number_format($refund, 0, ',', '.'),
                    number_format($recognizedRevenue, 0, ',', '.'),
                    $row->status,
                    $note,
                ]));
            }

            fclose($handle);
        }, $fileName, $headers);
    }
}
