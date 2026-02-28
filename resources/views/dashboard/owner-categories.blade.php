@extends('layouts.app')
@section('title', 'Category Management')
@section('page-title', 'Category Management')

@section('content')
{{-- Add Category --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-slate-800 mb-4">Add New Category</h3>
    <form action="{{ route('owner.categories.store') }}" method="POST" class="flex gap-4">
        @csrf
        <input type="text" name="nama_kategori" required placeholder="Category name" class="flex-1 border border-slate-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Add</button>
    </form>
</div>

{{-- Categories List --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h3 class="text-lg font-semibold text-slate-800">All Categories ({{ $categories->count() }})</h3>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($categories as $cat)
        <div class="px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition" id="cat-{{ $cat->id }}">
            {{-- View --}}
            <div class="flex items-center gap-4 view-cat-{{ $cat->id }}">
                <div class="w-10 h-10 rounded-lg bg-purple-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-slate-800">{{ $cat->nama_kategori }}</p>
                    <p class="text-xs text-slate-400">{{ $cat->menu_count }} menu items</p>
                </div>
            </div>

            <div class="flex items-center gap-2 view-cat-{{ $cat->id }}">
                <button onclick="toggleEditCat({{ $cat->id }})" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">Edit</button>
                @if($cat->menu_count == 0)
                <form action="{{ route('owner.categories.delete', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this category?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
                </form>
                @else
                <span class="text-xs text-slate-400" title="Cannot delete: has menu items">🔒</span>
                @endif
            </div>

            {{-- Edit --}}
            <form action="{{ route('owner.categories.update', $cat->id) }}" method="POST" class="hidden edit-cat-{{ $cat->id }} flex items-center gap-3 w-full">
                @csrf @method('PUT')
                <input type="text" name="nama_kategori" value="{{ $cat->nama_kategori }}" required class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-sm">
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm">Save</button>
                <button type="button" onclick="toggleEditCat({{ $cat->id }})" class="text-slate-500 text-sm">Cancel</button>
            </form>
        </div>
        @empty
        <div class="px-6 py-12 text-center text-slate-400">No categories yet.</div>
        @endforelse
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleEditCat(id) {
    document.querySelectorAll(`.view-cat-${id}`).forEach(el => el.classList.toggle('hidden'));
    document.querySelectorAll(`.edit-cat-${id}`).forEach(el => el.classList.toggle('hidden'));
}
</script>
@endsection
