@extends('layouts.app')
@section('title', 'Staff Management')
@section('page-title', 'Staff Management')

@section('content')
{{-- Add Staff Form --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-slate-800 mb-4">Add New Staff</h3>
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
        @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
    </div>
    @endif
    <form action="{{ route('owner.staff.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Name</label>
                <input type="text" name="nama" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500" placeholder="Full name">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Role</label>
                <select name="jabatan" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    <option value="chef">Chef</option>
                    <option value="kasir">Cashier</option>
                    <option value="pelayan">Waiter</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Email</label>
                <input type="email" name="email" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500" placeholder="email@example.com">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Password</label>
                <input type="password" name="password" required minlength="6" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500" placeholder="Min 6 chars">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition">Add Staff</button>
            </div>
        </div>
    </form>
</div>

{{-- Staff List --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h3 class="text-lg font-semibold text-slate-800">All Staff ({{ $staffList->count() }})</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Name</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Role</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Email</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
                    <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($staffList as $staff)
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-6 py-4 view-staff-{{ $staff->id }}">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-slate-200 flex items-center justify-center text-sm font-bold text-slate-600">
                                {{ strtoupper(substr($staff->nama, 0, 1)) }}
                            </div>
                            <span class="text-sm font-medium text-slate-800">{{ $staff->nama }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm view-staff-{{ $staff->id }}">
                        @php
                        $roleColors = [
                            'owner' => 'bg-red-50 text-red-700',
                            'chef' => 'bg-amber-50 text-amber-700',
                            'kasir' => 'bg-blue-50 text-blue-700',
                            'pelayan' => 'bg-emerald-50 text-emerald-700',
                        ];
                        @endphp
                        <span class="{{ $roleColors[$staff->jabatan] ?? 'bg-slate-50 text-slate-700' }} px-2 py-1 rounded-md text-xs font-medium capitalize">{{ $staff->jabatan }}</span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-600 view-staff-{{ $staff->id }}">{{ $staff->user->email ?? '-' }}</td>
                    <td class="px-6 py-4 text-sm view-staff-{{ $staff->id }}">
                        @if($staff->aktif)
                        <span class="bg-emerald-50 text-emerald-700 px-2 py-1 rounded-md text-xs font-medium">Active</span>
                        @else
                        <span class="bg-red-50 text-red-700 px-2 py-1 rounded-md text-xs font-medium">Inactive</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right view-staff-{{ $staff->id }}">
                        <button onclick="toggleEditStaff({{ $staff->id }})" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium mr-3">Edit</button>
                        <form action="{{ route('owner.staff.delete', $staff->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this staff member and their account?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
                        </form>
                    </td>

                    {{-- Edit Row (hidden) --}}
                    <td colspan="5" class="px-6 py-4 hidden edit-staff-{{ $staff->id }}">
                        <form action="{{ route('owner.staff.update', $staff->id) }}" method="POST" class="flex items-center gap-3 flex-wrap">
                            @csrf @method('PUT')
                            <input type="text" name="nama" value="{{ $staff->nama }}" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                            <select name="jabatan" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                                @foreach(['chef','kasir','pelayan','owner'] as $r)
                                <option value="{{ $r }}" {{ $staff->jabatan == $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                                @endforeach
                            </select>
                            <input type="email" name="email" value="{{ $staff->user->email ?? '' }}" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                            <input type="password" name="password" placeholder="New password (optional)" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                            <button type="submit" class="bg-indigo-600 text-white px-3 py-2 rounded-lg text-sm">Save</button>
                            <button type="button" onclick="toggleEditStaff({{ $staff->id }})" class="text-slate-500 text-sm">Cancel</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center text-slate-400">No staff members yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleEditStaff(id) {
    document.querySelectorAll(`.view-staff-${id}`).forEach(el => el.classList.toggle('hidden'));
    document.querySelectorAll(`.edit-staff-${id}`).forEach(el => el.classList.toggle('hidden'));
}
</script>
@endsection
