/**
 * HomeCare Customer Dashboard Interactions
 * Handles cascading Category -> Service selection and service pricing preview.
 */
(function () {
    'use strict';

    const categorySelect = document.getElementById('req-category');
    const serviceSelect = document.getElementById('req-service');
    const previewEl = document.getElementById('service-preview');

    if (!categorySelect || !serviceSelect) {
        return;
    }

    const allOptions = Array.from(serviceSelect.querySelectorAll('option[data-category]')).map(function (opt) {
        return {
            value: opt.value,
            category: opt.getAttribute('data-category'),
            text: opt.textContent,
            price: opt.getAttribute('data-price') || '',
            duration: opt.getAttribute('data-duration') || '',
        };
    });

    function filterServices(preserveValue) {
        const selectedCat = categorySelect.value;
        const currentService = preserveValue || serviceSelect.value;

        serviceSelect.innerHTML = '<option value="">Choose service...</option>';
        allOptions.forEach(function (item) {
            if (!selectedCat || item.category === selectedCat) {
                const opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.text;
                opt.setAttribute('data-category', item.category);
                opt.setAttribute('data-price', item.price);
                opt.setAttribute('data-duration', item.duration);
                if (item.value === currentService) {
                    opt.selected = true;
                }
                serviceSelect.appendChild(opt);
            }
        });

        updatePreview();
    }

    function updatePreview() {
        if (!previewEl) return;
        const selected = serviceSelect.options[serviceSelect.selectedIndex];
        if (!selected || !selected.value) {
            previewEl.textContent = '';
            return;
        }
        const price = selected.getAttribute('data-price');
        const dur = selected.getAttribute('data-duration');
        if (price && dur) {
            previewEl.textContent = 'Starting from ' + price + ' • Estimated duration ~' + dur + ' min';
        }
    }

    categorySelect.addEventListener('change', function () {
        filterServices('');
    });
    serviceSelect.addEventListener('change', updatePreview);

    // Initialize on load if a category/service is preselected
    if (categorySelect.value) {
        filterServices(serviceSelect.value);
    } else {
        updatePreview();
    }
})();
