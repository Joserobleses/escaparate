// admin/assets/js/admin.js - Dynamic UI elements for Admin Panel

document.addEventListener('DOMContentLoaded', function() {
    // Translation Tabs logic
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const targetLang = this.getAttribute('data-lang');

            // Deactivate all buttons and hide all tabs
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));

            // Activate current button and show targeted tab
            this.classList.add('active');
            const targetContent = document.getElementById('tab-' + targetLang);
            if (targetContent) {
                targetContent.classList.add('active');
            }
        });
    });

    // Auto-fade notifications after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    const search = document.getElementById('product-search');
    const commerceFilter = document.getElementById('product-commerce-filter');
    const statusFilter = document.getElementById('product-status-filter');

    function filterProducts() {
        const query = (search?.value || '').trim().toLowerCase();
        const commerce = commerceFilter?.value || '';
        const status = statusFilter?.value || '';
        document.querySelectorAll('#product-sort-list tr[data-product-id]').forEach(row => {
            const matchesText = !query || row.textContent.toLowerCase().includes(query);
            const matchesCommerce = !commerce || row.dataset.commerce === commerce;
            const matchesStatus = !status || row.dataset.status === status;
            row.hidden = !(matchesText && matchesCommerce && matchesStatus);
        });
    }

    [search, commerceFilter, statusFilter].forEach(control => {
        if (control) control.addEventListener(control === search ? 'input' : 'change', filterProducts);
    });

    const reorderGrid = document.getElementById('product-reorder-grid');
    let draggedItem = null;
    if (reorderGrid) {
        reorderGrid.addEventListener('dragstart', event => {
            draggedItem = event.target.closest('.product-reorder-item');
            if (!draggedItem) return;
            draggedItem.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
        });

        reorderGrid.addEventListener('dragend', () => {
            if (draggedItem) draggedItem.classList.remove('dragging');
            draggedItem = null;
        });

        reorderGrid.addEventListener('dragover', event => {
            event.preventDefault();
            const target = event.target.closest('.product-reorder-item');
            if (!target || target === draggedItem) return;
            const rect = target.getBoundingClientRect();
            const after = event.clientX > rect.left + rect.width / 2;
            reorderGrid.insertBefore(draggedItem, after ? target.nextSibling : target);
        });

        reorderGrid.addEventListener('drop', event => {
            event.preventDefault();
            const ids = Array.from(reorderGrid.querySelectorAll('.product-reorder-item')).map(item => item.dataset.productId);
            const form = new FormData();
            form.append('reorder_products', '1');
            form.append('ids', JSON.stringify(ids));
            fetch('productos.php', { method: 'POST', body: form })
                .then(response => response.json())
                .then(data => {
                    if (!data.ok) alert('No se pudo guardar el nuevo orden.');
                })
                .catch(() => alert('No se pudo guardar el nuevo orden.'));
        });
    }
});

// Commerce table filters are intentionally independent from the product
// and reorder logic so one unavailable element cannot disable them.
(function initCommerceFilters() {
    const search = document.getElementById('commerce-search');
    const productsFilter = document.getElementById('commerce-products-filter');
    const contactFilter = document.getElementById('commerce-contact-filter');
    const card = document.querySelector('.commerces-list-card');
    if (!search || !productsFilter || !contactFilter || !card) return;

    const normalize = function (value) {
        return (value || '')
            .toString()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    };

    const apply = function () {
        const query = normalize(search.value);
        const productsValue = productsFilter.value;
        const contactValue = contactFilter.value;

        card.querySelectorAll('tbody tr[data-commerce-search]').forEach(function (row) {
            const haystack = normalize(row.getAttribute('data-commerce-search'));
            const matchesText = !query || haystack.indexOf(query) !== -1;
            const matchesProducts = !productsValue || row.getAttribute('data-has-products') === productsValue;
            const matchesContact = !contactValue || row.dataset.hasContact === contactValue;
            row.hidden = !(matchesText && matchesProducts && matchesContact);
        });
    };

    search.addEventListener('input', apply);
    productsFilter.addEventListener('change', apply);
    contactFilter.addEventListener('change', apply);
    apply();
})();
