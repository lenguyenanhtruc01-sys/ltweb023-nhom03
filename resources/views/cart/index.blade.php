
@extends('layouts.store')

@section('title', 'Giỏ thuê')

@section('content')

<section class="rental-cart-page">

    <header class="rental-cart-heading">
        <span class="costume-section-eyebrow">GIỎ THUÊ CỦA BẠN</span>
        <h1>Giỏ thuê của bạn</h1>
        <p>
            Kiểm tra những trang phục bạn đã lựa chọn
            trước khi gửi yêu cầu thuê.
        </p>
    </header>

    <div class="rental-cart-layout">

        {{-- Danh sách sản phẩm trong giỏ --}}
        <section class="rental-cart-products"
                 aria-labelledby="rental-cart-products-title">

            <h2 id="rental-cart-products-title">
                Trang phục đã chọn
            </h2>

            <p id="cart-items-feedback"
               class="cart-date-feedback"
               role="status"
               aria-live="polite"></p>

            <div id="rental-cart-items">
                <div class="rental-cart-empty">
                    <span class="rental-cart-empty-icon" aria-hidden="true">♡</span>
                    <h3>Giỏ thuê đang trống</h3>
                    <p>
                        Hãy khám phá bộ sưu tập và chọn
                        những trang phục bạn yêu thích.
                    </p>
                    <a href="{{ route('costumes.index') }}">
                        Khám phá trang phục →
                    </a>
                </div>
            </div>

        </section>

        {{-- Tổng kết đơn thuê --}}
        <aside class="rental-cart-summary"
               aria-labelledby="rental-cart-summary-title">

            <h2 id="rental-cart-summary-title">
                Tóm tắt đơn thuê
            </h2>

            
<div class="rental-cart-date">

    <label for="cart-start-date">
        Ngày bắt đầu thuê
    </label>
    <input type="date" id="cart-start-date">

    <label for="cart-end-date">
        Ngày kết thúc thuê
    </label>
    <input type="date" id="cart-end-date">

    <p id="cart-date-feedback"
       class="cart-date-feedback"
       role="status"
       aria-live="polite">
        Chọn ngày bắt đầu và kết thúc để tính tiền thuê.
    </p>

</div>


            <div class="rental-cart-summary-line">
                <span>Số loại trang phục</span>
                <strong id="cart-product-count">0</strong>
            </div>

            <div class="rental-cart-summary-line">
                <span>Tổng số lượng</span>
                <strong id="cart-total-quantity">0</strong>
            </div>

            <div class="rental-cart-summary-line">
                <span>Tiền thuê tạm tính</span>
                <strong id="cart-rental-total">0 ₫</strong>
            </div>

            <div class="rental-cart-summary-line" id="cart-class-discount-line" hidden>
                <span id="cart-class-discount-label">Ưu đãi thuê theo lớp</span>
                <strong id="cart-class-discount">−0 ₫</strong>
            </div>

            <div class="rental-cart-summary-line">
                <span>Tổng tiền cọc</span>
                <strong id="cart-deposit-total">0 ₫</strong>
            </div>

            <div class="rental-cart-summary-total">
                <span>Tổng tiền dự kiến</span>
                <strong id="cart-grand-total">0 ₫</strong>
            </div>

            <p class="rental-cart-disclaimer">
                Số tiền hiển thị là tạm tính.
                Giá thuê, tiền cọc và tình trạng tồn kho
                sẽ được máy chủ kiểm tra lại khi đặt thuê.
            </p>

            <button type="button"
                    id="cart-checkout-button"
                    class="rental-cart-checkout"
                    disabled>
                Tiến hành đặt thuê
                →
            </button>

            <p id="cart-checkout-feedback" class="cart-date-feedback" role="status" aria-live="polite"></p>

            <a class="rental-cart-continue"
               href="{{ route('costumes.index') }}">
                ← Tiếp tục chọn trang phục
            </a>

        </aside>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const STORAGE_KEY = 'rental_cart';
    const DATE_KEY = 'rental_dates';

    const itemsContainer = document.getElementById('rental-cart-items');
    const itemsFeedback = document.getElementById('cart-items-feedback');

    const startInput = document.getElementById('cart-start-date');
    const endInput = document.getElementById('cart-end-date');

    const dateFeedback = document.getElementById('cart-date-feedback');

    const countOutput = document.getElementById('cart-product-count');
    const quantityOutput = document.getElementById('cart-total-quantity');
    const rentalOutput = document.getElementById('cart-rental-total');
    const depositOutput = document.getElementById('cart-deposit-total');
    const grandOutput = document.getElementById('cart-grand-total');
    const discountLine = document.getElementById('cart-class-discount-line');
    const discountLabel = document.getElementById('cart-class-discount-label');
    const discountOutput = document.getElementById('cart-class-discount');
    // Cùng mốc với máy chủ (config/rentals.php): tổng số bộ trong phiếu → % giảm tiền thuê.
    const classTiers = Object.entries(@js(config('rentals.uu_dai_thue_theo_lop', [])))
        .map(([minQty, percent]) => [Number(minQty), Number(percent)])
        .sort((a, b) => b[0] - a[0]);

    const checkoutButton = document.getElementById('cart-checkout-button');
    const checkoutFeedback = document.getElementById('cart-checkout-feedback');
    const navCount = document.getElementById('cart-nav-count');
    const bookingUrl = @js(route('rentals.store', [], false));
    const ordersUrl = @js(route('rentals.orders', [], false));
    const loginUrl = @js(route('login', [], false));
    const signedIn = @js(auth()->check());

    const money = new Intl.NumberFormat('vi-VN');

    // Đọc dữ liệu giỏ thuê từ localStorage
    function getCart() {
        try {
            const value = JSON.parse(
                localStorage.getItem(STORAGE_KEY) || '[]'
            );

            return Array.isArray(value) ? value : [];

        } catch (error) {
            console.error('Không đọc được giỏ thuê:', error);
            return [];
        }
    }

    let cart = getCart();
    let submitting = false;

    function setFeedback(element, message, isError) {
        if (!element) return;
        element.textContent = message;
        element.className = isError
            ? 'cart-date-feedback cart-date-feedback--error'
            : 'cart-date-feedback';
        element.setAttribute('role', isError ? 'alert' : 'status');
    }

    // Lưu dữ liệu giỏ thuê
    function saveCart() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
            return true;
        } catch (error) {
            console.error('Không lưu được giỏ thuê:', error);
            setFeedback(itemsFeedback, 'Không thể lưu thay đổi giỏ thuê trên trình duyệt này.', true);
            return false;
        }
    }

    // Định dạng tiền Việt Nam
    function formatMoney(value) {
        return money.format(Math.round(value)) + ' ₫';
    }

    // Lấy ngày hiện tại theo múi giờ máy tính
    function localDateString(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    const today = localDateString(new Date());

    // Khôi phục ngày thuê đã chọn
    function loadDates() {
        try {
            const dates = JSON.parse(
                localStorage.getItem(DATE_KEY) || '{}'
            );

            if (dates.start >= today) {
                startInput.value = dates.start;
            }

            if (
                startInput.value &&
                dates.end >= startInput.value
            ) {
                endInput.value = dates.end;
            }

        } catch (error) {
            console.error('Không đọc được ngày thuê:', error);
        }

        startInput.min = today;
        endInput.min = startInput.value || today;
    }

    // Lưu ngày thuê
    function saveDates() {
        try {
            localStorage.setItem(DATE_KEY, JSON.stringify({
                start: startInput.value,
                end: endInput.value
            }));
        } catch (error) {
            console.error('Không lưu được ngày thuê:', error);
        }
    }

    // Tính số ngày thuê, tính cả ngày bắt đầu và ngày kết thúc
    function getRentalDays() {
        if (!startInput.value || !endInput.value) {
            return 0;
        }

        const start = new Date(startInput.value + 'T00:00:00');
        const end = new Date(endInput.value + 'T00:00:00');

        const difference = Math.round(
            (end.getTime() - start.getTime()) / 86400000
        );

        return difference >= 0 ? difference + 1 : 0;
    }

    // Cập nhật số lượng trên thanh điều hướng
    function updateNavCount() {
        const total = cart.reduce(function (sum, item) {
            return sum + Number(item.quantity || 0);
        }, 0);

        if (navCount) {
            navCount.textContent = total;
        }
    }

    // Tạo dòng sản phẩm
    function createProductRow(item) {

        const article = document.createElement('article');
        article.className = 'rental-cart-item';

        // Hình ảnh
        if (
            typeof item.image === 'string' &&
            /^(https?:\/\/|\/storage\/|\/images\/)/i.test(item.image)
        ) {
            const image = document.createElement('img');
            image.className = 'rental-cart-item__image';
            image.alt = item.costume_name || 'Trang phục';
            image.src = item.image;
            article.appendChild(image);
        } else {
            const placeholder = document.createElement('div');
            placeholder.className = 'rental-cart-item__image rental-cart-item__placeholder';
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.textContent = 'Chưa có ảnh';
            article.appendChild(placeholder);
        }

        const information = document.createElement('div');
        information.className = 'rental-cart-item__information';

        const name = document.createElement('h3');
        name.textContent = item.costume_name || 'Trang phục';

        const size = document.createElement('p');
        size.textContent = 'Kích cỡ: ' + (item.size || 'Chưa chọn');

        const price = document.createElement('p');
        price.textContent =
            formatMoney(Number(item.price_per_day) || 0) + ' / ngày';

        const deposit = document.createElement('p');
        deposit.textContent =
            'Cọc: ' + formatMoney(Number(item.deposit_per_item) || 0) + ' / chiếc';

        information.append(name, size, price, deposit);

        article.appendChild(information);

        // Khu vực thao tác
        const itemLabel = (item.costume_name || 'Trang phục') + (item.size ? ' cỡ ' + item.size : '');
        const actions = document.createElement('div');
        actions.className = 'rental-cart-item__actions';

        const quantityLabel = document.createElement('label');
        quantityLabel.textContent = 'Số lượng';

        const quantityInput = document.createElement('input');
        quantityInput.type = 'number';
        quantityInput.min = '1';
        quantityInput.value = item.quantity;
        quantityInput.disabled = submitting;
        quantityInput.setAttribute('aria-label', 'Số lượng ' + itemLabel);

        const stock = Number(item.stock);

        if (Number.isFinite(stock) && stock > 0) {
            quantityInput.max = String(stock);
        }

        quantityLabel.appendChild(quantityInput);

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'rental-cart-item__remove';
        removeButton.textContent = 'Xóa sản phẩm';
        removeButton.disabled = submitting;
        removeButton.setAttribute('aria-label', 'Xóa ' + itemLabel + ' khỏi giỏ thuê');

        actions.append(quantityLabel, removeButton);
        article.appendChild(actions);

        // Khi thay đổi số lượng
        quantityInput.addEventListener('change', function () {

            const newQuantity = Number(this.value);
            const maxStock = Number(item.stock);

            if (
                !Number.isInteger(newQuantity) ||
                newQuantity < 1 ||
                !Number.isFinite(maxStock) ||
                maxStock < 1 ||
                newQuantity > maxStock
            ) {
                setFeedback(
                    itemsFeedback,
                    'Số lượng cho ' + itemLabel + ' không hợp lệ hoặc vượt quá số lượng hiển thị.',
                    true
                );
                this.value = item.quantity;
                return;
            }

            setFeedback(itemsFeedback, '', false);
            item.quantity = newQuantity;

            saveCart();
            renderCart();
        });

        // Xóa sản phẩm khỏi giỏ
        removeButton.addEventListener('click', function () {

            setFeedback(itemsFeedback, '', false);
            cart = cart.filter(function (product) {
                return product.key !== item.key;
            });

            saveCart();
            renderCart();
        });

        return article;
    }

    // Kiểm tra khoảng ngày
    function validateDates() {

        const start = startInput.value;
        const end = endInput.value;

        if (!start || !end) {
            setFeedback(
                dateFeedback,
                'Vui lòng chọn đủ ngày bắt đầu và ngày kết thúc.',
                false
            );
            return false;
        }

        if (start < today) {
            setFeedback(
                dateFeedback,
                'Ngày bắt đầu không được nằm trong quá khứ.',
                true
            );
            return false;
        }

        if (end < start) {
            setFeedback(
                dateFeedback,
                'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
                true
            );
            return false;
        }

        setFeedback(
            dateFeedback,
            'Thời gian thuê: ' + getRentalDays() + ' ngày.',
            false
        );

        return true;
    }

    // Tính tiền
    function calculateTotals() {

        const days = getRentalDays();

        let totalQuantity = 0;
        let rentalTotal = 0;
        let depositTotal = 0;

        cart.forEach(function (item) {
            totalQuantity += Number(item.quantity) || 0;
        });

        const tier = classTiers.find(([minQty]) => totalQuantity >= minQty);
        const discountPercent = tier ? tier[1] : 0;
        let grossRental = 0;

        cart.forEach(function (item) {

            const quantity = Number(item.quantity) || 0;
            const price = Number(item.price_per_day) || 0;
            const deposit = Number(item.deposit_per_item) || 0;

            depositTotal += deposit * quantity;

            if (days > 0) {
                grossRental += price * quantity * days;
                // Máy chủ làm tròn đơn giá/ngày sau giảm rồi mới nhân, ở đây tính y hệt.
                rentalTotal += Math.round(price * (100 - discountPercent) / 100) * quantity * days;
            }
        });

        discountLine.hidden = discountPercent === 0 || days === 0;
        discountLabel.textContent = `Ưu đãi thuê theo lớp (−${discountPercent}%, từ ${tier ? tier[0] : 0} bộ)`;
        discountOutput.textContent = '−' + formatMoney(grossRental - rentalTotal);

        const grandTotal = rentalTotal + depositTotal;

        countOutput.textContent = cart.length;
        quantityOutput.textContent = totalQuantity;

        rentalOutput.textContent = formatMoney(rentalTotal);
        depositOutput.textContent = formatMoney(depositTotal);
        grandOutput.textContent = formatMoney(grandTotal);

        return {
            totalQuantity,
            rentalTotal,
            depositTotal,
            grandTotal,
            days
        };
    }

    // Vẽ lại toàn bộ giỏ
    function renderCart() {

        itemsContainer.replaceChildren();

        if (cart.length === 0) {

            const empty = document.createElement('div');
            empty.className = 'rental-cart-empty';

            const icon = document.createElement('span');
            icon.className = 'rental-cart-empty-icon';
            icon.textContent = '♡';

            const title = document.createElement('h3');
            title.textContent = 'Giỏ thuê đang trống';

            const description = document.createElement('p');
            description.textContent =
                'Hãy khám phá bộ sưu tập và chọn những trang phục bạn yêu thích.';

            const link = document.createElement('a');
            link.href = '/trang-phuc';
            link.textContent = 'Khám phá trang phục →';

            empty.append(icon, title, description, link);
            itemsContainer.appendChild(empty);

        } else {

            cart.forEach(function (item) {
                itemsContainer.appendChild(createProductRow(item));
            });

        }

        validateDates();
        calculateTotals();

        updateNavCount();

        startInput.disabled = submitting;
        endInput.disabled = submitting;
        checkoutButton.disabled = submitting || cart.length === 0;
        checkoutButton.textContent = submitting ? 'Đang tạo phiếu thuê…' : 'Tiến hành đặt thuê →';
    }

    checkoutButton.addEventListener('click', async function () {
        if (submitting) {
            return;
        }
        setFeedback(checkoutFeedback, '', false);
        if (cart.length === 0) {
            setFeedback(checkoutFeedback, 'Giỏ thuê đang trống. Hãy thêm ít nhất một trang phục trước khi đặt thuê.', true);
            return;
        }
        if (!validateDates()) {
            setFeedback(dateFeedback, dateFeedback.textContent, true);
            setFeedback(checkoutFeedback, dateFeedback.textContent, true);
            const dateToEdit = !startInput.value || startInput.value < today ? startInput : endInput;
            dateToEdit.focus();
            return;
        }
        if (!signedIn) {
            window.location.assign(loginUrl);
            return;
        }
        // Giỏ đổi ở tab khác: vẽ lại để khách xem đúng danh sách sẽ đặt, tránh gửi bản cũ rồi xoá mất món mới.
        if (JSON.stringify(getCart()) !== JSON.stringify(cart)) {
            cart = getCart();
            renderCart();
            setFeedback(checkoutFeedback, 'Giỏ thuê vừa thay đổi ở tab khác. Vui lòng kiểm tra lại rồi bấm đặt thuê.', true);
            return;
        }

        const booking = {
            tu_ngay: startInput.value,
            den_ngay: endInput.value,
            items: cart.map(item => ({
                co_trang_phuc_id: Number(item.size_id),
                so_luong: Number(item.quantity),
            })),
        };
        submitting = true;
        renderCart();
        let destination = ordersUrl;
        let redirecting = false;

        try {
            const response = await fetch(bookingUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @js(csrf_token()),
                },
                body: JSON.stringify(booking),
            });
            if (response.status === 401 || response.status === 419) {
                redirecting = true;
                window.location.assign(loginUrl);
                return;
            }
            if (response.status === 403) {
                setFeedback(checkoutFeedback, 'Hãy dùng tài khoản khách hàng để đặt thuê.', true);
                return;
            }
            if (response.status === 422) {
                const result = await response.json().catch(() => ({}));
                const errors = Object.values(result.errors || {}).flat();
                setFeedback(checkoutFeedback, errors[0] || result.message || 'Vui lòng kiểm tra thông tin thuê.', true);
                return;
            }
            if (response.status !== 201) {
                throw new Error('Không nhận được xác nhận tạo phiếu.');
            }
            const result = await response.json().catch(() => null);
            destination = result?.redirect_url || ordersUrl;
            redirecting = true;
        } catch {
            setFeedback(checkoutFeedback, 'Chưa nhận được xác nhận. Hãy kiểm tra Phiếu thuê trước khi thử lại.', true);
            return;
        } finally {
            if (!redirecting) {
                submitting = false;
                renderCart();
            }
        }

        try {
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem(DATE_KEY);
        } catch (error) {
            console.error('Không xóa được bộ nhớ giỏ thuê:', error);
        } finally {
            window.location.assign(destination);
        }
    });

    // Xử lý khi thay đổi ngày bắt đầu
    startInput.addEventListener('change', function () {

        endInput.min = this.value || today;

        if (endInput.value && endInput.value < this.value) {
            endInput.value = '';
        }

        saveDates();
        renderCart();
    });

    // Xử lý khi thay đổi ngày kết thúc
    endInput.addEventListener('change', function () {

        saveDates();
        renderCart();
    });

    loadDates();
    renderCart();


    // Quay lại bằng nút Back (trang lấy từ bộ nhớ trình duyệt): đọc lại giỏ và mở khóa nút đặt thuê.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) {
            return;
        }
        submitting = false;
        cart = getCart();
        renderCart();
    });
});
</script>

@endsection
