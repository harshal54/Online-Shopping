@extends('admin.layouts.app')

@section('title', 'Sizes Management')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <!-- Add Size Form -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs h-fit">
        <h2 class="text-base font-bold text-gray-900">Add Shoe / Slipper Size</h2>
        <p class="mt-1 text-xs text-gray-500">Define standard UK/India shoe sizes (e.g., 6, 7, 8, 9, 10, 11, 12).</p>

        <form action="{{ route('admin.sizes.store') }}" method="POST" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Size Label *</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    placeholder="e.g. 11"
                    class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Status *</label>
                <select id="status" name="status" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none">
                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                </select>
            </div>

            <button type="submit" class="w-full rounded-lg bg-admin px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                + Add Size
            </button>
        </form>
    </div>

    <!-- Sizes Table -->
    <div class="lg:col-span-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Size</th>
                        <th class="px-5 py-3.5 font-semibold">Products Assigned</th>
                        <th class="px-5 py-3.5 font-semibold">Total Stock Units</th>
                        <th class="px-5 py-3.5 font-semibold">Status</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($sizes as $size)
                        <tr class="hover:bg-gray-50/70">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 font-bold text-gray-900">
                                    {{ $size->name }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-700">{{ $size->variants_count }} variants</td>
                            <td class="px-5 py-3.5 font-semibold text-gray-900">{{ number_format((int) ($size->variants_sum_quantity ?? 0)) }}</td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :status="$size->status" />
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.sizes.edit', $size) }}" class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-admin hover:bg-blue-100">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.sizes.destroy', $size) }}" method="POST" data-confirm="Delete size '{{ $size->name }}'?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-100">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400">No sizes configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

