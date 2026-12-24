<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات الموظفين. مفيش مسح: الموظف عليه مرتبات، فبنوقفه بدل المسح
// السكة: routes/modules/payroll.php ← الكنترولر ده ← الشاشات: employees.form، employees.index، employees.show
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $employees = Employee::query()
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('job_title', 'like', "%{$search}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('employees.index', compact('employees', 'search'));
    }

    // صفحة الموظف: بياناته، وحركاته المفتوحة، وقسايم مرتباته اللي فاتت
    public function show(Employee $employee): View
    {
        return view('employees.show', [
            'employee' => $employee,
            // الحركات اللي لسه متصرفتش في مسير
            'openEntries' => $employee->payrollEntries()->whereNull('payroll_run_id')->orderByDesc('entry_date')->orderByDesc('id')->get(),
            'lines' => $employee->payrollLines()->with('payrollRun')->get()->sortByDesc(fn ($line) => $line->payrollRun->month),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Employee(['is_active' => true, 'overtime_hour_rate' => '0']));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Employee::create($this->validated($request));

        return redirect()->route('employees.show', $employee)->with('success', 'اتضاف الموظف');
    }

    public function edit(Employee $employee): View
    {
        return $this->form($employee);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        // تغيير المرتب هنا مش بيأثر على حركات الإضافي والغياب القديمة (مبلغها محفوظ)
        // ولا على المسيرات اللي اتصرفت
        $employee->update($this->validated($request, $employee));

        return redirect()->route('employees.show', $employee)->with('success', 'اتعدّلت بيانات الموظف');
    }

    private function form(Employee $employee): View
    {
        return view('employees.form', [
            'employee' => $employee,
            // السواقين اللي مش مربوطين بموظف تاني (أو المربوط بالموظف ده نفسه)
            'drivers' => Driver::whereDoesntHave('employee', fn ($q) => $q->where('id', '!=', $employee->id ?? 0))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'hire_date' => ['nullable', 'date'],
            'monthly_salary' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'overtime_hour_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999'],
            // السواق ميتربطش بأكتر من موظف
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id', Rule::unique('employees')->ignore($employee)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
