/*
*  Staff panel scripts (plain JavaScript, no jQuery).
*  Every feature checks that its elements exist first, so one missing element
*  on a page no longer stops the other features from working.
*/
document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initLogout();
    initProfileToggle();
    autoHide('.success-message');
    autoHide('.error-message');
    initDragArea();
    initOrderQueue();
});


/*
*  ------------------- Sidebar -----------------------
*/
function initSidebar() {
    const menuBar = document.querySelector('.topbar .content .menu-button i');
    const sideBar = document.querySelector('.sidebar');

    if (!menuBar || !sideBar) return;

    menuBar.addEventListener('click', () => sideBar.classList.toggle('close'));

    window.addEventListener('resize', () => {
        sideBar.classList.toggle('close', window.innerWidth < 768);
    });
}


/*
*  ------------------- Logout -----------------------
*/
function initLogout() {
    const logoutForm = document.getElementById('logout-form');

    if (!logoutForm) return;

    ['logout-button', 'logout-button-topbar'].forEach((id) => {
        document.getElementById(id)?.addEventListener('click', () => logoutForm.submit());
    });
}


/*
*  ------------------- Topbar profile menu -----------------------
*/
function initProfileToggle() {
    const toggleBtn = document.getElementById('profile-menu');
    const profileToggle = document.querySelector('.toggle-profile');

    if (!toggleBtn || !profileToggle) return;

    toggleBtn.addEventListener('click', (event) => {
        event.stopPropagation();
        profileToggle.classList.toggle('active');
    });

    // Click outside closes the menu
    document.body.addEventListener('click', () => profileToggle.classList.remove('active'));
    profileToggle.addEventListener('click', (event) => event.stopPropagation());
}


/*
*  ------------------- Success / error message -----------------------
*/
function autoHide(selector, delay = 3000) {
    const box = document.querySelector(selector);

    if (!box) return;

    setTimeout(() => {
        box.style.opacity = '0';
        box.remove();
    }, delay);
}


/*
*  ------------------- Drag and drop image upload -----------------------
*/
function initDragArea() {
    const dragArea = document.querySelector('.drag-area');

    if (!dragArea) return;

    const dragText = dragArea.querySelector('.drag-text');
    const imageInput = dragArea.querySelector('.select-image-input');
    const setText = (text) => { if (dragText) dragText.textContent = text; };

    dragArea.addEventListener('dragover', (event) => {
        event.preventDefault();
        dragArea.classList.add('active');
        setText('Lepaskan untuk mengunggah file');
    });

    dragArea.addEventListener('dragleave', () => {
        dragArea.classList.remove('active');
        setText('Seret dan lepas gambar untuk mengunggah');
    });

    dragArea.addEventListener('drop', (event) => {
        event.preventDefault();
        dragArea.classList.remove('active');

        // Put the dropped file into the real file input so the form sends it
        if (imageInput && event.dataTransfer?.files.length) {
            imageInput.files = event.dataTransfer.files;
            setText(event.dataTransfer.files[0].name);
        }
    });

    if (imageInput) {
        dragArea.addEventListener('click', () => imageInput.click());
    }
}


/*
*  ------------------- Order queue: "Tandai Selesai" -----------------------
*  1. Staff clicks "Tandai Selesai"  -> a short confirmation appears on the card.
*  2. Staff clicks "Ya"              -> PATCH request with fetch(), no page reload.
*  3. Success                        -> the card fades out and the counters update.
*  Without JavaScript the form still posts normally (server redirects back).
*/
function initOrderQueue() {
    const queue = document.getElementById('order-queue');

    if (!queue) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const CONFIRM_TIMEOUT = 5000;

    queue.addEventListener('click', (event) => {
        const card = event.target.closest('[data-order-card]');

        if (!card) return;

        if (event.target.closest('[data-complete-button]')) {
            event.preventDefault();
            showConfirm(card);
        } else if (event.target.closest('[data-confirm-no]')) {
            hideConfirm(card);
        } else if (event.target.closest('[data-confirm-yes]')) {
            completeOrder(card);
        }
    });

    // Enter key on the form goes through the same confirmation
    queue.addEventListener('submit', (event) => {
        const card = event.target.closest('[data-order-card]');

        if (!card) return;

        event.preventDefault();
        showConfirm(card);
    });

    function showConfirm(card) {
        card.querySelector('[data-complete-button]').hidden = true;
        card.querySelector('[data-confirm]').hidden = false;
        card.querySelector('[data-confirm-yes]').focus();

        // Close the question by itself if nobody answers
        clearTimeout(card._confirmTimer);
        card._confirmTimer = setTimeout(() => hideConfirm(card), CONFIRM_TIMEOUT);
    }

    function hideConfirm(card) {
        clearTimeout(card._confirmTimer);
        card.querySelector('[data-confirm]').hidden = true;
        card.querySelector('[data-complete-button]').hidden = false;
    }

    async function completeOrder(card) {
        clearTimeout(card._confirmTimer);

        const form = card.querySelector('[data-complete-form]');
        const buttons = card.querySelectorAll('button');
        buttons.forEach((btn) => { btn.disabled = true; });

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ status: form.elements.status.value }),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const message = data.errors?.status?.[0] ?? data.message ?? 'Gagal mengubah status pesanan.';
                throw new Error(message);
            }

            updateBadge(card, data.order);
            updateSummary(data.summary);
            removeCard(card);
            showToast(data.message ?? 'Pesanan ditandai selesai.');
        } catch (error) {
            buttons.forEach((btn) => { btn.disabled = false; });
            hideConfirm(card);
            showToast(error.message || 'Terjadi kesalahan jaringan. Coba lagi.', true);
        }
    }

    function updateBadge(card, order) {
        const badge = card.querySelector('[data-status-badge]');

        if (!badge || !order) return;

        badge.textContent = order.status_label;
        badge.className = 'badge badge--' + order.status.toLowerCase();
    }

    function updateSummary(summary) {
        if (!summary) return;

        Object.entries(summary).forEach(([key, value]) => {
            const el = document.querySelector(`[data-summary="${key}"]`);
            if (el) el.textContent = value;
        });
    }

    function removeCard(card) {
        card.classList.add('is-done');

        const remove = () => {
            card.remove();

            if (!queue.querySelector('[data-order-card]')) {
                // More orders on another page? Reload to show them.
                if (document.querySelector('.queue-pagination nav')) {
                    window.location.reload();
                    return;
                }
                document.getElementById('queue-empty')?.removeAttribute('hidden');
            }
        };

        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        reduceMotion ? remove() : setTimeout(remove, 350);
    }

    let toastTimer;

    function showToast(message, isError = false) {
        const toast = document.getElementById('queue-toast');

        if (!toast) return;

        toast.textContent = message;
        toast.classList.toggle('queue-toast--error', isError);
        toast.hidden = false;

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 3000);
    }
}