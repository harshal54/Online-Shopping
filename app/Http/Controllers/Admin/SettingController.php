<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function editDelivery(): View
    {
        $deliveryConfig = Setting::deliveryConfig();

        return view('admin.settings.delivery', [
            'deliveryConfig' => $deliveryConfig,
        ]);
    }

    public function updateDelivery(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_charge' => ['required', 'numeric', 'min:0', 'max:5000'],
            'free_shipping_threshold' => ['required', 'numeric', 'min:0', 'max:100000'],
            'cod_enabled' => ['nullable', 'boolean'],
            'cod_charge' => ['required', 'numeric', 'min:0', 'max:2000'],
            'admin_order_email' => ['nullable', 'email', 'max:255'],
        ]);

        Setting::setValue('delivery_charge', number_format((float) $validated['delivery_charge'], 2, '.', ''));
        Setting::setValue('free_shipping_threshold', number_format((float) $validated['free_shipping_threshold'], 2, '.', ''));
        Setting::setValue('cod_enabled', $request->boolean('cod_enabled') ? '1' : '0');
        Setting::setValue('cod_charge', number_format((float) $validated['cod_charge'], 2, '.', ''));

        if (! empty($validated['admin_order_email'])) {
            Setting::setValue('admin_order_email', trim((string) $validated['admin_order_email']));
        }

        return redirect()
            ->route('admin.settings.delivery')
            ->with('success', 'Delivery charges, COD, and Admin order notification email updated successfully.');
    }
}
