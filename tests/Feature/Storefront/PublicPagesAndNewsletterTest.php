<?php

namespace Tests\Feature\Storefront;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicPagesAndNewsletterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_informational_pages_render_via_controller(): void
    {
        $this->get(route('about'))->assertOk()->assertSee('Câu Chuyện Thương Hiệu AURA LIVING');
        $this->get(route('contact'))->assertOk()->assertSee('Liên Hệ');
        $this->get(route('policy.terms'))->assertOk()->assertSee('Điều Khoản Dịch Vụ');
        $this->get(route('policy.returns'))->assertOk()->assertSee('Chính Sách Đổi Trả');
    }

    public function test_newsletter_subscription_prevents_email_enumeration_and_traps_honeypot(): void
    {
        $first = $this->from(route('home'))->post(route('newsletter.subscribe'), [
            'email' => '  VIP.Member@Example.com ',
            'website' => '',
        ]);

        $first->assertRedirect(route('home'));
        $first->assertSessionHas('success', 'Cảm ơn bạn đã đăng ký nhận bản tin AURA LIVING!');
        $this->assertSame(
            1,
            NewsletterSubscriber::query()->where('email', 'vip.member@example.com')->count()
        );

        // Duplicate email returns identical PRG success response without creating duplicate rows
        $duplicate = $this->from(route('home'))->post(route('newsletter.subscribe'), [
            'email' => 'vip.member@example.com',
            'website' => '',
        ]);

        $duplicate->assertRedirect(route('home'));
        $duplicate->assertSessionHas('success', 'Cảm ơn bạn đã đăng ký nhận bản tin AURA LIVING!');
        $this->assertSame(
            1,
            NewsletterSubscriber::query()->where('email', 'vip.member@example.com')->count()
        );

        // Honeypot filled by bot silently returns PRG success without writing to database
        $botAttempt = $this->from(route('home'))->post(route('newsletter.subscribe'), [
            'email' => 'spam-bot@example.com',
            'website' => 'https://spam-link.example',
        ]);

        $botAttempt->assertRedirect(route('home'));
        $botAttempt->assertSessionHas('success');
        $this->assertDatabaseMissing('newsletter_subscribers', [
            'email' => 'spam-bot@example.com',
        ]);
    }
}
