{{-- Digital receipt. Opens when the checkout modal dispatches the "order-placed" event --}}
<div class="receipt-overlay" x-data="{ order: null, message: '' }" x-cloak x-show="order" x-transition.opacity
    @order-placed.window="order = $event.detail.order; message = $event.detail.message"
    @keydown.escape.window="order = null">

    <template x-if="order">
        <div class="receipt-card" role="alertdialog" aria-modal="true" aria-labelledby="receipt-title">

            <i class='bx bxs-check-circle'></i>
            <h2 id="receipt-title">Order Placed</h2>
            <p class="receipt-message" x-text="message"></p>

            <div class="receipt">

                <div class="receipt-row">
                    <span>Order No.</span>
                    <strong x-text="'#' + order.code"></strong>
                </div>
                <div class="receipt-row">
                    <span>Table No.</span>
                    <strong x-text="order.table"></strong>
                </div>
                <div class="receipt-row">
                    <span>Status</span>
                    <strong class="receipt-badge" x-text="order.status"></strong>
                </div>
                <div class="receipt-row">
                    <span>Payment</span>
                    <strong x-text="order.is_paid ? 'Paid' : 'Unpaid'"></strong>
                </div>
                <div class="receipt-row">
                    <span>Estimated time</span>
                    <strong x-text="order.estimate"></strong>
                </div>
                <div class="receipt-row">
                    <span>Ordered at</span>
                    <strong x-text="order.created_at"></strong>
                </div>

                <ul class="receipt-items">
                    <template x-for="item in order.items" :key="item.name">
                        <li>
                            <span x-text="item.quantity + ' x ' + item.name"></span>
                            <span x-text="'RM ' + item.total_price"></span>
                        </li>
                    </template>
                </ul>

                <div class="receipt-row receipt-total">
                    <span>Total</span>
                    <strong x-text="'RM ' + order.total"></strong>
                </div>

            </div>

            <button type="button" class="receipt-ok" @click="order = null">Okay</button>

        </div>
    </template>

</div>