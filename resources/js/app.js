import Swal from 'sweetalert2';

const temaAtual = () => (document.documentElement.classList.contains('dark') ? 'dark' : 'light');

/**
 * Confirmação com SweetAlert para qualquer formulário que tenha o atributo data-confirm.
 * Atributos opcionais: data-confirm-text (descrição) e data-confirm-button (texto do botão).
 */
document.addEventListener('submit', async (event) => {
    const formulario = event.target;

    if (!(formulario instanceof HTMLFormElement) || !formulario.dataset.confirm) {
        return;
    }

    event.preventDefault();

    const { isConfirmed } = await Swal.fire({
        theme: temaAtual(),
        icon: 'warning',
        title: formulario.dataset.confirm,
        text: formulario.dataset.confirmText ?? 'Esta ação não pode ser desfeita.',
        showCancelButton: true,
        confirmButtonText: formulario.dataset.confirmButton ?? 'Sim, excluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc2626',
        reverseButtons: true,
        focusCancel: true,
    });

    if (isConfirmed) {
        formulario.submit();
    }
});

/**
 * Exibe como toast as mensagens de sessão renderizadas em elementos [data-swal-toast].
 */
const exibirToasts = () => {
    document.querySelectorAll('[data-swal-toast]').forEach((elemento) => {
        elemento.removeAttribute('data-swal-toast');

        Swal.fire({
            theme: temaAtual(),
            toast: true,
            position: 'top-end',
            icon: elemento.dataset.icon ?? 'success',
            title: elemento.textContent.trim(),
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
        });
    });
};

document.addEventListener('DOMContentLoaded', exibirToasts);
document.addEventListener('livewire:navigated', exibirToasts);
