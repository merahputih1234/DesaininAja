import QRCode from 'qrcode';
import jsQR from 'jsqr';

window.DesaininQris = {
    async renderToCanvas(canvas, payload, size = 240) {
        if (!canvas || !payload) return;
        await QRCode.toCanvas(canvas, payload, {
            width: size,
            margin: 2,
            errorCorrectionLevel: 'M',
            color: {
                dark: '#000000',
                light: '#FFFFFF',
            },
        });
    },

    decodeImageFile(file) {
        return new Promise((resolve, reject) => {
            if (!file) {
                resolve(null);
                return;
            }
            const reader = new FileReader();
            reader.onerror = () => reject(new Error('Gagal membaca berkas gambar.'));
            reader.onload = () => {
                const img = new Image();
                img.onerror = () => reject(new Error('Berkas bukan gambar yang valid.'));
                img.onload = () => {
                    const maxDim = 1600;
                    let w = img.naturalWidth || img.width;
                    let h = img.naturalHeight || img.height;
                    if (w > maxDim || h > maxDim) {
                        const scale = maxDim / Math.max(w, h);
                        w = Math.round(w * scale);
                        h = Math.round(h * scale);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    const imageData = ctx.getImageData(0, 0, w, h);
                    const result = jsQR(imageData.data, w, h, {
                        inversionAttempts: 'attemptBoth',
                    });
                    resolve(result ? result.data : null);
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    },
};

function initWebsiteAnimations() {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    // Apply shared reveals to page content so each section and card animates consistently.
    const revealCandidates = Array.from(document.querySelectorAll([
        'main',
        '[data-page-content] section',
        '[data-page-content] article',
        '[data-page-content] figure',
        '[data-page-content] .pub-panel',
        '[data-page-content] .pub-card-hover',
        '[data-page-content] > form',
        'footer',
    ].join(', ')));
    const revealGroups = new Map();

    revealCandidates.forEach((element) => {
        if (!element.hasAttribute('data-reveal')) {
            element.setAttribute('data-reveal', '');
        }

        if (element.hasAttribute('data-reveal-delay')) return;

        const parent = element.parentElement;
        if (!parent) return;

        const siblings = revealGroups.get(parent) || [];
        siblings.push(element);
        revealGroups.set(parent, siblings);
    });

    revealGroups.forEach((siblings) => {
        if (siblings.length < 2) return;

        siblings.forEach((element, index) => {
            element.setAttribute('data-reveal-delay', String(Math.min(index, 4) * 70));
        });
    });

    // 1. Scroll progress bar across public and internal pages
    const progressBar = document.querySelector('[data-scroll-progress]');
    if (progressBar) {
        const updateProgress = () => {
            const doc = document.documentElement;
            const scrollable = doc.scrollHeight - window.innerHeight;
            const ratio = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
            progressBar.style.transform = `scaleX(${ratio})`;
        };
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress, { passive: true });
    }

    // 2. Scroll reveal dengan IntersectionObserver
    const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
    if (revealEls.length > 0 && 'IntersectionObserver' in window) {
        document.documentElement.classList.add('js-anim');

        revealEls.forEach((el) => {
            const delay = el.getAttribute('data-reveal-delay');
            if (delay) {
                el.style.setProperty('--reveal-delay', `${delay}ms`);
            }
        });

        const revealElement = (el) => {
            el.classList.add('is-visible');
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    revealElement(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.08,
            rootMargin: '0px 0px -32px 0px',
        });

        revealEls.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.96) {
                requestAnimationFrame(() => revealElement(el));
            } else {
                observer.observe(el);
            }
        });

        let revealCheckScheduled = false;
        window.addEventListener('scroll', () => {
            if (revealCheckScheduled) return;

            revealCheckScheduled = true;
            requestAnimationFrame(() => {
                revealCheckScheduled = false;

                revealEls.forEach((el) => {
                    if (el.classList.contains('is-visible')) return;
                    if (el.getBoundingClientRect().top >= window.innerHeight * 1.15) return;

                    revealElement(el);
                    observer.unobserve(el);
                });
            });
        }, { passive: true });

        // Fallback agar elemen panjang tidak pernah tertahan tersembunyi
        setTimeout(() => {
            revealEls.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight * 1.15) {
                    revealElement(el);
                }
            });
        }, 900);
    }

    // 3. Animasi angka rating naik perlahan (4,7)
    const counters = Array.from(document.querySelectorAll('[data-count-up]'));
    if (counters.length > 0 && 'IntersectionObserver' in window) {
        const animateCounter = (el) => {
            if (el.dataset.counted === '1') return;
            el.dataset.counted = '1';

            const original = (el.textContent || '').trim();
            const usesComma = original.includes(',');
            const target = parseFloat(original.replace(',', '.'));
            if (!Number.isFinite(target) || target <= 0) return;

            const decimals = (original.split(/[.,]/)[1] || '').length;
            const duration = 900;
            const start = performance.now();

            const tick = (now) => {
                const t = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - t, 3);
                const val = (target * eased).toFixed(decimals);
                el.textContent = usesComma ? val.replace('.', ',') : val;
                if (t < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = original;
                }
            };
            requestAnimationFrame(tick);
        };

        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.35 });

        counters.forEach((el) => counterObserver.observe(el));
    }

    // 4. Efek paralaks halus mengikuti kursor pada kolase kartu hero
    const collage = document.querySelector('[data-hero-collage]');
    if (collage && window.matchMedia('(pointer: fine)').matches) {
        const layers = Array.from(collage.querySelectorAll('[data-depth]'));
        collage.addEventListener('pointermove', (e) => {
            const rect = collage.getBoundingClientRect();
            const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
            const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
            layers.forEach((layer) => {
                const depth = parseFloat(layer.getAttribute('data-depth') || '10');
                layer.style.translate = `${(nx * depth).toFixed(1)}px ${(ny * depth).toFixed(1)}px`;
            });
        });
        collage.addEventListener('pointerleave', () => {
            layers.forEach((layer) => {
                layer.style.translate = '0px 0px';
            });
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWebsiteAnimations);
} else {
    initWebsiteAnimations();
}
