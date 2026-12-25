/**
 * STAYSAFE Global Frontend Helpers
 */
window.StaySafe = {
    getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    },

    showToast(message, type = 'success') {
        const container = document.getElementById('ssToastContainer');
        if (!container) return;
        const bgClass = type === 'danger' ? 'text-bg-danger' : (type === 'warning' ? 'text-bg-warning' : 'text-bg-success');
        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center ${bgClass} border-0`;
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${this.escapeHtml(message)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        container.appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    },

    escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    },

    formatBDT(amount) {
        return '৳' + Number(amount || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
    },

    async toggleWishlist(hotelId, btn) {
        try {
            const res = await fetch('/handlers/wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': this.getCsrfToken()
                },
                body: `hotel_id=${encodeURIComponent(hotelId)}`
            });
            const data = await res.json();
            if (res.status === 401) {
                window.location.href = '/pages/login.php?return=' + encodeURIComponent(window.location.pathname + window.location.search);
                return;
            }
            if (!data.success) {
                this.showToast(data.message || 'Could not update wishlist.', 'danger');
                return;
            }
            const added = data.data && data.data.added;
            if (btn) {
                btn.classList.toggle('active', added);
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = added ? 'bi bi-heart-fill' : 'bi bi-heart';
                }
            }
            this.showToast(data.message, 'success');
        } catch (err) {
            this.showToast('Network error updating wishlist.', 'danger');
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    // Dark mode initialization & toggle
    const savedTheme = localStorage.getItem('staysafe_theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    const themeBtn = document.getElementById('themeToggleBtn');
    const themeIcon = document.getElementById('themeToggleIcon');
    const syncThemeIcon = (theme) => {
        if (themeIcon) {
            themeIcon.className = theme === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
        }
    };
    syncThemeIcon(savedTheme);
    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('staysafe_theme', next);
            syncThemeIcon(next);
        });
    }

    // Initialize Hero Swiper if present
    if (document.querySelector('.hero-swiper') && typeof Swiper !== 'undefined') {
        new Swiper('.hero-swiper', {
            loop: true,
            autoplay: { delay: 2500, disableOnInteraction: false },
            effect: 'fade',
            fadeEffect: { crossFade: true }
        });
    }

    // Initialize Hotel Gallery Swiper if present
    if (document.querySelector('.hotel-gallery-swiper') && typeof Swiper !== 'undefined') {
        new Swiper('.hotel-gallery-swiper', {
            loop: true,
            pagination: { el: '.swiper-pagination', clickable: true },
            navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' }
        });
    }

    // Initialize Slick sliders if jQuery + Slick loaded
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.slick !== 'undefined') {
        jQuery('.featured-hotels-slick').slick({
            dots: true,
            infinite: true,
            speed: 450,
            slidesToShow: 3,
            slidesToScroll: 1,
            responsive: [
                { breakpoint: 992, settings: { slidesToShow: 2 } },
                { breakpoint: 576, settings: { slidesToShow: 1 } }
            ]
        });

        jQuery('.testimonials-slick').slick({
            dots: true,
            autoplay: true,
            autoplaySpeed: 4000,
            slidesToShow: 2,
            slidesToScroll: 1,
            responsive: [
                { breakpoint: 768, settings: { slidesToShow: 1 } }
            ]
        });
    }
});
