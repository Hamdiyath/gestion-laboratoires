// Shows the chosen photo before the form is sent: <input type="file" data-photo-preview="#image-id">
document.querySelectorAll('input[type="file"][data-photo-preview]').forEach((input) => {
    const preview = document.querySelector(input.dataset.photoPreview);

    input.addEventListener('change', () => {
        const [file] = input.files;

        if (preview && file) {
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        }
    });
});
