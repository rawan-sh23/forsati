(function () {
    "use strict";

    const form = document.querySelector("[data-opportunity-image-form]");
    if (!form) {
        return;
    }

    const sourceOptions = form.querySelectorAll("[data-image-source]");
    const urlInput = form.querySelector("#image_url");
    const fileInput = form.querySelector("#image_file");

    function updateImageSource() {
        const selectedSource = form.querySelector("[data-image-source]:checked");
        const source = selectedSource ? selectedSource.value : "url";

        form.querySelectorAll("[data-image-panel]").forEach(function (panel) {
            panel.hidden = panel.dataset.imagePanel !== source;
        });

        if (urlInput) {
            urlInput.disabled = source !== "url";
        }
        if (fileInput) {
            fileInput.disabled = source !== "upload";
            fileInput.required = source === "upload";
        }
    }

    sourceOptions.forEach(function (option) {
        option.addEventListener("change", updateImageSource);
    });

    updateImageSource();
})();
