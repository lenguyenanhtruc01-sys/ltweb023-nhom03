<?php

namespace App\Http\Controllers;

use App\Models\CoTrangPhuc;
use App\Services\RentalStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminDashboardController extends Controller
{
    public function index(Request $request, RentalStatistics $statistics): View
    {
        $filters = Validator::make($request->query(), [
            'thang' => ['sometimes', 'required', 'string', 'date_format:Y-m'],
            'nhom' => ['sometimes', 'required', 'in:ngay,thang'],
        ]);

        $validated = $filters->fails() ? [] : $filters->validated();
        $month = $validated['thang'] ?? now()->format('Y-m');
        $group = $validated['nhom'] ?? 'ngay';
        $report = $statistics->summarize(CarbonImmutable::createFromFormat('!Y-m', $month), $group === 'thang');

        return view('rentals.admin', $report + [
            'month' => $month,
            'group' => $group,
            'filterInvalid' => $filters->fails(),
        ]);
    }

    public function inventory(): View
    {
        $sizes = CoTrangPhuc::with('mauTrangPhuc.danhMuc')
            ->orderBy('mau_trang_phuc_id')
            ->orderBy('co')
            ->paginate(20);

        return view('rentals.inventory', ['sizes' => $sizes]);
    }
}
