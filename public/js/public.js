/*
*  ------------------- Scrolling Top Bar ----------------------
*/
document.addEventListener('DOMContentLoaded', () => {
    const topbar = document.querySelector('.topbar');

    if (!topbar) return;

    window.addEventListener('scroll', () => {
        topbar.classList.toggle('scrolled', window.scrollY > 0);
    });
});
/*
*  ---------------------- End of Scrolling Top Bar ---------------------
*/


/*
*  -------------------- Function for Success Message ---------------------------
*/
document.addEventListener('DOMContentLoaded', () => {
    const successMessage = document.querySelector('.success-message');

    if (successMessage) {
        setTimeout(() => {
            successMessage.style.opacity = '0';
            successMessage.remove();
        }, 3000);
    }
});
/*
*  -------------------------- End of Function for Success Message -------------------
*/


/*
*  ------------------------------ Search -------------------------------------------
*/
document.addEventListener('DOMContentLoaded', () => {
    const openSearch = document.getElementById('open-search');
    const searchBox = document.querySelector('.search-container');
    const searchBtn = document.getElementById('search-button');
    const searchForm = document.getElementById('search-form');

    if (!openSearch || !searchBox) return;

    openSearch.addEventListener('click', (event) => {
        event.stopPropagation();
        searchBox.classList.toggle('active');
    });

    searchBox.addEventListener('click', (event) => event.stopPropagation());

    document.body.addEventListener('click', () => searchBox.classList.remove('active'));

    if (searchBtn && searchForm) {
        searchBtn.addEventListener('click', () => searchForm.submit());
    }
});
/*
*  ------------------------------ End of Search -------------------------------------
*/


/*
*  ---------------------------- Cart (Alpine.js store + Fetch API) ------------------------------
*
*  The cart lives on the server (session). Every action calls the JSON API and the
*  response (items, count, total) replaces the local state, so prices in the drawer
*  and the navbar badge update instantly without a page reload.
*/
document.addEventListener('alpine:init', () => {
    Alpine.store('cart', {
        open: false,
        items: [],
        count: 0,
        total: 0,
        busy: false,
        tableNumber: '',
        contact: '',
        error: '',
        successMessage: '',
        _seq: 0, // ignores out-of-order responses when the user taps + / - quickly

        init() {
            this.refresh();
        },

        get canCheckout() {
            return !this.busy && this.items.length > 0 && this.tableNumber !== '';
        },

        money(value) {
            return 'RM ' + Number(value).toFixed(2);
        },

        toggle() {
            this.open = !this.open;
        },

        close() {
            this.open = false;
        },

        async request(method, url, body) {
            const token = document.head.querySelector('meta[name="csrf-token"]')?.content;

            const response = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: body ? JSON.stringify(body) : undefined,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const error = new Error(data.message || 'Something went wrong. Please try again.');
                error.data = data;
                throw error;
            }

            return data;
        },

        apply(cart) {
            this.items = cart.items;
            this.count = cart.count;
            this.total = cart.total;
        },

        // Local recalculation, used for instant feedback before the server answers
        recalc() {
            this.items.forEach(item => item.subtotal = item.price * item.quantity);
            this.count = this.items.reduce((sum, item) => sum + item.quantity, 0);
            this.total = this.items.reduce((sum, item) => sum + item.subtotal, 0);
        },

        async sync(method, url, body) {
            const seq = ++this._seq;

            try {
                const data = await this.request(method, url, body);
                if (seq === this._seq) this.apply(data);
            } catch (error) {
                this.error = error.message;
                await this.refresh();
            }
        },

        async refresh() {
            try {
                this.apply(await this.request('GET', '/cart'));
            } catch (error) {
                // Keep the current state, the next action will retry
            }
        },

        add(menuId, quantity = 1) {
            this.error = '';
            return this.sync('POST', '/cart', { menu_id: menuId, quantity });
        },

        setQuantity(menuId, quantity) {
            const item = this.items.find(i => i.id === menuId);

            if (!item || quantity < 1) return;

            item.quantity = quantity;
            this.recalc();

            return this.sync('PATCH', `/cart/${menuId}`, { quantity });
        },

        remove(menuId) {
            this.items = this.items.filter(i => i.id !== menuId);
            this.recalc();

            return this.sync('DELETE', `/cart/${menuId}`);
        },

        async checkout() {
            if (!this.canCheckout) return;

            this.busy = true;
            this.error = '';

            try {
                const data = await this.request('POST', '/menu/create-order', {
                    table_number: this.tableNumber,
                    customer_contact: this.contact || null,
                });

                this.apply(data.cart);
                this.tableNumber = '';
                this.contact = '';
                this.open = false;
                this.successMessage = data['success-message'];
            } catch (error) {
                this.error = error.data?.['validation-error-message']
                    || Object.values(error.data?.errors ?? {})[0]?.[0]
                    || error.message;
            } finally {
                this.busy = false;
            }
        },
    });
});
/*
*  -------------------------- End of Cart -----------------------
*/
