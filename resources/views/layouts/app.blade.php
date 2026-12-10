<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        @include('partials.head')
        <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'TeamLens') : config('app.name', 'TeamLens') }}</title>
    </head>
    <body class="min-h-screen bg-[#edf2f8] text-slate-900 antialiased">
        <div class="flex min-h-dvh">
            <aside class="fixed inset-y-0 right-0 z-30 hidden w-64 border-l border-slate-800 bg-[#07182f] lg:block">
                <div class="flex h-16 items-center px-6">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 font-bold text-white" wire:navigate>
                        <span class="flex size-9 items-center justify-center rounded-xl bg-cyan-400 text-slate-950">
                            <x-app-logo-icon class="size-5 fill-current" />
                        </span>
                        <span class="text-lg">{{ config('app.name', 'TeamLens') }}</span>
                    </a>
                </div>

                <nav class="px-3 py-4">
                    <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('المنصة') }}</p>
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('dashboard', 'team.dashboard') ? 'bg-[#0f2948] text-cyan-300 ring-1 ring-cyan-400/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}"
                       wire:navigate>
                        <flux:icon name="home" variant="outline" class="size-5" />
                        {{ __('لوحة التحكم') }}
                    </a>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('projects.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('projects.index') ? 'bg-[#0f2948] text-cyan-300 ring-1 ring-cyan-400/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}" wire:navigate>
                            <flux:icon name="folder" variant="outline" class="size-5" />
                            {{ __('المشاريع') }}
                        </a>
                        <a href="{{ route('teams.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800/60 hover:text-white" wire:navigate>
                            <flux:icon name="users" variant="outline" class="size-5" />
                            {{ __('الفرق') }}
                        </a>
                        <a href="{{ request()->routeIs('projects.tasks.index') ? route('projects.tasks.index', request()->route('project')) : route('projects.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('projects.tasks.index') ? 'bg-[#0f2948] text-cyan-300 ring-1 ring-cyan-400/20' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}" wire:navigate>
                            <flux:icon name="check-circle" variant="outline" class="size-5" />
                            {{ __('المهام') }}
                        </a>
                        <span class="flex cursor-default items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400">
                            <flux:icon name="chart-bar" variant="outline" class="size-5" />
                            {{ __('التقارير') }}
                        </span>
                        <span class="flex cursor-default items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400">
                            <flux:icon name="cog-6-tooth" variant="outline" class="size-5" />
                            {{ __('الإعدادات') }}
                        </span>
                    </div>
                </nav>

                <div class="absolute inset-x-3 bottom-4">
                    <flux:dropdown position="top" align="end">
                        <button type="button" class="flex w-full items-center gap-3 rounded-xl border border-slate-700 bg-[#0b2039] p-3 text-right hover:bg-[#10294b]">
                            <flux:avatar :initials="auth()->user()->initials()" size="sm" class="bg-cyan-400 text-slate-950" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</span>
                                <span class="block truncate text-xs text-slate-400">{{ auth()->user()->email }}</span>
                            </span>
                            <flux:icon name="chevron-up-down" variant="micro" class="size-4 text-slate-500" />
                        </button>

                        <flux:menu>
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">
                                    {{ __('Log out') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col lg:pr-64">
                <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6">
                    <div class="flex items-center gap-3 lg:hidden">
                        <flux:dropdown position="bottom" align="start">
                            <button type="button" class="flex size-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700">
                                <flux:icon name="bars-3" variant="outline" class="size-5" />
                            </button>
                            <flux:menu>
                                <flux:menu.item :href="route('dashboard')" icon="home" wire:navigate>
                                    {{ __('لوحة التحكم') }}
                                </flux:menu.item>
                                <flux:menu.item :href="route('projects.index')" icon="folder" wire:navigate>
                                    {{ __('المشاريع والمهام') }}
                                </flux:menu.item>
                                <flux:menu.item :href="route('teams.index')" icon="users" wire:navigate>
                                    {{ __('الفرق') }}
                                </flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                        <a href="{{ route('dashboard') }}" class="font-semibold text-slate-950" wire:navigate>
                            {{ config('app.name', 'TeamLens') }}
                        </a>
                    </div>

                    <div class="mr-auto flex items-center gap-2">
                        <button type="button" class="flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500" aria-label="{{ __('البحث') }}">
                            <flux:icon name="magnifying-glass" variant="outline" class="size-4" />
                        </button>
                        <button type="button" class="flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500" aria-label="{{ __('الإشعارات') }}">
                            <flux:icon name="bell" variant="outline" class="size-4" />
                        </button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <flux:button type="submit" variant="ghost" icon="arrow-right-start-on-rectangle" size="sm">
                                {{ __('Log out') }}
                            </flux:button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    @yield('content')
                </main>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist


        @fluxScripts
    </body>
</html>
