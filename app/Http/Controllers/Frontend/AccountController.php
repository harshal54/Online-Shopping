<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreAddressRequest;
use App\Http\Requests\Frontend\UpdatePasswordRequest;
use App\Http\Requests\Frontend\UpdateProfileRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Display the customer account overview dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $recentOrders = $user->orders()
            ->with(['items.product.primaryImage', 'payment'])
            ->latest('placed_at')
            ->latest('id')
            ->limit(5)
            ->get();

        $defaultAddress = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();

        return view('frontend.account.index', [
            'user' => $user,
            'recentOrders' => $recentOrders,
            'defaultAddress' => $defaultAddress,
            'ordersCount' => $user->orders()->count(),
            'wishlistCount' => $user->wishlists()->count(),
            'addressesCount' => $user->addresses()->count(),
        ]);
    }

    /**
     * Show the customer profile and password management page.
     */
    public function profile(Request $request): View
    {
        return view('frontend.account.profile', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the customer's profile information (name, email, phone).
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Your profile details have been updated.');
    }

    /**
     * Update the customer's account password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->update([
            'password' => Hash::make((string) $validated['password']),
        ]);

        return back()->with('success', 'Your password has been changed successfully.');
    }

    /**
     * Display the customer's saved delivery addresses.
     */
    public function addresses(Request $request): View
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return view('frontend.account.addresses', [
            'addresses' => $addresses,
            'user' => $request->user(),
        ]);
    }

    /**
     * Store a new delivery address for the customer.
     */
    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $isFirstAddress = $user->addresses()->count() === 0;
            $makeDefault = $isFirstAddress || ! empty($validated['is_default']);

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            Address::create([
                'user_id' => $user->id,
                'full_name' => (string) $validated['full_name'],
                'phone' => (string) $validated['phone'],
                'address' => (string) $validated['address'],
                'city' => (string) $validated['city'],
                'state' => (string) $validated['state'],
                'pincode' => (string) $validated['pincode'],
                'country' => (string) ($validated['country'] ?? 'India'),
                'is_default' => $makeDefault,
            ]);
        });

        return back()->with('success', 'Delivery address saved to your address book.');
    }

    /**
     * Update an existing delivery address owned by the customer.
     */
    public function updateAddress(StoreAddressRequest $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        if ((int) $address->user_id !== (int) $user->id) {
            abort(403);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($user, $address, $validated): void {
            $makeDefault = ! empty($validated['is_default']);

            if ($makeDefault) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update([
                'full_name' => (string) $validated['full_name'],
                'phone' => (string) $validated['phone'],
                'address' => (string) $validated['address'],
                'city' => (string) $validated['city'],
                'state' => (string) $validated['state'],
                'pincode' => (string) $validated['pincode'],
                'country' => (string) ($validated['country'] ?? 'India'),
                'is_default' => $makeDefault ? true : $address->is_default,
            ]);
        });

        return back()->with('success', 'Delivery address updated.');
    }

    /**
     * Mark an address as the customer's default shipping address.
     */
    public function setDefaultAddress(Request $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        if ((int) $address->user_id !== (int) $user->id) {
            abort(403);
        }

        DB::transaction(function () use ($user, $address): void {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Default shipping address updated.');
    }

    /**
     * Delete a delivery address owned by the customer.
     */
    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        if ((int) $address->user_id !== (int) $user->id) {
            abort(403);
        }

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $nextAddress = $user->addresses()->latest('id')->first();
            $nextAddress?->update(['is_default' => true]);
        }

        return back()->with('success', 'Delivery address removed.');
    }
}
