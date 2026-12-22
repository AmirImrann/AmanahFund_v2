@extends(auth()->user()->role === 'Admin' ? 'layouts.admin' : 'layouts.donor')
@section('title', 'My Profile')

@section('content')
@if (session('error') && $user->role === 'Admin')
    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
@endif
<div class="max-w-2xl space-y-6">
    @foreach (['update-profile-information-form', 'update-password-form', 'delete-user-form'] as $partial)
        <div class="rounded-2xl border border-slate-200 bg-white p-6">@include('profile.partials.' . $partial)</div>
    @endforeach
</div>
@endsection
