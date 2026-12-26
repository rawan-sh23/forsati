(function () {
    "use strict";

    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const themeToggle = document.querySelector(".theme-toggle");

    function updateThemeToggle() {
        if (!themeToggle) {
            return;
        }

        const isDark = document.documentElement.dataset.theme === "dark";
        themeToggle.setAttribute("aria-pressed", String(isDark));
        const icon = themeToggle.querySelector("i");
        if (icon) {
            icon.className = isDark
                ? "fa-solid fa-sun"
                : "fa-solid fa-moon";
        }
    }

    if (themeToggle) {
        updateThemeToggle();
        themeToggle.addEventListener("click", function () {
            const isDark = document.documentElement.dataset.theme !== "dark";
            document.documentElement.dataset.theme = isDark ? "dark" : "light";
            localStorage.setItem("forsati-theme", isDark ? "dark" : "light");
            updateThemeToggle();
        });
    }

    function startMiddleParticleNetwork() {
        const hero = document.querySelector(".hero");
        if (hero) {
            hero.querySelectorAll(".hero-network").forEach(function (canvas) {
                canvas.remove();
            });
        }
        const target = document.querySelector(".middle-visual-area");
        const mobileOrHeavy = window.matchMedia("(max-width: 900px), (pointer: coarse)").matches;
        if (!target || reduceMotion || mobileOrHeavy) {
            return;
        }

        const canvas = document.createElement("canvas");
        canvas.className = "middle-network";
        canvas.setAttribute("aria-hidden", "true");
        target.prepend(canvas);
        const context = canvas.getContext("2d");
        if (!context) {
            canvas.remove();
            return;
        }

        let particles = [];
        let animationFrame = 0;
        let running = !document.hidden;
        const density = 48;

        function resize() {
            const rect = target.getBoundingClientRect();
            const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.max(1, Math.floor(rect.width * pixelRatio));
            canvas.height = Math.max(1, Math.floor(rect.height * pixelRatio));
            canvas.style.width = rect.width + "px";
            canvas.style.height = rect.height + "px";
            context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
            const count = Math.min(density, Math.max(24, Math.floor(rect.width * rect.height / 21000)));
            particles = Array.from({ length: count }, function (_, index) {
                return {
                    x: (index / count) * rect.width + (Math.random() - 0.5) * 70,
                    y: Math.random() * rect.height,
                    vx: (Math.random() - 0.5) * 0.18,
                    vy: (Math.random() - 0.5) * 0.18,
                    radius: 0.8 + Math.random() * 1.3
                };
            });
        }

        function draw() {
            if (!running) {
                return;
            }
            const rect = target.getBoundingClientRect();
            context.clearRect(0, 0, rect.width, rect.height);
            particles.forEach(function (particle) {
                particle.x += particle.vx;
                particle.y += particle.vy;
                if (particle.x < -10) particle.x = rect.width + 10;
                if (particle.x > rect.width + 10) particle.x = -10;
                if (particle.y < -10) particle.y = rect.height + 10;
                if (particle.y > rect.height + 10) particle.y = -10;
            });

            for (let i = 0; i < particles.length; i += 1) {
                for (let j = i + 1; j < particles.length; j += 1) {
                    const dx = particles[i].x - particles[j].x;
                    const dy = particles[i].y - particles[j].y;
                    const distance = Math.sqrt(dx * dx + dy * dy);
                    if (distance < 115) {
                        context.strokeStyle = "rgba(255,255,255," + (0.22 * (1 - distance / 115)) + ")";
                        context.lineWidth = 0.7;
                        context.beginPath();
                        context.moveTo(particles[i].x, particles[i].y);
                        context.lineTo(particles[j].x, particles[j].y);
                        context.stroke();
                    }
                }
                context.fillStyle = "rgba(213,225,89,.92)";
                context.beginPath();
                context.arc(particles[i].x, particles[i].y, particles[i].radius, 0, Math.PI * 2);
                context.fill();
            }
            animationFrame = window.requestAnimationFrame(draw);
        }

        resize();
        draw();
        window.addEventListener("resize", resize);
        document.addEventListener("visibilitychange", function () {
            running = !document.hidden;
            if (running) {
                window.cancelAnimationFrame(animationFrame);
                draw();
            } else {
                window.cancelAnimationFrame(animationFrame);
            }
        });
    }

    startMiddleParticleNetwork();

    const searchForm = document.querySelector(".hero .search-form");
    if (searchForm) {
        searchForm.addEventListener("submit", function () {
            window.sessionStorage.setItem("forsati-scroll-to-categories", "1");
        });
        const searchInput = searchForm.querySelector('input[type="search"]');
        if (searchInput) {
            searchInput.addEventListener("search", function () {
                if (searchInput.value === "") {
                    window.sessionStorage.setItem("forsati-clear-search-category", "1");
                    const url = new URL(window.location.href);
                    url.searchParams.delete("q");
                    url.searchParams.delete("from_search");
                    if (!url.searchParams.has("category")) {
                        url.search = "";
                    }
                    window.location.assign(url.toString());
                }
            });
        }
    }

    if (window.sessionStorage.getItem("forsati-scroll-to-categories") === "1") {
        window.sessionStorage.removeItem("forsati-scroll-to-categories");
        window.requestAnimationFrame(function () {
            const categories = document.getElementById("categories");
            if (categories) {
                categories.scrollIntoView({ behavior: reduceMotion ? "auto" : "smooth", block: "start" });
            }
        });
    }

    let revealObserver = null;
    if ("IntersectionObserver" in window) {
        revealObserver = new IntersectionObserver(function (entries, currentObserver) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("visible");
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

    }

    function prepareRevealElements(root) {
        root.querySelectorAll(".card-reveal").forEach(function (card, index) {
            card.style.setProperty("--reveal-delay", index * 100 + "ms");
        });
        root.querySelectorAll(".reveal").forEach(function (element) {
            if (revealObserver) {
                revealObserver.observe(element);
            } else {
                element.classList.add("visible");
            }
        });
    }

    prepareRevealElements(document);

    const heroSlides = Array.from(document.querySelectorAll(".hero-slide"));
    if (heroSlides.length > 1 && !reduceMotion) {
        let activeHeroSlide = 0;
        window.setInterval(function () {
            heroSlides[activeHeroSlide].classList.remove("is-active");
            activeHeroSlide = (activeHeroSlide + 1) % heroSlides.length;
            heroSlides[activeHeroSlide].classList.add("is-active");
        }, 5500);
    }

    const progressBar = document.createElement("div");
    progressBar.className = "scroll-progress";
    progressBar.setAttribute("aria-hidden", "true");
    document.body.prepend(progressBar);

    const navbar = document.querySelector(".navbar");
    const backToTop = document.querySelector(".back-to-top");

    function updateScrollEffects() {
        const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
        const progress = scrollableHeight > 0
            ? Math.min(window.scrollY / scrollableHeight, 1)
            : 0;
        progressBar.style.transform = "scaleX(" + progress + ")";

        if (navbar) {
            navbar.classList.toggle("is-scrolled", window.scrollY > 24);
        }

        if (backToTop) {
            const hero = document.querySelector(".hero");
            const heroBottom = hero ? hero.offsetTop + hero.offsetHeight : window.innerHeight * 0.82;
            const footer = document.querySelector(".site-footer");
            const footerTop = footer ? footer.getBoundingClientRect().top + window.scrollY : document.documentElement.scrollHeight;
            const passedHero = window.scrollY > heroBottom - 80;
            const reachedFooter = window.scrollY + window.innerHeight >= footerTop - 40;
            const isVisible = passedHero && !reachedFooter;
            backToTop.classList.toggle("is-visible", isVisible);
            backToTop.setAttribute("aria-hidden", String(!isVisible));
        }
    }

    window.addEventListener("scroll", updateScrollEffects, { passive: true });
    window.addEventListener("resize", updateScrollEffects);
    updateScrollEffects();

    function updateCountdowns() {
        const language = window.ForsatiI18n.getLanguage();
        const isArabic = language === "ar";

        document.querySelectorAll(".countdown[data-deadline]").forEach(function (element) {
            const deadline = new Date(element.getAttribute("data-deadline"));
            const remaining = deadline.getTime() - Date.now();

            if (Number.isNaN(deadline.getTime()) || remaining <= 0) {
                element.textContent = isArabic ? "انتهت الفرصة" : "Opportunity closed";
                element.classList.remove("is-normal", "is-urgent");
                element.classList.add("is-expired");
                return;
            }

            element.classList.remove("is-expired");
            element.classList.toggle("is-urgent", remaining < 3 * 24 * 60 * 60 * 1000);
            element.classList.toggle("is-normal", remaining >= 3 * 24 * 60 * 60 * 1000);
            const totalHours = Math.floor(remaining / (1000 * 60 * 60));
            const days = Math.floor(totalHours / 24);
            const hours = totalHours % 24;
            element.textContent = isArabic
                ? "متبقي " + days + " أيام و " + hours + " ساعات"
                : days + " days " + hours + " hours left";
        });
    }

    updateCountdowns();
    window.addEventListener("forsati:languagechange", updateCountdowns);
    window.setInterval(updateCountdowns, 60000);

    const menuToggle = document.querySelector(".menu-toggle");
    const navContent = document.querySelector(".nav-content");

    if (menuToggle && navContent) {
        menuToggle.addEventListener("click", function () {
            const isOpen = navContent.classList.toggle("is-open");
            menuToggle.setAttribute("aria-expanded", String(isOpen));
        });
    }

    if (backToTop) {
        backToTop.addEventListener("click", function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
        });
    }

    const categoryNavigation = document.querySelector(".category-chips");
    if (categoryNavigation) {
        async function loadCategoryPage(url, addHistory) {
            try {
                const response = await fetch(url.href, {
                    headers: { "X-Requested-With": "XMLHttpRequest" }
                });
                if (!response.ok) {
                    throw new Error("Category page request failed: " + response.status);
                }

                const html = await response.text();
                const nextDocument = new DOMParser().parseFromString(html, "text/html");
                const nextContent = nextDocument.querySelector(".main-content");
                const currentContent = document.querySelector(".main-content");
                const nextSearch = nextDocument.querySelector(".search-form");
                const currentSearch = document.querySelector(".search-form");
                if (!nextContent || !currentContent) {
                    throw new Error("Category page response is missing content.");
                }

                currentContent.replaceWith(nextContent);
                if (nextSearch && currentSearch) {
                    currentSearch.replaceWith(nextSearch);
                }
                if (addHistory) {
                    window.history.pushState({ forsatiCategory: true }, "", url.href);
                }

                if (window.ForsatiI18n) {
                    window.ForsatiI18n.refresh();
                }
                prepareRevealElements(nextContent);
                updateCountdowns();
                updateScrollEffects();
                const categories = document.getElementById("categories");
                if (categories) {
                    categories.scrollIntoView({
                        behavior: reduceMotion ? "auto" : "smooth",
                        block: "start"
                    });
                }
            } catch (error) {
                console.error(error);
                window.location.assign(url.href);
            }
        }

        document.addEventListener("click", function (event) {
            const link = event.target.closest(".category-chips a");
            if (!link || event.defaultPrevented || event.button !== 0
                || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) {
                return;
            }

            event.preventDefault();
            link.classList.add("is-bouncing");
            window.setTimeout(function () {
                link.classList.remove("is-bouncing");
            }, 350);
            loadCategoryPage(url, true);
        });

        window.addEventListener("popstate", function () {
            loadCategoryPage(new URL(window.location.href), false);
        });
    }

    const statisticElements = document.querySelectorAll(".stat-number[data-count]");
    function animateStatistic(element) {
        if (element.dataset.animated === "true") {
            return;
        }
        element.dataset.animated = "true";
        const target = Number.parseInt(element.dataset.count, 10);
        if (!Number.isFinite(target) || reduceMotion) {
            element.textContent = Number.isFinite(target) ? String(target) : "0";
            return;
        }

        const startedAt = performance.now();
        const duration = 1000;
        function frame(now) {
            const progress = Math.min((now - startedAt) / duration, 1);
            const easedProgress = 1 - Math.pow(1 - progress, 3);
            const value = Math.round(target * easedProgress);
            element.textContent = new Intl.NumberFormat(
                window.ForsatiI18n.getLanguage() === "ar" ? "ar" : "en"
            ).format(value);
            if (progress < 1) {
                window.requestAnimationFrame(frame);
            }
        }
        window.requestAnimationFrame(frame);
    }

    if ("IntersectionObserver" in window) {
        const statisticsObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.querySelectorAll(".stat-number[data-count]").forEach(animateStatistic);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.3 });
        document.querySelectorAll(".statistics-section").forEach(function (section) {
            statisticsObserver.observe(section);
        });
    } else {
        statisticElements.forEach(animateStatistic);
    }

    window.addEventListener("forsati:languagechange", function () {
        document.querySelectorAll(".stat-number[data-count]").forEach(function (element) {
            if (element.dataset.animated === "true") {
                const number = Number.parseInt(element.dataset.count, 10);
                if (Number.isFinite(number)) {
                    element.textContent = new Intl.NumberFormat(
                        window.ForsatiI18n.getLanguage() === "ar" ? "ar" : "en"
                    ).format(number);
                }
            }
        });
    });

    const hero = document.querySelector(".hero");
    if (hero) {
    }

    document.querySelectorAll(".statistics-section").forEach(function (section) {
        section.classList.add("dark-noise-section");
    });

    document.querySelectorAll(".section-heading").forEach(function (heading) {
        heading.classList.add("enhanced-section-heading");
    });
    if ("IntersectionObserver" in window) {
        const titleObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                entry.target.classList.toggle("is-in-view", entry.isIntersecting);
            });
        }, { threshold: 0.55 });
        document.querySelectorAll(".section-heading").forEach(function (heading) {
            titleObserver.observe(heading);
        });
    }

    const finePointer = window.matchMedia("(hover: hover) and (pointer: fine)").matches;
    if (finePointer && !reduceMotion) {
        document.querySelectorAll(".opportunity-card, .why-card").forEach(function (card) {
            card.classList.add("enhanced-card");
            card.addEventListener("mousemove", function (event) {
                const rect = card.getBoundingClientRect();
                const x = event.clientX - rect.left;
                const y = event.clientY - rect.top;
                const rotateY = ((x / rect.width) - 0.5) * 12;
                const rotateX = ((0.5 - y / rect.height) * 12);
                card.style.setProperty("--spot-x", x + "px");
                card.style.setProperty("--spot-y", y + "px");
                card.style.transform = "perspective(900px) rotateX(" + rotateX.toFixed(2) + "deg) rotateY(" + rotateY.toFixed(2) + "deg) translateY(-3px)";
            });
            card.addEventListener("mouseleave", function () {
                card.style.transform = "";
            });
        });
    }

    if (!reduceMotion) {
        document.querySelectorAll(".button, button").forEach(function (button) {
            button.classList.add("button-ripple");
            button.addEventListener("click", function (event) {
                const rect = button.getBoundingClientRect();
                button.style.setProperty("--ripple-x", (event.clientX - rect.left) + "px");
                button.style.setProperty("--ripple-y", (event.clientY - rect.top) + "px");
                button.classList.remove("is-rippling");
                void button.offsetWidth;
                button.classList.add("is-rippling");
                window.setTimeout(function () { button.classList.remove("is-rippling"); }, 650);
            });
        });

        if (finePointer) {
            document.querySelectorAll(".button").forEach(function (button) {
                button.addEventListener("mousemove", function (event) {
                    const rect = button.getBoundingClientRect();
                    const x = (event.clientX - rect.left - rect.width / 2) * 0.12;
                    const y = (event.clientY - rect.top - rect.height / 2) * 0.12;
                    button.style.translate = x + "px " + y + "px";
                });
                button.addEventListener("mouseleave", function () {
                    button.style.translate = "";
                });
            });
        }
    }

    const sideProgress = document.createElement("div");
    sideProgress.className = "scroll-progress-side";
    document.body.appendChild(sideProgress);

    const existingProgress = document.querySelector(".scroll-progress");
    function updateEnhancementScroll() {
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const progress = scrollable > 0 ? Math.min(window.scrollY / scrollable, 1) : 0;
        sideProgress.style.setProperty("--scroll-progress", progress);
        if (existingProgress) {
            existingProgress.style.setProperty("--unused", progress);
        }
    }
    window.addEventListener("scroll", updateEnhancementScroll, { passive: true });
    updateEnhancementScroll();

    document.querySelectorAll(".statistics-item").forEach(function (item) {
        if (!item.querySelector(".stat-ring")) {
            item.appendChild(document.createElement("span")).className = "stat-ring";
        }
        const number = item.querySelector(".stat-number");
        const target = number ? Number.parseInt(number.dataset.count, 10) : 0;
        const ring = item.querySelector(".stat-ring");
        if (ring && Number.isFinite(target)) {
            ring.style.setProperty("--ring-progress", Math.min(target / 10, 1) * 360 + "deg");
        }
    });

    const sourceSection = document.querySelector(".all-opportunities-section");
    if (sourceSection) {
        sourceSection.remove();
    }

    prepareRevealElements(document);

    const decorIcons = ["fa-graduation-cap", "fa-book-open", "fa-briefcase"];
    document.querySelectorAll(".hero, .main-content").forEach(function (section, sectionIndex) {
        decorIcons.forEach(function (iconName, index) {
            const icon = document.createElement("i");
            icon.className = "fa-solid " + iconName + " floating-decoration";
            icon.style.left = (12 + ((sectionIndex * 31 + index * 27) % 78)) + "%";
            icon.style.top = (18 + ((index * 29 + sectionIndex * 13) % 58)) + "%";
            icon.style.fontSize = (11 + index * 3) + "px";
            icon.style.animationDelay = (-index * 2.3) + "s";
            section.appendChild(icon);
        });
    });
})();
