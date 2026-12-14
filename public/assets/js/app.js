/* ==========================================================================
   Mati City Barbershop & Salon Locator front-end behaviour
   - navigation, menus, toast notifications
   - form loading/confirm states, password visibility, file inputs
   - reveal animations, near-me geolocation, gallery lightbox
   - Leaflet maps: home, shop, city, admin and location picker
   ========================================================================== */

(() => {
    "use strict";

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    const onReady = (fn) => {
        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", fn, { once: true });
        } else {
            fn();
        }
    };

    const debounce = (fn, wait = 160) => {
        let timer = null;
        return (...args) => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => fn(...args), wait);
        };
    };

    const esc = (value) => String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");

    const appBase = () => String(window.MATI_BASE || "/").replace(/\/+$/, "");

    const mediaUrl = (path) => {
        if (!path) {
            return `${appBase()}/assets/img/shop-placeholder.svg`;
        }
        if (/^https?:\/\//i.test(path) || String(path).startsWith("/")) {
            return path;
        }
        return `${appBase()}/${String(path).replace(/^\/+/, "")}`;
    };

    const shopUrlFor = (shop) => {
        if (shop && shop.url) {
            return shop.url;
        }
        return `${appBase()}/shop/${encodeURIComponent(shop.id)}`;
    };

    const haversine = (lat1, lng1, lat2, lng2) => {
        const toRad = (value) => (value * Math.PI) / 180;
        const earth = 6371;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return earth * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    };

    const formatDistance = (km) => {
        if (!Number.isFinite(km)) {
            return "";
        }
        return km < 1 ? `${Math.round(km * 1000)} m` : `${km.toFixed(1)} km`;
    };

    const shopKindLabel = (kind) => {
        if (kind === "salon") {
            return "Salon / spa";
        }
        if (kind === "barbershop") {
            return "Barbershop";
        }
        return "Barbershop & salon";
    };

    const centerPoint = () => {
        const center = window.MATI_CENTER || {};
        return {
            lat: Number(center.lat) || 6.9533,
            lng: Number(center.lng) || 126.2166,
        };
    };

    const hasLocation = (shop) => Number.isFinite(Number(shop.latitude))
        && Number.isFinite(Number(shop.longitude))
        && shop.latitude !== null
        && shop.longitude !== null;

    /* ----------------------------------------------------------------------
       Header, mobile navigation and dashboard sidebar
       ---------------------------------------------------------------------- */

    const initHeader = () => {
        const header = $("[data-header]");
        if (!header) {
            return;
        }
        const update = () => header.classList.toggle("is-scrolled", window.scrollY > 8);
        update();
        window.addEventListener("scroll", update, { passive: true });
    };

    const initNavigation = () => {
        const toggle = $("[data-nav-toggle]");
        const nav = $("[data-nav]");

        const closeNav = () => {
            document.body.classList.remove("nav-open");
            toggle?.setAttribute("aria-expanded", "false");
        };

        toggle?.addEventListener("click", () => {
            const open = !document.body.classList.contains("nav-open");
            document.body.classList.toggle("nav-open", open);
            toggle.setAttribute("aria-expanded", String(open));
        });

        nav?.addEventListener("click", (event) => {
            if (event.target.closest("a")) {
                closeNav();
            }
        });

        window.addEventListener("resize", () => {
            if (window.innerWidth > 980) {
                closeNav();
            }
        });

        const sidebarToggle = $("[data-sidebar-toggle]");
        const sidebarClose = $("[data-sidebar-close]");
        const sidebarOverlay = $("[data-sidebar-overlay]");

        const openSidebar = () => {
            document.body.classList.add("sidebar-open");
            $(".sidebar")?.focus?.();
        };
        const closeSidebar = () => document.body.classList.remove("sidebar-open");

        sidebarToggle?.addEventListener("click", openSidebar);
        sidebarClose?.addEventListener("click", closeSidebar);
        sidebarOverlay?.addEventListener("click", closeSidebar);

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                closeNav();
                closeSidebar();
            }
        });
    };

    const initUserMenus = () => {
        $$("details.user-menu").forEach((details) => {
            document.addEventListener("click", (event) => {
                if (details.open && !details.contains(event.target)) {
                    details.open = false;
                }
            });
            details.querySelectorAll("a").forEach((link) => {
                link.addEventListener("click", () => {
                    details.open = false;
                });
            });
        });
    };

    /* ----------------------------------------------------------------------
       Toasts
       ---------------------------------------------------------------------- */

    const initToasts = () => {
        $$("[data-toast]").forEach((toast) => {
            let dismissed = false;
            const dismiss = () => {
                if (dismissed) {
                    return;
                }
                dismissed = true;
                toast.classList.add("is-leaving");
                window.setTimeout(() => toast.remove(), 260);
            };

            toast.querySelector("[data-toast-close]")?.addEventListener("click", dismiss);
            const timer = window.setTimeout(dismiss, 6500);
            toast.addEventListener("mouseenter", () => window.clearTimeout(timer), { once: true });
        });
    };

    /* ----------------------------------------------------------------------
       Forms
       ---------------------------------------------------------------------- */

    const initPasswordToggles = () => {
        $$("[data-toggle-password]").forEach((button) => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) {
                return;
            }
            button.addEventListener("click", () => {
                const show = input.type === "password";
                input.type = show ? "text" : "password";
                button.classList.toggle("is-visible", show);
                button.setAttribute("aria-label", show ? "Hide password" : "Show password");
            });
        });
    };

    const initLoadingForms = () => {
        $$("form[data-loading]").forEach((form) => {
            form.addEventListener("submit", () => {
                $$('button[type="submit"], input[type="submit"]', form).forEach((button) => {
                    button.classList.add("is-loading");
                    button.setAttribute("aria-busy", "true");
                    window.setTimeout(() => {
                        button.disabled = true;
                    }, 0);
                });
            });
        });
    };

    const initConfirmForms = () => {
        $$("form[data-confirm]").forEach((form) => {
            form.addEventListener("submit", (event) => {
                const message = form.dataset.confirm || "Are you sure? This action cannot be undone.";
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });
    };

    const initCopyButtons = () => {
        $$("[data-copy-key]").forEach((button) => {
            button.addEventListener("click", async () => {
                const input = document.querySelector("[data-api-key-input]");
                if (!input) {
                    return;
                }
                const value = input.value;
                try {
                    await navigator.clipboard.writeText(value);
                } catch (error) {
                    input.select();
                    document.execCommand("copy");
                }
                const original = button.innerHTML;
                button.innerHTML = "Copied";
                window.setTimeout(() => {
                    button.innerHTML = original;
                }, 1800);
            });
        });
    };

    const initFileInputs = () => {
        $$("input[data-file-input]").forEach((input) => {
            const label = input.closest(".file-input")?.querySelector("[data-file-label]");
            input.addEventListener("change", () => {
                if (!label) {
                    return;
                }
                const count = input.files?.length || 0;
                label.textContent = count
                    ? `${count} image${count === 1 ? "" : "s"} selected`
                    : "Choose images";
            });
        });
    };

    const setHiddenField = (form, name, value) => {
        if (!form) {
            return;
        }
        let field = form.querySelector(`input[name="${name}"]`);
        if (!field) {
            field = document.createElement("input");
            field.type = "hidden";
            field.name = name;
            form.appendChild(field);
        }
        field.value = String(value);
    };

    const geolocate = () => new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error("Your browser does not support location access."));
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (position) => resolve(position.coords),
            (error) => {
                const message = error.code === error.PERMISSION_DENIED
                    ? "Location permission was denied. Enable it in your browser settings and try again."
                    : "We could not determine your location. Please try again.";
                reject(new Error(message));
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 }
        );
    });

    const initNearMe = () => {
        $$("[data-near-me]").forEach((button) => {
            const original = button.innerHTML;
            button.addEventListener("click", async () => {
                const form = document.querySelector("form[data-filter-form]")
                    || button.closest("form");
                if (!form) {
                    return;
                }
                button.disabled = true;
                button.innerHTML = '<span class="spinner"></span> Locating…';
                try {
                    const coords = await geolocate();
                    setHiddenField(form, "lat", coords.latitude);
                    setHiddenField(form, "lng", coords.longitude);
                    const radius = form.querySelector('input[name="radius"]');
                    setHiddenField(form, "radius", radius?.value || 15);
                    setHiddenField(form, "page", 1);
                    form.submit();
                } catch (error) {
                    window.alert(error.message);
                    button.disabled = false;
                    button.innerHTML = original;
                }
            });
        });
    };

    /* ----------------------------------------------------------------------
       Reveal on scroll
       ---------------------------------------------------------------------- */

    const initReveals = () => {
        const items = $$("[data-reveal]");
        if (!items.length) {
            return;
        }
        if (reducedMotion || !("IntersectionObserver" in window)) {
            items.forEach((item) => item.classList.add("is-visible"));
            return;
        }
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: "0px 0px -40px 0px" });
        items.forEach((item) => observer.observe(item));
    };

    /* ----------------------------------------------------------------------
       Gallery lightbox
       ---------------------------------------------------------------------- */

    const initLightbox = () => {
        const triggers = $$("[data-lightbox-src]");
        if (!triggers.length) {
            return;
        }

        let overlay = null;
        let image = null;
        let caption = null;
        let counter = null;
        let index = 0;

        const update = () => {
            const trigger = triggers[index];
            if (!trigger || !overlay) {
                return;
            }
            image.src = trigger.dataset.lightboxSrc || "";
            image.alt = trigger.dataset.lightboxCaption || "Shop photo";
            caption.textContent = trigger.dataset.lightboxCaption || "";
            counter.textContent = `${index + 1} / ${triggers.length}`;
        };

        const close = () => {
            overlay?.remove();
            overlay = null;
            document.body.classList.remove("lightbox-open");
            document.removeEventListener("keydown", onKey);
            triggers[index]?.focus?.();
        };

        const step = (direction) => {
            index = (index + direction + triggers.length) % triggers.length;
            update();
        };

        const onKey = (event) => {
            if (event.key === "Escape") {
                close();
            } else if (event.key === "ArrowLeft") {
                step(-1);
            } else if (event.key === "ArrowRight") {
                step(1);
            }
        };

        const open = (triggerIndex) => {
            index = triggerIndex;
            overlay = document.createElement("div");
            overlay.className = "lightbox";
            overlay.setAttribute("role", "dialog");
            overlay.setAttribute("aria-modal", "true");
            overlay.setAttribute("aria-label", "Shop photo gallery");

            const figure = document.createElement("figure");
            figure.className = "lightbox-figure";
            image = document.createElement("img");
            caption = document.createElement("figcaption");

            const closeButton = document.createElement("button");
            closeButton.type = "button";
            closeButton.className = "lightbox-close";
            closeButton.setAttribute("aria-label", "Close gallery");
            closeButton.textContent = "✕";

            const prev = document.createElement("button");
            prev.type = "button";
            prev.className = "lightbox-prev";
            prev.setAttribute("aria-label", "Previous photo");
            prev.textContent = "‹";

            const next = document.createElement("button");
            next.type = "button";
            next.className = "lightbox-next";
            next.setAttribute("aria-label", "Next photo");
            next.textContent = "›";

            counter = document.createElement("span");
            counter.className = "lightbox-counter";

            figure.append(image, caption);
            overlay.append(closeButton, prev, next, figure, counter);
            document.body.appendChild(overlay);
            document.body.classList.add("lightbox-open");

            closeButton.addEventListener("click", close);
            prev.addEventListener("click", () => step(-1));
            next.addEventListener("click", () => step(1));
            overlay.addEventListener("click", (event) => {
                if (event.target === overlay) {
                    close();
                }
            });
            document.addEventListener("keydown", onKey);
            closeButton.focus();
            update();
        };

        triggers.forEach((trigger, triggerIndex) => {
            trigger.addEventListener("click", (event) => {
                event.preventDefault();
                open(triggerIndex);
            });
        });
    };

    /* ----------------------------------------------------------------------
       Shared Leaflet helpers
       ---------------------------------------------------------------------- */

    const tileLayer = () => L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
    });

    const createMap = (element, options = {}) => {
        const point = centerPoint();
        const map = L.map(element, {
            scrollWheelZoom: false,
            zoomControl: true,
            ...options,
        }).setView([point.lat, point.lng], options.zoom || 13);
        tileLayer().addTo(map);
        window.setTimeout(() => map.invalidateSize(), 220);
        window.addEventListener("resize", debounce(() => map.invalidateSize(), 200));
        return map;
    };

    const pinIcon = (kind = "barbershop", extraClass = "", symbol = "") => {
        const classes = ["map-marker"];
        if (kind === "salon") {
            classes.push("map-marker-salon");
        }
        if (extraClass) {
            classes.push(extraClass);
        }
        const glyph = symbol || (kind === "salon" ? "✦" : "✂");
        return L.divIcon({
            className: "",
            html: `<div class="${classes.join(" ")}"><span>${esc(glyph)}</span></div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 29],
            popupAnchor: [0, -26],
        });
    };

    const shopPopupHtml = (shop) => {
        const rating = shop.rating !== undefined ? shop.rating : shop.rating_avg;
        const reviewCount = shop.review_count ?? 0;
        const cover = shop.cover || mediaUrl(shop.cover_path);
        const ratingHtml = rating !== null && rating !== undefined && Number(reviewCount) > 0
            ? `<div class="map-popup-rating">★ ${esc(Number(rating).toFixed(1))} <span>(${esc(reviewCount)} review${Number(reviewCount) === 1 ? "" : "s"})</span></div>`
            : '<div class="map-popup-rating">No reviews yet</div>';

        return `
            <div class="map-popup">
                <div class="map-popup-cover"><img src="${esc(cover)}" alt="${esc(shop.name)}" loading="lazy"></div>
                <div class="map-popup-body">
                    <span class="map-popup-kind">${esc(shopKindLabel(shop.category_kind))}</span>
                    <h3>${esc(shop.name)}</h3>
                    <p>${esc(shop.address || shop.barangay || "Mati City")}</p>
                    ${ratingHtml}
                    <a class="map-popup-link" href="${esc(shopUrlFor(shop))}">View shop details →</a>
                </div>
            </div>`;
    };

    const adminPopupHtml = (shop) => {
        const status = String(shop.status || "pending");
        const link = `${appBase()}/admin/shops/${encodeURIComponent(shop.id)}/edit`;
        const owner = shop.owner_approval && shop.owner_approval !== "approved"
            ? `<p>Owner account: <strong>${esc(shop.owner_approval)}</strong></p>`
            : "";
        return `
            <div class="map-popup">
                ${shop.cover_path ? `<div class="map-popup-cover"><img src="${esc(mediaUrl(shop.cover_path))}" alt="" loading="lazy"></div>` : ""}
                <div class="map-popup-body">
                    <span class="map-popup-status status-${esc(status)}">${esc(status)}</span>
                    <h3>${esc(shop.name)}</h3>
                    <p>${esc(shop.category_name || "")} · ${esc(shop.barangay || "")}</p>
                    ${owner}
                    <a class="map-popup-link" href="${esc(link)}">Manage shop →</a>
                </div>
            </div>`;
    };

    const mapShopData = () => (Array.isArray(window.MATI_MAP_SHOPS) ? window.MATI_MAP_SHOPS : [])
        .filter(hasLocation);

    /* ----------------------------------------------------------------------
       Map initialisation entry point
       ---------------------------------------------------------------------- */

    const initMapFeatures = () => {
        if (!window.L) {
            return;
        }
        /* ------------------------------------------------------------------
           Home page mini map
           ------------------------------------------------------------------ */
        const initHomeMap = () => {
            const element = document.getElementById("home-map");
            if (!element) {
                return;
            }

            const map = createMap(element, { zoom: 13, zoomControl: false, scrollWheelZoom: false });
            const shops = mapShopData();
            const markers = [];

            shops.forEach((shop) => {
                const marker = L.marker([Number(shop.latitude), Number(shop.longitude)], {
                    icon: pinIcon(shop.category_kind),
                    title: shop.name,
                }).bindPopup(shopPopupHtml(shop), {
                    maxWidth: 280,
                    minWidth: 240,
                    closeButton: true,
                    autoPanPadding: [20, 20],
                });
                marker.addTo(map);
                markers.push(marker);
            });

            if (markers.length) {
                const group = L.featureGroup(markers);
                map.fitBounds(group.getBounds().pad(0.14), { maxZoom: 14, animate: false });
            }
            window.setTimeout(() => map.invalidateSize(), 350);
        };

        /* ------------------------------------------------------------------
           Single shop map
           ------------------------------------------------------------------ */
        const initShopMap = () => {
            const element = document.getElementById("shop-map");
            if (!element) {
                return;
            }

            const lat = Number(element.dataset.lat);
            const lng = Number(element.dataset.lng);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }

            const map = createMap(element, { zoom: 16, zoomControl: true, scrollWheelZoom: false });
            map.setView([lat, lng], 16);

            const marker = L.marker([lat, lng], {
                icon: pinIcon("barbershop", "map-marker-shop", "•"),
                title: element.dataset.name || "Shop location",
                keyboard: true,
            });
            marker.addTo(map);
            marker.bindPopup(`
                <div class="map-popup">
                    <div class="map-popup-body">
                        <span class="map-popup-kind">Pinned location</span>
                        <h3>${esc(element.dataset.name || "Shop")}</h3>
                        <p>${esc(`${lat.toFixed(5)}, ${lng.toFixed(5)}`)}</p>
                    </div>
                </div>`, { maxWidth: 260, minWidth: 220 });
            marker.openPopup();
            window.setTimeout(() => map.invalidateSize(), 300);
        };

        /* ------------------------------------------------------------------
           Public city map with search, type and near-me filtering
           ------------------------------------------------------------------ */
        const initCityMap = () => {
            const element = document.getElementById("city-map");
            if (!element) {
                return;
            }

            const shops = mapShopData();
            const listElement = $("[data-map-list]");
            const statusElement = $("[data-map-status]");
            const searchInput = $("[data-map-search]");
            const kindButtons = $$("[data-map-kind]");
            const radiusSelect = $("[data-map-radius]");
            const nearButton = $("[data-map-near]");

            const map = createMap(element, { zoom: 13, scrollWheelZoom: true });
            const layerGroup = L.layerGroup().addTo(map);
            const markers = new Map();
            const state = {
                kind: "",
                q: "",
                near: null,
                radius: Number(radiusSelect?.value) || 5,
                active: null,
            };
            let nearCircle = null;

            shops.forEach((shop) => {
                const id = Number(shop.id);
                const marker = L.marker([Number(shop.latitude), Number(shop.longitude)], {
                    icon: pinIcon(shop.category_kind),
                    title: shop.name,
                    keyboard: true,
                });
                marker.bindPopup(shopPopupHtml(shop), {
                    maxWidth: 280,
                    minWidth: 240,
                    closeButton: true,
                    autoPanPadding: [24, 24],
                });
                marker.on("click", () => setActive(id));
                markers.set(id, marker);
            });

            const setActive = (id) => {
                state.active = id;
                $$(".map-list-item", listElement || document).forEach((item) => {
                    item.classList.toggle("is-active", Number(item.dataset.shopId) === Number(id));
                });
            };

            const distanceFor = (shop) => {
                if (!state.near) {
                    return null;
                }
                return haversine(
                    state.near.lat,
                    state.near.lng,
                    Number(shop.latitude),
                    Number(shop.longitude)
                );
            };

            const filteredShops = () => {
                const query = state.q.trim().toLowerCase();
                return shops
                    .map((shop) => ({ ...shop, _distance: distanceFor(shop) }))
                    .filter((shop) => {
                        if (state.kind === "barbershop" && !["barbershop", "both"].includes(shop.category_kind)) {
                            return false;
                        }
                        if (state.kind === "salon" && !["salon", "both"].includes(shop.category_kind)) {
                            return false;
                        }
                        if (state.near && (shop._distance === null || shop._distance > state.radius)) {
                            return false;
                        }
                        if (query) {
                            const services = Array.isArray(shop.services_preview)
                                ? shop.services_preview.join(" ")
                                : "";
                            const haystack = [
                                shop.name,
                                shop.address,
                                shop.barangay,
                                shop.category_name,
                                services,
                            ].join(" ").toLowerCase();
                            if (!haystack.includes(query)) {
                                return false;
                            }
                        }
                        return true;
                    })
                    .sort((a, b) => {
                        if (state.near) {
                            return a._distance - b._distance;
                        }
                        return 0;
                    });
            };

            const listItemHtml = (shop) => {
                const rating = shop.rating_avg;
                const ratingHtml = rating !== null && rating !== undefined && Number(shop.review_count) > 0
                    ? `<span>★ ${Number(rating).toFixed(1)}</span>`
                    : '<span class="rating-empty">No rating</span>';
                const distanceHtml = shop._distance !== null && shop._distance !== undefined
                    ? `<span class="map-list-distance">${esc(formatDistance(shop._distance))}</span>`
                    : "";
                return `
                    <button type="button" class="map-list-item${Number(shop.id) === Number(state.active) ? " is-active" : ""}" data-shop-id="${esc(shop.id)}">
                        <span class="map-list-thumb"><img src="${esc(mediaUrl(shop.cover_path))}" alt="" loading="lazy"></span>
                        <span class="map-list-body">
                            <strong>${esc(shop.name)}</strong>
                            <span>${esc(shop.category_name || shopKindLabel(shop.category_kind))} · ${esc(shop.barangay || "Mati City")}</span>
                        </span>
                        <span class="map-list-meta">
                            ${ratingHtml}
                            ${distanceHtml}
                        </span>
                    </button>`;
            };

            const render = () => {
                const items = filteredShops();
                layerGroup.clearLayers();
                items.forEach((shop) => {
                    const marker = markers.get(Number(shop.id));
                    if (marker) {
                        layerGroup.addLayer(marker);
                    }
                });

                if (listElement) {
                    listElement.innerHTML = items.length
                        ? items.map(listItemHtml).join("")
                        : `<div class="map-list-empty">No shops match these filters. Try a different search, or widen the radius.</div>`;
                }

                if (statusElement) {
                    let text = `Showing ${items.length} approved shop${items.length === 1 ? "" : "s"}`;
                    if (state.kind) {
                        text += ` in ${state.kind === "salon" ? "salons & spas" : "barbershops"}`;
                    }
                    if (state.near) {
                        text += ` within ${state.radius} km of your location`;
                    } else {
                        text += " in Mati City";
                    }
                    if (state.q.trim()) {
                        text += ` matching “${state.q.trim()}”`;
                    }
                    statusElement.textContent = `${text}.`;
                    statusElement.classList.toggle("is-active", Boolean(state.near));
                }

                if (state.active !== null && !items.some((shop) => Number(shop.id) === Number(state.active))) {
                    state.active = null;
                }
            };

            const focusShop = (id, fly = true) => {
                const shop = shops.find((item) => Number(item.id) === Number(id));
                const marker = markers.get(Number(id));
                if (!shop || !marker) {
                    return;
                }
                setActive(Number(id));
                if (fly) {
                    map.flyTo([Number(shop.latitude), Number(shop.longitude)], 16, { duration: 0.65 });
                    window.setTimeout(() => marker.openPopup(), 650);
                } else {
                    marker.openPopup();
                }
            };

            const updateNearCircle = () => {
                if (nearCircle) {
                    map.removeLayer(nearCircle);
                    nearCircle = null;
                }
                if (!state.near) {
                    return;
                }
                nearCircle = L.circle([state.near.lat, state.near.lng], {
                    radius: state.radius * 1000,
                    className: "location-circle",
                    interactive: false,
                }).addTo(map);
            };

            listElement?.addEventListener("click", (event) => {
                const button = event.target.closest("[data-shop-id]");
                if (button) {
                    focusShop(Number(button.dataset.shopId));
                }
            });

            searchInput?.addEventListener("input", debounce(() => {
                state.q = searchInput.value;
                render();
            }, 140));

            kindButtons.forEach((button) => {
                button.addEventListener("click", () => {
                    state.kind = button.dataset.mapKind || "";
                    kindButtons.forEach((other) => other.classList.toggle("is-active", other === button));
                    render();
                });
            });

            radiusSelect?.addEventListener("change", () => {
                state.radius = Number(radiusSelect.value) || 5;
                if (state.near) {
                    updateNearCircle();
                    render();
                }
            });

            nearButton?.addEventListener("click", async () => {
                const original = nearButton.innerHTML;
                nearButton.disabled = true;
                nearButton.innerHTML = '<span class="spinner"></span> Locating…';
                if (statusElement) {
                    statusElement.textContent = "Requesting your location…";
                    statusElement.classList.remove("is-active");
                }
                try {
                    const coords = await geolocate();
                    state.near = { lat: coords.latitude, lng: coords.longitude };
                    state.radius = Number(radiusSelect?.value) || 5;
                    updateNearCircle();
                    map.flyTo([coords.latitude, coords.longitude], 13, { duration: 0.7 });
                    render();
                } catch (error) {
                    if (statusElement) {
                        statusElement.textContent = error.message;
                    }
                } finally {
                    nearButton.disabled = false;
                    nearButton.innerHTML = original;
                }
            });

            render();

            if (shops.length) {
                const bounds = L.latLngBounds(shops.map((shop) => [Number(shop.latitude), Number(shop.longitude)]));
                map.fitBounds(bounds.pad(0.14), { maxZoom: 14, animate: false });
            }
            window.setTimeout(() => map.invalidateSize(), 300);
        };

        initHomeMap();
        initShopMap();
        initCityMap();
        /* ------------------------------------------------------------------
           Admin map with status filtering
           ------------------------------------------------------------------ */
        const initAdminMap = () => {
            const element = document.getElementById("admin-city-map");
            if (!element) {
                return;
            }

            const shops = (Array.isArray(window.MATI_ADMIN_SHOPS) ? window.MATI_ADMIN_SHOPS : [])
                .filter(hasLocation);
            const statusElement = $("[data-admin-map-status]");
            const tabs = $$("[data-admin-map-tabs] [data-status]");
            const map = createMap(element, { zoom: 12, scrollWheelZoom: true });
            const group = L.layerGroup().addTo(map);
            const markers = new Map();
            let activeStatus = "";

            const adminIcon = (status) => L.divIcon({
                className: "",
                html: `<div class="map-marker map-marker-admin status-${esc(status)}"><span>${esc(String(status).charAt(0).toUpperCase())}</span></div>`,
                iconSize: [30, 30],
                iconAnchor: [15, 29],
                popupAnchor: [0, -26],
            });

            shops.forEach((shop) => {
                const marker = L.marker([Number(shop.latitude), Number(shop.longitude)], {
                    icon: adminIcon(shop.status || "pending"),
                    title: shop.name,
                    keyboard: true,
                });
                marker.bindPopup(adminPopupHtml(shop), {
                    maxWidth: 280,
                    minWidth: 240,
                    closeButton: true,
                    autoPanPadding: [24, 24],
                });
                markers.set(Number(shop.id), marker);
            });

            const render = () => {
                const visible = shops.filter((shop) => !activeStatus || shop.status === activeStatus);
                group.clearLayers();
                visible.forEach((shop) => {
                    const marker = markers.get(Number(shop.id));
                    if (marker) {
                        group.addLayer(marker);
                    }
                });
                if (statusElement) {
                    statusElement.textContent = visible.length
                        ? `Showing ${visible.length} ${activeStatus || "registered"} shop record${visible.length === 1 ? "" : "s"} with a pinned location.`
                        : "No shop records match this status.";
                }
            };

            tabs.forEach((tab) => {
                tab.addEventListener("click", () => {
                    activeStatus = tab.dataset.status || "";
                    tabs.forEach((other) => other.classList.toggle("is-active", other === tab));
                    render();
                });
            });

            render();

            if (shops.length) {
                const bounds = L.latLngBounds(shops.map((shop) => [Number(shop.latitude), Number(shop.longitude)]));
                map.fitBounds(bounds.pad(0.14), { maxZoom: 13, animate: false });
            }
            window.setTimeout(() => map.invalidateSize(), 300);
        };

        /* ------------------------------------------------------------------
           Location picker used in shop forms
           ------------------------------------------------------------------ */
        const initMapPickers = () => {
            $$("[data-map-picker]").forEach((picker) => {
                const mapElement = picker.querySelector(".map-picker-canvas");
                const latInput = picker.querySelector("[data-lat-input]");
                const lngInput = picker.querySelector("[data-lng-input]");
                const statusElement = picker.querySelector("[data-location-status]");
                const searchInput = picker.querySelector("#location-search");
                const searchButton = picker.querySelector("[data-location-search]");
                const meButton = picker.querySelector("[data-location-me]");

                if (!mapElement || !latInput || !lngInput) {
                    return;
                }

                const fallback = centerPoint();
                const initialLat = Number.parseFloat(picker.dataset.lat || latInput.value);
                const initialLng = Number.parseFloat(picker.dataset.lng || lngInput.value);
                const startLat = Number.isFinite(initialLat) ? initialLat : fallback.lat;
                const startLng = Number.isFinite(initialLng) ? initialLng : fallback.lng;

                const map = createMap(mapElement, { zoom: 15, scrollWheelZoom: true });
                map.setView([startLat, startLng], 15);

                const marker = L.marker([startLat, startLng], {
                    draggable: true,
                    icon: pinIcon("barbershop", "map-marker-picker", "•"),
                    title: "Drag to set the shop location",
                    keyboard: true,
                }).addTo(map);

                const setStatus = (message, type = "") => {
                    if (!statusElement) {
                        return;
                    }
                    statusElement.textContent = message;
                    statusElement.classList.toggle("is-success", type === "success");
                    statusElement.classList.toggle("is-error", type === "error");
                };

                const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

                const writeInputs = (lat, lng) => {
                    latInput.value = lat.toFixed(6);
                    lngInput.value = lng.toFixed(6);
                };

                const reverseGeocode = async (lat, lng) => {
                    setStatus("Looking up this address…");
                    try {
                        const params = new URLSearchParams({
                            format: "jsonv2",
                            lat: String(lat),
                            lon: String(lng),
                            zoom: "18",
                            addressdetails: "1",
                        });
                        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?${params}`, {
                            headers: { Accept: "application/json" },
                        });
                        if (!response.ok) {
                            throw new Error("Lookup failed");
                        }
                        const data = await response.json();
                        setStatus(
                            data.display_name
                                ? `Pinned near ${data.display_name}`
                                : "Location pinned. Drag the marker to fine-tune it.",
                            "success"
                        );
                    } catch (error) {
                        setStatus("Location pinned. Address lookup is unavailable right now — adjust the pin manually.", "error");
                    }
                };

                const applyLocation = (lat, lng, options = {}) => {
                    const safeLat = clamp(lat, -90, 90);
                    const safeLng = clamp(lng, -180, 180);
                    marker.setLatLng([safeLat, safeLng]);
                    writeInputs(safeLat, safeLng);
                    if (options.pan !== false) {
                        map.flyTo([safeLat, safeLng], options.zoom || Math.max(map.getZoom(), 16), { duration: 0.65 });
                    }
                    if (options.reverse !== false) {
                        reverseGeocode(safeLat, safeLng);
                    }
                    return { lat: safeLat, lng: safeLng };
                };

                marker.on("dragend", () => {
                    const point = marker.getLatLng();
                    writeInputs(point.lat, point.lng);
                    setStatus("Pin moved. Looking up the address…");
                    reverseGeocode(point.lat, point.lng);
                });

                map.on("click", (event) => {
                    applyLocation(event.latlng.lat, event.latlng.lng);
                });

                const syncFromInputs = () => {
                    const lat = Number.parseFloat(latInput.value);
                    const lng = Number.parseFloat(lngInput.value);
                    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                        setStatus("Enter a valid latitude and longitude, or click the map.", "error");
                        return;
                    }
                    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                        setStatus("Latitude or longitude is outside the valid range.", "error");
                        return;
                    }
                    marker.setLatLng([lat, lng]);
                    map.panTo([lat, lng]);
                    setStatus("Coordinates updated from the form fields.", "success");
                };

                latInput.addEventListener("change", syncFromInputs);
                lngInput.addEventListener("change", syncFromInputs);

                const runSearch = async () => {
                    if (!searchInput) {
                        return;
                    }
                    const query = searchInput.value.trim();
                    if (query.length < 3) {
                        setStatus("Type at least three characters, such as a street or barangay.", "error");
                        return;
                    }
                    setStatus("Searching for that place…");
                    searchButton && (searchButton.disabled = true);
                    try {
                        const params = new URLSearchParams({
                            format: "jsonv2",
                            q: query,
                            limit: "5",
                            addressdetails: "1",
                            countrycodes: "ph",
                            viewbox: "126.10,7.05,126.34,6.82",
                        });
                        const response = await fetch(`https://nominatim.openstreetmap.org/search?${params}`, {
                            headers: { Accept: "application/json" },
                        });
                        if (!response.ok) {
                            throw new Error("Search failed");
                        }
                        const results = await response.json();
                        if (!Array.isArray(results) || results.length === 0) {
                            setStatus("No matching place found. Try a nearby landmark or drop the pin manually.", "error");
                            return;
                        }
                        const best = results[0];
                        const lat = Number.parseFloat(best.lat);
                        const lng = Number.parseFloat(best.lon);
                        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                            throw new Error("Invalid result");
                        }
                        applyLocation(lat, lng, { reverse: false });
                        setStatus(best.display_name || "Location found.", "success");
                        map.setZoom(17);
                    } catch (error) {
                        setStatus("Address search is unavailable right now. You can still click the map to place your pin.", "error");
                    } finally {
                        if (searchButton) {
                            searchButton.disabled = false;
                        }
                    }
                };

                searchButton?.addEventListener("click", runSearch);
                searchInput?.addEventListener("keydown", (event) => {
                    if (event.key === "Enter") {
                        event.preventDefault();
                        runSearch();
                    }
                });

                meButton?.addEventListener("click", async () => {
                    const original = meButton.innerHTML;
                    meButton.disabled = true;
                    meButton.innerHTML = '<span class="spinner"></span> Locating…';
                    try {
                        const coords = await geolocate();
                        applyLocation(coords.latitude, coords.longitude, { reverse: true });
                    } catch (error) {
                        setStatus(error.message, "error");
                    } finally {
                        meButton.disabled = false;
                        meButton.innerHTML = original;
                    }
                });

                setStatus("Click the map or drag the pin to set the exact shop location.", "");
                window.setTimeout(() => map.invalidateSize(), 350);
            });
        };

        initAdminMap();
        initMapPickers();
    };

    /* ----------------------------------------------------------------------
       Boot
       ---------------------------------------------------------------------- */

    onReady(() => {
        initHeader();
        initNavigation();
        initUserMenus();
        initToasts();
        initPasswordToggles();
        initLoadingForms();
        initConfirmForms();
        initCopyButtons();
        initFileInputs();
        initNearMe();
        initReveals();
        initLightbox();
        initMapFeatures();
    });
})();
