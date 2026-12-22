
@extends('layouts.admin')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Operating Support Settings
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Choose how donors can support the running of AmanahFund.
            </p>
        </div>

        <a href="{{ route('admin.operating-support.index') }}"
           class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50">
            ← Back to Dashboard
        </a>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="p-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
            <p class="font-semibold mb-2">
                Please correct the following errors:
            </p>

            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Settings Form --}}
    <form method="POST"
          action="{{ route('admin.operating-support.settings.update') }}"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Optional Tip --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">

                <div>
                    <h2 class="text-lg font-semibold text-gray-800">
                        Optional tip at checkout
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Let donors add a tip for AmanahFund when they pay. "None" is always the starting choice.
                    </p>
                </div>

                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="hidden" name="direct_support_enabled" value="0">

                    <input
                        type="checkbox"
                        name="direct_support_enabled"
                        value="1"
                        {{ old('direct_support_enabled', $settings?->direct_support_enabled ?? true) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                    >

                    <span class="text-sm font-medium text-gray-700">
                        Show the tip
                    </span>
                </label>

            </div>

            <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-600">
                    Tips are recorded here and in the platform ledger. They never enter an organization's Tabung.
                </p>
            </div>

        </div>

        {{-- Save Button --}}
        <div class="flex justify-end">
            <button
                type="submit"
                class="px-6 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                Save Support Settings
            </button>
        </div>

    </form>

</div>

@endsection
