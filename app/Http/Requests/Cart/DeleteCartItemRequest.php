<?php

namespace App\Http\Requests\Cart;

use App\Models\Cart;
use Illuminate\Foundation\Http\FormRequest;

class DeleteCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cartId = $this->route('cart');
        $user = $this->user();

        return Cart::query()
            ->whereKey($cartId)
            ->where(function ($query) use ($user): void {
                if ($user) {
                    $query->where('user_id', $user->id);
                    $pendingSessionId = $this->session()->get('pending_guest_cart_session_id');
                    if ($pendingSessionId) {
                        $query->orWhere('session_id', $pendingSessionId);
                    }
                } else {
                    $query->where('session_id', $this->session()->getId());
                }
            })
            ->exists();
    }

    public function rules(): array
    {
        return [];
    }
}
