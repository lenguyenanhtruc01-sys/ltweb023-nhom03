@extends('layouts.operations')

@section('title', 'Danh mục và kho')
@section('description', 'Quản lý danh mục, mẫu trang phục, ảnh mẫu, số lượng, giá thuê và tiền cọc theo từng cỡ.')

@section('content')
    <div style="display: grid; gap: 1.25rem;">
        <section class="panel" aria-labelledby="category-title">
            <h2 id="category-title">Quản lý danh mục</h2>
            <form method="post" action="{{ route('admin.categories.store') }}" class="filters" style="margin-top: 0.75rem;">
                @csrf
                <label>
                    Tên danh mục
                    <input type="text" name="ten" placeholder="VD: Áo dài, Đồ kỷ yếu" required>
                </label>
                <label>
                    Slug (tùy chọn)
                    <input type="text" name="slug" placeholder="ao-dai">
                </label>
                <button type="submit">Thêm danh mục</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Tên danh mục</th>
                            <th scope="col">Slug</th>
                            <th scope="col" class="number">Số mẫu</th>
                            <th scope="col">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <form method="post" action="{{ route('admin.categories.update', $category) }}" class="filters">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="ten" value="{{ $category->ten }}" aria-label="Tên danh mục" required>
                                        <input type="text" name="slug" value="{{ $category->slug }}" aria-label="Slug danh mục">
                                        <button type="submit">Lưu</button>
                                    </form>
                                </td>
                                <td>{{ $category->slug }}</td>
                                <td class="number">{{ $category->mau_trang_phuc_count }}</td>
                                <td>
                                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="padding: 0.35rem 0.65rem; border: 1px solid #aabdb1; border-radius: 0.4rem; background: #fff; cursor: pointer;">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Chưa có danh mục nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" aria-labelledby="costume-create-title">
            <h2 id="costume-create-title">Thêm mẫu trang phục mới</h2>
            <form method="post" action="{{ route('admin.costumes.store') }}" enctype="multipart/form-data" style="display: grid; gap: 0.75rem; margin-top: 0.75rem;">
                @csrf
                <div class="filters">
                    <label>
                        Danh mục
                        <select name="danh_muc_id" required>
                            <option value="">-- Chọn danh mục --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->ten }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Tên mẫu trang phục
                        <input type="text" name="ten" placeholder="VD: Áo dài trắng lụa" required>
                    </label>
                    <label>
                        Slug (tùy chọn)
                        <input type="text" name="slug" placeholder="ao-dai-trang-lua">
                    </label>
                    <label>
                        Ảnh mẫu (chọn nhiều ảnh)
                        <input type="file" name="anh[]" accept="image/*" multiple>
                    </label>
                </div>
                <label style="display: grid; gap: 0.2rem; font-size: 0.85rem; color: var(--muted);">
                    Mô tả
                    <textarea name="mo_ta" rows="2" style="padding: 0.45rem 0.65rem; border: 1px solid #aabdb1; border-radius: 0.4rem; font: inherit;" placeholder="Chất liệu, phụ kiện đi kèm..."></textarea>
                </label>
                <div>
                    <button type="submit" style="min-height: 2.65rem; padding: 0.4rem 1rem; color: #fff; background: var(--green); border: 1px solid var(--green); border-radius: 0.4rem; font: inherit; cursor: pointer;">Thêm mẫu trang phục</button>
                </div>
            </form>
        </section>

        <section class="panel" aria-labelledby="costumes-manage-title">
            <h2 id="costumes-manage-title">Danh sách mẫu trang phục, cỡ &amp; ảnh</h2>
            @forelse ($costumes as $costume)
                <article style="margin-top: 1rem; padding: 1rem; border: 1px solid var(--line); border-radius: 0.6rem; background: var(--canvas);">
                    <form method="post" action="{{ route('admin.costumes.update', $costume) }}" style="display: grid; gap: 0.6rem;">
                        @csrf
                        @method('PUT')
                        <div class="filters">
                            <label>
                                Danh mục
                                <select name="danh_muc_id" required>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected($category->id === $costume->danh_muc_id)>{{ $category->ten }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                Tên mẫu
                                <input type="text" name="ten" value="{{ $costume->ten }}" required>
                            </label>
                            <label>
                                Slug
                                <input type="text" name="slug" value="{{ $costume->slug }}" required>
                            </label>
                            <label style="min-width: 16rem; flex: 1;">
                                Mô tả
                                <input type="text" name="mo_ta" value="{{ $costume->mo_ta }}">
                            </label>
                            <button type="submit">Cập nhật mẫu</button>
                        </div>
                    </form>

                    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; margin-top: 0.75rem;">
                        <form method="post" action="{{ route('admin.images.store', $costume) }}" enctype="multipart/form-data" class="filters">
                            @csrf
                            <label>
                                Thêm ảnh mẫu
                                <input type="file" name="anh[]" accept="image/*" multiple required>
                            </label>
                            <label>
                                Mô tả ảnh
                                <input type="text" name="mo_ta_anh" placeholder="Mặt trước / phụ kiện">
                            </label>
                            <button type="submit">Tải ảnh lên</button>
                        </form>

                        <form method="post" action="{{ route('admin.costumes.destroy', $costume) }}" style="margin-left: auto;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="min-height: 2.5rem; padding: 0.35rem 0.8rem; border: 1px solid #b55; border-radius: 0.4rem; background: #fff; color: #922; cursor: pointer;">Xóa mẫu</button>
                        </form>
                    </div>

                    @if ($costume->anh->isNotEmpty())
                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 0.75rem;">
                            @foreach ($costume->anh as $image)
                                <div style="display: grid; gap: 0.35rem; padding: 0.4rem; background: #fff; border: 1px solid var(--line); border-radius: 0.4rem; width: 7.5rem;">
                                    <img src="{{ str_starts_with($image->duong_dan, 'http') ? $image->duong_dan : (str_starts_with($image->duong_dan, 'images/') ? asset($image->duong_dan) : asset('storage/' . $image->duong_dan)) }}" alt="{{ $image->mo_ta_anh ?? $costume->ten }}" style="width: 100%; aspect-ratio: 4/3; object-fit: cover; border-radius: 0.25rem;">
                                    <form method="post" action="{{ route('admin.images.destroy', $image) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="width: 100%; padding: 0.2rem; border: 1px solid #aabdb1; border-radius: 0.25rem; background: #fff; font-size: 0.8rem; cursor: pointer;">Xóa ảnh</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Cỡ</th>
                                    <th scope="col">Số chiếc</th>
                                    <th scope="col">Giá thuê/ngày</th>
                                    <th scope="col">Tiền cọc/chiếc</th>
                                    <th scope="col">Lưu</th>
                                    <th scope="col">Xóa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($costume->cacCo as $size)
                                    <tr>
                                        <form method="post" action="{{ route('admin.sizes.update', $size) }}">
                                            @csrf
                                            @method('PUT')
                                            <td><input type="text" name="co" value="{{ $size->co }}" aria-label="Cỡ" style="width: 4.5rem;" required></td>
                                            <td><input type="number" name="so_chiec" value="{{ $size->so_chiec }}" min="0" aria-label="Số chiếc" style="width: 5.5rem;" required></td>
                                            <td><input type="number" name="gia_thue_ngay" value="{{ $size->gia_thue_ngay }}" min="0" step="1" aria-label="Giá thuê/ngày" style="width: 7.5rem;" required></td>
                                            <td><input type="number" name="tien_coc" value="{{ $size->tien_coc }}" min="0" step="1" aria-label="Tiền cọc" style="width: 7.5rem;" required></td>
                                            <td><button type="submit" style="padding: 0.3rem 0.6rem; background: var(--green); color: #fff; border: 1px solid var(--green); border-radius: 0.35rem; cursor: pointer;">Lưu</button></td>
                                        </form>
                                        <td>
                                            <form method="post" action="{{ route('admin.sizes.destroy', $size) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" style="padding: 0.3rem 0.6rem; background: #fff; border: 1px solid #aabdb1; border-radius: 0.35rem; cursor: pointer;">Xóa</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <form method="post" action="{{ route('admin.sizes.store', $costume) }}">
                                        @csrf
                                        <td><input type="text" name="co" placeholder="VD: M" aria-label="Cỡ" style="width: 4.5rem;" required></td>
                                        <td><input type="number" name="so_chiec" placeholder="10" min="0" aria-label="Số chiếc" style="width: 5.5rem;" required></td>
                                        <td><input type="number" name="gia_thue_ngay" placeholder="150000" min="0" step="1" aria-label="Giá thuê/ngày" style="width: 7.5rem;" required></td>
                                        <td><input type="number" name="tien_coc" placeholder="200000" min="0" step="1" aria-label="Tiền cọc" style="width: 7.5rem;" required></td>
                                        <td colspan="2"><button type="submit" style="padding: 0.3rem 0.7rem; background: var(--green); color: #fff; border: 1px solid var(--green); border-radius: 0.35rem; cursor: pointer;">+ Thêm cỡ</button></td>
                                    </form>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            @empty
                <p class="empty">Chưa có mẫu trang phục nào trong kho.</p>
            @endforelse
        </section>

        <section class="panel" aria-labelledby="stock-title">
            <h2 id="stock-title">Tồn kho theo cỡ</h2>
            @section('inventory-table')
            <div class="table-wrap" role="region" aria-labelledby="stock-title" tabindex="0">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Danh mục</th>
                            <th scope="col">Mẫu trang phục</th>
                            <th scope="col">Cỡ</th>
                            <th scope="col" class="number">Số chiếc</th>
                            <th scope="col" class="number">Giá thuê/ngày</th>
                            <th scope="col" class="number">Cọc/chiếc</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sizes as $size)
                            <tr>
                                <td>{{ $size->mauTrangPhuc->danhMuc->ten }}</td>
                                <td>{{ $size->mauTrangPhuc->ten }}</td>
                                <td>{{ $size->co }}</td>
                                <td class="number">{{ $size->so_chiec }}</td>
                                <td class="number">{{ number_format($size->gia_thue_ngay, 0, ',', '.') }} ₫</td>
                                <td class="number">{{ number_format($size->tien_coc, 0, ',', '.') }} ₫</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Chưa có cỡ trang phục ở trang này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sizes->hasPages())
                <nav class="pagination" aria-label="Trang tồn kho">
                    @if ($sizes->previousPageUrl())
                        <a rel="prev" href="{{ $sizes->previousPageUrl() }}">Trang trước</a>
                    @endif
                    <span>Trang {{ $sizes->currentPage() }} / {{ $sizes->lastPage() }}</span>
                    @if ($sizes->nextPageUrl())
                        <a rel="next" href="{{ $sizes->nextPageUrl() }}">Trang sau</a>
                    @endif
                </nav>
            @endif
            @show
        </section>
    </div>
@endsection
