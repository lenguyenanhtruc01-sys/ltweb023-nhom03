<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoTrangPhuc;
use App\Models\PhieuThue;
use App\Services\DatThueTrangPhuc;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalApiController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $request->merge([
            'tu_ngay' => $request->input('tu_ngay', $request->input('bat_dau', $request->input('start'))),
            'den_ngay' => $request->input('den_ngay', $request->input('ket_thuc', $request->input('end'))),
            'co' => $request->input('co', $request->input('co_size')),
            'danh_muc' => $request->input('danh_muc', $request->input('danh_muc_slug', $request->input('category'))),
        ]);

        $data = $request->validate([
            'tu_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'co' => ['nullable', 'string', 'max:20'],
            'danh_muc_id' => ['nullable', 'integer', 'exists:danh_muc,id'],
            'danh_muc' => ['nullable', 'string', 'max:140'],
        ]);

        $start = CarbonImmutable::createFromFormat('Y-m-d', $data['tu_ngay'])->startOfDay();
        $end = CarbonImmutable::createFromFormat('Y-m-d', $data['den_ngay'])->startOfDay();
        $sizeFilter = strtoupper(trim((string) ($data['co'] ?? '')));

        $categoryFilter = trim((string) ($data['danh_muc'] ?? ''));

        $sizes = CoTrangPhuc::with([
            'mauTrangPhuc.danhMuc',
            'mauTrangPhuc.anh' => fn ($query) => $query->orderBy('thu_tu')->orderBy('id'),
        ])
            ->when($sizeFilter !== '', fn ($q) => $q->where('co', $sizeFilter))
            ->when(! empty($data['danh_muc_id']), fn ($q) => $q->whereHas(
                'mauTrangPhuc',
                fn ($mau) => $mau->where('danh_muc_id', $data['danh_muc_id'])
            ))
            ->when($categoryFilter !== '', fn ($q) => $q->whereHas(
                'mauTrangPhuc.danhMuc',
                fn ($danhMuc) => $danhMuc->where('slug', $categoryFilter)
            ))
            ->orderBy('mau_trang_phuc_id')
            ->orderBy('co')
            ->get();

        $result = [];
        foreach ($sizes as $size) {
            $used = (int) PhieuThue::query()
                ->overlappingRental($start, $end)
                ->join('chi_tiet_phieu', 'chi_tiet_phieu.phieu_thue_id', '=', 'phieu_thue.id')
                ->where('chi_tiet_phieu.co_trang_phuc_id', $size->id)
                ->sum('chi_tiet_phieu.so_luong');
            $available = max(0, (int) $size->so_chiec - $used);

            if ($available > 0) {
                $result[] = [
                    'co_trang_phuc_id' => $size->id,
                    'mau_trang_phuc_id' => $size->mau_trang_phuc_id,
                    'ten_mau' => $size->mauTrangPhuc->ten,
                    'co' => $size->co,
                    'so_con_trong' => $available,
                    'gia_thue_ngay' => (int) $size->gia_thue_ngay,
                    'tien_coc' => (int) $size->tien_coc,
                    'slug' => $size->mauTrangPhuc->slug,
                    'danh_muc' => [
                        'id' => $size->mauTrangPhuc->danhMuc->id,
                        'ten' => $size->mauTrangPhuc->danhMuc->ten,
                        'slug' => $size->mauTrangPhuc->danhMuc->slug,
                    ],
                    'anh' => $size->mauTrangPhuc->anh->first()?->duong_dan,
                    'trang_thai' => 'con_trong',
                ];
            }
        }

        return response()->json([
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $end->toDateString(),
            'tong_ket_qua' => count($result),
            'ket_qua' => $result,
        ]);
    }

    public function store(Request $request, DatThueTrangPhuc $service): JsonResponse
    {
        $items = $request->input('items', $request->input('chi_tiet', $request->input('dong')));
        if (! is_array($items) && $request->filled('co_trang_phuc_id')) {
            $items = [[
                'co_trang_phuc_id' => $request->input('co_trang_phuc_id'),
                'so_luong' => $request->input('so_luong', 1),
            ]];
        }
        $request->merge([
            'tu_ngay' => $request->input('tu_ngay', $request->input('bat_dau', $request->input('start'))),
            'den_ngay' => $request->input('den_ngay', $request->input('ket_thuc', $request->input('end'))),
            'items' => $items,
        ]);

        $data = $request->validate([
            'tu_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.co_trang_phuc_id' => ['required', 'integer', 'distinct'],
            'items.*.so_luong' => ['required', 'integer', 'min:1'],
        ]);

        $items = array_map(
            fn (array $item): array => [
                'co_trang_phuc_id' => (int) $item['co_trang_phuc_id'],
                'so_luong' => (int) $item['so_luong'],
            ],
            $data['items']
        );

        $rental = $service->dat(
            $request->user(),
            CarbonImmutable::createFromFormat('Y-m-d', $data['tu_ngay'])->startOfDay(),
            CarbonImmutable::createFromFormat('Y-m-d', $data['den_ngay'])->startOfDay(),
            $items
        );

        return response()->json([
            'message' => 'Đặt thuê thành công.',
            'phieu_thue' => $rental,
        ], 201);
    }
}
