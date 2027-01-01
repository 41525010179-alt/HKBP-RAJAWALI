/**
 * HKBP RAJAWALI PADEMANGAN
 * Parallax Scrolling & Interactive Homepage Controller
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', initParallaxHomepage);

    function initParallaxHomepage() {
        const navbar = document.getElementById('navbar');
        const navToggle = document.getElementById('navToggle');
        const mobileMenuDropdown = document.getElementById('mobileMenuDropdown');
        const navBackdrop = document.getElementById('navBackdrop');
        const heroBg = document.getElementById('heroBg');
        const ctaBg = document.getElementById('ctaBg');

        // Cek preferensi aksesibilitas pengguna & tipe perangkat
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const isTouchDevice = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0) || window.innerWidth <= 768;

        // =========================================================
        // 1. NAVBAR SCROLL EFFECT
        // =========================================================
        function handleNavbarScroll() {
            if (!navbar) return;
            const scrollY = window.scrollY || window.pageYOffset;
            if (scrollY > 40) {
                navbar.classList.add('is-scrolled');
            } else {
                navbar.classList.remove('is-scrolled');
            }
        }

        window.addEventListener('scroll', handleNavbarScroll, { passive: true });
        handleNavbarScroll(); // Initial check

        // =========================================================
        // 2. MOBILE MENU DROPDOWN (KHUSUS PENGGUNA HP)
        // =========================================================
        function toggleMobileMenu(forceState) {
            if (!navToggle || !mobileMenuDropdown) return;
            const isCurrentlyActive = mobileMenuDropdown.classList.contains('is-active');
            const shouldOpen = typeof forceState === 'boolean' ? forceState : !isCurrentlyActive;

            navToggle.classList.toggle('is-active', shouldOpen);
            mobileMenuDropdown.classList.toggle('is-active', shouldOpen);
            navToggle.setAttribute('aria-expanded', String(shouldOpen));

            if (navBackdrop) {
                navBackdrop.classList.toggle('is-active', shouldOpen);
            }
        }

        if (navToggle) {
            navToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleMobileMenu();
            });
        }

        if (navBackdrop) {
            navBackdrop.addEventListener('click', () => toggleMobileMenu(false));
        }

        // Close on navigation link click inside mobile dropdown
        if (mobileMenuDropdown) {
            const navLinks = mobileMenuDropdown.querySelectorAll('a');
            navLinks.forEach(link => {
                link.addEventListener('click', () => {
                    toggleMobileMenu(false);
                });
            });
        }

        // Close on ESC key or click outside
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mobileMenuDropdown && mobileMenuDropdown.classList.contains('is-active')) {
                toggleMobileMenu(false);
            }
        });

        document.addEventListener('click', (e) => {
            if (mobileMenuDropdown && mobileMenuDropdown.classList.contains('is-active')) {
                if (!navbar.contains(e.target)) {
                    toggleMobileMenu(false);
                }
            }
        });

        // =========================================================
        // 3. PARALLAX SCROLLING ENGINE (DESKTOP ONLY)
        // =========================================================
        // Pada layar HP / touch screen dinonaktifkan agar gambar tidak loncat/terpotong
        if (!prefersReducedMotion && !isTouchDevice && window.innerWidth > 768) {
            let latestKnownScrollY = 0;
            let ticking = false;

            function updateParallaxPositions() {
                // 1. Hero Parallax
                if (heroBg) {
                    const heroHeight = heroBg.parentElement ? heroBg.parentElement.offsetHeight : window.innerHeight;
                    if (latestKnownScrollY <= heroHeight) {
                        const yOffset = latestKnownScrollY * 0.35;
                        heroBg.style.transform = `translate3d(0, ${yOffset}px, 0)`;
                    }
                }

                // 2. CTA Section Parallax
                if (ctaBg) {
                    const ctaSection = ctaBg.parentElement;
                    if (ctaSection) {
                        const rect = ctaSection.getBoundingClientRect();
                        const windowHeight = window.innerHeight;

                        if (rect.top <= windowHeight && rect.bottom >= 0) {
                            const distanceFromCenter = rect.top - (windowHeight / 2);
                            const yOffset = distanceFromCenter * 0.2;
                            ctaBg.style.transform = `translate3d(0, ${yOffset}px, 0)`;
                        }
                    }
                }

                ticking = false;
            }

            function requestParallaxTick() {
                latestKnownScrollY = window.scrollY || window.pageYOffset;
                if (!ticking) {
                    window.requestAnimationFrame(updateParallaxPositions);
                    ticking = true;
                }
            }

            window.addEventListener('scroll', requestParallaxTick, { passive: true });
            requestParallaxTick(); // Initial position
        }

        // =========================================================
        // 4. SCROLL REVEAL ANIMATIONS (INTERSECTION OBSERVER)
        // =========================================================
        const revealElements = document.querySelectorAll('.reveal');

        if ('IntersectionObserver' in window && !prefersReducedMotion) {
            const observerOptions = {
                root: null,
                rootMargin: '0px 0px -60px 0px',
                threshold: 0.12
            };

            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            revealElements.forEach(el => revealObserver.observe(el));
        } else {
            // Fallback: langsung tampilkan jika browser tidak mendukung observer atau prefers-reduced-motion
            revealElements.forEach(el => el.classList.add('is-visible'));
        }

        // =========================================================
        // 5. SMOOTH SCROLL WITH OFFSET FOR ANCHOR LINKS
        // =========================================================
        const anchorLinks = document.querySelectorAll('a[href^="#"]');

        anchorLinks.forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const targetId = this.getAttribute('href');
                if (!targetId || targetId === '#') return;

                const targetEl = document.querySelector(targetId);
                if (targetEl) {
                    e.preventDefault();
                    toggleMobileMenu(false);
                    const navOffset = navbar ? navbar.offsetHeight : 70;
                    const elementPosition = targetEl.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - navOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: prefersReducedMotion ? 'auto' : 'smooth'
                    });

                    // Update URL hash without jump
                    if (history.pushState) {
                        history.pushState(null, null, targetId);
                    }
                }
            });
        });
    }
})();

