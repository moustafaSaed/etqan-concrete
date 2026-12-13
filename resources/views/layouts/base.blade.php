{{-- القالب الأساسي لكل الصفحات: lang="ar" و dir="rtl" بيخلّوا الصفحة كلها من اليمين للشمال --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- @yield بيحط العنوان اللي كل صفحة بتحدده، ولو مفيش بيحط اسم البرنامج --}}
    <title>@yield('title', config('app.name'))</title>
    {{-- @vite بيحمّل ملفات الـ CSS و JS اللي Vite جمّعها --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
    {{-- هنا بيتحط محتوى الصفحة نفسها --}}
    @yield('body')
</body>
</html>
