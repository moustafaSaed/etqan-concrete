<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات المشاريع: القايمة، والإضافة، والتعديل
// كشف حساب المشروع موجود في كشف حساب العميل (ReportController::statement) بفلتر المشروع
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: projects.form، projects.index
class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->with('customer') // بنجيب العملاء مرة واحدة بدل استعلام لكل مشروع
            ->orderBy('name')
            ->paginate(25);

        return view('projects.index', compact('projects'));
    }

    public function create(Request $request): View
    {
        // لو جاي من صفحة عميل، الرابط بيبقى فيه ?customer_id=5 فبنختار العميل ده جاهز
        $project = new Project(['customer_id' => $request->integer('customer_id') ?: null]);

        return view('projects.form', [
            'project' => $project,
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = Project::create($this->validated($request));

        // نرجع لصفحة العميل عشان نشوف المشروع الجديد وسط مشاريعه
        return redirect()->route('customers.show', $project->customer_id)->with('success', 'اتضاف المشروع');
    }

    public function edit(Project $project): View
    {
        return view('projects.form', [
            'project' => $project,
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($this->validated($request, $project));

        // لو المشروع اتنقل لعميل تاني، أسعاره الخاصة تتنقل معاه للعميل الجديد
        // عشان قايمة الأسعار متعرضش المشروع تحت عميله القديم
        $project->priceLists()->update(['customer_id' => $project->customer_id]);

        return redirect()->route('customers.show', $project->customer_id)->with('success', 'اتعدّل المشروع');
    }

    private function validated(Request $request, ?Project $project = null): array
    {
        return $request->validate([
            // exists = لازم رقم العميل يكون موجود فعلًا في جدول العملاء
            // ومينفعش ننقل المشروع لعميل تاني بعد ما بقى عليه حسابات: نقلاته كانت هتروح للعميل الجديد
            // ومدفوعاته وفواتيره تفضل عند القديم، والمديونيتين يبقوا غلط
            'customer_id' => ['required', 'integer', 'exists:customers,id',
                Rule::when($project?->hasAccountMovements() ?? false, [Rule::in([$project?->customer_id])])],
            'name' => [
                'required', 'string', 'max:255',
                // اسم المشروع ميتكررش عند نفس العميل (عميل تاني عادي يبقى عنده نفس الاسم)
                Rule::unique('projects')
                    ->where('customer_id', $request->input('customer_id'))
                    ->ignore($project),
            ],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.in' => 'المشروع ده عليه نقلات أو مدفوعات أو فواتير، فمينفعش يتنقل لعميل تاني. اعمل مشروع جديد عند العميل التاني.',
        ]);
    }
}
