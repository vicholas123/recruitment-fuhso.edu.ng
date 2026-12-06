import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import '../css/confirm.css';

const dialogClasses = (isDestructive) => ({
    popup: 'fuhso-swal',
    title: 'fuhso-swal__title',
    htmlContainer: 'fuhso-swal__text',
    actions: 'fuhso-swal__actions',
    confirmButton: isDestructive ? 'fuhso-swal__confirm fuhso-swal__confirm--danger' : 'fuhso-swal__confirm',
    cancelButton: 'fuhso-swal__cancel',
});

const confirmDialog = Swal.mixin({
    buttonsStyling: false,
    reverseButtons: true,
    focusCancel: true,
});

export function confirmSubmissions() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        const message = form.dataset.confirm;

        if (!message || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();

        const isDestructive = form.querySelector('input[name="_method"][value="DELETE"]') !== null || form.dataset.confirmVariant === 'danger';
        const result = await confirmDialog.fire({
            icon: isDestructive ? 'warning' : 'question',
            title: form.dataset.confirmTitle || (isDestructive ? 'Are you sure?' : 'Please confirm'),
            text: message,
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmButton || (isDestructive ? 'Yes, delete' : 'Yes, continue'),
            cancelButtonText: 'Cancel',
            customClass: dialogClasses(isDestructive),
        });

        if (result.isConfirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter ?? undefined);
        }
    });
}

export { Swal };
