<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AdminNewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use RuntimeException;

class OrderService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly InventoryService $inventoryService,
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Create a new Order, OrderItems, and Payment from the current session cart inside a DB transaction.
     *
     * @param  array<string, mixed>  $shippingData
     */
    public function createOrderFromCart(User $user, array $shippingData, string $paymentMethod): Order
    {
        $cart = $this->cartService->calculateTotals();
        $items = $cart['items'];

        if ($items->isEmpty()) {
            throw new RuntimeException('Your shopping cart is empty.');
        }

        $order = DB::transaction(function () use ($user, $shippingData, $paymentMethod, $cart, $items): Order {
            // Lock and validate stock for every variant in the cart before creating the order
            foreach ($items as $cartItem) {
                /** @var ProductVariant|null $lockedVariant */
                $lockedVariant = ProductVariant::query()
                    ->with(['product', 'size'])
                    ->whereKey($cartItem['variant_id'])
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $lockedVariant
                    || $lockedVariant->status !== ProductVariant::STATUS_ACTIVE
                    || ! $lockedVariant->product
                    || $lockedVariant->product->status !== Product::STATUS_ACTIVE
                ) {
                    throw new RuntimeException("Product \"{$cartItem['name']}\" is no longer available.");
                }

                if ($lockedVariant->availableQuantity() < (int) $cartItem['quantity']) {
                    throw new RuntimeException(
                        "Insufficient stock for \"{$cartItem['name']}\" (Size {$cartItem['size']}). Available: {$lockedVariant->availableQuantity()}."
                    );
                }
            }

            // Optionally save shipping address to customer's address book
            $shouldSaveAddress = ! empty($shippingData['save_address']) || $user->addresses()->count() === 0;
            if ($shouldSaveAddress && empty($shippingData['address_id'])) {
                $hasDefault = $user->addresses()->where('is_default', true)->exists();
                Address::create([
                    'user_id' => $user->id,
                    'full_name' => (string) $shippingData['shipping_name'],
                    'phone' => (string) $shippingData['shipping_phone'],
                    'address' => (string) $shippingData['shipping_address'],
                    'city' => (string) $shippingData['shipping_city'],
                    'state' => (string) $shippingData['shipping_state'],
                    'country' => (string) ($shippingData['shipping_country'] ?? 'India'),
                    'pincode' => (string) $shippingData['shipping_pincode'],
                    'is_default' => ! $hasDefault,
                ]);
            }

            $deliveryConfig = Setting::deliveryConfig();
            if ($paymentMethod === 'cod' && ! $deliveryConfig['cod_enabled']) {
                throw new RuntimeException('Cash on Delivery (COD) is currently unavailable. Please choose Online Payment.');
            }

            $codExtraCharge = $paymentMethod === 'cod' ? (float) $deliveryConfig['cod_charge'] : 0.0;
            $shippingAmount = round((float) $cart['shipping'] + $codExtraCharge, 2);
            $totalAmount = round((float) $cart['subtotal'] + $shippingAmount, 2);

            $orderNumber = $this->generateUniqueOrderNumber();

            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => $orderNumber,
                'subtotal' => $cart['subtotal'],
                'discount' => $cart['discount'],
                'shipping_amount' => $shippingAmount,
                'total_amount' => $totalAmount,
                'currency' => 'INR',
                'payment_status' => Order::PAYMENT_PENDING,
                'order_status' => $paymentMethod === 'cod' ? Order::STATUS_CONFIRMED : Order::STATUS_PENDING,
                'shipping_name' => (string) $shippingData['shipping_name'],
                'shipping_phone' => (string) $shippingData['shipping_phone'],
                'shipping_address' => (string) $shippingData['shipping_address'],
                'shipping_city' => (string) $shippingData['shipping_city'],
                'shipping_state' => (string) $shippingData['shipping_state'],
                'shipping_country' => (string) ($shippingData['shipping_country'] ?? 'India'),
                'shipping_pincode' => (string) $shippingData['shipping_pincode'],
                'placed_at' => now(),
            ]);

            foreach ($items as $cartItem) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem['product_id'],
                    'product_variant_id' => $cartItem['variant_id'],
                    'product_name' => $cartItem['name'],
                    'sku' => $cartItem['sku'],
                    'size' => (string) $cartItem['size'],
                    'quantity' => (int) $cartItem['quantity'],
                    'price' => $cartItem['price'],
                    'subtotal' => $cartItem['subtotal'],
                ]);

                if ($paymentMethod === 'cod') {
                    // Immediately deduct stock for Cash on Delivery orders
                    $this->inventoryService->decrease(
                        variantId: (int) $cartItem['variant_id'],
                        quantity: (int) $cartItem['quantity'],
                        releaseReservation: false
                    );
                } else {
                    // Reserve stock while customer completes Razorpay checkout
                    $this->inventoryService->reserve(
                        variantId: (int) $cartItem['variant_id'],
                        quantity: (int) $cartItem['quantity']
                    );
                }
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'payment_method' => $paymentMethod,
                'transaction_id' => $paymentMethod === 'cod' ? 'COD-'.$orderNumber : null,
                'amount' => $order->total_amount,
                'currency' => 'INR',
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($paymentMethod === 'razorpay') {
                $this->paymentService->createRazorpayOrder($order, $payment);
            }

            return $order->fresh(['user', 'items.product.primaryImage', 'payment']);
        });

        if ($paymentMethod === 'cod') {
            $this->cartService->clear();

            try {
                $user->notify(new OrderPlacedNotification($order));
            } catch (\Throwable) {
                // Prevent mail transport issues from interrupting checkout
            }

            $this->notifyAdminsOfNewOrder($order);
        }

        return $order;
    }

    /**
     * Convert a pending Razorpay order to Cash on Delivery (COD), deducting reserved stock and notifying Admins.
     */
    public function switchToCod(Order $order): Order
    {
        $deliveryConfig = Setting::deliveryConfig();
        if (! $deliveryConfig['cod_enabled']) {
            throw new RuntimeException('Cash on Delivery (COD) is currently unavailable.');
        }

        $updatedOrder = DB::transaction(function () use ($order, $deliveryConfig): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['user', 'items', 'payment'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                return $lockedOrder;
            }

            foreach ($lockedOrder->items as $item) {
                if ($item->product_variant_id) {
                    $this->inventoryService->decrease(
                        variantId: (int) $item->product_variant_id,
                        quantity: (int) $item->quantity,
                        releaseReservation: true
                    );
                }
            }

            $codExtraCharge = (float) $deliveryConfig['cod_charge'];
            $newShippingAmount = round((float) $lockedOrder->shipping_amount + $codExtraCharge, 2);
            $newTotalAmount = round((float) $lockedOrder->subtotal + $newShippingAmount, 2);

            $lockedOrder->update([
                'shipping_amount' => $newShippingAmount,
                'total_amount' => $newTotalAmount,
                'order_status' => Order::STATUS_CONFIRMED,
                'payment_status' => Order::PAYMENT_PENDING,
            ]);

            if ($lockedOrder->payment) {
                $lockedOrder->payment->update([
                    'payment_method' => 'cod',
                    'transaction_id' => 'COD-'.$lockedOrder->order_number,
                    'amount' => $newTotalAmount,
                    'status' => Payment::STATUS_PENDING,
                ]);
            } else {
                Payment::create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $lockedOrder->user_id,
                    'payment_method' => 'cod',
                    'transaction_id' => 'COD-'.$lockedOrder->order_number,
                    'amount' => $newTotalAmount,
                    'currency' => 'INR',
                    'status' => Payment::STATUS_PENDING,
                ]);
            }

            return $lockedOrder->fresh(['user', 'items.product.primaryImage', 'payment']);
        });

        $this->cartService->clear();

        if ($updatedOrder->user) {
            try {
                $updatedOrder->user->notify(new OrderPlacedNotification($updatedOrder));
            } catch (\Throwable) {
                // Prevent mail transport issues from interrupting checkout
            }
        }

        $this->notifyAdminsOfNewOrder($updatedOrder);

        return $updatedOrder;
    }

    /**
     * Send an AdminNewOrderNotification (database + mail) to all active Admin users
     * as well as the configured store admin order notification email.
     */
    public function notifyAdminsOfNewOrder(Order $order): void
    {
        $admins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('status', User::STATUS_ACTIVE)
            ->get();

        if ($admins->isNotEmpty()) {
            try {
                Notification::send(
                    $admins,
                    new AdminNewOrderNotification($order)
                );
            } catch (\Throwable) {
                // Do not interrupt checkout if admin user mail delivery fails
            }
        }

        $adminOrderEmail = Setting::deliveryConfig()['admin_order_email'] ?? '';
        $adminEmails = $admins->pluck('email')->map(fn (string $email): string => strtolower(trim($email)))->all();

        if ($adminOrderEmail !== '' && filter_var($adminOrderEmail, FILTER_VALIDATE_EMAIL) && ! in_array(strtolower($adminOrderEmail), $adminEmails, true)) {
            try {
                Notification::route('mail', $adminOrderEmail)
                    ->notify(new AdminNewOrderNotification($order));
            } catch (\Throwable) {
                // Do not interrupt checkout if external mail transport fails
            }
        }
    }

    /**
     * Cancel a customer order if it is still pending or confirmed, restoring deducted or reserved stock.
     */
    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['items', 'payment'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->order_status === Order::STATUS_CANCELLED) {
                throw new RuntimeException('This order has already been cancelled.');
            }

            if (! in_array($lockedOrder->order_status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true)) {
                throw new RuntimeException("Orders in \"{$lockedOrder->order_status}\" status can no longer be cancelled online.");
            }

            $wasStockDeducted = $lockedOrder->payment_status === Order::PAYMENT_PAID
                || $lockedOrder->payment?->payment_method === 'cod';

            if ($wasStockDeducted) {
                $this->inventoryService->restoreForOrder($lockedOrder);
            } else {
                // Release reserved stock for unpaid Razorpay orders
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

            $newPaymentStatus = $lockedOrder->payment_status === Order::PAYMENT_PAID
                ? Order::PAYMENT_REFUNDED
                : Order::PAYMENT_FAILED;

            if ($lockedOrder->payment) {
                $lockedOrder->payment->update([
                    'status' => $newPaymentStatus === Order::PAYMENT_REFUNDED
                        ? Payment::STATUS_REFUNDED
                        : Payment::STATUS_FAILED,
                ]);
            }

            $lockedOrder->update([
                'order_status' => Order::STATUS_CANCELLED,
                'payment_status' => $newPaymentStatus,
            ]);

            return $lockedOrder->fresh(['items.product.primaryImage', 'payment']);
        });
    }

    /**
     * Generate a unique human-readable order number (e.g. ORD-20261008-4829).
     */
    private function generateUniqueOrderNumber(): string
    {
        do {
            $candidate = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
