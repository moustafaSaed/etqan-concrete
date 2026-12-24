<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Supplier;
use App\Support\MaterialStock;
use App\Support\Money;
use App\Support\SupplierStatement;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\View\View;

// تقارير موديول الخامات: مديونيات الموردين، والمخزن. للعرض بس
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: reports.stock، reports.supplier-debts
// الحسابات والشغل الأساسي في: App\Support\MaterialStock، App\Support\SupplierStatement
class MaterialReportController extends Controller
{
    // تقرير مديونيات الموردين: اللي علينا لكل مورد، الأكبر فوق
    public function supplierDebts(): View
    {
        // الموردين اللي رصيدهم مش صفر بس
        $balances = array_filter(SupplierStatement::allBalances(), fn ($balance) => ! BigDecimal::of($balance)->isZero());
        uasort($balances, fn ($a, $b) => BigDecimal::of($b)->compareTo($a));

        // إجمالي اللي علينا (الأرصدة الموجبة)، وإجمالي اللي لينا (لو دفعنا لمورد زيادة)
        $totalOwed = BigDecimal::zero();
        $totalAdvance = BigDecimal::zero();
        foreach ($balances as $balance) {
            if (BigDecimal::of($balance)->isPositive()) {
                $totalOwed = $totalOwed->plus($balance);
            } else {
                $totalAdvance = $totalAdvance->plus(BigDecimal::of($balance)->negated());
            }
        }

        return view('reports.supplier-debts', [
            'balances' => $balances,
            'suppliers' => Supplier::whereIn('id', array_keys($balances))->get()->keyBy('id'),
            'totalOwed' => Money::format($totalOwed),
            'totalAdvance' => Money::format($totalAdvance),
        ]);
    }

    // تقرير المخزن: لكل خامة رصيد أول الفترة، والمشتريات، والاستهلاك، والتسويات، والرصيد آخر الفترة
    public function stock(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $rows = [];
        foreach (Material::orderByDesc('is_active')->orderBy('name')->get() as $material) {
            $rows[] = ['material' => $material] + MaterialStock::for($material, $filters['from'] ?? null, $filters['to'] ?? null);
        }

        return view('reports.stock', ['rows' => $rows, 'filters' => $filters]);
    }
}
