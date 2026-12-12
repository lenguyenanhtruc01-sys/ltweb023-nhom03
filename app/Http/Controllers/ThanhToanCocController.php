<?php

namespace App\Http\Controllers;

use App\Models\PhieuThue;
use App\Models\ThanhToanCoc;
use App\Services\DatCocPayOS;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ThanhToanCocController extends Controller
{
    public function store(Request $request, PhieuThue $phieu, DatCocPayOS $datCoc): RedirectResponse
    {
        abort_unless($phieu->khach_hang_id === $request->user()->id, 403);
        $giaoDich = $datCoc->batDau($phieu);

        return redirect()->route('rentals.deposit.show', $giaoDich, 303);
    }

    public function show(Request $request, ThanhToanCoc $giaoDich): View|JsonResponse
    {
        $phieu = $giaoDich->phieuThue;
        abort_unless($phieu->khach_hang_id === $request->user()->id, 403);
        $trangThai = $giaoDich->trangThaiHienThi();
        if ($trangThai === ThanhToanCoc::CHO_THANH_TOAN && $phieu->trang_thai !== 'cho_coc') {
            $trangThai = 'phieu_da_xu_ly';
        }

        if ($request->expectsJson()) {
            return response()->json(['trang_thai' => $trangThai])->header('Cache-Control', 'no-store');
        }

        return view('rentals.deposit', compact('giaoDich', 'phieu', 'trangThai'));
    }

    public function webhook(Request $request, DatCocPayOS $datCoc): Response
    {
        $datCoc->xuLyWebhook($request->getContent());

        return response()->noContent();
    }
}
