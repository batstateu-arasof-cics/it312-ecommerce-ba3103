@extends('layouts.app')

@section('title', 'My Account')

@section('content')
<div class="max-w-md mx-auto space-y-6">
    <div class="bg-white rounded shadow p-6">
        <h1 class="text-xl font-bold mb-4">My account</h1>
        <form method="POST" action="{{ route('account.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm mb-1">Name</label>
                <input name="name" value="{{ old('name', $user->name) }}" required class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full border rounded px-3 py-2">
            </div>
            <button class="w-full bg-gray-900 text-white rounded py-2">Save changes</button>
        </form>
        <p class="text-sm mt-4"><a href="{{ route('addresses.index') }}" class="underline">Manage my addresses</a></p>
    </div>

    <div class="bg-white rounded shadow p-6">
        <h2 class="text-lg font-bold mb-4">Change password</h2>
        <form method="POST" action="{{ route('account.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm mb-1">Current password</label>
                <input type="password" name="current_password" required class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm mb-1">New password</label>
                <input type="password" name="password" required class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm mb-1">Confirm new password</label>
                <input type="password" name="password_confirmation" required class="w-full border rounded px-3 py-2">
            </div>
            <button class="w-full bg-gray-900 text-white rounded py-2">Change password</button>
        </form>
    </div>
</div>
@endsection