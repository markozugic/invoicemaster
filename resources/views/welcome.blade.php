<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'InvoiceMaster') }} — Professional Invoicing</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-zinc-900 antialiased">

    {{-- Navbar --}}
    <header class="fixed top-0 inset-x-0 z-50 bg-white/80 backdrop-blur border-b border-zinc-100">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="flex size-8 items-center justify-center rounded-md bg-zinc-900">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="size-4.5">
                        <path d="M5 3C4.448 3 4 3.448 4 4V20C4 20.552 4.448 21 5 21H19C19.552 21 20 20.552 20 20V9L15 4H5Z" fill="white"/>
                        <path d="M15 4L20 9H16C15.448 9 15 8.552 15 8V4Z" fill="white" opacity="0.4"/>
                        <rect x="7.5" y="12" width="9" height="1.5" rx="0.75" fill="#171717" opacity="0.5"/>
                        <rect x="7.5" y="15" width="9" height="1.5" rx="0.75" fill="#171717" opacity="0.5"/>
                        <rect x="7.5" y="18" width="5.5" height="1.5" rx="0.75" fill="#171717" opacity="0.5"/>
                    </svg>
                </div>
                <span class="font-semibold text-zinc-900 tracking-tight">{{ config('app.name', 'InvoiceMaster') }}</span>
            </div>

            @if (Route::has('login'))
                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-md bg-zinc-900 text-white text-sm font-medium hover:bg-zinc-700 transition-colors">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm text-zinc-600 hover:text-zinc-900 transition-colors font-medium">
                            Log in
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 rounded-md bg-zinc-900 text-white text-sm font-medium hover:bg-zinc-700 transition-colors">
                                Get started
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section class="pt-40 pb-24 px-6 text-center">
            <div class="max-w-3xl mx-auto">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-zinc-100 text-zinc-600 text-xs font-medium tracking-wide uppercase mb-6">
                    <span class="size-1.5 rounded-full bg-emerald-500 inline-block"></span>
                    Professional invoicing, simplified
                </span>
                <h1 class="text-5xl sm:text-6xl font-bold text-zinc-900 leading-tight tracking-tight mb-6">
                    Send invoices.<br>
                    <span class="text-zinc-400">Get paid faster.</span>
                </h1>
                <p class="text-lg text-zinc-500 max-w-xl mx-auto mb-10 leading-relaxed">
                    Create beautiful invoices, manage clients, and track payments — all in one clean, focused workspace.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-lg bg-zinc-900 text-white font-medium hover:bg-zinc-700 transition-colors shadow-sm">
                            Start for free
                            <svg class="ml-2 size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    @endif
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-lg border border-zinc-200 text-zinc-700 font-medium hover:border-zinc-300 hover:bg-zinc-50 transition-colors">
                            Log in to your account
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- Dashboard preview mockup --}}
        <section class="px-6 pb-24">
            <div class="max-w-5xl mx-auto">
                <div class="rounded-2xl border border-zinc-200 bg-zinc-50 overflow-hidden shadow-xl shadow-zinc-100">
                    {{-- Fake browser chrome --}}
                    <div class="flex items-center gap-1.5 px-4 py-3 bg-zinc-100 border-b border-zinc-200">
                        <span class="size-3 rounded-full bg-zinc-300"></span>
                        <span class="size-3 rounded-full bg-zinc-300"></span>
                        <span class="size-3 rounded-full bg-zinc-300"></span>
                        <div class="flex-1 mx-4">
                            <div class="max-w-xs mx-auto h-5 rounded-md bg-zinc-200 flex items-center px-3">
                                <span class="text-[10px] text-zinc-400 truncate">{{ config('app.name', 'InvoiceMaster') }} — Dashboard</span>
                            </div>
                        </div>
                    </div>
                    {{-- Fake dashboard UI --}}
                    <div class="p-6 grid grid-cols-3 gap-4">
                        <div class="col-span-3 grid grid-cols-3 gap-4">
                            <div class="rounded-xl bg-white border border-zinc-200 p-4 shadow-sm">
                                <p class="text-xs text-zinc-400 font-medium uppercase tracking-wider mb-1">Total Revenue</p>
                                <p class="text-2xl font-bold text-zinc-900">$24,580</p>
                                <p class="text-xs text-emerald-600 mt-1">+12% this month</p>
                            </div>
                            <div class="rounded-xl bg-white border border-zinc-200 p-4 shadow-sm">
                                <p class="text-xs text-zinc-400 font-medium uppercase tracking-wider mb-1">Invoices Sent</p>
                                <p class="text-2xl font-bold text-zinc-900">47</p>
                                <p class="text-xs text-zinc-400 mt-1">8 pending</p>
                            </div>
                            <div class="rounded-xl bg-white border border-zinc-200 p-4 shadow-sm">
                                <p class="text-xs text-zinc-400 font-medium uppercase tracking-wider mb-1">Active Clients</p>
                                <p class="text-2xl font-bold text-zinc-900">18</p>
                                <p class="text-xs text-zinc-400 mt-1">3 new this month</p>
                            </div>
                        </div>
                        <div class="col-span-3 rounded-xl bg-white border border-zinc-200 shadow-sm overflow-hidden">
                            <div class="px-4 py-3 border-b border-zinc-100 flex items-center justify-between">
                                <p class="text-sm font-semibold text-zinc-800">Recent Invoices</p>
                                <span class="text-xs text-zinc-400">View all</span>
                            </div>
                            <div class="divide-y divide-zinc-50">
                                @foreach ([['Acme Corp', 'INV-0047', '$3,200', 'Paid'], ['Studio Noir', 'INV-0046', '$850', 'Pending'], ['Bright Labs', 'INV-0045', '$5,100', 'Paid']] as $row)
                                    <div class="px-4 py-3 flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="size-7 rounded-full bg-zinc-100 flex items-center justify-center text-[10px] font-bold text-zinc-500">
                                                {{ substr($row[0], 0, 1) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-zinc-800">{{ $row[0] }}</p>
                                                <p class="text-xs text-zinc-400">{{ $row[1] }}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-sm font-semibold text-zinc-800">{{ $row[2] }}</span>
                                            <span @class([
                                                'text-xs px-2 py-0.5 rounded-full font-medium',
                                                'bg-emerald-100 text-emerald-700' => $row[3] === 'Paid',
                                                'bg-amber-100 text-amber-700' => $row[3] === 'Pending',
                                            ])>{{ $row[3] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Features --}}
        <section class="px-6 py-24 bg-zinc-50 border-y border-zinc-100">
            <div class="max-w-5xl mx-auto">
                <div class="text-center mb-16">
                    <h2 class="text-3xl font-bold text-zinc-900 tracking-tight mb-3">Everything you need to get paid</h2>
                    <p class="text-zinc-500 max-w-md mx-auto">Built for freelancers and small teams who want to focus on their work, not their admin.</p>
                </div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ([
                        ['M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z', 'Professional Invoices', 'Create polished invoices in seconds. Choose from templates, add line items, and send directly to clients.'],
                        ['M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z', 'Client Management', 'Keep all your client details in one place. Track history, contacts, and billing info effortlessly.'],
                        ['M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z', 'Revenue Insights', 'Stay on top of your finances with a clear overview of paid, pending, and overdue amounts.'],
                        ['M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75', 'Email Delivery', 'Send invoices directly to clients via email with a single click. Track when they open it.'],
                        ['M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z', 'PDF Export', 'Download any invoice as a pixel-perfect PDF to share or archive for your records.'],
                        ['M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z', 'Secure & Private', 'Your data is yours. Secured with modern authentication including passkeys and two-factor login.'],
                    ] as [$path, $title, $desc])
                        <div class="bg-white rounded-xl border border-zinc-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                            <div class="size-10 rounded-lg bg-zinc-100 flex items-center justify-center mb-4">
                                <svg class="size-5 text-zinc-700" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/>
                                </svg>
                            </div>
                            <h3 class="font-semibold text-zinc-900 mb-1.5">{{ $title }}</h3>
                            <p class="text-sm text-zinc-500 leading-relaxed">{{ $desc }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- CTA --}}
        <section class="px-6 py-24 text-center">
            <div class="max-w-xl mx-auto">
                <h2 class="text-3xl font-bold text-zinc-900 tracking-tight mb-4">Ready to streamline your billing?</h2>
                <p class="text-zinc-500 mb-8">Join freelancers and small businesses who spend less time invoicing and more time doing great work.</p>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="inline-flex items-center px-6 py-3 rounded-lg bg-zinc-900 text-white font-medium hover:bg-zinc-700 transition-colors shadow-sm">
                        Create your free account
                        <svg class="ml-2 size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                @endif
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-zinc-100 px-6 py-8">
        <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-zinc-400">
            <div class="flex items-center gap-2">
                <div class="flex size-6 items-center justify-center rounded bg-zinc-900">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="size-3">
                        <path d="M5 3C4.448 3 4 3.448 4 4V20C4 20.552 4.448 21 5 21H19C19.552 21 20 20.552 20 20V9L15 4H5Z" fill="white"/>
                        <path d="M15 4L20 9H16C15.448 9 15 8.552 15 8V4Z" fill="white" opacity="0.4"/>
                    </svg>
                </div>
                <span class="font-medium text-zinc-600">{{ config('app.name', 'InvoiceMaster') }}</span>
            </div>
            <p>&copy; {{ date('Y') }} {{ config('app.name', 'InvoiceMaster') }}. All rights reserved.</p>
        </div>
    </footer>

</body>
</html>
