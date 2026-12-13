@extends('layouts.operations')

@section('eyebrow', 'Quản lý kho trang phục')
@section('title', 'Danh mục và kho')
@section('description', 'Quản lý danh mục, mẫu trang phục, ảnh mẫu, số lượng, giá thuê và tiền cọc theo từng cỡ.')

@section('heading-actions')
    <a class="ops-btn ops-btn--primary" href="#costume-create-title">+ Thêm mẫu trang phục mới</a>
@endsection

@section('content')
    <nav class="ops-summary-strip" aria-label="Tổng quan nhanh kho trang phục">
        <a class="ops-summary-card" href="#category-title">
            <span class="ops-summary-card__label">Danh mục</span>
            <span class="ops-summary-card__value">{{ $categories->count() }}</span>
        </a>
        <a class="ops-summary-card" href="#costumes-manage-title">
            <span class="ops-summary-card__label">Mẫu trang phục</span>
            <span class="ops-summary-card__value">{{ $costumes->count() }}</span>
        </a>
        <a class="ops-summary-card" href="#stock-title">
            <span class="ops-summary-card__label">Tổng cỡ tồn kho</span>
            <span class="ops-summary-card__value">{{ $sizes->total() }}</span>
        </a>
    </nav>

    <div class="ops-stack">
        <section class="panel" aria-labelledby="category-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="category-title">Quản lý danh mục</h2>
                    <p class="panel__sub">Tạo mới, đổi tên hoặc điều chỉnh đường dẫn cho các nhóm trang phục.</p>
                </div>
                <span class="ops-count-pill">{{ $categories->count() }} danh mục</span>
            </div>

            <form method="post" action="{{ route('admin.categories.store') }}" class="ops-form-grid">
                @csrf
                <input type="hidden" name="_form" value="category_create">
                <label class="ops-field" for="cat-new-ten">
                    <span>Tên danh mục</span>
                    <input id="cat-new-ten" class="ops-input" type="text" name="ten" value="{{ old('_form') === 'category_create' ? old('ten') : '' }}" placeholder="VD: Áo dài, Đồ kỷ yếu" required>
                </label>
                <label class="ops-field" for="cat-new-slug">
                    <span>Đường dẫn (tùy chọn)</span>
                    <input id="cat-new-slug" class="ops-input" type="text" name="slug" value="{{ old('_form') === 'category_create' ? old('slug') : '' }}" placeholder="ao-dai">
                </label>
                <div class="ops-form-actions">
                    <button type="submit" class="ops-btn ops-btn--primary">Thêm danh mục</button>
                </div>
            </form>

            <div class="table-wrap" role="region" aria-labelledby="category-title" tabindex="0">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Tên danh mục</th>
                            <th scope="col">Đường dẫn (URL)</th>
                            <th scope="col" class="number">Số mẫu</th>
                            <th scope="col">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            @php
                                $isCategoryUpdate = old('_form') === 'category_update_' . $category->id;
                            @endphp
                            <tr>
                                <td>
                                    <input
                                        class="ops-table-input"
                                        type="text"
                                        name="ten"
                                        value="{{ $isCategoryUpdate ? old('ten') : $category->ten }}"
                                        form="cat-update-{{ $category->id }}"
                                        aria-label="Tên danh mục {{ $category->ten }}"
                                        @if ($isCategoryUpdate && $errors->has('ten')) aria-invalid="true" aria-describedby="cat-update-{{ $category->id }}-ten-error" @endif
                                        required
                                    >
                                    @if ($isCategoryUpdate)
                                        @error('ten')
                                            <p id="cat-update-{{ $category->id }}-ten-error" class="ops-field__error" role="alert">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </td>
                                <td>
                                    <input
                                        class="ops-table-input ops-table-input--mono"
                                        type="text"
                                        name="slug"
                                        value="{{ $isCategoryUpdate ? old('slug') : $category->slug }}"
                                        form="cat-update-{{ $category->id }}"
                                        aria-label="Đường dẫn (URL) danh mục {{ $category->ten }}"
                                        @if ($isCategoryUpdate && $errors->has('slug')) aria-invalid="true" aria-describedby="cat-update-{{ $category->id }}-slug-error" @endif
                                    >
                                    @if ($isCategoryUpdate)
                                        @error('slug')
                                            <p id="cat-update-{{ $category->id }}-slug-error" class="ops-field__error" role="alert">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </td>
                                <td class="number">
                                    <span class="ops-count-pill">{{ $category->mau_trang_phuc_count }}</span>
                                </td>
                                <td>
                                    <div class="ops-cell-actions">
                                        <form
                                            id="cat-update-{{ $category->id }}"
                                            method="post"
                                            action="{{ route('admin.categories.update', $category) }}"
                                            class="ops-inline-form"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="_form" value="category_update_{{ $category->id }}">
                                            <button type="submit" class="ops-btn ops-btn--primary ops-btn--sm" aria-label="Lưu danh mục {{ $category->ten }}">Lưu</button>
                                        </form>
                                        <form
                                            method="post"
                                            action="{{ route('admin.categories.destroy', $category) }}"
                                            class="ops-inline-form"
                                            onsubmit="return confirm('Xóa danh mục này? Thao tác không thể hoàn tác.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ops-btn ops-btn--danger ops-btn--sm" aria-label="Xóa danh mục {{ $category->ten }}">Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="ops-empty-row"><td colspan="4">Chưa có danh mục nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" aria-labelledby="costume-create-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="costume-create-title">Thêm mẫu trang phục mới</h2>
                    <p class="panel__sub">Nhập thông tin cơ bản và tải ảnh mẫu trước khi thêm các cỡ tồn kho bên dưới.</p>
                </div>
            </div>

            <form method="post" action="{{ route('admin.costumes.store') }}" enctype="multipart/form-data" class="ops-form-grid ops-form-grid--wide">
                @csrf
                <input type="hidden" name="_form" value="costume_create">
                <label class="ops-field" for="costume-new-category">
                    <span>Danh mục</span>
                    <select id="costume-new-category" class="ops-select" name="danh_muc_id" required>
                        <option value="">-- Chọn danh mục --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('_form') === 'costume_create' && (string) old('danh_muc_id') === (string) $category->id)>{{ $category->ten }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="ops-field" for="costume-new-name">
                    <span>Tên mẫu trang phục</span>
                    <input id="costume-new-name" class="ops-input" type="text" name="ten" value="{{ old('_form') === 'costume_create' ? old('ten') : '' }}" placeholder="VD: Áo dài trắng lụa" required>
                </label>
                <label class="ops-field" for="costume-new-slug">
                    <span>Đường dẫn (tùy chọn)</span>
                    <input id="costume-new-slug" class="ops-input" type="text" name="slug" value="{{ old('_form') === 'costume_create' ? old('slug') : '' }}" placeholder="ao-dai-trang-lua">
                </label>
                <label class="ops-field" for="costume-new-images">
                    <span>Ảnh mẫu (chọn nhiều ảnh)</span>
                    <input id="costume-new-images" class="ops-input" type="file" name="anh[]" accept="image/*" multiple>
                </label>
                <label class="ops-field ops-form-span-full" for="costume-new-desc">
                    <span>Mô tả</span>
                    <textarea id="costume-new-desc" class="ops-textarea" name="mo_ta" rows="2" placeholder="Chất liệu, phụ kiện đi kèm...">{{ old('_form') === 'costume_create' ? old('mo_ta') : '' }}</textarea>
                </label>
                <div class="ops-form-actions ops-form-span-full">
                    <button type="submit" class="ops-btn ops-btn--primary">Thêm mẫu trang phục</button>
                </div>
            </form>
        </section>

        <section class="panel" aria-labelledby="costumes-manage-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="costumes-manage-title">Danh sách mẫu trang phục, cỡ &amp; ảnh</h2>
                    <p class="panel__sub">Chỉnh sửa thông tin mẫu, quản lý thư viện ảnh và cập nhật số lượng, giá thuê, tiền cọc theo từng cỡ.</p>
                </div>
                <span class="ops-count-pill">{{ $costumes->count() }} mẫu</span>
            </div>

            @if ($costumes->isNotEmpty())
                <div class="ops-costume-list">
                    @foreach ($costumes as $costume)
                        <article class="ops-costume-card">
                            <header class="ops-costume-card__header">
                                <div class="ops-costume-card__title-group">
                                    <h3>{{ $costume->ten }}</h3>
                                    <div class="ops-costume-card__badges">
                                        @if ($costume->danhMuc)
                                            <span class="ops-status ops-status--neutral">{{ $costume->danhMuc->ten }}</span>
                                        @endif
                                        <span class="ops-count-pill">{{ $costume->cacCo->count() }} cỡ</span>
                                        <span class="ops-count-pill">{{ $costume->anh->count() }} ảnh</span>
                                    </div>
                                </div>
                                <form
                                    method="post"
                                    action="{{ route('admin.costumes.destroy', $costume) }}"
                                    class="ops-inline-form"
                                    onsubmit="return confirm('Xóa mẫu trang phục này cùng toàn bộ ảnh và cỡ? Thao tác không thể hoàn tác.');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ops-btn ops-btn--danger ops-btn--sm" aria-label="Xóa mẫu {{ $costume->ten }}">Xóa mẫu</button>
                                </form>
                            </header>

                            @php
                                $isCostumeUpdate = old('_form') === 'costume_update_' . $costume->id;
                            @endphp
                            <form method="post" action="{{ route('admin.costumes.update', $costume) }}" class="ops-form-grid">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_form" value="costume_update_{{ $costume->id }}">
                                <label class="ops-field" for="costume-{{ $costume->id }}-cat">
                                    <span>Danh mục</span>
                                    <select
                                        id="costume-{{ $costume->id }}-cat"
                                        class="ops-select"
                                        name="danh_muc_id"
                                        @if ($isCostumeUpdate && $errors->has('danh_muc_id')) aria-invalid="true" aria-describedby="costume-{{ $costume->id }}-cat-error" @endif
                                        required
                                    >
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" @selected((string) ($isCostumeUpdate ? old('danh_muc_id') : $costume->danh_muc_id) === (string) $category->id)>{{ $category->ten }}</option>
                                        @endforeach
                                    </select>
                                    @if ($isCostumeUpdate)
                                        @error('danh_muc_id')
                                            <span id="costume-{{ $costume->id }}-cat-error" class="ops-field__error" role="alert">{{ $message }}</span>
                                        @enderror
                                    @endif
                                </label>
                                <label class="ops-field" for="costume-{{ $costume->id }}-name">
                                    <span>Tên mẫu</span>
                                    <input
                                        id="costume-{{ $costume->id }}-name"
                                        class="ops-input"
                                        type="text"
                                        name="ten"
                                        value="{{ $isCostumeUpdate ? old('ten') : $costume->ten }}"
                                        @if ($isCostumeUpdate && $errors->has('ten')) aria-invalid="true" aria-describedby="costume-{{ $costume->id }}-name-error" @endif
                                        required
                                    >
                                    @if ($isCostumeUpdate)
                                        @error('ten')
                                            <span id="costume-{{ $costume->id }}-name-error" class="ops-field__error" role="alert">{{ $message }}</span>
                                        @enderror
                                    @endif
                                </label>
                                <label class="ops-field" for="costume-{{ $costume->id }}-slug">
                                    <span>Đường dẫn (URL)</span>
                                    <input
                                        id="costume-{{ $costume->id }}-slug"
                                        class="ops-input ops-table-input--mono"
                                        type="text"
                                        name="slug"
                                        value="{{ $isCostumeUpdate ? old('slug') : $costume->slug }}"
                                        @if ($isCostumeUpdate && $errors->has('slug')) aria-invalid="true" aria-describedby="costume-{{ $costume->id }}-slug-error" @endif
                                        required
                                    >
                                    @if ($isCostumeUpdate)
                                        @error('slug')
                                            <span id="costume-{{ $costume->id }}-slug-error" class="ops-field__error" role="alert">{{ $message }}</span>
                                        @enderror
                                    @endif
                                </label>
                                <label class="ops-field ops-form-span-full" for="costume-{{ $costume->id }}-desc">
                                    <span>Mô tả</span>
                                    <input
                                        id="costume-{{ $costume->id }}-desc"
                                        class="ops-input"
                                        type="text"
                                        name="mo_ta"
                                        value="{{ $isCostumeUpdate ? old('mo_ta') : $costume->mo_ta }}"
                                        @if ($isCostumeUpdate && $errors->has('mo_ta')) aria-invalid="true" aria-describedby="costume-{{ $costume->id }}-desc-error" @endif
                                    >
                                    @if ($isCostumeUpdate)
                                        @error('mo_ta')
                                            <span id="costume-{{ $costume->id }}-desc-error" class="ops-field__error" role="alert">{{ $message }}</span>
                                        @enderror
                                    @endif
                                </label>
                                <div class="ops-form-actions ops-form-span-full">
                                    <button type="submit" class="ops-btn ops-btn--primary ops-btn--sm" aria-label="Cập nhật mẫu {{ $costume->ten }}">Cập nhật mẫu</button>
                                </div>
                            </form>

                            <div class="ops-media-section">
                                <span class="ops-media-section__title">Ảnh mẫu trang phục</span>
                                <form method="post" action="{{ route('admin.images.store', $costume) }}" enctype="multipart/form-data" class="ops-form-grid">
                                    @csrf
                                    <input type="hidden" name="_form" value="image_create_{{ $costume->id }}">
                                    <label class="ops-field" for="costume-{{ $costume->id }}-files">
                                        <span>Thêm ảnh mẫu</span>
                                        <input id="costume-{{ $costume->id }}-files" class="ops-input" type="file" name="anh[]" accept="image/*" multiple required>
                                    </label>
                                    <label class="ops-field" for="costume-{{ $costume->id }}-caption">
                                        <span>Mô tả ảnh</span>
                                        <input id="costume-{{ $costume->id }}-caption" class="ops-input" type="text" name="mo_ta_anh" value="{{ old('_form') === 'image_create_' . $costume->id ? old('mo_ta_anh') : '' }}" placeholder="Mặt trước / phụ kiện">
                                    </label>
                                    <div class="ops-form-actions">
                                        <button type="submit" class="ops-btn ops-btn--secondary ops-btn--sm" aria-label="Tải ảnh lên cho {{ $costume->ten }}">Tải ảnh lên</button>
                                    </div>
                                </form>

                                @if ($costume->anh->isNotEmpty())
                                    <div class="ops-gallery">
                                        @foreach ($costume->anh as $image)
                                            <div class="ops-gallery__item">
                                                <img
                                                    class="ops-gallery__img"
                                                    src="{{ str_starts_with($image->duong_dan, 'http') ? $image->duong_dan : (str_starts_with($image->duong_dan, 'images/') ? asset($image->duong_dan) : asset('storage/' . $image->duong_dan)) }}"
                                                    alt="{{ $image->mo_ta_anh ?? $costume->ten }}"
                                                    loading="lazy"
                                                >
                                                <form
                                                    method="post"
                                                    action="{{ route('admin.images.destroy', $image) }}"
                                                    onsubmit="return confirm('Xóa ảnh mẫu này?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="ops-btn ops-btn--danger ops-btn--sm ops-btn--full" aria-label="Xóa ảnh {{ $loop->iteration }} của {{ $costume->ten }}">Xóa ảnh</button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="table-wrap" role="region" aria-label="Bảng cỡ của {{ $costume->ten }}" tabindex="0">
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
                                                <td>
                                                    <input
                                                        class="ops-table-input ops-table-input--xs"
                                                        type="text"
                                                        name="co"
                                                        value="{{ old('_form') === 'size_update_' . $size->id ? old('co') : $size->co }}"
                                                        form="size-update-{{ $size->id }}"
                                                        aria-label="Cỡ {{ $size->co }} của {{ $costume->ten }}"
                                                        required
                                                    >
                                                </td>
                                                <td>
                                                    <input
                                                        class="ops-table-input ops-table-input--sm number"
                                                        type="number"
                                                        name="so_chiec"
                                                        value="{{ old('_form') === 'size_update_' . $size->id ? old('so_chiec') : $size->so_chiec }}"
                                                        min="0"
                                                        form="size-update-{{ $size->id }}"
                                                        aria-label="Số chiếc cỡ {{ $size->co }} của {{ $costume->ten }}"
                                                        required
                                                    >
                                                </td>
                                                <td>
                                                    <input
                                                        class="ops-table-input ops-table-input--md number"
                                                        type="number"
                                                        name="gia_thue_ngay"
                                                        value="{{ old('_form') === 'size_update_' . $size->id ? old('gia_thue_ngay') : $size->gia_thue_ngay }}"
                                                        min="0"
                                                        step="1"
                                                        form="size-update-{{ $size->id }}"
                                                        aria-label="Giá thuê/ngày cỡ {{ $size->co }} của {{ $costume->ten }}"
                                                        required
                                                    >
                                                </td>
                                                <td>
                                                    <input
                                                        class="ops-table-input ops-table-input--md number"
                                                        type="number"
                                                        name="tien_coc"
                                                        value="{{ old('_form') === 'size_update_' . $size->id ? old('tien_coc') : $size->tien_coc }}"
                                                        min="0"
                                                        step="1"
                                                        form="size-update-{{ $size->id }}"
                                                        aria-label="Tiền cọc cỡ {{ $size->co }} của {{ $costume->ten }}"
                                                        required
                                                    >
                                                </td>
                                                <td>
                                                    <form
                                                        id="size-update-{{ $size->id }}"
                                                        method="post"
                                                        action="{{ route('admin.sizes.update', $size) }}"
                                                        class="ops-inline-form"
                                                    >
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="_form" value="size_update_{{ $size->id }}">
                                                        <button type="submit" class="ops-btn ops-btn--primary ops-btn--sm" aria-label="Lưu cỡ {{ $size->co }} của {{ $costume->ten }}">Lưu</button>
                                                    </form>
                                                </td>
                                                <td>
                                                    <form
                                                        method="post"
                                                        action="{{ route('admin.sizes.destroy', $size) }}"
                                                        class="ops-inline-form"
                                                        onsubmit="return confirm('Xóa cỡ trang phục này? Thao tác không thể hoàn tác.');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="ops-btn ops-btn--danger ops-btn--sm" aria-label="Xóa cỡ {{ $size->co }} của {{ $costume->ten }}">Xóa</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr class="ops-add-row">
                                            <td>
                                                <input
                                                    class="ops-table-input ops-table-input--xs"
                                                    type="text"
                                                    name="co"
                                                    value="{{ old('_form') === 'size_create_' . $costume->id ? old('co') : '' }}"
                                                    placeholder="VD: M"
                                                    form="size-create-{{ $costume->id }}"
                                                    aria-label="Cỡ mới cho {{ $costume->ten }}"
                                                    required
                                                >
                                            </td>
                                            <td>
                                                <input
                                                    class="ops-table-input ops-table-input--sm number"
                                                    type="number"
                                                    name="so_chiec"
                                                    value="{{ old('_form') === 'size_create_' . $costume->id ? old('so_chiec') : '' }}"
                                                    placeholder="10"
                                                    min="0"
                                                    form="size-create-{{ $costume->id }}"
                                                    aria-label="Số chiếc cỡ mới cho {{ $costume->ten }}"
                                                    required
                                                >
                                            </td>
                                            <td>
                                                <input
                                                    class="ops-table-input ops-table-input--md number"
                                                    type="number"
                                                    name="gia_thue_ngay"
                                                    value="{{ old('_form') === 'size_create_' . $costume->id ? old('gia_thue_ngay') : '' }}"
                                                    placeholder="150000"
                                                    min="0"
                                                    step="1"
                                                    form="size-create-{{ $costume->id }}"
                                                    aria-label="Giá thuê/ngày cỡ mới cho {{ $costume->ten }}"
                                                    required
                                                >
                                            </td>
                                            <td>
                                                <input
                                                    class="ops-table-input ops-table-input--md number"
                                                    type="number"
                                                    name="tien_coc"
                                                    value="{{ old('_form') === 'size_create_' . $costume->id ? old('tien_coc') : '' }}"
                                                    placeholder="200000"
                                                    min="0"
                                                    step="1"
                                                    form="size-create-{{ $costume->id }}"
                                                    aria-label="Tiền cọc cỡ mới cho {{ $costume->ten }}"
                                                    required
                                                >
                                            </td>
                                            <td colspan="2">
                                                <form
                                                    id="size-create-{{ $costume->id }}"
                                                    method="post"
                                                    action="{{ route('admin.sizes.store', $costume) }}"
                                                    class="ops-inline-form"
                                                >
                                                    @csrf
                                                    <input type="hidden" name="_form" value="size_create_{{ $costume->id }}">
                                                    <button type="submit" class="ops-btn ops-btn--secondary ops-btn--sm" aria-label="Thêm cỡ cho {{ $costume->ten }}">+ Thêm cỡ</button>
                                                </form>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="ops-empty">Chưa có mẫu trang phục nào trong kho.</p>
            @endif
        </section>

        <section class="panel" aria-labelledby="stock-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="stock-title">Tồn kho theo cỡ</h2>
                    <p class="panel__sub">Tổng hợp toàn bộ cỡ trang phục hiện có và mức giá áp dụng.</p>
                </div>
                <span class="ops-count-pill">{{ $sizes->total() }} cỡ</span>
            </div>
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
                                <td class="ops-cell-wrap">{{ $size->mauTrangPhuc->ten }}</td>
                                <td><span class="ops-size-badge">{{ $size->co }}</span></td>
                                <td class="number">
                                    <span class="ops-stock-cell">
                                        @if ($size->so_chiec <= 0)
                                            <span class="ops-status ops-status--error">Hết hàng</span>
                                        @endif
                                        <strong>{{ $size->so_chiec }}</strong>
                                    </span>
                                </td>
                                <td class="number">{{ number_format($size->gia_thue_ngay, 0, ',', '.') }} ₫</td>
                                <td class="number">{{ number_format($size->tien_coc, 0, ',', '.') }} ₫</td>
                            </tr>
                        @empty
                            <tr class="ops-empty-row"><td colspan="6">Chưa có cỡ trang phục ở trang này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sizes->hasPages())
                <nav class="ops-pagination" aria-label="Trang tồn kho">
                    @if ($sizes->previousPageUrl())
                        <a class="ops-btn ops-btn--secondary ops-btn--sm" rel="prev" href="{{ $sizes->previousPageUrl() }}">Trang trước</a>
                    @else
                        <span class="ops-pagination__spacer" aria-hidden="true"></span>
                    @endif
                    <span class="ops-pagination__info">Trang {{ $sizes->currentPage() }} / {{ $sizes->lastPage() }}</span>
                    @if ($sizes->nextPageUrl())
                        <a class="ops-btn ops-btn--secondary ops-btn--sm" rel="next" href="{{ $sizes->nextPageUrl() }}">Trang sau</a>
                    @else
                        <span class="ops-pagination__spacer" aria-hidden="true"></span>
                    @endif
                </nav>
            @endif
            @show
        </section>
    </div>

    <script>
        (function () {
            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
                    return;
                }
                if (form.method.toLowerCase() !== 'post') {
                    return;
                }
                if (form.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }
                form.dataset.submitting = 'true';
                const button = event.submitter || form.querySelector('button[type="submit"]');
                if (button instanceof HTMLButtonElement) {
                    button.disabled = true;
                }
            });

            window.addEventListener('pageshow', function (event) {
                if (!event.persisted) return;
                document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
                    delete form.dataset.submitting;
                    form.querySelectorAll('button[type="submit"]:disabled').forEach(function (btn) {
                        btn.disabled = false;
                    });
                });
            });
        })();
    </script>
@endsection
