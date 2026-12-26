'use strict';

const modal = document.querySelector('#mark');
if (modal) {
    const form = modal.querySelector('form');
    const fields = form.elements;
    modal.addEventListener('show.bs.modal', event => {
        const row = event.relatedTarget.dataset;
        modal.querySelector('#who').textContent = row.name;
        fields.user_id.value = row.person;
        fields.status.value = ['Present', 'Late', 'Absent'].includes(row.status) ? row.status : 'Present';
    });
}

const search = document.querySelector('#search');
const filter = document.querySelector('#filter');
function applyFilters() {
    let visible = 0;
    for (const row of document.querySelectorAll('[data-row]')) {
        const match = row.dataset.key.toLowerCase().includes(search.value.toLowerCase().trim());
        row.hidden = !match || Boolean(filter?.value && filter.value !== row.dataset.status);
        if (!row.hidden) visible++;
    }
    document.querySelector('#count').textContent = visible + ' matching employees';
}
search?.addEventListener('input', applyFilters);
filter?.addEventListener('change', applyFilters);
