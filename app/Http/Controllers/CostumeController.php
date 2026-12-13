<?php

namespace App\Http\Controllers;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Services\ClassRentalDiscountService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CostumeController extends Controller
{
    public function available(Request $request): View
    {
        return view('rentals.available', [
            'categories' => DanhMuc::orderBy('ten')->get(),
            'availableSizes' => CoTrangPhuc::select('co')->distinct()->orderBy('co')->pluck('co'),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'danh_muc' => ['nullable', 'string', 'max:140'],
            'co' => ['nullable', 'string', 'max:20'],
            'gia_tu' => ['nullable', 'integer', 'min:0'],
            'gia_den' => ['nullable', 'integer', 'min:0'],
        ]);

        $keyword = trim((string) ($filters['q'] ?? ''));
        $categorySlug = trim((string) ($filters['danh_muc'] ?? ''));
        $size = strtoupper(trim((string) ($filters['co'] ?? '')));
        $minPrice = $filters['gia_tu'] ?? null;
        $maxPrice = $filters['gia_den'] ?? null;

        $query = MauTrangPhuc::with([
            'danhMuc',
            'cacCo' => fn ($q) => $q->orderBy('gia_thue_ngay'),
            'anh' => fn ($q) => $q->orderBy('thu_tu')->orderBy('id'),
        ]);

        if ($keyword !== '') {
            $query->where(function ($sub) use ($keyword): void {
                $sub->where('ten', 'like', '%'.$keyword.'%')
                    ->orWhere('mo_ta', 'like', '%'.$keyword.'%');
            });
        }

        if ($categorySlug !== '') {
            $query->whereHas('danhMuc', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($size !== '' || $minPrice !== null || $maxPrice !== null) {
            $query->whereHas('cacCo', function ($q) use ($size, $minPrice, $maxPrice): void {
                if ($size !== '') {
                    $q->where('co', $size);
                }
                if ($minPrice !== null) {
                    $q->where('gia_thue_ngay', '>=', $minPrice);
                }
                if ($maxPrice !== null) {
                    $q->where('gia_thue_ngay', '<=', $maxPrice);
                }
            });
        }

        $costumes = $query->orderByDesc('id')->paginate(24)->withQueryString();
        $categories = DanhMuc::orderBy('ten')->get();
        $availableSizes = CoTrangPhuc::query()
            ->select('co')
            ->distinct()
            ->orderBy('co')
            ->pluck('co');

        return view('costumes.index', [
            'costumes' => $costumes,
            'categories' => $categories,
            'availableSizes' => $availableSizes,
            'filters' => [
                'q' => $keyword,
                'danh_muc' => $categorySlug,
                'co' => $size,
                'gia_tu' => $minPrice,
                'gia_den' => $maxPrice,
            ],
        ]);
    }

    public function show(string $slug, ClassRentalDiscountService $discountService): View
    {
        $costume = MauTrangPhuc::with([
            'danhMuc',
            'cacCo' => fn ($q) => $q->orderBy('co'),
            'anh' => fn ($q) => $q->orderBy('thu_tu')->orderBy('id'),
        ])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = MauTrangPhuc::with([
            'danhMuc',
            'cacCo' => fn ($q) => $q->orderBy('gia_thue_ngay'),
            'anh' => fn ($q) => $q->orderBy('thu_tu')->orderBy('id'),
        ])
            ->where('danh_muc_id', $costume->danh_muc_id)
            ->where('id', '!=', $costume->id)
            ->limit(3)
            ->get();

        $classTiers = $discountService->tiers();

        return view('costumes.show', compact('costume', 'related', 'classTiers'));
    }
}
