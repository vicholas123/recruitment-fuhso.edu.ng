import { bootstrap } from '@tabler/core/dist/js/tabler.esm.js';
import { confirmSubmissions, Swal } from './confirm';

window.bootstrap = bootstrap;

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!form.dataset.submitChecked) {
        return;
    }

    form.querySelectorAll('input[data-copied]').forEach((input) => input.remove());

    const checked = [...document.querySelectorAll(form.dataset.submitChecked)].filter((box) => box.type === 'checkbox' && box.checked);

    if (checked.length === 0) {
        event.preventDefault();
        event.stopImmediatePropagation();
        Swal.fire({ icon: 'info', title: 'Nothing selected', text: form.dataset.noneSelected || 'Tick at least one row first.', buttonsStyling: false, customClass: { popup: 'fuhso-swal', title: 'fuhso-swal__title', htmlContainer: 'fuhso-swal__text', confirmButton: 'fuhso-swal__confirm' } });

        return;
    }

    checked.forEach((box) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = box.name;
        input.value = box.value;
        input.dataset.copied = 'true';
        form.appendChild(input);
    });

    form.dataset.confirm = form.dataset.confirmTemplate.replace(':count', checked.length);
}, true);

confirmSubmissions();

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
