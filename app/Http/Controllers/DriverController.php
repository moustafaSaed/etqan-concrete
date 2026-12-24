<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// شاشات السواقين (مبدئي). مفيش مسح: السواق عليه نقلات، فبنوقفه بدل المسح
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: drivers.form، drivers.index
class DriverController extends Controller
{
    public function index(): View
    {
        return view('drivers.index', ['drivers' => Driver::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('drivers.form', ['driver' => new Driver(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Driver::create($this->validated($request));

        return redirect()->route('drivers.index')->with('success', 'اتضاف السواق');
    }

    public function edit(Driver $driver): View
    {
        return view('drivers.form', compact('driver'));
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $driver->update($this->validated($request));

        return redirect()->route('drivers.index')->with('success', 'اتعدّل السواق');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
