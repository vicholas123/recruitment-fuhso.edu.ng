import { bootstrap } from '@tabler/core/dist/js/tabler.esm.js';

window.bootstrap = bootstrap;

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('[data-check-all]').forEach((master) => {
    master.addEventListener('change', () => {
        document.querySelectorAll(master.dataset.checkAll).forEach((box) => {
            box.checked = master.checked;
        });
    });
});

document.querySelectorAll('[data-template-select]').forEach((select) => {
    const form = select.closest('form');
    select.addEventListener('change', () => {
        const option = select.selectedOptions[0];
        if (!option.value) return;
        form.querySelector('[data-template-subject]').value = option.dataset.subject;
        form.querySelector('[data-template-body]').value = option.dataset.body;
        form.querySelector('[data-template-status]').value = option.dataset.status;
        const exam = form.querySelector('[data-template-exam]');
        if (option.dataset.exam && exam.options.length > 1 && !exam.value) exam.selectedIndex = 1;
        if (!option.dataset.exam) exam.value = '';
    });
});

const notifyModal = document.getElementById('notify-modal');
if (notifyModal) {
    notifyModal.addEventListener('show.bs.modal', () => {
        const count = document.querySelectorAll('input[name="application_ids[]"]:checked').length;
        notifyModal.querySelectorAll('[data-selected-count]').forEach((el) => { el.textContent = count; });
    });
}
