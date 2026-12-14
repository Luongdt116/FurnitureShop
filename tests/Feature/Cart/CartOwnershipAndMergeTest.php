<?php

namespace Tests\Feature\Cart;

use App\Models\Cart;
use App\Services\CartService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CreatesTv2Fixtures;
use Tests\TestCase;

class CartOwnershipAndMergeTest extends TestCase
{
    use CreatesTv2Fixtures;
    use DatabaseTransactions;

    public function test_login_merges_guest_cart_with_customer_cart_and_preserves_available_quantity(): void
    {
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 8);
        $guestSessionId = 'guest-before-login-'.fake()->uuid();
        $this->tv2Cart($user, $product, 2);
        Cart::query()->create([
            'user_id' => null,
            'session_id' => $guestSessionId,
            'product_id' => $product->id,
            'quantity' => 3,
            'selected' => false,
        ]);

        $response = $this->withSession(['pending_guest_cart_session_id' => $guestSessionId])
            ->post(route('login'), ['email' => $user->email, 'password' => 'password123']);

        $response->assertRedirect(route('account.profile'));
        $this->assertDatabaseHas('carts', [
            'user_id' => $user->id,
            'session_id' => null,
            'product_id' => $product->id,
            'quantity' => 5,
            'selected' => 1,
        ]);
        $this->assertDatabaseMissing('carts', ['session_id' => $guestSessionId]);
    }

    public function test_login_keeps_guest_row_and_reports_product_when_merge_would_exceed_stock(): void
    {
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 3);
        $guestSessionId = 'guest-stock-limit-'.fake()->uuid();
        $this->tv2Cart($user, $product, 2);
        Cart::query()->create([
            'user_id' => null,
            'session_id' => $guestSessionId,
            'product_id' => $product->id,
            'quantity' => 3,
            'selected' => true,
        ]);

        $warnings = app(CartService::class)->mergeGuestCart($user, $guestSessionId);

        $this->assertStringContainsString($product->name, implode(' ', $warnings));
        $this->assertDatabaseHas('carts', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseMissing('carts', ['session_id' => $guestSessionId]);
    }

    public function test_customer_cannot_read_or_mutate_another_users_cart_item_by_id(): void
    {
        $owner = $this->tv2User();
        $intruder = $this->tv2User();
        $product = $this->tv2Product();
        $ownedCart = $this->tv2Cart($owner, $product, 2);

        $this->actingAs($intruder)
            ->patch(route('cart.update', $ownedCart), ['quantity' => 1])
            ->assertNotFound();

        $this->actingAs($intruder)
            ->delete(route('cart.destroy', $ownedCart))
            ->assertForbidden();

        $this->assertDatabaseHas('carts', [
            'id' => $ownedCart->id,
            'user_id' => $owner->id,
            'quantity' => 2,
        ]);
    }

    public function test_cart_rejects_invalid_quantity_without_changing_inventory(): void
    {
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 2);

        $this->actingAs($user)
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseMissing('carts', ['user_id' => $user->id, 'product_id' => $product->id]);
        $this->assertSame(2, $product->fresh()->stock);
    }
}
