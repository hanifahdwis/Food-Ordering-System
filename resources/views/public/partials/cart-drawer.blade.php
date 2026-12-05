{{-- Slide-over cart. State and actions live in the Alpine store "cart" (public/js/public.js) --}}
<div class="cart-overlay" x-cloak x-show="$store.cart.open" x-transition.opacity @click="$store.cart.close()"></div>

<aside class="cart-drawer" :class="{ 'is-open': $store.cart.open }" role="dialog" aria-modal="true"
    aria-label="Your order" :aria-hidden="!$store.cart.open" @keydown.escape.window="$store.cart.close()">

    <div class="cart-drawer-header">
        <div>
            <h2>Your Order</h2>
            <span x-text="$store.cart.count + ($store.cart.count === 1 ? ' item' : ' items')"></span>
        </div>
        <button type="button" class="icon-btn" aria-label="Close cart" @click="$store.cart.close()">
            <i class='bx bx-x'></i>
        </button>
    </div>

    <div class="cart-drawer-body">
        <template x-if="$store.cart.items.length === 0">
            <div class="cart-empty">
                <i class='bx bx-cart'></i>
                <span>Your cart is empty</span>
            </div>
        </template>

        <ul class="cart-items">
            <template x-for="item in $store.cart.items" :key="item.id">
                <li class="cart-item">
                    <img :src="item.image" :alt="item.name">
                    <div class="info">
                        <span class="name" x-text="item.name"></span>
                        <span class="unit" x-text="$store.cart.money(item.price)"></span>
                        <div class="stepper">
                            <button type="button" aria-label="Decrease quantity"
                                :disabled="item.quantity <= 1" @click="$store.cart.setQuantity(item.id, item.quantity - 1)">-</button>
                            <span x-text="item.quantity"></span>
                            <button type="button" aria-label="Increase quantity"
                                @click="$store.cart.setQuantity(item.id, item.quantity + 1)">+</button>
                        </div>
                    </div>
                    <div class="side">
                        <span class="subtotal" x-text="$store.cart.money(item.subtotal)"></span>
                        <button type="button" class="icon-btn danger" aria-label="Remove item"
                            @click="$store.cart.remove(item.id)">
                            <i class='bx bxs-trash'></i>
                        </button>
                    </div>
                </li>
            </template>
        </ul>
    </div>

    <div class="cart-drawer-footer">
        <div class="total-row">
            <span>Subtotal</span>
            <strong x-text="$store.cart.money($store.cart.total)"></strong>
        </div>

        <label>
            <span>Table No.</span>
            <input type="text" inputmode="numeric" placeholder="e.g. 5" x-model.trim="$store.cart.tableNumber"
                @input="$store.cart.error = ''">
        </label>

        <label>
            <span>Contact number (optional)</span>
            <input type="tel" placeholder="0123456789" x-model.trim="$store.cart.contact">
        </label>

        <p class="cart-error" x-show="$store.cart.error" x-text="$store.cart.error" role="alert"></p>

        <button type="button" class="confirm-btn" :disabled="!$store.cart.canCheckout" @click="$store.cart.checkout()">
            <span x-text="$store.cart.busy ? 'Please wait...' : 'Confirm Order'"></span>
        </button>
        <small>Please double check your order before confirming.</small>
    </div>

</aside>

<div class="order-success" x-cloak x-show="$store.cart.successMessage" x-transition.opacity>
    <div class="order-success-card" role="alertdialog" aria-modal="true">
        <i class='bx bxs-check-circle'></i>
        <h2>Success</h2>
        <p x-text="$store.cart.successMessage"></p>
        <button type="button" @click="$store.cart.successMessage = ''">Okay</button>
    </div>
</div>
