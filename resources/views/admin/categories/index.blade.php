@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
    <form action="{{ route('admin.categories.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search categories..."
            class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none"
        >
        <select name="status" class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            Filter
        </button>
    </form>

    <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-admin px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
        <span>+ Add Category</span>
    </a>
</div>

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Image</th>
                    <th class="px-5 py-3.5 font-semibold">Name</th>
                    <th class="px-5 py-3.5 font-semibold">Slug</th>
                    <th class="px-5 py-3.5 font-semibold">Products</th>
                    <th class="px-5 py-3.5 font-semibold">Status</th>
                    <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($categories as $category)
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-5 py-3.5">
                            <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="h-11 w-14 rounded-lg object-cover border border-gray-200">
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-gray-900">{{ $category->name }}</td>
                        <td class="px-5 py-3.5 text-xs font-mono text-gray-500">{{ $category->slug }}</td>
                        <td class="px-5 py-3.5 font-medium text-gray-700">{{ $category->products_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$category->status" />
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-admin hover:bg-blue-100">
                                    Edit
                                </a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" data-confirm="Delete category '{{ $category->name }}'?">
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
                        <td colspan="6" class="px-5 py-8 text-center text-sm text-gray-400">No categories found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($categories->hasPages())
        <div class="border-t border-gray-100 px-5 py-3">
            {{ $categories->links() }}
        </div>
    @endif
</div>
@endsection

