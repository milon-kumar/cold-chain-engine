<?php

namespace App\Jobs;


use App\Models\Tenant;
use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Throwable;

class SendWebhookJob implements ShouldQueue
{
      use Queueable;
      
    public int $tries = 6;

    // সেকেন্ডে: ১, ২, ৪, ৮, ১৬ মিনিট
    public function backoff(): array
    {
        return [60, 120, 240, 480, 960];
    }

    public function __construct(
        public int $tenantId,
        public int $deliveryId,
    ) {
        $this->onQueue('webhooks');
    }

    public function handle(): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (! $tenant) {
            return;
        }

        app()->instance('tenant', $tenant);

        try {
            $this->send();
        } finally {
            app()->forgetInstance('tenant');
        }
    }

    private function send(): void
    {
        $delivery = WebhookDelivery::with('endpoint')->find($this->deliveryId);

        if (! $delivery || $delivery->status === 'success') {
            return;
        }

        $endpoint = $delivery->endpoint;

        if (! $endpoint || ! $endpoint->is_active) {
            $delivery->update(['status' => 'failed', 'response_body' => 'Endpoint inactive or deleted', 'next_retry_at' => null]);
            return;
        }

        // এই job-এর retry শেষ হলে যেন নিজে নিজে আবার না আসে, তাই attempt আমরা নিজে গুনছি
        $delivery->increment('attempt');

        // SSRF: পাঠানোর ঠিক আগে আবার চেক। এটা retry করে লাভ নেই, তাই সরাসরি failed
        // if (! UrlGuard::isSafe($endpoint->url)) {
        //     $delivery->update([
        //         'status' => 'failed',
        //         'response_body' => 'Blocked: URL resolves to a private or reserved address',
        //         'next_retry_at' => null,
        //     ]);
        //     return;
        // }

        // JSON একবারই বানাই, signature আর body হুবহু একই বাইটের হতে হবে
        $body = json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', $body, $endpoint->secret);

        try {
            $response = Http::timeout(5)
                ->connectTimeout(5)
                ->withoutRedirecting()   // redirect দিয়ে private IP-তে ঘুরিয়ে SSRF করা আটকাতে
                ->withHeaders([
                    'Content-Type'    => 'application/json',
                    'X-Signature'     => $signature,
                    'X-Event-Id'      => $delivery->event_id,
                    'X-Event-Type'    => $delivery->event_type,
                ])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);

            $code = $response->status();
            $responseBody = mb_substr((string) $response->body(), 0, 1000);

            if ($response->successful()) {
                $delivery->update([
                    'status' => 'success',
                    'response_code' => $code,
                    'response_body' => $responseBody,
                    'next_retry_at' => null,
                ]);
                return;
            }

            $this->recordFailure($delivery, $code, $responseBody);
        } catch (Throwable $e) {
            // timeout, connection refused, DNS ব্যর্থ ইত্যাদি
            $this->recordFailure($delivery, null, mb_substr($e->getMessage(), 0, 1000));
        }
    }

    private function recordFailure(WebhookDelivery $delivery, ?int $code, string $message): void
    {
        $backoff = $this->backoff();
        $isLastTry = $this->attempts() >= $this->tries;

        $delivery->update([
            'status'        => $isLastTry ? 'failed' : 'pending',
            'response_code' => $code,
            'response_body' => $message,
            'next_retry_at' => $isLastTry
                ? null
                : now()->addSeconds($backoff[min($this->attempts() - 1, count($backoff) - 1)]),
        ]);

        if (! $isLastTry) {
            // exception ছুড়লে Laravel backoff() অনুযায়ী job আবার queue-তে দেয়
            throw new \RuntimeException("Webhook delivery failed (attempt {$this->attempts()})");
        }
    }
}
