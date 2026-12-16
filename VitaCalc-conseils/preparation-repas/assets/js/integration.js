(() => {
    function removeBrokenPreview(image) {
        if (image.matches('.cover img, .ing-thumb img, .upload-preview img, [data-preview-box] img')) {
            image.remove();
        }
    }

    document.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement) removeBrokenPreview(event.target);
    }, true);

    for (const image of document.images) {
        if (image.complete && image.naturalWidth === 0) removeBrokenPreview(image);
    }
})();
