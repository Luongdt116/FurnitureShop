<?php

namespace App\Http\Controllers;

use App\Http\Requests\Storefront\SubscribeNewsletterRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;

class NewsletterController extends Controller
{
    private const SUCCESS_MESSAGE = 'Cảm ơn bạn đã đăng ký nhận bản tin AURA LIVING!';

    public function subscribe(SubscribeNewsletterRequest $request): RedirectResponse
    {
        if ($request->isHoneypotTripped()) {
            return back()->with('success', self::SUCCESS_MESSAGE);
        }

        $email = $request->normalizedEmail();

        try {
            NewsletterSubscriber::query()->firstOrCreate(
                ['email' => $email],
                [
                    'status' => 'subscribed',
                    'subscribed_at' => now(),
                ]
            );
        } catch (UniqueConstraintViolationException) {
            // Concurrent duplicate submissions remain idempotent and never
            // disclose whether an email address was already registered.
        }

        return back()->with('success', self::SUCCESS_MESSAGE);
    }
}
