<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSizeRequest;
use App\Http\Requests\Admin\UpdateSizeRequest;
use App\Models\Size;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SizeController extends Controller
{
    /**
     * Display a listing of sizes.
     */
    public function index(): View
    {
        $sizes = Size::query()
            ->withCount('variants')
            ->withSum('variants', 'quantity')
            ->orderByRaw('CAST(name AS UNSIGNED), name')
            ->get();

        return view('admin.sizes.index', [
            'sizes' => $sizes,
        ]);
    }

    /**
     * Store a newly created size in storage.
     */
    public function store(StoreSizeRequest $request): RedirectResponse
    {
        Size::create($request->validated());

        return redirect()->route('admin.sizes.index')
            ->with('success', 'Size added successfully.');
    }

    /**
     * Show the form for editing the specified size.
     */
    public function edit(Size $size): View
    {
        return view('admin.sizes.edit', [
            'size' => $size,
        ]);
    }

    /**
     * Update the specified size in storage.
     */
    public function update(UpdateSizeRequest $request, Size $size): RedirectResponse
    {
        $size->update($request->validated());

        return redirect()->route('admin.sizes.index')
            ->with('success', 'Size updated successfully.');
    }

    /**
     * Remove the specified size from storage.
     */
    public function destroy(Size $size): RedirectResponse
    {
        if ($size->variants()->exists()) {
            return back()->with('error', 'Cannot delete a size that is assigned to product inventory.');
        }

        $size->delete();

        return redirect()->route('admin.sizes.index')
            ->with('success', 'Size deleted successfully.');
    }
}
