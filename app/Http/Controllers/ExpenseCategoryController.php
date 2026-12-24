<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات بنود المصروفات. مفيش مسح: البند عليه مصروفات، فبنوقفه بدل المسح
// السكة: routes/modules/cash.php ← الكنترولر ده ← الشاشات: expense-categories.form، expense-categories.index
class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        $categories = ExpenseCategory::orderByDesc('is_active')->orderBy('name')->get();

        return view('expense-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('expense-categories.form', ['category' => new ExpenseCategory(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        ExpenseCategory::create($this->validated($request));

        return redirect()->route('expense-categories.index')->with('success', 'اتضاف البند');
    }

    public function edit(ExpenseCategory $expenseCategory): View
    {
        return view('expense-categories.form', ['category' => $expenseCategory]);
    }

    public function update(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->update($this->validated($request, $expenseCategory));

        return redirect()->route('expense-categories.index')->with('success', 'اتعدّل البند');
    }

    private function validated(Request $request, ?ExpenseCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories')->ignore($category)],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
