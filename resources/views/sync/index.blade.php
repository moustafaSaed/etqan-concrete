{{-- صفحة المزامنة مع السيرفر المركزي (على جهاز المحطة) --}}
{{-- جاية من: SyncController::index() ← الفورم بيتبعت لـ: SyncController::store() --}}
@extends('layouts.app')

@section('title', 'المزامنة')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">المزامنة مع السيرفر</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            @if ($configured)
                <form method="POST" action="{{ route('sync.store') }}">
                    @csrf
                    <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">زامن دلوقتي</button>
                </form>
            @endif
        @endcan
    </div>

    {{-- الحالة: متظبطة ولا لأ، وآخر مرة نجحت --}}
    <div class="mb-6 rounded-lg bg-white p-4 shadow">
        @if ($configured)
            <p>السيرفر: <span class="font-medium" dir="ltr">{{ $server }}</span></p>
            <p class="mt-1">
                آخر مزامنة ناجحة:
                @if ($lastSuccess)
                    <span class="font-medium">{{ $lastSuccess->finished_at->format('Y-m-d H:i') }}</span>
                    <span class="text-sm text-slate-500">({{ $lastSuccess->finished_at->diffForHumans() }})</span>
                @else
                    <span class="text-slate-500">لسه محصلتش</span>
                @endif
            </p>
            <p class="mt-2 text-sm text-slate-500">البرنامج بيزامن لوحده كل 15 دقيقة لو أمر <span dir="ltr">php artisan schedule:work</span> شغال. لو النت مقطوع مفيش مشكلة: الشغل بيكمل عادي والمزامنة بتحصل لما النت يرجع.</p>
        @else
            <p class="font-medium text-amber-700">المزامنة مقفولة.</p>
            <p class="mt-1 text-sm text-slate-600">البرنامج شغال عادي من غير نت. عشان تفتح المزامنة مع لوحة المالك، اكتب في ملف <span dir="ltr">.env</span> عنوان السيرفر ومفتاح المحطة:</p>
            <pre class="mt-2 rounded bg-slate-100 p-2 text-sm" dir="ltr">ETQAN_SYNC_URL=https://...
ETQAN_SYNC_TOKEN=...</pre>
        @endif
    </div>

    <h2 class="mb-2 text-lg font-bold">آخر المحاولات</h2>
    <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">بدأت</th>
                    <th class="p-3">الحالة</th>
                    <th class="p-3">سطور اتبعتت</th>
                    <th class="p-3">ملاحظة</th>
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($runs as $run)
                    <tr class="border-t border-slate-200">
                        <td class="p-3">{{ $run->started_at->format('Y-m-d H:i') }}</td>
                        <td class="p-3 font-medium {{ $run->status->color() }}">{{ $run->status->label() }}</td>
                        <td class="p-3">{{ $run->rows_sent }}</td>
                        <td class="p-3 text-sm text-slate-600">{{ $run->error }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">لسه مفيش محاولات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- لكل جدول: آخر تعديل اتبعت. مفيد لو عايز تتأكد إن جدول معيّن وصل --}}
    @if ($cursors->isNotEmpty())
        <details class="rounded-lg bg-white p-4 shadow">
            <summary class="cursor-pointer font-medium">تفاصيل الجداول</summary>
            <table class="mt-2 w-full text-right text-sm">
                @foreach ($cursors as $cursor)
                    <tr class="border-t border-slate-100">
                        <td class="p-2" dir="ltr">{{ $cursor->table_name }}</td>
                        <td class="p-2">{{ $cursor->last_updated_at?->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @endforeach
            </table>
        </details>
    @endif
@endsection
