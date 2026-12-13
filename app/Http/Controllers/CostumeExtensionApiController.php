<?php

namespace App\Http\Controllers;

use App\Models\MauTrangPhuc;
use App\Services\ClassRentalDiscountService;
use App\Services\SizeRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CostumeExtensionApiController extends Controller
{
    public function recommendSize(Request $request, SizeRecommendationService $recommender): JsonResponse
    {
        $data = $request->validate([
            'chieu_cao' => ['required', 'numeric', 'min:100', 'max:230'],
            'can_nang' => ['required', 'numeric', 'min:25', 'max:180'],
            'vong_1' => ['nullable', 'numeric', 'min:50', 'max:160'],
            'vong_2' => ['nullable', 'numeric', 'min:40', 'max:150'],
            'vong_3' => ['nullable', 'numeric', 'min:55', 'max:170'],
            'mau_slug' => ['nullable', 'string', 'exists:mau_trang_phuc,slug'],
        ]);

        // null = không chọn mẫu (mọi cỡ đều được); [] = mẫu đã chọn hiện không còn cỡ nào.
        $availableSizes = null;
        if (! empty($data['mau_slug'])) {
            $costume = MauTrangPhuc::with('cacCo')
                ->where('slug', $data['mau_slug'])
                ->first();

            $availableSizes = $costume?->cacCo
                ->where('so_chiec', '>', 0)
                ->pluck('co')
                ->all() ?? [];
        }

        return response()->json(
            $recommender->recommend($data, $availableSizes)
        );
    }

    public function classDiscount(Request $request, ClassRentalDiscountService $discountService): JsonResponse
    {
        $data = $request->validate([
            'so_luong' => ['required', 'integer', 'min:1', 'max:500'],
            'gia_thue_ngay' => ['required', 'integer', 'min:0'],
            'so_ngay' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        return response()->json(
            $discountService->calculate(
                (int) $data['so_luong'],
                (int) $data['gia_thue_ngay'],
                (int) ($data['so_ngay'] ?? 1)
            )
        );
    }
}
