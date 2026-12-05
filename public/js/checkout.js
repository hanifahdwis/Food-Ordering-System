/*
*  ---------------------------- Checkout (Alpine.js component) ------------------------------
*
*  Component for the checkout modal (resources/views/public/partials/checkout-modal.blade.php).
*  The cart itself belongs to the Alpine store "cart" (public.js): this component only
*  reads its items and total, and calls its request() and apply() helpers.
*
*  Flow: drawer button dispatches "open-checkout" -> user picks a table -> POST /menu/create-order
*        -> on success the modal dispatches "order-placed" and the receipt opens.
*/
document.addEventListener('alpine:init', () => {
    Alpine.data('checkoutModal', (tables = []) => ({
        tables: tables, // [{ name: '1', occupied: false }, ...]
        open: false,
        busy: false,
        tableNumber: '',
        contact: '',
        errors: { table_number: '', customer_contact: '' },
        formError: '',

        show() {
            this.clearErrors();
            this.$store.cart.close();
            this.open = true;
        },

        // Do not close while the order is being sent
        close() {
            if (!this.busy) this.open = false;
        },

        clearErrors() {
            this.errors.table_number = '';
            this.errors.customer_contact = '';
            this.formError = '';
        },

        markOccupied(tableName) {
            const table = this.tables.find((t) => t.name === tableName);

            if (table) table.occupied = true;
        },

        async submit() {
            // Block double click
            if (this.busy) return;

            this.clearErrors();

            if (this.tableNumber === '') {
                this.errors.table_number = 'Please choose your table number.';
                return;
            }

            this.busy = true;

            try {
                const data = await this.$store.cart.request('POST', '/menu/create-order', {
                    table_number: this.tableNumber,
                    customer_contact: this.contact || null,
                });

                this.$store.cart.apply(data.cart);
                this.markOccupied(this.tableNumber);
                this.$dispatch('order-placed', { order: data.order, message: data['success-message'] });

                this.tableNumber = '';
                this.contact = '';
                this.open = false;
            } catch (error) {
                this.showError(error);
            } finally {
                this.busy = false;
            }
        },

        showError(error) {
            // 422: show each message next to its field
            if (error.data && error.data.errors) {
                const general = [];

                Object.entries(error.data.errors).forEach(([field, messages]) => {
                    if (field in this.errors) {
                        this.errors[field] = messages[0];
                    } else {
                        general.push(messages[0]);
                    }
                });

                if (general.length > 0) this.formError = general.join(' ');

                // Someone else took the table: disable it in the dropdown
                if (/taken/i.test(this.errors.table_number)) {
                    this.markOccupied(this.tableNumber);
                    this.tableNumber = '';
                }

                return;
            }

            // Other server error, or no response at all (offline)
            this.formError = error.data
                ? error.message
                : 'Cannot reach the server. Please check your connection and try again.';
        },
    }));
});
/*
*  -------------------------- End of Checkout -----------------------
*/