@extends('layouts.store')

@section('title', $costume->ten)

@section('content')
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('costumes.index') }}">Danh mục</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('costumes.index', ['danh_muc' => $costume->danhMuc->slug]) }}">{{ $costume->danhMuc->ten }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $costume->ten }}</span>
    </nav>

    <article class="costume-detail">
        <div>
            @php $mainImage = $costume->anh->first(); @endphp
            @if ($mainImage)
                <img
                    src="{{ str_starts_with($mainImage->duong_dan, 'http') ? $mainImage->duong_dan : asset('storage/' . $mainImage->duong_dan) }}"
                    alt="{{ $mainImage->mo_ta_anh ?? $costume->ten }}"
                    style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 0.75rem; display: block;"
                >
            @else
                <div class="image-placeholder detail-image">Ảnh trang phục</div>
            @endif

            @if ($costume->anh->count() > 1)
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem;">
                    @foreach ($costume->anh as $image)
                        <img
                            src="{{ str_starts_with($image->duong_dan, 'http') ? $image->duong_dan : asset('storage/' . $image->duong_dan) }}"
                            alt="{{ $image->mo_ta_anh ?? $costume->ten }}"
                            style="width: 5rem; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 0.4rem; border: 1px solid var(--line);"
                        >
                    @endforeach
                </div>
            @endif
        </div>

        <div class="detail-content">
            <p class="category">{{ $costume->danhMuc->ten }}</p>
            <h1>{{ $costume->ten }}</h1>
            @php $minPrice = $costume->cacCo->min('gia_thue_ngay'); @endphp
            @if ($minPrice !== null)
                <p class="rental-price">Từ {{ number_format($minPrice, 0, ',', '.') }} ₫ <small>/ bộ / ngày</small></p>
            @endif
            @if ($costume->mo_ta)
                <p class="description">{{ $costume->mo_ta }}</p>
            @endif

            <h2 style="font-size: 1.15rem; margin-top: 1.25rem;">Bảng cỡ, tồn kho &amp; giá thuê</h2>
            <div style="overflow-x: auto; margin-top: 0.5rem;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr>
                            <th style="padding: 0.5rem; border-bottom: 1px solid var(--line);">Cỡ</th>
                            <th style="padding: 0.5rem; border-bottom: 1px solid var(--line);">Số chiếc</th>
                            <th style="padding: 0.5rem; border-bottom: 1px solid var(--line);">Giá/ngày</th>
                            <th style="padding: 0.5rem; border-bottom: 1px solid var(--line);">Cọc/chiếc</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($costume->cacCo as $size)
                            <tr>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--line); font-weight: 700;">{{ $size->co }}</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--line);">{{ $size->so_chiec }}</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--line);">{{ number_format($size->gia_thue_ngay, 0, ',', '.') }} ₫</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--line);">{{ number_format($size->tien_coc, 0, ',', '.') }} ₫</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="padding: 0.5rem;">Chưa cập nhật cỡ cho mẫu này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <section style="margin-top: 1.5rem; padding: 1rem; background: var(--surface); border: 1px solid var(--line); border-radius: 0.65rem;" aria-labelledby="size-helper-title">
                <h2 id="size-helper-title" style="font-size: 1.1rem;">Gợi ý cỡ theo số đo</h2>
                <form id="size-helper-form" style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.65rem; align-items: end;">
                    <label style="display: grid; gap: 0.2rem; font-size: 0.85rem;">
                        Chiều cao (cm)
                        <input type="number" name="chieu_cao" min="100" max="230" required placeholder="162" style="width: 6.5rem; padding: 0.4rem; border: 1px solid var(--line); border-radius: 0.35rem;">
                    </label>
                    <label style="display: grid; gap: 0.2rem; font-size: 0.85rem;">
                        Cân nặng (kg)
                        <input type="number" name="can_nang" min="25" max="180" required placeholder="50" style="width: 6.5rem; padding: 0.4rem; border: 1px solid var(--line); border-radius: 0.35rem;">
                    </label>
                    <label style="display: grid; gap: 0.2rem; font-size: 0.85rem;">
                        Vòng 1 / 2 / 3 (tùy chọn)
                        <span style="display: flex; gap: 0.35rem;">
                            <input type="number" name="vong_1" min="50" max="160" placeholder="V1" style="width: 4rem; padding: 0.4rem; border: 1px solid var(--line); border-radius: 0.35rem;">
                            <input type="number" name="vong_2" min="40" max="150" placeholder="V2" style="width: 4rem; padding: 0.4rem; border: 1px solid var(--line); border-radius: 0.35rem;">
                            <input type="number" name="vong_3" min="55" max="170" placeholder="V3" style="width: 4rem; padding: 0.4rem; border: 1px solid var(--line); border-radius: 0.35rem;">
                        </span>
                    </label>
                    <button type="submit" style="padding: 0.45rem 0.9rem; background: var(--accent); color: #fff; border: 1px solid var(--accent); border-radius: 0.35rem; cursor: pointer;">Gợi ý cỡ</button>
                </form>
                <p id="size-helper-result" style="margin-top: 0.6rem; font-size: 0.9rem; color: var(--accent);"></p>
            </section>

            @if ($classTiers !== [])
                <section style="margin-top: 1rem; padding: 1rem; background: var(--surface); border: 1px solid var(--line); border-radius: 0.65rem;" aria-labelledby="class-discount-title">
                    <h2 id="class-discount-title" style="font-size: 1.1rem;">Ưu đãi thuê theo lớp (Kỷ yếu / Nhóm)</h2>
                    <ul style="margin: 0.5rem 0 0; padding-left: 1.2rem; font-size: 0.9rem;">
                        @foreach ($classTiers as $minQty => $percent)
                            <li>Từ <strong>{{ $minQty }} bộ</strong> trở lên: giảm <strong>{{ $percent }}%</strong> tiền thuê</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="related" aria-labelledby="related-title">
            <h2 id="related-title">Mẫu cùng loại</h2>
            <div class="costume-grid">
                @foreach ($related as $item)
                    @include('costumes.card', ['costume' => $item, 'heading' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif

    <script>
        document.getElementById('size-helper-form')?.addEventListener('submit', async function (event) {
            event.preventDefault();
            const form = event.currentTarget;
            const params = new URLSearchParams(new FormData(form));
            params.set('mau_slug', @json($costume->slug));

            const output = document.getElementById('size-helper-result');
            output.textContent = 'Đang tính toán...';

            const response = await fetch(@json(route('api.sizes.recommend')) + '?' + params.toString());
            if (!response.ok) {
                output.textContent = 'Vui lòng nhập chiều cao và cân nặng hợp lệ.';
                return;
            }
            const data = await response.json();
            output.textContent = `Gợi ý cỡ ${data.co_goi_y} (${data.diem_phu_hop}% phù hợp) — ${data.ly_do}`;
        });
    </script>
@endsection
