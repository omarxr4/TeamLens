# شرح الفرونت اند في TeamLens

## نظرة عامة

مشروع TeamLens هو تطبيق Laravel يستخدم تقنيات **Server-Rendered UI**.

الواجهة مبنية باستخدام:

- Laravel Blade لكتابة الصفحات والقوالب.
- Livewire للتفاعلات والتحديثات الديناميكية.
- Livewire Volt للصفحات أحادية الملف.
- Flux UI لمكونات واجهة جاهزة مثل الأزرار والمدخلات والنوافذ والقوائم.
- Tailwind CSS 4 للتنسيق والتصميم.
- Alpine.js، المدمج مع Livewire، للتفاعلات الخفيفة في المتصفح.
- Vite Plus وLaravel Vite Plugin لتجميع CSS وJavaScript.
- Laravel Fortify للمصادقة وإدارة الحساب.

لا يستخدم المشروع React أو Vue كواجهة منفصلة، لذلك غالبية المنطق التفاعلي مكتوب في PHP داخل Livewire أو Volt، بينما Blade مسؤول عن عرض الصفحة.

## هيكل واجهة المشروع

- `resources/views/` يحتوي على قوالب Blade والصفحات والمكونات.
- `resources/css/app.css` يحتوي على استيراد Tailwind وتنسيقات Flux والتصميمات المخصصة.
- `resources/js/app.js` ملف JavaScript الرئيسي، وهو خفيف لأن Livewire يوفر أغلب التفاعلات.
- `resources/views/layouts/` يحتوي على القوالب الرئيسية للمستخدمين المسجلين وغير المسجلين.
- `resources/views/pages/` يحتوي على صفحات الإعدادات وصفحات الفرق.
- `resources/views/components/` يحتوي على مكونات Blade وVolt المشتركة.
- `resources/views/livewire/` يحتوي على قالب مكون Livewire المخصص.
- `app/Livewire/` يحتوي على منطق مكونات Livewire.
- `vite.config.js` يحتوي على إعدادات تجميع ملفات الواجهة.

## صفحة لوحة التحكم

يبدأ مسار لوحة التحكم من المسار التالي في `routes/web.php`:

```php
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');
```

يقوم `DashboardController` في `app/Http/Controllers/DashboardController.php` بجلب البيانات التالية:

- عدد المشاريع وإجمالي المشاريع النشطة.
- عدد المهام النشطة والمكتملة.
- نسبة إنجاز المهام.
- عدد أعضاء الفريق الحالي.
- آخر المشاريع.
- آخر تقارير تحليل الشيفرة.
- عدد المشاكل الحرجة والمرتفعة.

بعد جلب البيانات، يرسلها إلى قالب `resources/views/dashboard.blade.php` باستخدام `view()`.

يعرض القالب البيانات بواسطة متغيرات مثل:

```blade
{{ $projectsCount }}
{{ $activeTasksCount }}
{{ $teamMembersCount }}
{{ $taskCompletionPercent }}
```

ويستخدم التعبيرات وطلبات الـ foreach لعرض العناصر ديناميكيًا:

```blade
@foreach ($recentProjects as $project)
    {{ $project->name }}
@endforeach
```

## القوالب الرئيسية

القالب الرئيسي للمستخدم المسجل موجود في `resources/views/layouts/app.blade.php`.

هو مسؤول عن:

- القائمة الجانبية الثابتة.
- شريط العنوان العلوي.
- عرض اسم المستخدم والإيميل.
- قائمة الخروج.
- تنقل الصفحات باستخدام Livewire.
- عرض المحتوى داخل `@yield('content')`.
- عرض إشعارات Flux.

ويتم تحميل Flux والملفات المجمعة داخل القالب.

```blade
@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxScripts
```

الصفحة تدعم العربية واتجاه RTL:

```blade
<html lang="ar" dir="rtl">
```

## Livewire

Livewire يربط واجهة Blade بوظائف PHP الموجودة في السيرفر.

مثال: مكون `DashboardActions` موجود في:

- المنطق: `app/Livewire/DashboardActions.php`
- العرض: `resources/views/livewire/dashboard-actions.blade.php`

يشمل المكون إنشاء المشاريع، إرسال طلبات الانضمام، والموافقة أو رفض هذه الطلبات.

أمثلة على الربط:

```blade
wire:model="projectName"
wire:submit="createProject"
wire:click="approveJoinRequest({{ $joinRequest->id }})"
```

- `wire:model` يربط حقل الإدخال بمتغير public في PHP.
- `wire:submit` ينفذ ميثود عند إرسال النموذج.
- `wire:click` ينفذ ميثود Livewire عند الضغط.

مثال على الميثود داخل Livewire:

```php
public function createProject(): void
{
    $validated = $this->validate([
        'projectName' => ['required', 'string', 'max:255'],
        'projectStatus' => ['required', 'in:active,planning,completed,archived'],
    ]);
}
```

عملية التحقق تتم في السيرفر، ولا يعتمد المشروع على JavaScript للتحقق فقط.

## Livewire Volt

Volt يسمح بوضع المنطق والعرض في ملف Blade واحد.

مثال: `resources/views/pages/teams/⚡index.blade.php`

في أعلى الملف يوجد PHP منطقي:

```php
use Livewire\Component;

new class extends Component {
    public string $name = '';

    public function createTeam(): void
    {
        // منطق إنشاء الفريق
    }
};
```

ثم يأتي قالب Blade مباشرة بعده:

```blade
<flux:button wire:click="createTeam">
    إنشاء فريق
</flux:button>
```

المسارات التي تعرض صفحات Volt تُسجل في `routes/settings.php` باستخدام:

```php
Volt::route('settings/profile', 'pages::settings.profile')
    ->name('profile.edit');
```

## Alpine.js

Alpine مدمج داخل Livewire ولا يلزم تشغيله أو تثبيته بشكل منفصل.

يستخدم المشروع Alpine لفتح النوافذ والأحداث الخفيفة:

```blade
x-on:click="$dispatch('open-modal', 'create-project')"
```

كما يستخدم لاختيار الوضع الفاتح أو الداكن في:

```blade
<flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
```

## Flux UI

Flux UI هي مكتبة المكونات المستخدمة في الواجهة.

أمثلة من المشروع:

```blade
<flux:button variant="primary">إنشاء مشروع</flux:button>
<flux:input wire:model="projectName" label="اسم المشروع" />
<flux:modal name="create-project">محتوى النافذة</flux:modal>
<flux:dropdown>محتوى القائمة</flux:dropdown>
<flux:icon name="folder" />
<flux:avatar initials="TL" />
```

يتم تشغيل JavaScript الخاص بـ Flux بواسطة:

```blade
@fluxScripts
```

وتتم تهيئته وتصميمه عبر مكتبة Flux وملف Tailwind.

## Tailwind CSS 4

المشروع يستخدم Tailwind CSS 4، لذلك لا يعتمد على ملف `tailwind.config.js`.

التنظيم يتم من داخل `resources/css/app.css` باستخدام CSS-first configuration:

```css
@import 'tailwindcss';
@import '../../vendor/livewire/flux/dist/flux.css';

@source '../views';

@theme {
    --font-sans: 'Instrument Sans', sans-serif;
}
```

مثال لتصميم بطاقة:

```blade
<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
```

معنى أهم التصنيفات:

- `rounded-2xl`: زوايا مستديرة كبيرة.
- `border`: إضافة حدود.
- `border-slate-200`: لون الحدود الرمادي الفاتح.
- `bg-white`: خلفية بيضاء.
- `p-5`: مسافة داخلية.
- `shadow-sm`: ظل خفيف.
- `dark:`: تصميم الوضع الداكن.
- `sm:` و`lg:` و`xl:`: نقاط استجابة للشاشات المختلفة.

المشروع يستخدم تنسيق RTL، لذلك يجب مراعاة الحشو والاتجاهات عند استخدام Utility Classes.

## إعداد Tailwind وFlux وVite

ملف `vite.config.js` يربط الأدوات التالية:

```js
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, lazyPlugins } from 'vite-plus';
```

يتم تجميع هذه الملفات:

- `resources/css/app.css`
- `resources/js/app.js`

ويتم تحديث المتصفح تلقائيًا عند تعديل ملفات الواجهة لأن Laravel Vite Plugin يستخدم `refresh: true`.

الملفات الرئيسية في `package.json` هي:

- `tailwindcss`
- `@tailwindcss/vite`
- `laravel-vite-plugin`
- `vite-plus`
- `concurrently`

## استيراد الأصول في Blade

يتم تحميل CSS وJavaScript داخل صفحات التطبيق بواسطة Blade:

```blade
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

تعريف Blade helpers مثل `@vite` موجود في Laravel، ويقوم بتحويل المسار إلى رابط الأصول المجمعة أو روابط خادم التطوير.

في `resources/views/partials/head.blade.php` يتم تحميل الأصول العامة والخط وأيقونات الموقع.

## خطوة إعداد المشروع

نفذ الأمر التالي من Terminal في مجلد المشروع:

```powershell
composer run setup
```

يقوم Setup بما يلي:

1. تثبيت PHP packages بواسطة Composer.
2. إنشاء ملف `.env` عند عدم وجوده.
3. إنشاء Laravel APP_KEY.
4. تشغيل migrations.
5. تثبيت Node packages بواسطة npm.
6. تنفيذ build نهائي للواجهة.

## تشغيل الفرونت اند أثناء التطوير

الطريقة الأولى، وتشغّل Laravel وخادم الواجهة معًا:

```powershell
composer run dev
```

الطريقة الثانية، وتشغّل الخدمتين في Terminal منفصلين:

```powershell
php artisan serve
```

ثم:

```powershell
npm run dev
```

بعدها افتح عنوان Laravel الذي يظهر في Terminal، غالبًا:

```text
http://127.0.0.1:8000
```

أي تعديل في ملفات Blade أو CSS يتم عرضه بعد الحفظ.

## بناء نسخة الإنتاج

لتجميع ملفات الفرونت اند وإنتاجها:

```powershell
npm run build
```

سيقوم Vite بتجهيز ملفات CSS وJavaScript اللازمة.

## أوامر مفيدة

عرض مسارات المشروع:

```powershell
php artisan route:list
```

مسح Cache إعدادات Laravel:

```powershell
php artisan config:clear
```

مسح جميع الـ cache:

```powershell
php artisan optimize:clear
```

تشغيل الاختبارات:

```powershell
php artisan test
```

تنسيق ملفات PHP:

```powershell
vendor/bin/pint --dirty --format agent
```

## آلية التنقل والتحديث

تعتمد روابط التطبيق على خاصية Livewire Navigation:

```blade
<a href="{{ route('dashboard') }}" wire:navigate>
```

بهذا يتم التنقل دون تحميل كامل للصفحة، ويظل تصميم الصفحة سريعًا وتفاعليًا.

عند ظهور نافذة أو تنفيذ طلب Livewire:

1. يرسل Livewire الطلب إلى Laravel.
2. تتحقق الـ validation في السيرفر.
3. تنفذ الميثود المطلوبة.
4. تحدث حالة المكون.
5. يعاد عرض القالب المتأثر فقط.
6. يعرض Flux Toast أو يفتح/يغلق Modal حسب الحدث.
