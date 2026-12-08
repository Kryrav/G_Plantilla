const printButton = document.querySelector('[data-print-credential]');

if (printButton) {
    printButton.hidden = false;
    printButton.addEventListener('click', async () => {
        const status = document.querySelector('[data-print-error]');
        printButton.disabled = true;
        status.textContent = '';
        try {
            await Promise.all([...document.querySelectorAll('.employee-credential img')].map(image => image.decode()));
            window.print();
        } catch {
            status.textContent = 'No se pudo cargar la imagen de la credencial. Recarga la página antes de imprimir.';
        } finally {
            printButton.disabled = false;
        }
    });
}
