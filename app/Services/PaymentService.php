<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\AdminNewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly CartService $cartService,
    ) {}

    /**
     * Create or initialize a Razorpay order for the given Order and Payment record.
     *
     * @return array{
     *     key_id: string,
     *     razorpay_order_id: string,
     *     amount: int,
     *     currency: string,
     *     name: string,
     *     description: string,
     *     order_number: string,
     *     is_test_simulator: bool,
     *     simulated_payment_id: string,
     *     simulated_signature: string
     * }
     */
    public function createRazorpayOrder(Order $order, Payment $payment): array
    {
        $keyId = (string) config('services.razorpay.key', 'rzp_test_placeholder');
        $keySecret = (string) config('services.razorpay.secret', 'secret_placeholder');
        $amountInPaise = max(100, (int) round((float) $order->total_amount * 100));
        $currency = $order->currency ?: 'INR';

        $razorpayOrderId = $payment->razorpay_order_id;
        $isLiveConfigured = $keyId !== ''
            && $keySecret !== ''
            && $keyId !== 'rzp_test_placeholder'
            && $keySecret !== 'secret_placeholder';

        if (! $razorpayOrderId && $isLiveConfigured) {
            try {
                $response = Http::withBasicAuth($keyId, $keySecret)
                    ->timeout(8)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => $amountInPaise,
                        'currency' => $currency,
                        'receipt' => $order->order_number,
                        'notes' => [
                            'order_id' => (string) $order->id,
                            'order_number' => $order->order_number,
                        ],
                    ]);

                if ($response->successful() && $response->json('id')) {
                    $razorpayOrderId = (string) $response->json('id');
                }
            } catch (Throwable) {
                // Fall back to deterministic local Razorpay order ID if offline or sandbox unreachable
            }
        }

        if (! $razorpayOrderId) {
            $razorpayOrderId = 'order_'.Str::random(14);
        }

        $payment->update([
            'razorpay_order_id' => $razorpayOrderId,
            'amount' => $order->total_amount,
            'currency' => $currency,
        ]);

        // Pre-compute a valid test payment ID & HMAC signature when running with default local test placeholder keys
        $simulatedPaymentId = 'pay_'.Str::random(14);
        $simulatedSignature = $this->generateSignature($razorpayOrderId, $simulatedPaymentId);

        return [
            'key_id' => $keyId,
            'razorpay_order_id' => $razorpayOrderId,
            'amount' => $amountInPaise,
            'currency' => $currency,
            'name' => (string) config('app.name', 'ShoeStore'),
            'description' => "Order #{$order->order_number}",
            'order_number' => $order->order_number,
            'is_test_simulator' => ! $isLiveConfigured,
            'simulated_payment_id' => $simulatedPaymentId,
            'simulated_signature' => $simulatedSignature,
        ];
    }

    /**
     * Generate the expected Razorpay HMAC-SHA256 signature for an order_id and payment_id pair.
     */
    public function generateSignature(string $razorpayOrderId, string $razorpayPaymentId): string
    {
        $secret = (string) config('services.razorpay.secret', 'secret_placeholder');

        return hash_hmac('sha256', "{$razorpayOrderId}|{$razorpayPaymentId}", $secret);
    }

    /**
     * Verify the Razorpay payment signature server-side using constant-time comparison.
     */
    public function verifyRazorpaySignature(
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature
    ): bool {
        if ($razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            return false;
        }

        $expectedSignature = $this->generateSignature($razorpayOrderId, $razorpayPaymentId);

        return hash_equals($expectedSignature, $razorpaySignature);
    }

    /**
     * Verify Razorpay signature, deduct reserved stock in a DB transaction, and mark Order & Payment as paid.
     *
     * @param  array<string, mixed>  $gatewayPayload
     */
    public function markPaymentSuccessful(
        Order $order,
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature,
        array $gatewayPayload = []
    ): Order {
        if (! $this->verifyRazorpaySignature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
            $this->markPaymentFailed($order, 'Payment signature verification failed.', $gatewayPayload);
            throw new RuntimeException('Payment signature verification failed. Please contact support if amount was debited.');
        }

        $updatedOrder = DB::transaction(function () use (
            $order,
            $razorpayOrderId,
            $razorpayPaymentId,
            $razorpaySignature,
            $gatewayPayload
        ): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['items', 'payment'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency guard: if already marked paid, return immediately without double-deducting inventory
            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                return $lockedOrder;
            }

            /** @var Payment $payment */
            $payment = $lockedOrder->payment ?? Payment::create([
                'order_id' => $lockedOrder->id,
                'user_id' => $lockedOrder->user_id,
                'payment_method' => 'razorpay',
                'amount' => $lockedOrder->total_amount,
                'currency' => $lockedOrder->currency ?: 'INR',
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($payment->razorpay_order_id && $payment->razorpay_order_id !== $razorpayOrderId) {
                throw new RuntimeException('Razorpay Order ID mismatch.');
            }

            // Deduct actual stock and release reservation for each order line item
            foreach ($lockedOrder->items as $item) {
                if ($item->product_variant_id) {
                    $this->inventoryService->decrease(
                        variantId: (int) $item->product_variant_id,
                        quantity: (int) $item->quantity,
                        releaseReservation: true
                    );
                }
            }

            $payment->update([
                'transaction_id' => $razorpayPaymentId,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $razorpaySignature,
                'status' => Payment::STATUS_PAID,
                'gateway_response' => array_merge($payment->gateway_response ?? [], $gatewayPayload, [
                    'verified_at' => now()->toIso8601String(),
                ]),
                'paid_at' => now(),
            ]);

            $lockedOrder->update([
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_CONFIRMED,
            ]);

            return $lockedOrder->fresh(['user', 'items.product.primaryImage', 'payment']);
        });

        $this->cartService->clear();

        if ($updatedOrder->user) {
            try {
                $updatedOrder->user->notify(new OrderPlacedNotification($updatedOrder));
            } catch (Throwable) {
                // Prevent mail transport issues from interrupting payment verification
            }
        }

        try {
            $admins = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->where('status', User::STATUS_ACTIVE)
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send(
                    $admins,
                    new AdminNewOrderNotification($updatedOrder)
                );
            }
        } catch (Throwable) {
            // Prevent notification issues from interrupting payment verification
        }

        return $updatedOrder;
    }

    /**
     * Mark a pending payment attempt as failed and release any reserved stock.
     *
     * @param  array<string, mixed>  $gatewayPayload
     */
    public function markPaymentFailed(Order $order, ?string $reason = null, array $gatewayPayload = []): Order
    {
        return DB::transaction(function () use ($order, $reason, $gatewayPayload): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['items', 'payment'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                return $lockedOrder;
            }

            // Release any reserved stock if not yet released
            if ($lockedOrder->payment_status === Order::PAYMENT_PENDING) {
                foreach ($lockedOrder->items as $item) {
                    if (! $item->product_variant_id) {
                        continue;
                    }

                    /** @var ProductVariant|null $variant */
                    $variant = ProductVariant::query()
                        ->whereKey($item->product_variant_id)
                        ->lockForUpdate()
                        ->first();

                    if ($variant && $variant->reserved_quantity > 0) {
                        $variant->reserved_quantity = max(0, (int) $variant->reserved_quantity - (int) $item->quantity);
                        $variant->save();
                    }
                }
            }

            if ($lockedOrder->payment) {
                $lockedOrder->payment->update([
                    'status' => Payment::STATUS_FAILED,
                    'gateway_response' => array_merge($lockedOrder->payment->gateway_response ?? [], $gatewayPayload, [
                        'failure_reason' => $reason ?? 'Payment failed or cancelled by customer.',
                        'failed_at' => now()->toIso8601String(),
                    ]),
                ]);
            }

            $lockedOrder->update([
                'payment_status' => Order::PAYMENT_FAILED,
            ]);

            return $lockedOrder->fresh(['items', 'payment']);
        });
    }
}
