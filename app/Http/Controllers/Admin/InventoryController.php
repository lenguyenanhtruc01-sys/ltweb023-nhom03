<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnhMau;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Services\DatThueTrangPhuc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        $categories = DanhMuc::withCount('mauTrangPhuc')
            ->orderBy('ten')
            ->get();

        $costumes = MauTrangPhuc::with([
            'danhMuc',
            'cacCo' => fn ($query) => $query->orderBy('co'),
            'anh' => fn ($query) => $query->orderBy('thu_tu')->orderBy('id'),
        ])
            ->orderByDesc('id')
            ->get();

        $sizes = CoTrangPhuc::with('mauTrangPhuc.danhMuc')
            ->orderBy('mau_trang_phuc_id')
            ->orderBy('co')
            ->paginate(20);

        return view('rentals.inventory', compact('categories', 'costumes', 'sizes'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ten' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:danh_muc,slug'],
        ]);

        $slug = $this->resolveUniqueSlug($data['slug'] ?? $data['ten'], DanhMuc::class);

        DanhMuc::create([
            'ten' => trim($data['ten']),
            'slug' => $slug,
        ]);

        return back()->with('thong_bao', 'Đã thêm danh mục mới.');
    }

    public function updateCategory(Request $request, DanhMuc $danhMuc): RedirectResponse
    {
        $data = $request->validate([
            'ten' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', Rule::unique('danh_muc', 'slug')->ignore($danhMuc->id)],
        ]);

        $slug = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : $this->resolveUniqueSlug($data['ten'], DanhMuc::class, $danhMuc->id);

        $danhMuc->update([
            'ten' => trim($data['ten']),
            'slug' => $slug,
        ]);

        return back()->with('thong_bao', 'Đã cập nhật danh mục.');
    }

    public function destroyCategory(DanhMuc $danhMuc): RedirectResponse
    {
        if ($danhMuc->mauTrangPhuc()->exists()) {
            return back()->withErrors(['danh_muc' => 'Không thể xóa danh mục đang chứa mẫu trang phục.']);
        }

        $danhMuc->delete();

        return back()->with('thong_bao', 'Đã xóa danh mục.');
    }

    public function storeCostume(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'danh_muc_id' => ['required', 'exists:danh_muc,id'],
            'ten' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'unique:mau_trang_phuc,slug'],
            'mo_ta' => ['nullable', 'string', 'max:2000'],
            'anh' => ['nullable', 'array'],
            'anh.*' => ['nullable', 'image', 'max:4096'],
        ]);

        $slug = $this->resolveUniqueSlug($data['slug'] ?? $data['ten'], MauTrangPhuc::class);

        DB::transaction(function () use ($request, $data, $slug): void {
            $costume = MauTrangPhuc::create([
                'danh_muc_id' => $data['danh_muc_id'],
                'ten' => trim($data['ten']),
                'slug' => $slug,
                'mo_ta' => $data['mo_ta'] ?? null,
            ]);

            $this->saveUploadedImages($costume, $request->file('anh', []));
        });

        return back()->with('thong_bao', 'Đã thêm mẫu trang phục mới.');
    }

    public function updateCostume(Request $request, MauTrangPhuc $mauTrangPhuc): RedirectResponse
    {
        $data = $request->validate([
            'danh_muc_id' => ['required', 'exists:danh_muc,id'],
            'ten' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', Rule::unique('mau_trang_phuc', 'slug')->ignore($mauTrangPhuc->id)],
            'mo_ta' => ['nullable', 'string', 'max:2000'],
        ]);

        $slug = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : $this->resolveUniqueSlug($data['ten'], MauTrangPhuc::class, $mauTrangPhuc->id);

        $mauTrangPhuc->update([
            'danh_muc_id' => $data['danh_muc_id'],
            'ten' => trim($data['ten']),
            'slug' => $slug,
            'mo_ta' => $data['mo_ta'] ?? null,
        ]);

        return back()->with('thong_bao', 'Đã cập nhật mẫu trang phục.');
    }

    public function destroyCostume(MauTrangPhuc $mauTrangPhuc): RedirectResponse
    {
        $hasOrders = $mauTrangPhuc->cacCo()
            ->whereHas('chiTietPhieu')
            ->exists();

        if ($hasOrders) {
            return back()->withErrors(['mau_trang_phuc' => 'Không thể xóa mẫu trang phục đã phát sinh phiếu thuê.']);
        }

        DB::transaction(function () use ($mauTrangPhuc): void {
            foreach ($mauTrangPhuc->anh as $image) {
                $this->deleteStoredImage($image->duong_dan);
            }

            $mauTrangPhuc->anh()->delete();
            $mauTrangPhuc->cacCo()->delete();
            $mauTrangPhuc->delete();
        });

        return back()->with('thong_bao', 'Đã xóa mẫu trang phục.');
    }

    public function storeSize(Request $request, MauTrangPhuc $mauTrangPhuc): RedirectResponse
    {
        $data = $request->validate([
            'co' => [
                'required',
                'string',
                'max:20',
                Rule::unique('co_trang_phuc', 'co')->where('mau_trang_phuc_id', $mauTrangPhuc->id),
            ],
            'so_chiec' => ['required', 'integer', 'min:0'],
            'gia_thue_ngay' => ['required', 'integer', 'min:0'],
            'tien_coc' => ['required', 'integer', 'min:0'],
        ]);

        $mauTrangPhuc->cacCo()->create([
            'co' => strtoupper(trim($data['co'])),
            'so_chiec' => $data['so_chiec'],
            'gia_thue_ngay' => $data['gia_thue_ngay'],
            'tien_coc' => $data['tien_coc'],
        ]);

        return back()->with('thong_bao', 'Đã thêm cỡ trang phục.');
    }

    public function updateSize(Request $request, CoTrangPhuc $coTrangPhuc, DatThueTrangPhuc $datThue): RedirectResponse
    {
        $data = $request->validate([
            'co' => [
                'required',
                'string',
                'max:20',
                Rule::unique('co_trang_phuc', 'co')
                    ->where('mau_trang_phuc_id', $coTrangPhuc->mau_trang_phuc_id)
                    ->ignore($coTrangPhuc->id),
            ],
            'so_chiec' => ['required', 'integer', 'min:0'],
            'gia_thue_ngay' => ['required', 'integer', 'min:0'],
            'tien_coc' => ['required', 'integer', 'min:0'],
        ]);

        $daCamKet = DB::transaction(function () use ($coTrangPhuc, $data, $datThue): ?int {
            // Khóa cỡ như luồng đặt thuê để không có phiếu mới chen vào giữa lúc kiểm và lúc sửa.
            $co = CoTrangPhuc::whereKey($coTrangPhuc->id)->lockForUpdate()->firstOrFail();
            // Chỉ cần kiểm khi giảm số chiếc; đổi giá hay tăng kho không ảnh hưởng phiếu đã nhận.
            if ((int) $data['so_chiec'] < (int) $co->so_chiec) {
                $daCamKet = $datThue->soChiecDaCamKet($co);
                if ((int) $data['so_chiec'] < $daCamKet) {
                    return $daCamKet;
                }
            }

            $co->update([
                'co' => strtoupper(trim($data['co'])),
                'so_chiec' => $data['so_chiec'],
                'gia_thue_ngay' => $data['gia_thue_ngay'],
                'tien_coc' => $data['tien_coc'],
            ]);

            return null;
        });

        if ($daCamKet !== null) {
            return back()->withInput()->withErrors([
                'so_chiec' => "Cỡ {$coTrangPhuc->co} đã nhận đặt tới {$daCamKet} chiếc trong cùng một ngày, không giảm xuống dưới số này được.",
            ]);
        }

        return back()->with('thong_bao', 'Đã cập nhật cỡ trang phục.');
    }

    public function destroySize(CoTrangPhuc $coTrangPhuc): RedirectResponse
    {
        if ($coTrangPhuc->chiTietPhieu()->exists()) {
            return back()->withErrors(['co_trang_phuc' => 'Không thể xóa cỡ đã có trong phiếu thuê.']);
        }

        $coTrangPhuc->delete();

        return back()->with('thong_bao', 'Đã xóa cỡ trang phục.');
    }

    public function storeImages(Request $request, MauTrangPhuc $mauTrangPhuc): RedirectResponse
    {
        $request->validate([
            'anh' => ['required', 'array', 'min:1'],
            'anh.*' => ['required', 'image', 'max:4096'],
            'mo_ta_anh' => ['nullable', 'string', 'max:255'],
        ]);

        $this->saveUploadedImages($mauTrangPhuc, $request->file('anh', []), $request->input('mo_ta_anh'));

        return back()->with('thong_bao', 'Đã tải ảnh mẫu lên.');
    }

    public function destroyImage(AnhMau $anhMau): RedirectResponse
    {
        $this->deleteStoredImage($anhMau->duong_dan);
        $anhMau->delete();

        return back()->with('thong_bao', 'Đã xóa ảnh mẫu.');
    }

    /**
     * @param  array<int, \Illuminate\Http\UploadedFile>  $files
     */
    private function saveUploadedImages(MauTrangPhuc $costume, array $files, ?string $caption = null): void
    {
        $nextOrder = ((int) $costume->anh()->max('thu_tu')) + 1;

        foreach ($files as $file) {
            if (! $file->isValid()) {
                continue;
            }

            $path = $file->store('costumes', 'public');
            $costume->anh()->create([
                'duong_dan' => $path,
                'mo_ta_anh' => $caption ?: $costume->ten,
                'thu_tu' => $nextOrder++,
            ]);
        }
    }

    private function deleteStoredImage(string $path): void
    {
        if (! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @param  class-string<DanhMuc|MauTrangPhuc>  $modelClass
     */
    private function resolveUniqueSlug(string $source, string $modelClass, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $counter = 2;

        while (
            $modelClass::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
