@extends('admin.layouts.app')

@section('title', 'Edit Size')

@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-4">
        <a href="{{ route('admin.sizes.index') }}" class="text-xs font-semibold text-admin hover:underline">&larr; Back to Sizes</a>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h2 class="text-lg font-bold text-gray-900">Edit Size: {{ $size->name }}</h2>

        <form action="{{ route('admin.sizes.update', $size) }}" method="POST" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Size Label *</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $size->name) }}"
                    required
                    class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Status *</label>
                <select id="status" name="status" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none">
                    <option value="active" @selected(old('status', $size->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $size->status) === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <a href="{{ route('admin.sizes.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="rounded-lg bg-admin px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Update Size
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

