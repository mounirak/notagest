<div class="mt-3 mb-3">
    <label class="form-label" for="signature_image">{{ __('actes.signature_image') }}</label>
    <input class="form-control" id="signature_image" name="signature_image" type="file" accept=".jpg,.jpeg,.png" required
           aria-describedby="signature-image-help" data-error="{{ __('actes.signature_image_error') }}">
    <p class="form-text" id="signature-image-help">{{ __('actes.signature_image_help') }}</p>
    <p class="text-danger" id="signature-image-error" role="status" hidden></p>
    <img id="signature-image-preview" alt="{{ __('actes.signature_image') }}" class="img-fluid"
         style="max-height: 100px;" hidden>
</div>
<script>
    (() => {
        const input = document.getElementById('signature_image');
        const preview = document.getElementById('signature-image-preview');
        const errorMessage = document.getElementById('signature-image-error');
        let selection = 0;
        let previewUrl;

        input.addEventListener('change', async () => {
            const submit = document.getElementById('save-profile-signature');
            const current = ++selection;
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            preview.hidden = errorMessage.hidden = true;
            submit.disabled = true;

            try {
                const file = input.files[0];
                if (!file) return;
                if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                    throw new Error();
                }

                const image = await createImageBitmap(file);
                if (current !== selection) {
                    image.close();
                    return;
                }
                const scale = Math.min(1, 1200 / image.width, 500 / image.height);
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(image.width * scale));
                canvas.height = Math.max(1, Math.round(image.height * scale));
                const context = canvas.getContext('2d');
                context.fillStyle = '#fff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                image.close();

                const jpeg = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));
                if (current !== selection) return;
                if (!jpeg || jpeg.type !== 'image/jpeg') throw new Error();

                const normalized = new DataTransfer();
                normalized.items.add(new File([jpeg], 'signature.jpg', { type: 'image/jpeg' }));
                input.files = normalized.files;
                previewUrl = URL.createObjectURL(jpeg);
                preview.src = previewUrl;
                preview.hidden = false;
            } catch {
                if (current !== selection) return;
                input.value = '';
                errorMessage.textContent = input.dataset.error;
                errorMessage.hidden = false;
            } finally {
                if (current === selection) submit.disabled = false;
            }
        });
    })();
</script>
