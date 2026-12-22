
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200
           flex flex-col transform transition-transform duration-200 ease-in-out
           lg:translate-x-0">

    {{-- Brand --}}
    <div class="h-20 shrink-0 px-6 flex items-center justify-between border-b border-slate-200">
        <x-brand :href="route('admin.dashboard')" subtitle="Admin Portal" />

        <button type="button"
                @click="sidebarOpen = false"
                class="lg:hidden p-2 text-slate-500 hover:bg-slate-100 rounded-lg"
                aria-label="Close navigation">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="min-h-0 flex-1 p-4 space-y-2 overflow-y-auto">

        <p class="px-3 pt-2 pb-2 text-xs font-semibold uppercase
                  tracking-wider text-slate-400">
            Main Menu
        </p>

        {{-- Dashboard --}}
        <a href="{{ route('admin.dashboard') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.dashboard')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        {{-- Management --}}
        <p class="px-3 pt-5 pb-2 text-xs font-semibold uppercase
                  tracking-wider text-slate-400">
            Management
        </p>

        <a href="{{ route('admin.organizations.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.organizations.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1m-6 4h1m4 0h1m-5 8v-4h4v4"/>
            </svg>
            Organizations
        </a>

                <a href="{{ route('admin.organization-applications.index') }}"
        @click="sidebarOpen = false"
        class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                {{ request()->routeIs('admin.organization-applications.*')
                    ? 'bg-teal-50 text-teal-700'
                    : 'text-slate-600 hover:bg-slate-50' }}">
            <span class="text-lg">📋</span>
            Organization Applications
        </a>

        <a href="{{ route('admin.tabungs.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.tabungs.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <span class="text-lg">◈</span>
            Tabung Management
        </a>

        <a href="{{ route('admin.fund-requests.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.fund-requests.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8" d="M14 2v6h6M8 13h8m-8 4h8"/>
            </svg>
            Fund Requests
        </a>

        <a href="{{ route('admin.donations.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.donations.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></svg>
            Donation Management
        </a>

        <a href="{{ route('admin.proofs.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.proofs.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 7h4l2-3h4l2 3h4v13H4zM9 13l2 2 4-4"/></svg>
            Proof Review
        </a>

        <a href="{{ route('admin.suspensions.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.suspensions.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 3a9 9 0 100 18 9 9 0 000-18zM5.6 5.6l12.8 12.8"/></svg>
            Suspensions
        </a>

        <a href="{{ route('admin.reports.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.reports.*')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg>
            Reports
        </a>

        {{-- Financial Management --}}
        <p class="px-3 pt-5 pb-2 text-xs font-semibold uppercase
                  tracking-wider text-slate-400">
            Financial Management
        </p>

        <a href="{{ route('admin.operating-support.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.operating-support.index')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M12 2v20m5-16H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>
            </svg>
            Operating Support
        </a>

        <a href="{{ route('admin.operating-support.transactions') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.operating-support.transactions')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="16" rx="2"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8" d="M7 9h10M7 13h6"/>
            </svg>
            Support Transactions
        </a>

        <a href="{{ route('admin.operating-support.ledger') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.operating-support.ledger')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/>
            </svg>
            Financial Ledger
        </a>

        <a href="{{ route('admin.operating-support.settings') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium
                  {{ request()->routeIs('admin.operating-support.settings')
                      ? 'bg-teal-50 text-teal-700'
                      : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M19.4 15a1.7 1.7 0 00.3 1.9l.1.1-1.8 1.8-.1-.1a1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5v.1h-2.6v-.1a1.7 1.7 0 00-1-1.5 1.7 1.7 0 00-1.9.3l-.1.1-1.8-1.8.1-.1a1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1H6.3v-2.6h.1a1.7 1.7 0 001.5-1 1.7 1.7 0 00-.3-1.9l-.1-.1 1.8-1.8.1.1a1.7 1.7 0 001.9.3 1.7 1.7 0 001-1.5v-.1h2.6v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.9-.3l.1-.1 1.8 1.8-.1.1a1.7 1.7 0 00-.3 1.9 1.7 1.7 0 001.5 1h.1V14h-.1a1.7 1.7 0 00-1.5 1z"/>
            </svg>
            Support Settings
        </a>

    </nav>

    {{-- Bottom profile and logout --}}
    <div class="shrink-0 p-4 border-t border-slate-200 bg-white">
        <a href="{{ route('profile.edit') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm
                  text-slate-600 hover:bg-slate-50">
            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="4"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.8" d="M5 21a7 7 0 0114 0"/>
            </svg>
            Admin Profile
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center gap-3 px-3 py-3 rounded-xl
                           text-sm text-red-600 hover:bg-red-50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          stroke-width="1.8"
                          d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6"/>
                </svg>
                Logout
            </button>
        </form>
    </div>

</aside>
