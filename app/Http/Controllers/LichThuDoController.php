<?php

namespace App\Http\Controllers;

use App\Models\LichThuDo;
use App\Models\MauTrangPhuc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LichThuDoController extends Controller
{
    public function index(Request $request): View
    {
        return view('rentals.fittings', [
            'lichHen' => LichThuDo::with('mauTrangPhuc')->where('khach_hang_id', $request->user()->id)
                ->orderByDesc('hen_luc')->get(),
            'mau' => MauTrangPhuc::orderBy('ten')->get(['id', 'ten']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'hen_luc' => ['required', 'date', 'after:now'],
            'mau_trang_phuc_id' => ['nullable', 'integer', 'exists:mau_trang_phuc,id'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        LichThuDo::forceCreate($duLieu + ['khach_hang_id' => $request->user()->id]);

        return back()->with('thong_bao', 'Đã gửi lịch hẹn thử đồ, cửa hàng sẽ xác nhận.');
    }
}
