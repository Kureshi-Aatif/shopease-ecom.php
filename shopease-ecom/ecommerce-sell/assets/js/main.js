/**
 * ShopEase — Modern Interactive Animations & Visual Effects Script
 */

document.addEventListener('DOMContentLoaded', () => {

    // 1. IntersectionObserver for Scroll Reveal Animations
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.12
    };

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                // Optional: unobserve once revealed for performance
                // observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('.reveal').forEach(el => {
        revealObserver.observe(el);
    });

    // Automatically add reveal class to product cards if not present
    document.querySelectorAll('.product-card').forEach((card, index) => {
        if (!card.classList.contains('reveal')) {
            card.classList.add('reveal');
            card.setAttribute('data-delay', ((index % 4) + 1) * 100);
            revealObserver.observe(card);
        }
    });

    // 2. Ripple Effect on Buttons
    document.body.addEventListener('click', (e) => {
        const target = e.target.closest('.btn-primary, .btn-outline, .cat-chip, .btn-refresh');
        if (!target) return;

        const rect = target.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        const circle = document.createElement('span');
        circle.classList.add('ripple');
        circle.style.left = `${x}px`;
        circle.style.top = `${y}px`;

        target.appendChild(circle);
        setTimeout(() => circle.remove(), 600);
    });

    // 3. CAPTCHA Refresh Icon Spin
    const captchaBtn = document.querySelector('.btn-refresh');
    const captchaImg = document.getElementById('captchaImg');

    if (captchaBtn && captchaImg) {
        captchaBtn.addEventListener('click', () => {
            const icon = captchaBtn.querySelector('i');
            if (icon) {
                icon.style.transition = 'transform 0.5s ease';
                icon.style.transform = 'rotate(360deg)';
                setTimeout(() => {
                    icon.style.transition = 'none';
                    icon.style.transform = 'rotate(0deg)';
                }, 500);
            }
            // Add subtle fade pulse on captcha image
            captchaImg.style.opacity = '0.4';
            captchaImg.src = 'captcha.php?t=' + Date.now();
            captchaImg.onload = () => {
                captchaImg.style.opacity = '1';
            };
        });
    }

    // 4. Animated Number Counters for Stats
    document.querySelectorAll('.stat-value').forEach(el => {
        const text = el.textContent.trim();
        const targetNumber = parseInt(text.replace(/[^0-9]/g, ''), 10);
        
        if (!isNaN(targetNumber) && targetNumber > 0) {
            let start = 0;
            const duration = 1200;
            const stepTime = Math.abs(Math.floor(duration / targetNumber));
            const hasCurrency = text.includes('₹') || text.includes('$');

            const timer = setInterval(() => {
                start += Math.ceil(targetNumber / 30);
                if (start >= targetNumber) {
                    start = targetNumber;
                    clearInterval(timer);
                }
                el.textContent = (hasCurrency ? '₹' : '') + start.toLocaleString();
            }, 30);
        }
    });

    // 5. Lightbox Modal Quick View
    createModalContainer();

    document.body.addEventListener('click', (e) => {
        const quickBtn = e.target.closest('.btn-quick-view');
        if (quickBtn) {
            e.preventDefault();
            const card = quickBtn.closest('.product-card');
            if (!card) return;

            const title = card.querySelector('.product-name')?.textContent || 'Product Details';
            const price = card.querySelector('.product-price')?.textContent || '';
            const imgSrc = card.querySelector('.product-img-wrap img')?.src || '';
            const category = card.querySelector('.product-category')?.textContent || '';

            openQuickViewModal(title, price, imgSrc, category);
        }
    });
});

// Helper: Toast Notifications
window.showToast = function(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.classList.add('toast-container');
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.classList.add('toast', `toast-${type}`);
    toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> <span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => toast.classList.add('active'), 50);
    setTimeout(() => {
        toast.classList.remove('active');
        setTimeout(() => toast.remove(), 400);
    }, 3500);
};

// Helper: Quick View Modal creation
function createModalContainer() {
    if (document.getElementById('quickViewModal')) return;

    const modalHTML = `
    <div class="modal-overlay" id="quickViewModal">
        <div class="modal-box">
            <button class="modal-close" onclick="closeQuickViewModal()">&times;</button>
            <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 24px; align-items: center;">
                <div style="aspect-ratio:1; border-radius: 12px; overflow:hidden;">
                    <img id="qvImage" src="" style="width:100%; height:100%; object-fit:cover;">
                </div>
                <div>
                    <span id="qvCategory" style="font-size:0.8rem; font-weight:700; color:var(--primary); text-transform:uppercase;"></span>
                    <h2 id="qvTitle" style="font-size:1.5rem; margin:8px 0 12px; font-weight:800; color:var(--dark);"></h2>
                    <div id="qvPrice" style="font-size:1.6rem; font-weight:900; color:var(--primary); margin-bottom:16px;"></div>
                    <p style="color:var(--gray-600); font-size:0.92rem; line-height:1.6; margin-bottom:20px;">
                        Premium quality product crafted with exceptional materials and sleek contemporary design.
                    </p>
                    <button class="btn-primary" onclick="showToast('Item previewed!', 'success'); closeQuickViewModal();">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                </div>
            </div>
        </div>
    </div>`;

    document.body.insertAdjacentHTML('beforeend', modalHTML);
}

window.openQuickViewModal = function(title, price, imgSrc, category) {
    const modal = document.getElementById('quickViewModal');
    if (!modal) return;

    document.getElementById('qvTitle').textContent = title;
    document.getElementById('qvPrice').textContent = price;
    document.getElementById('qvImage').src = imgSrc;
    document.getElementById('qvCategory').textContent = category;

    modal.classList.add('active');
};

window.closeQuickViewModal = function() {
    const modal = document.getElementById('quickViewModal');
    if (modal) modal.classList.remove('active');
};
