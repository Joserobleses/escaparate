// assets/js/main.js - Interactive public landing page scripts

document.addEventListener('DOMContentLoaded', function() {
    // 1. Premium Mouse Tracking Backlight Effect on Product Cards
    const cards = document.querySelectorAll('.product-card');
    
    cards.forEach(card => {
        card.addEventListener('mousemove', function(e) {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            card.style.setProperty('--mouse-x', `${x}px`);
            card.style.setProperty('--mouse-y', `${y}px`);
        });
    });

    // 2. Keep long descriptions contained while allowing them to expand in place
    const descBlocks = document.querySelectorAll('.product-desc');

    function refreshDescToggles() {
        descBlocks.forEach(desc => {
            const btn = desc.parentElement.querySelector('.desc-toggle');
            if (!btn) return;

            const expanded = btn.getAttribute('aria-expanded') === 'true';
            if (expanded) {
                btn.hidden = false;
                return;
            }

            desc.classList.add('is-clamp');
            btn.hidden = desc.scrollHeight <= desc.clientHeight + 2;
        });
    }

    document.querySelectorAll('.desc-toggle').forEach(btn => {
        btn.addEventListener('click', function () {
            const desc = btn.parentElement.querySelector('.product-desc');
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            desc.classList.toggle('is-clamp', expanded);
            desc.classList.toggle('is-open', !expanded);
            if (expanded) {
                refreshDescToggles();
            }
        });
    });

    requestAnimationFrame(refreshDescToggles);
    window.addEventListener('resize', refreshDescToggles);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(refreshDescToggles);
    }

    // 3. Staggered Entrance Animations for Cards
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.6s cubic-bezier(0.16, 1, 0.3, 1)';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * (index + 1));
    });
});
