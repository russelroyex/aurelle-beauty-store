<?php

namespace App\Services\Payments;

use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cards a signed-in customer saved when paying by card (My account → Payment methods).
 * The cards stay at Stripe; only the Stripe customer id is kept on the account. A card is only
 * ever listed or removed after checking it belongs to that customer.
 */
class StripeCards
{
    private const API = 'https://api.stripe.com/v1';

    public function enabled(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /** The customer's Stripe customer id, created on first use. */
    public function customerFor(User $user): string
    {
        if ($user->stripe_customer_id) {
            return $user->stripe_customer_id;
        }
        $response = $this->client()->asForm()->post(self::API.'/customers', [
            'email' => $user->email, 'name' => $user->name, 'metadata' => ['user_id' => $user->id],
        ]);
        if ($response->failed() || ! $response->json('id')) {
            throw new RuntimeException('Stripe customer could not be created: '.$response->json('error.message', $response->status()));
        }
        $user->forceFill(['stripe_customer_id' => (string) $response->json('id')])->save();

        return $user->stripe_customer_id;
    }

    /** @return list<array{id: string, brand: string, last4: string, exp: string, expired: bool}> */
    public function list(User $user): array
    {
        if (! $this->enabled() || ! $user->stripe_customer_id) {
            return [];
        }
        $response = $this->client()->get(self::API.'/customers/'.rawurlencode($user->stripe_customer_id).'/payment_methods', ['type' => 'card', 'limit' => 20]);
        if ($response->failed()) {
            report(new RuntimeException('Stripe cards could not be listed: '.$response->status()));

            return [];
        }

        return collect($response->json('data') ?? [])->map(fn ($pm) => [
            'id' => (string) $pm['id'],
            'brand' => (string) ($pm['card']['brand'] ?? 'card'),
            'last4' => (string) ($pm['card']['last4'] ?? '••••'),
            'exp' => sprintf('%02d/%02d', $pm['card']['exp_month'] ?? 0, ($pm['card']['exp_year'] ?? 0) % 100),
            'expired' => now()->startOfMonth()->gt(\Illuminate\Support\Carbon::create((int) ($pm['card']['exp_year'] ?? 2000), (int) ($pm['card']['exp_month'] ?? 1))->endOfMonth()),
        ])->values()->all();
    }

    /** Remove a card, but only one that belongs to this customer. */
    public function remove(User $user, string $paymentMethodId): bool
    {
        if (! $this->enabled() || ! $user->stripe_customer_id) {
            return false;
        }
        $pm = $this->client()->get(self::API.'/payment_methods/'.rawurlencode($paymentMethodId));
        if ($pm->failed() || $pm->json('customer') !== $user->stripe_customer_id) {
            return false;
        }

        return $this->client()->asForm()->post(self::API.'/payment_methods/'.rawurlencode($paymentMethodId).'/detach')->successful();
    }

    private function client(): PendingRequest
    {
        return Http::withBasicAuth((string) config('services.stripe.secret'), '')->withHeaders(['Stripe-Version' => '2024-06-20'])->timeout(20);
    }
}
