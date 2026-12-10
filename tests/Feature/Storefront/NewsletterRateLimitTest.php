<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class NewsletterRateLimitTest extends TestCase
{
    use DatabaseTransactions;

    public function test_newsletter_validates_invalid_email_and_enforces_rate_limiter(): void
    {
        $invalid = $this->from(route('home'))->post(route('newsletter.subscribe'), [
            'email' => 'not-an-email',
        ]);
        $invalid->assertRedirect(route('home'));
        $invalid->assertSessionHasErrors('email');

        $throttledEmail = 'rate-limit-check@example.com';
        RateLimiter::clear($throttledEmail.'|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('home'))->post(route('newsletter.subscribe'), [
                'email' => $throttledEmail,
            ])->assertRedirect(route('home'));
        }

        // 6th request within 1 minute for the same email + IP triggers HTTP 429
        $this->from(route('home'))->post(route('newsletter.subscribe'), [
            'email' => $throttledEmail,
        ])->assertStatus(429);
    }
}
