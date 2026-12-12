<?php

namespace App\Http\Controllers;

use App\Models\PhieuThue;
use App\Services\NghiepVuPhieuThue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhieuThueController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $phieu = PhieuThue::with('chiTiet.coTrangPhuc.mauTrangPhuc')
            ->where('khach_hang_id', $request->user()->id)
            ->latest()
            ->get();

        return $request->wantsJson() ? response()->json($phieu) : view('rentals.orders', compact('phieu'));
    }

    public function huy(Request $request, PhieuThue $phieu, NghiepVuPhieuThue $nghiepVu): RedirectResponse|JsonResponse
    {
        $nghiepVu->huyBoiKhach($phieu, $request->user());

        return $request->wantsJson()
            ? response()->json($phieu)
            : back()->with('thong_bao', "Đã hủy phiếu #{$phieu->id}.");
    }
}
