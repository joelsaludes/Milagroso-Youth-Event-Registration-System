document.addEventListener("DOMContentLoaded", function () {
    /* ==========================================================================
       1. Smooth Scrolling for Navigation & Anchor Links
       ========================================================================== */
    const scrollLinks = document.querySelectorAll('a[data-scroll], .header-nav a[href^="#"]');

    scrollLinks.forEach(link => {
        link.addEventListener("click", function (e) {
            const targetId = this.getAttribute("href") || `#${this.getAttribute("data-scroll")}`;
            
            if (targetId.startsWith("#") && targetId.length > 1) {
                const targetElement = document.querySelector(targetId);
                
                if (targetElement) {
                    e.preventDefault();
                    
                    document.querySelectorAll('.header-nav a').forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active');

                    targetElement.scrollIntoView({
                        behavior: "smooth",
                        block: "start"
                    });
                }
            }
        });
    });

    /* ==========================================================================
       2. Scroll Reveal Animation Observer
       ========================================================================== */
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.15
    };

    const observerCallback = (entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
            }
        });
    };

    const scrollObserver = new IntersectionObserver(observerCallback, observerOptions);
    const revealElements = document.querySelectorAll('.event-card, .badge-card, .section-title-group');
    
    revealElements.forEach(el => {
        el.classList.add('scroll-reveal');
        scrollObserver.observe(el);
    });

    /* ==========================================================================
       3. Active Nav Highlighting on Scroll (Fixed for Footer & Bottom Reach)
       ========================================================================== */
    const sections = document.querySelectorAll('main[id], section[id], header[id], footer[id]');
    const navLinks = document.querySelectorAll('.header-nav a[href^="#"]');

    window.addEventListener('scroll', () => {
        let currentScrollPos = window.pageYOffset + 200;
        let windowHeight = window.innerHeight;
        let documentHeight = document.documentElement.scrollHeight;

        // Special check: If user has scrolled all the way to the bottom, force "Contact" active
        if ((window.innerHeight + window.pageYOffset) >= documentHeight - 30) {
            navLinks.forEach(nav => nav.classList.remove('active'));
            const contactNav = document.querySelector('.header-nav a[href="#contact-footer"]');
            if (contactNav) contactNav.classList.add('active');
            return;
        }

        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.offsetHeight;
            const sectionId = section.getAttribute('id');

            if (currentScrollPos >= sectionTop && currentScrollPos < sectionTop + sectionHeight) {
                navLinks.forEach(nav => {
                    nav.classList.remove('active');
                    const navHref = nav.getAttribute('href');
                    if (navHref === `#${sectionId}` || nav.getAttribute('data-scroll') === sectionId) {
                        nav.classList.add('active');
                    }
                });
            }
        });
    });
});
document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.mobile-menu-toggle');
    const headerNav = document.querySelector('.header-nav');

    if (menuToggle && headerNav) {
        menuToggle.addEventListener('click', () => {
            headerNav.classList.toggle('mobile-active');
        });
    }
});