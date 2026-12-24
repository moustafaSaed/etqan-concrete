{{-- قايمة كل المشاريع لكل العملاء --}}
{{-- جاية من: ProjectController::index() --}}
@extends('layouts.app')

@section('title', 'المشاريع')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">المشاريع</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('projects.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ مشروع جديد</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">المشروع</th>
                    <th class="p-3">العميل</th>
                    <th class="p-3">الموقع</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($projects as $project)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $project->name }}</td>
                        <td class="p-3"><a href="{{ route('customers.show', $project->customer) }}" class="text-blue-700 hover:underline">{{ $project->customer->name }}</a></td>
                        <td class="p-3">{{ $project->location }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('projects.edit', $project) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">مفيش مشاريع لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $projects->links() }}</div>
@endsection
