{{-- Checkout modal. State and actions live in the Alpine component "checkoutModal" (public/js/checkout.js) --}}
<link rel="stylesheet" href="{{ asset('css/checkout.css') }}">

<div class="checkout-overlay"
    x-data="checkoutModal(@js($tables->map(fn ($table) => ['name' => $table->table_name, 'occupied' => (bool) $table->isOccupied])))"
    x-cloak x-show="open" x-transition.opacity @open-checkout.window="show()" @keydown.escape.window="close()"
    @click.self="close()">

    <div class="checkout-card" role="dialog" aria-modal="true" aria-labelledby="checkout-title">

        <div class="checkout-header">
            <h2 id="checkout-title">Checkout</h2>
            <button type="button" class="checkout-x" aria-label="Close checkout" :disabled="busy" @click="close()">&times;</button>
        </div>

        <div class="checkout-body">

            <section>
                <h3>Order Summary</h3>
                <ul class="checkout-items">
                    <template x-for="item in $store.cart.items" :key="item.id">
                        <li>
                            <img :src="item.image" :alt="item.name">
                            <span class="name" x-text="item.name"></span>
                            <span class="qty" x-text="'x' + item.quantity"></span>
                            <span class="price" x-text="$store.cart.money(item.subtotal)"></span>
                        </li>
                    </template>
                </ul>
            </section>

            <section>
                <h3>Your Details</h3>

                <div class="checkout-field">
                    <label for="checkout-table">Table No. <span class="required">*</span></label>
                    <select id="checkout-table" x-model="tableNumber" :class="{ invalid: errors.table_number }" :disabled="busy">
                        <option value="">-- Select your table --</option>
                        <template x-for="table in tables" :key="table.name">
                            <option :value="table.name" :disabled="table.occupied"
                                x-text="'Table ' + table.name + (table.occupied ? ' (occupied)' : '')"></option>
                        </template>
                    </select>
                    <small class="checkout-error" x-show="errors.table_number" x-text="errors.table_number"></small>
                </div>

                <div class="checkout-field">
                    <label for="checkout-contact">Contact Number <small>(optional)</small></label>
                    <input type="tel" id="checkout-contact" placeholder="0123456789" x-model.trim="contact"
                        :class="{ invalid: errors.customer_contact }" :disabled="busy">
                    <small class="checkout-error" x-show="errors.customer_contact" x-text="errors.customer_contact"></small>
                </div>
            </section>

            <section class="checkout-total">
                <div>
                    <span x-text="$store.cart.count + ($store.cart.count === 1 ? ' item' : ' items')"></span>
                    <span x-text="$store.cart.money($store.cart.total)"></span>
                </div>
                <div class="grand">
                    <span>Total</span>
                    <span x-text="$store.cart.money($store.cart.total)"></span>
                </div>
            </section>

            <p class="checkout-form-error" x-show="formError" x-text="formError" role="alert"></p>

        </div>

        <div class="checkout-footer">
            <button type="button" class="checkout-back" :disabled="busy" @click="close()">Back</button>
            <button type="button" class="checkout-submit" :disabled="busy" :aria-busy="busy" @click="submit()">
                <span class="checkout-spinner" x-show="busy" aria-hidden="true"></span>
                <span x-text="busy ? 'Processing...' : 'Order Now'"></span>
            </button>
        </div>

    </div>

</div>

@include('public.modal.success-message')

<script src="{{ asset('js/checkout.js') }}"></script>