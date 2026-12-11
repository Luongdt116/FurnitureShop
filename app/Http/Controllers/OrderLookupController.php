<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\LookupOrderRequest;
use App\Models\Order;
use App\Support\OrderStatusDisplay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderLookupController extends Controller
{
    private const SESSION_KEY = 'verified_guest_order_lookup';

    private const SESSION_TTL_MINUTES = 10;

    private const GENERIC_FAILURE = 'Không tìm thấy đơn hàng phù hợp hoặc thông tin xác minh chưa chính xác.';

    public function index(Request $request): View
    {
        $order = null;
        $maskedPhone = null;
        $maskedAddress = null;
        $verification = $request->session()->get(self::SESSION_KEY);

        if (is_array($verification)
            && isset($verification['order_id'], $verification['expires_at'])
            && (int) $verification['expires_at'] > now()->timestamp) {
            $order = Order::query()
                ->with([
                    'items:id,order_id,product_name,product_image,sku,quantity,unit_price,line_total',
                    'statusHistories' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
                    'statusHistories.changedBy:id,name',
                ])
                ->find($verification['order_id']);

            if ($order) {
                $maskedPhone = $this->maskPhone($order->phone);
                $maskedAddress = $this->maskAddress($order->address);
            } else {
                $request->session()->forget(self::SESSION_KEY);
            }
        } elseif ($verification !== null) {
            $request->session()->forget(self::SESSION_KEY);
        }

        return view('storefront.orders.lookup', [
            'order' => $order,
            'maskedPhone' => $maskedPhone,
            'maskedAddress' => $maskedAddress,
            'statusLabels' => OrderStatusDisplay::labels(),
        ]);
    }

    public function verify(LookupOrderRequest $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);
        $data = $request->validated();
        $order = Order::query()
            ->with('user:id,email')
            ->where('order_code', $data['order_code'])
            ->first();

        $orderCodeMatches = $order !== null
            && hash_equals(strtoupper(trim($order->order_code)), $data['order_code']);

        if (! $order || ! $orderCodeMatches || ! $this->contactMatches($data['contact'], $order)) {
            return back()
                ->withInput(['order_code' => $data['order_code']])
                ->withErrors(['lookup' => self::GENERIC_FAILURE]);
        }

        $request->session()->put(self::SESSION_KEY, [
            'order_id' => $order->id,
            'expires_at' => now()->addMinutes(self::SESSION_TTL_MINUTES)->timestamp,
        ]);

        return redirect()
            ->route('orders.lookup')
            ->with('success', 'Đã xác minh đơn hàng. Thông tin tra cứu sẽ hết hạn sau 10 phút.');
    }

    private function contactMatches(string $submitted, Order $order): bool
    {
        $submitted = trim($submitted);

        if (filter_var($submitted, FILTER_VALIDATE_EMAIL)) {
            $expectedEmail = mb_strtolower(trim((string) $order->user?->email));
            return $expectedEmail !== '' && hash_equals($expectedEmail, mb_strtolower($submitted));
        }

        $expectedPhone = $this->normalizePhone($order->phone);
        $submittedPhone = $this->normalizePhone($submitted);

        return $expectedPhone !== '' && $submittedPhone !== '' && hash_equals($expectedPhone, $submittedPhone);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '84')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }

    private function maskPhone(?string $phone): string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return 'Không có thông tin';
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) <= 4) {
            return str_repeat('*', strlen($digits));
        }

        return str_repeat('*', strlen($digits) - 4) . substr($digits, -4);
    }

    private function maskAddress(?string $address): string
    {
        $address = trim((string) $address);
        if ($address === '') {
            return 'Không có thông tin';
        }

        return '••• (đã che để bảo mật)';
    }
}
