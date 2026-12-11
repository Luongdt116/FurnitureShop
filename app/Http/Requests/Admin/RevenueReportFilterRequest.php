<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RevenueReportFilterRequest extends FormRequest
{
    public const MAX_RANGE_DAYS = 366;

    /** @var list<string> */
    private const ALLOWED_PERIODS = [
        'today',
        '7days',
        'this_month',
        'last_month',
        'quarter',
        'year',
        'custom',
    ];

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && (bool) $user->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', Rule::in(self::ALLOWED_PERIODS)],
            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::requiredIf(fn (): bool => $this->query('period') === 'custom' && ! $this->filled('date_to')),
            ],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($this->filled('date_from'), ['after_or_equal:date_from']),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_from.date_format' => 'Ngày bắt đầu phải đúng định dạng YYYY-MM-DD.',
            'date_to.date_format' => 'Ngày kết thúc phải đúng định dạng YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$startDate, $endDate] = $this->resolvedDateRange();

                if ($startDate === null || $endDate === null) {
                    if ($this->query('period') === 'custom') {
                        $validator->errors()->add(
                            'date_to',
                            'Vui lòng chọn đầy đủ khoảng thời gian báo cáo (tối đa 366 ngày).'
                        );
                    }

                    return;
                }

                $daysSpan = (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1;
                if ($daysSpan > self::MAX_RANGE_DAYS) {
                    $validator->errors()->add(
                        'date_to',
                        'Khoảng thời gian báo cáo và xuất CSV không được vượt quá 366 ngày.'
                    );
                }
            },
        ];
    }

    /**
     * Resolve `[startDate, endDate, period]` anchored in the configured display
     * timezone (`Asia/Ho_Chi_Minh`).
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: string}
     */
    public function resolvedDateRange(): array
    {
        $displayTz = (string) config('app.display_timezone', 'Asia/Ho_Chi_Minh');
        $rawPeriod = (string) $this->query('period', 'this_month');
        $period = in_array($rawPeriod, self::ALLOWED_PERIODS, true) ? $rawPeriod : 'this_month';
        $now = Carbon::now($displayTz);

        $startDate = null;
        $endDate = null;

        switch ($period) {
            case 'today':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
            case '7days':
                $startDate = $now->copy()->subDays(6)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
            case 'last_month':
                $startDate = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $endDate = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;
            case 'quarter':
                $startDate = $now->copy()->startOfQuarter();
                $endDate = $now->copy()->endOfQuarter();
                break;
            case 'year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            case 'custom':
                if ($this->filled('date_from')) {
                    $startDate = Carbon::createFromFormat('Y-m-d', (string) $this->query('date_from'), $displayTz)->startOfDay();
                }
                if ($this->filled('date_to')) {
                    $endDate = Carbon::createFromFormat('Y-m-d', (string) $this->query('date_to'), $displayTz)->endOfDay();
                }
                break;
            case 'this_month':
            default:
                $period = 'this_month';
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
        }

        return [$startDate, $endDate, $period];
    }
}
