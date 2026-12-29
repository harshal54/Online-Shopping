@extends('admin.layouts.app')

@section('title', 'Edit Category')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="mb-4">
        <a href="{{ route('admin.categories.index') }}" class="text-xs font-semibold text-admin hover:underline">&larr; Back to Categories</a>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h2 class="text-lg font-bold text-gray-900">Edit Category: {{ $category->name }}</h2>

        <form action="{{ route('admin.categories.update', $category) }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Category Name *</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $category->name) }}"
                    required
                    class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                >{{ old('description', $category->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Current Image</label>
                <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="mt-2 h-20 w-28 rounded-lg object-cover border border-gray-200">
                <input
                    id="image"
                    type="file"
                    name="image"
                    accept="image/*"
                    class="mt-2 block w-full text-sm text-gray-600 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-admin hover:file:bg-blue-100"
                >
                @error('image')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Status *</label>
                <select id="status" name="status" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none">
                    <option value="active" @selected(old('status', $category->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $category->status) === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="rounded-lg bg-admin px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Update Category
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

