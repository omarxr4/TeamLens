<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f4f7fb] font-sans text-slate-900 antialiased">
        <div class="grid min-h-dvh lg:grid-cols-[1.08fr_0.92fr]">
            <aside class="relative hidden overflow-hidden bg-slate-950 px-12 py-10 lg:flex lg:flex-col">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(59,130,246,0.24),transparent_38%),radial-gradient(circle_at_bottom_right,rgba(99,102,241,0.18),transparent_34%)]"></div>
                <div class="absolute right-[-7rem] bottom-[-9rem] size-80 rounded-full border border-white/10"></div>
                <div class="absolute right-[-3rem] bottom-[-5rem] size-52 rounded-full border border-white/10"></div>

                <a href="{{ route('home') }}" class="relative z-10 flex items-center gap-3 text-lg font-semibold text-white" wire:navigate>
                    <span class="flex size-11 items-center justify-center rounded-xl border border-white/10 bg-white/10 shadow-lg shadow-black/10">
                        <x-app-logo-icon class="size-6 fill-current text-white" />
                    </span>
                    <span>{{ config('app.name', 'TeamLens') }}</span>
                </a>

                <div class="relative z-10 my-auto max-w-xl">
                    <p class="mb-5 text-sm font-semibold text-blue-300">إدارة ذكية لمساحة العمل</p>
                    <h2 class="text-4xl font-bold leading-tight text-white xl:text-5xl">
                        أدِر مشاريعك وفرقك<br>وأنجز أعمالك بكفاءة.
                    </h2>
                    <p class="mt-5 max-w-lg text-base leading-7 text-slate-300">
                        اجمع دورات العمل والمهام ومحادثات الفريق في مساحة عمل واحدة.
                    </p>

                    <div class="mt-10 grid max-w-lg grid-cols-3 gap-3">
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                            <p class="text-2xl font-bold text-white">دورات العمل</p>
                            <p class="mt-1 text-xs text-slate-400">خطط بوضوح</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                            <p class="text-2xl font-bold text-white">المهام</p>
                            <p class="mt-1 text-xs text-slate-400">تابع التقدم</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                            <p class="text-2xl font-bold text-white">الفرق</p>
                            <p class="mt-1 text-xs text-slate-400">تعاونوا معًا</p>
                        </div>
                    </div>
                </div>

                <p class="relative z-10 text-xs text-slate-500">&copy; {{ date('Y') }} {{ config('app.name', 'TeamLens') }}</p>
            </aside>

            <main class="flex min-h-dvh items-center justify-center px-6 py-10 sm:px-10">
                <div class="w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-10 flex items-center gap-3 font-semibold text-slate-900 lg:hidden" wire:navigate>
                        <span class="flex size-10 items-center justify-center rounded-xl bg-slate-950 text-white">
                            <x-app-logo-icon class="size-5 fill-current" />
                        </span>
                        <span>{{ config('app.name', 'TeamLens') }}</span>
                    </a>

                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-[0_20px_60px_-30px_rgba(15,23,42,0.35)] sm:p-8">
                        @yield('content')
                    </div>
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
