@extends('layouts.app')

@section('title', 'User Management')
@section('page-title', 'Users & Role-Based Access Control')
@section('page-subtitle', 'Manage Administrator, Logistics Operator, and Customer accounts')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="font-bold text-base text-[#101B2D] mb-4">Provision New User</h2>
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="name" required placeholder="Full Name *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="email" name="email" required placeholder="Email Address *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <select name="role" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                <option value="customer">Customer</option>
                <option value="operator">Logistics Operator</option>
                <option value="admin">Administrator</option>
            </select>
            <input type="text" name="company_name" placeholder="Company Name" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="country" placeholder="Country" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="password" name="password" required placeholder="Password (min 8 chars) *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#101B2D] text-white font-semibold hover:bg-slate-800">Create User</button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap justify-between gap-2">
            <form action="{{ route('admin.users.index') }}" method="GET" class="flex gap-2 text-xs">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name/email..." class="px-3 py-1.5 rounded-lg border border-slate-300">
                <select name="role" class="px-3 py-1.5 rounded-lg border border-slate-300">
                    <option value="">All Roles</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="operator" @selected(request('role') === 'operator')>Operator</option>
                    <option value="customer" @selected(request('role') === 'customer')>Customer</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#101B2D] text-white font-semibold">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Company / Country</th>
                        <th class="px-4 py-3">Role &amp; Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#101B2D]">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ $u->company_name ?? '-' }}</div>
                                <div class="text-slate-400">{{ $u->country ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <form action="{{ route('admin.users.update', $u) }}" method="POST" class="flex flex-wrap items-center gap-2 text-xs">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="px-2 py-1 rounded border border-slate-300">
                                        <option value="admin" @selected($u->role === 'admin')>admin</option>
                                        <option value="operator" @selected($u->role === 'operator')>operator</option>
                                        <option value="customer" @selected($u->role === 'customer')>customer</option>
                                    </select>
                                    <select name="is_active" class="px-2 py-1 rounded border border-slate-300">
                                        <option value="1" @selected($u->is_active)>Active</option>
                                        <option value="0" @selected(! $u->is_active)>Inactive</option>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-[#13B8A6] text-[#101B2D] font-bold">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $users->links() }}</div>
    </div>
</div>
@endsection
