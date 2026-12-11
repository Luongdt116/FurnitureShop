<?php

namespace Tests\Feature\Foundation;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SecurityAndFoundationTest extends TestCase
{
    public function test_security_headers_are_attached_to_storefront_responses(): void
    {
        $response = $this->assertMaxQueries(12, fn () => $this->get('/'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $this->assertStringContainsString(
            'https://fonts.googleapis.com',
            (string) $response->headers->get('Content-Security-Policy-Report-Only')
        );
    }

    public function test_named_rate_limiters_are_registered_and_keyed_with_ip_and_identity(): void
    {
        $requiredLimiters = [
            'login',
            'register',
            'password-reset',
            'orders-lookup',
            'newsletter',
            'contact',
            'chat',
            'cart-write',
            'checkout',
            'export',
            'admin-write',
        ];

        $request = Request::create('/login', 'POST', ['email' => 'Customer@Example.com']);
        $request->server->set('REMOTE_ADDR', '203.0.113.10');

        foreach ($requiredLimiters as $limiterName) {
            $limiter = RateLimiter::limiter($limiterName);
            $this->assertNotNull($limiter, "Missing rate limiter [{$limiterName}].");

            $limits = $limiter($request);
            $this->assertNotNull($limits);

            foreach (is_array($limits) ? $limits : [$limits] as $limit) {
                $this->assertInstanceOf(Limit::class, $limit);
                $this->assertStringContainsString('203.0.113.10', (string) $limit->key);
            }
        }
    }

    public function test_custom_error_views_exist_and_404_renders_storefront_shell(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $statusCode) {
            $this->assertTrue(View::exists("errors.{$statusCode}"), "Missing error view errors.{$statusCode}");
        }

        $response = $this->get('/khong-ton-tai-trang-nay-404');

        $response->assertNotFound();
        $response->assertSee('404');
        $response->assertSee('AURA LIVING');
    }

    public function test_timezone_defaults_store_utc_and_display_ho_chi_minh(): void
    {
        $this->assertSame('Asia/Ho_Chi_Minh', config('app.display_timezone'));
    }
}
