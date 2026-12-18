// Main JS for Muhammad Umair's Portfolio

document.addEventListener('DOMContentLoaded', () => {
    // ─── Reveal on Scroll (IntersectionObserver with scroll fallback) ────────
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -60px 0px' }
        );
        reveals.forEach((el) => revealObserver.observe(el));
    } else {
        reveals.forEach((el) => el.classList.add('active'));
    }

    // ─── Mobile Menu State & Keyboard Accessibility ─────────────────────────
    const navbar = document.getElementById('navbar');
    const mobileToggle = document.getElementById('mobile-toggle');
    const mobileMenu = document.getElementById('mobile-menu');

    function setMobileMenuOpen(isOpen) {
        if (!mobileToggle || !mobileMenu) return;
        mobileMenu.classList.toggle('open', isOpen);
        mobileToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    if (mobileToggle && mobileMenu) {
        mobileToggle.addEventListener('click', () => {
            const isCurrentlyOpen = mobileMenu.classList.contains('open');
            setMobileMenuOpen(!isCurrentlyOpen);
        });

        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMobileMenuOpen(false));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mobileMenu.classList.contains('open')) {
                setMobileMenuOpen(false);
                mobileToggle.focus();
            }
        });

        document.addEventListener('click', (e) => {
            if (
                mobileMenu.classList.contains('open') &&
                navbar &&
                !navbar.contains(e.target)
            ) {
                setMobileMenuOpen(false);
            }
        });
    }

    // ─── Consolidated Passive Scroll Handler (Navbar + Scroll Arrows) ────────
    const btnTop = document.getElementById('btn-scroll-top');
    const btnBottom = document.getElementById('btn-scroll-bottom');
    let scrollTicking = false;

    function updateScrollUI() {
        const y = window.scrollY || window.pageYOffset || 0;

        if (navbar) {
            if (y > 50) {
                navbar.classList.add('glass', 'py-4');
                navbar.classList.remove('py-6');
            } else {
                navbar.classList.remove('glass', 'py-4');
                navbar.classList.add('py-6');
            }
        }

        if (btnTop && btnBottom) {
            const maxY = document.documentElement.scrollHeight - window.innerHeight;
            btnTop.classList.toggle('nav-dim', y <= 20);
            btnBottom.classList.toggle('nav-dim', y >= maxY - 20);
        }

        scrollTicking = false;
    }

    window.addEventListener(
        'scroll',
        () => {
            if (!scrollTicking) {
                scrollTicking = true;
                window.requestAnimationFrame(updateScrollUI);
            }
        },
        { passive: true }
    );
    updateScrollUI();

    if (btnTop) {
        btnTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (btnBottom) {
        btnBottom.addEventListener('click', () => {
            window.scrollTo({
                top: document.documentElement.scrollHeight - window.innerHeight,
                behavior: 'smooth'
            });
        });
    }

    // ─── Smooth Scroll for Navigation & Case Study Request Links ────────────
    const contactForm = document.getElementById('contact-form');
    const contactMessage = contactForm ? contactForm.querySelector('textarea[name="message"]') : null;

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (!href || href === '#') {
                e.preventDefault();
                return;
            }

            const target = document.getElementById(href.slice(1));
            if (target) {
                e.preventDefault();
                window.scrollTo({
                    top: Math.max(0, target.offsetTop - 80),
                    behavior: 'smooth'
                });

                const projectName = this.getAttribute('data-case-study');
                if (projectName && contactMessage) {
                    const currentVal = contactMessage.value.trim();
                    if (!currentVal || contactMessage.dataset.prefilled === 'true') {
                        contactMessage.value = `Hi Umair, I would like to request the case study for ${projectName}.`;
                        contactMessage.dataset.prefilled = 'true';
                    }
                    setTimeout(() => contactMessage.focus({ preventScroll: true }), 450);
                }
            }
        });
    });

    if (contactMessage) {
        contactMessage.addEventListener('input', () => {
            delete contactMessage.dataset.prefilled;
        });
    }

    // ─── Contact Form Submission (Formspree) ────────────────────────────────
    if (contactForm) {
        const submitBtn = contactForm.querySelector('button[type="submit"]');
        const statusEl = document.getElementById('contact-form-status');
        const originalText = submitBtn ? submitBtn.textContent : 'Send Message';
        let resetTimer = null;

        function setButtonState(mode, label) {
            if (!submitBtn) return;
            submitBtn.classList.remove(
                'bg-gradient-to-r',
                'from-primary',
                'to-secondary',
                'bg-green-500/80',
                'bg-red-500/80',
                'backdrop-blur-md'
            );

            if (mode === 'success') {
                submitBtn.classList.add('bg-green-500/80', 'backdrop-blur-md');
            } else if (mode === 'error') {
                submitBtn.classList.add('bg-red-500/80', 'backdrop-blur-md');
            } else {
                submitBtn.classList.add('bg-gradient-to-r', 'from-primary', 'to-secondary');
            }

            submitBtn.textContent = label;
        }

        function setStatusMessage(text, isError) {
            if (!statusEl) return;
            if (!text) {
                statusEl.textContent = '';
                statusEl.className = 'text-sm text-center hidden';
                return;
            }
            statusEl.textContent = text;
            statusEl.className = isError
                ? 'text-sm text-center text-red-400 mt-2'
                : 'text-sm text-center text-emerald-400 mt-2';
        }

        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!submitBtn || submitBtn.disabled) return;

            if (resetTimer) {
                clearTimeout(resetTimer);
                resetTimer = null;
            }

            const formData = new FormData(contactForm);
            const data = Object.fromEntries(formData.entries());

            if (
                !String(data.first_name || '').trim() ||
                !String(data.last_name || '').trim() ||
                !String(data.email || '').trim() ||
                !String(data.message || '').trim()
            ) {
                setButtonState('error', 'Please fill in all fields');
                setStatusMessage('Please complete all required fields.', true);
                resetTimer = setTimeout(() => {
                    setButtonState('default', originalText);
                    setStatusMessage('', false);
                }, 3000);
                return;
            }

            submitBtn.disabled = true;
            setButtonState('default', 'Sending...');
            setStatusMessage('', false);

            try {
                const response = await fetch(contactForm.action, {
                    method: 'POST',
                    body: JSON.stringify(data),
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                });

                if (response.ok) {
                    setButtonState('success', 'Message Sent!');
                    setStatusMessage('Thank you! Your message has been sent.', false);
                    contactForm.reset();
                    if (contactMessage) {
                        delete contactMessage.dataset.prefilled;
                    }

                    resetTimer = setTimeout(() => {
                        submitBtn.disabled = false;
                        setButtonState('default', originalText);
                        setStatusMessage('', false);
                    }, 5000);
                } else {
                    let errorMsg = 'Form submission failed';
                    try {
                        const errorData = await response.json();
                        if (errorData && errorData.error) {
                            errorMsg = errorData.error;
                        }
                    } catch (_) {
                        // Ignore non-JSON error body
                    }
                    throw new Error(errorMsg);
                }
            } catch (error) {
                console.error('Contact form error:', error);
                setButtonState('error', 'Error! Try Again');
                setStatusMessage('Could not send message right now. Please try again or email umairjut26@gmail.com.', true);

                resetTimer = setTimeout(() => {
                    submitBtn.disabled = false;
                    setButtonState('default', originalText);
                    setStatusMessage('', false);
                }, 3500);
            }
        });
    }
});
