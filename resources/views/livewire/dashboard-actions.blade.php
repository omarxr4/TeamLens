<div class="flex flex-wrap items-center gap-2">
    @if ($createdProject = session('createdProject'))
        <div class="w-full rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <flux:icon name="check-circle" variant="outline" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-emerald-950">{{ __('تم إنشاء المشروع بنجاح') }}</p>
                    <p class="mt-1 text-sm text-emerald-800">
                        {{ __('شارك رمز الانضمام الخاص بمشروع ":name" مع فريقك.', ['name' => $createdProject['name']]) }}
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <span class="text-sm font-semibold text-emerald-950">{{ __('رمز الانضمام') }}</span>
                        <code dir="ltr" class="rounded-lg border border-emerald-200 bg-white px-3 py-2 font-mono text-lg font-bold tracking-[0.2em] text-slate-900">
                            {{ $createdProject['join_code'] }}
                        </code>
                    </div>
                    <p class="mt-2 text-xs text-emerald-800">
                        {{ __('عند إدخال الرمز، سيصل إليك طلب للموافقة على انضمام صاحبه.') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <flux:modal.trigger name="create-project">
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg bg-cyan-500 px-3.5 py-2.5 text-xs font-bold text-slate-950 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:bg-cyan-400"
        >
            <flux:icon name="plus" variant="micro" class="size-4" />
            {{ __('مشروع جديد') }}
        </button>
    </flux:modal.trigger>

    <button
        type="button"
        wire:click="openCreateTeam"
        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-cyan-300 hover:text-cyan-700"
    >
        <flux:icon name="users" variant="micro" class="size-4" />
        {{ __('فريق جديد') }}
    </button>

    <flux:modal.trigger name="join-project">
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-cyan-300 hover:text-cyan-700"
        >
            <flux:icon name="link" variant="micro" class="size-4" />
            {{ __('الانضمام برمز') }}
        </button>
    </flux:modal.trigger>

    <flux:modal name="create-project" :show="$errors->has('projectName') || $errors->has('projectDescription') || $errors->has('projectStatus')" focusable class="max-w-lg">
        <form wire:submit="createProject" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('إنشاء مشروع جديد') }}</flux:heading>
                <flux:subheading>{{ __('أضف المشروع ثم أخبر الفريق ببدء العمل عليه.') }}</flux:subheading>
            </div>

            <flux:input
                wire:model="projectName"
                :label="__('اسم المشروع')"
                type="text"
                required
                autofocus
            />

            <flux:textarea
                wire:model="projectDescription"
                :label="__('وصف المشروع')"
                rows="3"
            />

            <flux:select wire:model="projectStatus" :label="__('حالة المشروع')">
                <option value="active">{{ __('نشط') }}</option>
                <option value="planning">{{ __('تخطيط') }}</option>
                <option value="completed">{{ __('مكتمل') }}</option>
                <option value="archived">{{ __('مؤرشف') }}</option>
            </flux:select>

            <div class="flex justify-end gap-2 rtl:space-x-reverse">
                <flux:modal.close>
                    <flux:button variant="filled">{{ __('إلغاء') }}</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" icon="plus">
                    {{ __('إنشاء المشروع') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="join-project" :show="$errors->has('joinCode')" focusable class="max-w-lg">
        <form wire:submit="submitJoinRequest" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('الانضمام إلى مشروع') }}</flux:heading>
                <flux:subheading>{{ __('أدخل رمز المشروع المؤلف من 8 أحرف وأرقام.') }}</flux:subheading>
            </div>

            <flux:input
                wire:model="joinCode"
                :label="__('رمز المشروع')"
                type="text"
                maxlength="8"
                required
                autofocus
                class="font-mono uppercase"
                placeholder="ضع الرمز هنا"
                dir="ltr"
            />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">{{ __('إلغاء') }}</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" icon="link">
                    {{ __('إرسال طلب الانضمام') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    @if ($this->pendingRequests->isNotEmpty())
        <div class="mt-4 w-full rounded-2xl border border-cyan-100 bg-cyan-50/60 p-4">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <p class="font-bold text-slate-900">{{ __('طلبات الانضمام') }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ __('بانتظار موافقة قائد المشروع') }}</p>
                </div>
                <span class="flex size-8 items-center justify-center rounded-full bg-cyan-500 text-xs font-bold text-slate-950">
                    {{ $this->pendingRequests->count() }}
                </span>
            </div>

            <div class="space-y-2">
                @foreach ($this->pendingRequests as $joinRequest)
                    <article wire:key="join-request-{{ $joinRequest->id }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $joinRequest->user->name ?? $joinRequest->user->full_name }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $joinRequest->project->name }} <span class="mx-1">•</span> {{ $joinRequest->user->email }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                wire:click="rejectJoinRequest({{ $joinRequest->id }})"
                                class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50"
                            >
                                {{ __('رفض') }}
                            </button>
                            <button
                                type="button"
                                wire:click="approveJoinRequest({{ $joinRequest->id }})"
                                class="rounded-lg bg-cyan-500 px-3 py-2 text-xs font-bold text-slate-950 transition hover:bg-cyan-400"
                            >
                                {{ __('الموافقة') }}
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</div>
