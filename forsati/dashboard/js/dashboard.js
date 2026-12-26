(function () {
    "use strict";

    const counters = document.querySelectorAll("[data-count]");
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    document.querySelectorAll("[data-opportunity-fields]").forEach(function (fields) {
        const categorySelect = fields.querySelector("#category_id");
        if (!categorySelect) {
            return;
        }

        function updateCategoryFields() {
            const selectedOption = categorySelect.options[categorySelect.selectedIndex];
            const categoryType = selectedOption
                ? selectedOption.getAttribute("data-category-type") || "general"
                : "general";
            const visibleTypes = {
                organization: ["general", "volunteer"],
                whatsapp: ["general", "volunteer"],
                location: ["general", "volunteer"],
                "apply-link": ["general", "scholarship", "volunteer"],
                deadline: ["general", "scholarship", "volunteer"],
                course: ["course"],
                scholarship: ["scholarship"],
                volunteer: ["volunteer"]
            };

            fields.querySelectorAll("[data-category-field]").forEach(function (group) {
                const fieldType = group.getAttribute("data-category-field");
                group.hidden = !visibleTypes[fieldType].includes(categoryType);
                if (fieldType === "deadline") {
                    group.querySelectorAll("input").forEach(function (input) {
                        input.disabled = categoryType === "course";
                    });
                }
                group.querySelectorAll("[data-required-for]").forEach(function (input) {
                    const requiredTypes = input.getAttribute("data-required-for").split(",");
                    input.required = requiredTypes.includes(categoryType);
                });
            });

            const videoError = fields.querySelector("#course-video-error");
            if (videoError) {
                videoError.hidden = categoryType !== "course";
            }
        }

        categorySelect.addEventListener("change", updateCategoryFields);
        updateCategoryFields();

        const form = fields.closest("form");
        if (form) {
            form.addEventListener("submit", function (event) {
                const selectedOption = categorySelect.options[categorySelect.selectedIndex];
                const categoryType = selectedOption
                    ? selectedOption.getAttribute("data-category-type") || "general"
                    : "general";
                if (categoryType !== "course") {
                    return;
                }

                const videoInputs = Array.from(fields.querySelectorAll('input[name="course_videos[]"]'));
                const videoCount = videoInputs.filter(function (input) {
                    return input.value.trim() !== "";
                }).length;
                const videoError = fields.querySelector("#course-video-error");
                if (videoCount < 3) {
                    event.preventDefault();
                    if (videoError) {
                        videoError.hidden = false;
                    }
                    const firstEmptyOrMissing = videoInputs.find(function (input) {
                        return input.value.trim() === "";
                    }) || videoInputs[0];
                    if (firstEmptyOrMissing) {
                        firstEmptyOrMissing.focus();
                    }
                } else if (videoError) {
                    videoError.hidden = true;
                }
            });
        }
    });

    counters.forEach(function (counter) {
        const target = Number(counter.getAttribute("data-count"));
        if (reduceMotion || target === 0) {
            counter.textContent = String(target);
            return;
        }

        const duration = 900;
        const startTime = performance.now();

        function animate(now) {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            counter.textContent = String(Math.round(target * eased));
            if (progress < 1) {
                window.requestAnimationFrame(animate);
            }
        }

        window.requestAnimationFrame(animate);
    });

    document.querySelectorAll("[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm"))) {
                event.preventDefault();
            }
        });
    });

    const openAddOpportunity = document.getElementById("open-add-opportunity");
    const addOpportunitySection = document.getElementById("add-opportunity");
    if (openAddOpportunity && addOpportunitySection) {
        openAddOpportunity.addEventListener("click", function (event) {
            event.preventDefault();
            const isOpen = addOpportunitySection.classList.toggle("show");
            openAddOpportunity.setAttribute("aria-expanded", String(isOpen));
            if (isOpen) {
                addOpportunitySection.scrollIntoView({
                    behavior: reduceMotion ? "auto" : "smooth",
                    block: "start"
                });
            }
        });
    }

    const addVideoBtn = document.getElementById("add-course-video");
    if (addVideoBtn) {
        const container = document.getElementById("course-video-inputs");
        addVideoBtn.addEventListener("click", function () {
            const count = container.querySelectorAll('input[name="course_videos[]"]').length;
            if (count >= 50) {
                return;
            }
            const index = count;
            const col = document.createElement("div");
            col.className = "col-md-3";
            col.innerHTML =
                '<input class="form-control" name="course_videos[]" type="url">';
            container.appendChild(col);
            const videoError = document.getElementById("course-video-error");
            if (videoError) {
                videoError.hidden = true;
            }
        });
    }
})();
