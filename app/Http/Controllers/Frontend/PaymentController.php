<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly OrderService $orderService,
    ) {}

    /**
     * Display the Razorpay payment screen for a pending order.
     */
    public function show(Request $request, Order $order): View|RedirectResponse
    {
        Gate::authorize('view', $order);

        if ($order->payment_status === Order::PAYMENT_PAID) {
            return redirect()->route('checkout.confirmation', $order->order_number);
        }

        if ($order->order_status === Order::STATUS_CANCELLED) {
            return redirect()->route('cart.index')
                ->with('error', 'This order has been cancelled.');
        }

        $order->loadMissing(['items.product.primaryImage', 'payment']);

        $payment = $order->payment ?? Payment::create([
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'payment_method' => 'razorpay',
            'amount' => $order->total_amount,
            'currency' => $order->currency ?: 'INR',
            'status' => Payment::STATUS_PENDING,
        ]);

        $razorpayConfig = $this->paymentService->createRazorpayOrder($order, $payment);

        return view('checkout.payment', [
            'order' => $order,
            'payment' => $payment,
            'razorpayConfig' => $razorpayConfig,
        ]);
    }

    /**
     * Verify Razorpay signature server-side, deduct inventory, and complete order payment.
     */
    public function verify(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $order);

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        try {
            $verifiedOrder = $this->paymentService->markPaymentSuccessful(
                order: $order,
                razorpayOrderId: (string) $validated['razorpay_order_id'],
                razorpayPaymentId: (string) $validated['razorpay_payment_id'],
                razorpaySignature: (string) $validated['razorpay_signature'],
                gatewayPayload: $request->only(['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature']),
            );
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()->route('payment.checkout', $order->order_number)
                ->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect_url' => route('checkout.confirmation', $verifiedOrder->order_number),
                'message' => 'Payment verified successfully!',
            ]);
        }

        return redirect()->route('checkout.confirmation', $verifiedOrder->order_number)
            ->with('success', "Payment successful! Order #{$verifiedOrder->order_number} is confirmed.");
    }

    /**
     * Record a failed or cancelled Razorpay payment attempt and release reserved stock.
     */
    public function failed(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $order);

        $reason = $request->string('reason', 'Payment was cancelled or failed at the gateway.')->value();

        $this->paymentService->markPaymentFailed(
            order: $order,
            reason: $reason,
            gatewayPayload: $request->all(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $reason,
            ]);
        }

        return redirect()->route('payment.checkout', $order->order_number)
            ->with('error', $reason.' You can retry payment below.');
    }

    /**
     * Switch a pending Razorpay order to Cash on Delivery (COD) and confirm immediately.
     */
    public function switchToCod(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

        try {
            $codOrder = $this->orderService->switchToCod($order);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('checkout.confirmation', $codOrder->order_number)
            ->with('success', "Order #{$codOrder->order_number} confirmed with Cash on Delivery!");
    }
}
