<?php

namespace App\Http\Controllers\NhanVien;

use App\Http\Controllers\Controller;
use App\Models\LichThuDo;
use App\Models\PhieuThue;
use App\Services\DatThueTrangPhuc;
use App\Models\ThanhToanCoc;
use App\Services\NghiepVuPhieuThue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class GiaoNhanController extends Controller
{
    public function index(Request $request): View
    {
        DatThueTrangPhuc::huyPhieuChoCocHetHan();

        $ngay = Carbon::parse($request->validate(['ngay' => ['nullable', 'date']])['ngay'] ?? today())->startOfDay();
        $kemTheo = ['khachHang', 'chiTiet.coTrangPhuc.mauTrangPhuc'];

        return view('rentals.handover', [
            'ngay' => $ngay,
            'choCoc' => PhieuThue::with($kemTheo)->where('trang_thai', 'cho_coc')->orderBy('tu_ngay')->get(),
            'canGiao' => PhieuThue::with($kemTheo)->where('trang_thai', 'da_coc')
                ->whereDate('tu_ngay', '<=', $ngay)->orderBy('tu_ngay')->get(),
            'canNhan' => PhieuThue::with($kemTheo)->where('trang_thai', 'dang_thue')
                ->orderBy('den_ngay')->get(),
            'lichThu' => LichThuDo::with(['khachHang', 'mauTrangPhuc'])
                ->whereDate('hen_luc', $ngay)->orderBy('hen_luc')->get(),
            'cocCanDoiSoat' => ThanhToanCoc::where('trang_thai', ThanhToanCoc::CAN_DOI_SOAT)->latest('nhan_luc')->get(),
        ]);
    }

    public function xacNhanCoc(PhieuThue $phieu, NghiepVuPhieuThue $nghiepVu): RedirectResponse
    {
        $nghiepVu->xacNhanCoc($phieu);

        return back()->with('thong_bao', "Phiếu #{$phieu->id} đã nhận cọc ".number_format($phieu->tien_coc_da_nhan, 0, ',', '.').' ₫.');
    }

    public function giao(Request $request, PhieuThue $phieu, NghiepVuPhieuThue $nghiepVu): RedirectResponse
    {
        $nghiepVu->giaoDo($phieu, $request->user());

        return back()->with('thong_bao', "Đã giao đồ phiếu #{$phieu->id}.");
    }

    public function formTraDo(PhieuThue $phieu): View
    {
        abort_unless($phieu->trang_thai === 'dang_thue', 404);

        return view('rentals.return', ['phieu' => $phieu->load('khachHang', 'chiTiet.coTrangPhuc.mauTrangPhuc')]);
    }

    public function traDo(Request $request, PhieuThue $phieu, NghiepVuPhieuThue $nghiepVu): RedirectResponse
    {
        $tinhTrang = $request->validate([
            'tinh_trang' => ['required', 'array'],
            'tinh_trang.*' => ['array'],
            'tinh_trang.*.*' => ['nullable', 'integer', 'min:0'],
        ])['tinh_trang'];

        ['phieu' => $phieu, 'phieu_thieu_do' => $phieuThieuDo] = $nghiepVu->traDo($phieu, $request->user(), $tinhTrang, now());

        $thongBao = sprintf(
            'Phiếu #%d: %s. Tổng phí %s ₫, hoàn cọc %s ₫, thu thêm %s ₫.',
            $phieu->id, $phieu->nhanTrangThai(), number_format($phieu->tong_phi, 0, ',', '.'),
            number_format($phieu->tien_hoan_coc, 0, ',', '.'), number_format($phieu->tien_thu_them, 0, ',', '.'),
        );
        if ($phieuThieuDo !== []) {
            $thongBao .= ' Cảnh báo: Thiếu đồ cho phiếu #'.implode(', #', $phieuThieuDo).'.';
        }

        return redirect()->route('rentals.handover')->with('thong_bao', $thongBao);
    }

    public function xacNhanLichThu(LichThuDo $lich): RedirectResponse
    {
        $lich->forceFill(['trang_thai' => 'da_xac_nhan'])->save();

        return back()->with('thong_bao', 'Đã xác nhận lịch thử đồ.');
    }
}
