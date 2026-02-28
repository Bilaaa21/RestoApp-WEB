@extends('layouts.app')
@section('title', 'Menu Management')
@section('page-title', 'Menu Management')

@section('content')
{{-- Add Menu Form --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-slate-800 mb-4">Add New Menu</h3>
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
        @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
    </div>
    @endif
    <form action="{{ route('owner.menus.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Category</label>
                <select name="kategori_id" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    <option value="">Select category</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Menu Name</label>
                <input type="text" name="nama_menu" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500" placeholder="e.g. Nasi Goreng">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Price (Rp)</label>
                <input type="number" name="harga" required min="0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500" placeholder="25000">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                    Add Menu
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Menu List --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h3 class="text-lg font-semibold text-slate-800">All Menu Items ({{ $menus->count() }})</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Menu Name</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Category</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Price</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
                    <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($menus as $menu)
                <tr class="hover:bg-slate-50 transition" id="row-{{ $menu->id }}">
                    {{-- View Mode --}}
                    <td class="px-6 py-4 text-sm text-slate-800 font-medium view-mode-{{ $menu->id }}">{{ $menu->nama_menu }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600 view-mode-{{ $menu->id }}">
                        <span class="bg-indigo-50 text-indigo-700 px-2 py-1 rounded-md text-xs font-medium">{{ $menu->kategori->nama_kategori ?? '-' }}</span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-800 view-mode-{{ $menu->id }}">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                    <td class="px-6 py-4 text-sm view-mode-{{ $menu->id }}">
                        @if($menu->aktif)
                        <span class="bg-emerald-50 text-emerald-700 px-2 py-1 rounded-md text-xs font-medium">Active</span>
                        @else
                        <span class="bg-red-50 text-red-700 px-2 py-1 rounded-md text-xs font-medium">Inactive</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right view-mode-{{ $menu->id }}">
                        <button onclick="toggleEdit({{ $menu->id }})" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium mr-3">Edit</button>
                        <form action="{{ route('owner.menus.delete', $menu->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this menu?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
                        </form>
                    </td>

                    {{-- Edit Mode (hidden by default) --}}
                    <td colspan="5" class="px-6 py-4 hidden edit-mode-{{ $menu->id }}">
                        <form action="{{ route('owner.menus.update', $menu->id) }}" method="POST" class="flex items-center gap-3">
                            @csrf @method('PUT')
                            <select name="kategori_id" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ $menu->kategori_id == $cat->id ? 'selected' : '' }}>{{ $cat->nama_kategori }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="nama_menu" value="{{ $menu->nama_menu }}" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm flex-1">
                            <input type="number" name="harga" value="{{ $menu->harga }}" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-32">
                            <label class="flex items-center gap-1 text-sm text-slate-600">
                                <input type="checkbox" name="aktif" value="1" {{ $menu->aktif ? 'checked' : '' }} class="rounded">
                                Active
                            </label>
                            <button type="submit" class="bg-indigo-600 text-white px-3 py-2 rounded-lg text-sm">Save</button>
                            <button type="button" onclick="toggleEdit({{ $menu->id }})" class="text-slate-500 hover:text-slate-700 text-sm">Cancel</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center text-slate-400">No menu items yet. Add one above.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleEdit(id) {
    document.querySelectorAll(`.view-mode-${id}`).forEach(el => el.classList.toggle('hidden'));
    document.querySelectorAll(`.edit-mode-${id}`).forEach(el => el.classList.toggle('hidden'));
}
</script>
@endsection
