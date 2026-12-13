<?php

namespace Tests\Feature\Account;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CreatesTv2Fixtures;
use Tests\TestCase;

class AccountAndRbacTest extends TestCase
{
    use CreatesTv2Fixtures;
    use DatabaseTransactions;

    public function test_guest_customer_locked_user_and_admin_access_follow_rbac(): void
    {
        $this->get(route('account.profile'))->assertRedirect(route('login.show'));

        $customer = $this->tv2User();
        $this->actingAs($customer)->get(route('account.profile'))->assertOk();
        $this->get(route('account.addresses'))->assertOk();

        $lockedCustomer = $this->tv2User(active: false);
        $this->flushSession();
        $this->actingAs($lockedCustomer)->get(route('account.profile'))->assertForbidden();
        $this->flushSession();
        $this->actingAs($lockedCustomer)->get(route('checkout.index'))->assertForbidden();

        $this->flushSession();
        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();

        $activeAdmin = $this->tv2User(role: 'admin');
        $this->flushSession();
        $this->actingAs($activeAdmin)->get(route('admin.users.index'))->assertOk();
    }

    public function test_profile_requires_current_password_only_when_email_changes_and_ignores_privileged_fields(): void
    {
        $user = $this->tv2User();

        $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => 'Tên đã cập nhật',
            'email' => $user->email,
            'phone' => '0987654321',
            'role' => 'admin',
            'is_active' => false,
        ])->assertRedirect(route('account.profile'));

        $this->assertSame('Tên đã cập nhật', $user->fresh()->name);
        $this->assertSame('customer', $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);

        $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => 'Tên đã cập nhật',
            'email' => 'changed-'.fake()->uuid().'@example.test',
            'phone' => '0987654321',
        ])->assertSessionHasErrors('current_password');

        $newEmail = 'changed-'.fake()->uuid().'@example.test';
        $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => 'Tên đã cập nhật',
            'email' => $newEmail,
            'phone' => '0987654321',
            'current_password' => 'password123',
        ])->assertRedirect(route('account.profile'));

        $this->assertSame($newEmail, $user->fresh()->email);
        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_address_owner_can_manage_saved_address_and_foreign_ids_are_hidden(): void
    {
        $owner = $this->tv2User();
        $address = $owner->addresses()->create($this->addressData(isDefault: true));

        $this->actingAs($owner)->put(route('account.addresses.update', $address), $this->addressData('Địa chỉ mới', true))
            ->assertRedirect(route('account.addresses'));
        $this->assertDatabaseHas('user_addresses', [
            'id' => $address->id,
            'user_id' => $owner->id,
            'address_line' => 'Địa chỉ mới',
            'is_default' => 1,
        ]);

        $this->actingAs($owner)->delete(route('account.addresses.destroy', $address))
            ->assertRedirect(route('account.addresses'));
        $this->assertSoftDeleted('user_addresses', ['id' => $address->id]);
    }

    public function test_customer_cannot_update_or_delete_another_users_address(): void
    {
        $owner = $this->tv2User();
        $otherUser = $this->tv2User();
        $address = $owner->addresses()->create($this->addressData(isDefault: true));

        $this->actingAs($otherUser)->put(route('account.addresses.update', $address), $this->addressData('Địa chỉ bị sửa'))
            ->assertNotFound();
        $this->actingAs($otherUser)->delete(route('account.addresses.destroy', $address))
            ->assertNotFound();

        $this->assertDatabaseHas('user_addresses', [
            'id' => $address->id,
            'user_id' => $owner->id,
            'address_line' => '1 Đường Test',
        ]);
    }

    public function test_address_book_sets_a_default_and_enforces_ten_address_limit(): void
    {
        $user = $this->tv2User();
        $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData())
            ->assertRedirect(route('account.addresses'));

        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
        for ($index = 1; $index < 10; $index++) {
            $user->addresses()->create($this->addressData('Địa chỉ '.$index));
        }

        $this->actingAs($user)->from(route('account.addresses'))
            ->post(route('account.addresses.store'), $this->addressData('Địa chỉ thứ 11'))
            ->assertRedirect(route('account.addresses'))
            ->assertSessionHasErrors('address_limit');

        $this->assertSame(10, $user->addresses()->count());
    }

    /** @return array<string, string|bool> */
    private function addressData(string $line = '1 Đường Test', bool $isDefault = false): array
    {
        return [
            'recipient_name' => 'Nguyễn Khách Hàng',
            'phone' => '0912345678',
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận 1',
            'ward' => 'Phường Bến Nghé',
            'address_line' => $line,
            'is_default' => $isDefault,
        ];
    }
}
