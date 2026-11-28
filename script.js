/* ===== DOM CONTENT LOADED ===== */
document.addEventListener('DOMContentLoaded', () => {
    
    // --- Mobile Menu ---
    const menuToggle = document.getElementById('menu-toggle');
    const mainMenu = document.getElementById('main-menu');

    if (menuToggle && mainMenu) {
        menuToggle.addEventListener('click', () => {
            mainMenu.classList.toggle('menu-open');
        });
    }

    // --- Transparent Header Scroll Effect ---
    const siteHeader = document.querySelector('.site-header');
    if (siteHeader) {
        const handleHeaderScroll = () => {
            if (window.scrollY > 40) {
                siteHeader.classList.add('scrolled');
            } else {
                siteHeader.classList.remove('scrolled');
            }
        };
        window.addEventListener('scroll', handleHeaderScroll, { passive: true });
        handleHeaderScroll();
    }

    // --- Slider Function ---
    const initSlider = (containerSelector) => {
        const container = document.querySelector(containerSelector);
        if (!container) return;
        const slides = container.querySelectorAll('.slide');
        const prevBtn = container.querySelector('.arrow-left');
        const nextBtn = container.querySelector('.arrow-right');
        
        if (slides.length > 0) {
            let currentSlide = 0;
            let slideInterval;
            const showSlide = (n) => {
                slides[currentSlide].classList.remove('active-slide');
                currentSlide = (n + slides.length) % slides.length;
                slides[currentSlide].classList.add('active-slide');
            };
            const nextSlide = () => showSlide(currentSlide + 1);
            const prevSlide = () => showSlide(currentSlide - 1);
            const startSlider = () => {
                slideInterval = setInterval(nextSlide, 5000);
            };
            const stopSlider = () => clearInterval(slideInterval);
            if (nextBtn) nextBtn.addEventListener('click', () => { stopSlider(); nextSlide(); startSlider(); });
            if (prevBtn) prevBtn.addEventListener('click', () => { stopSlider(); prevSlide(); startSlider(); });
            startSlider();
        }
    };

    // --- Hero Slider ---
    initSlider('.hero-slider');

    // --- FAQ Accordion ---
    const faqItems = document.querySelectorAll('.faq-item');
    
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        question.addEventListener('click', () => {
            // Close others
            faqItems.forEach(otherItem => {
                if (otherItem !== item) otherItem.classList.remove('open');
            });
            // Toggle current
            item.classList.toggle('open');
        });
    });

    // --- Smooth Scrolling ---
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const target = document.querySelector(targetId);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth' });
                // Close mobile menu
                if (mainMenu) mainMenu.classList.remove('menu-open');
            }
        });
    });

    // --- Form Validation ---
    const validateForm = (form) => {
        let isValid = true;
        const inputs = form.querySelectorAll('input[required], textarea[required]');
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
                input.style.borderColor = 'red';
            } else {
                input.style.borderColor = ''; // Reset border
                // Simple email check
                if (input.type === 'email') {
                    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailPattern.test(input.value.trim())) {
                        isValid = false;
                        input.style.borderColor = 'red';
                    }
                }
            }
        });
        
        if (!isValid) {
            alert('Please fill in all required fields correctly.');
        }
        
        return isValid;
    };

    // --- Form Handling ---
    const contactForm = document.getElementById('contact-form') || document.getElementById('nytil-contact-form');
    if (contactForm) {
        contactForm.addEventListener('submit', (e) => {
            if (!validateForm(contactForm)) {
                e.preventDefault();
            }
        });
    }

    // --- Product Modals ---
    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('modal-open');
            document.body.style.overflow = 'hidden';
            // Init slider if exists
            initSlider('#' + modalId + ' .modal-slider');
        }
    };

    const closeModal = (modal) => {
        modal.classList.remove('modal-open');
        document.body.style.overflow = '';
    };

    // Open modals via "View Details" links
    document.querySelectorAll('.view-details[data-modal]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            openModal(link.getAttribute('data-modal'));
        });
    });

    // Close modals via close button or overlay click
    document.querySelectorAll('.product-modal').forEach(modal => {
        const closeBtn = modal.querySelector('.modal-close');
        const overlay = modal.querySelector('.modal-overlay');

        if (closeBtn) closeBtn.addEventListener('click', () => closeModal(modal));
        if (overlay) overlay.addEventListener('click', () => closeModal(modal));

        // Handle modal form submission
        const modalForm = modal.querySelector('.modal-form');
        if (modalForm) {
            modalForm.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!validateForm(modalForm)) {
                    return;
                }

                const submitBtn = modalForm.querySelector('button[type="submit"]');
                const alertBox = modalForm.querySelector('.modal-inquiry-alert');
                const origBtnText = submitBtn ? submitBtn.innerHTML : 'Send Inquiry';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sending Inquiry...';
                }
                if (alertBox) {
                    alertBox.className = 'modal-inquiry-alert';
                    alertBox.style.display = 'none';
                    alertBox.innerHTML = '';
                }

                const formData = new FormData(modalForm);
                formData.append('is_ajax', '1');

                fetch(modalForm.getAttribute('action') || 'products.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(function (res) {
                    return res.json();
                })
                .then(function (data) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnText;
                    }
                    if (data && data.status === 'success') {
                        if (alertBox) {
                            alertBox.className = 'modal-inquiry-alert alert-success';
                            alertBox.style.display = 'block';
                            alertBox.innerHTML = '<i class="fa fa-check-circle me-1"></i> ' + 
                                '<strong>Inquiry Sent!</strong> ' + (data.message || 'Your inquiry has been submitted.') + 
                                (data.ticket_ref ? '<div style="margin-top:6px; font-size:12px; font-weight:bold; color:#047857;">Ticket Ref: ' + data.ticket_ref + '</div>' : '');
                        } else {
                            alert('Thank you! Your product inquiry has been submitted. Ref: ' + (data.ticket_ref || ''));
                        }
                        // Reset fields except product_name
                        const prodInput = modalForm.querySelector('input[name="product_name"]');
                        const prodVal = prodInput ? prodInput.value : '';
                        modalForm.reset();
                        if (prodInput) prodInput.value = prodVal;

                        // Auto-close after 5 seconds
                        setTimeout(function () {
                            if (alertBox) alertBox.style.display = 'none';
                            closeModal(modal);
                        }, 5000);
                    } else {
                        const errMsg = (data && data.message) ? data.message : 'An error occurred while submitting your inquiry.';
                        if (alertBox) {
                            alertBox.className = 'modal-inquiry-alert alert-danger';
                            alertBox.style.display = 'block';
                            alertBox.innerHTML = '<i class="fa fa-exclamation-triangle me-1"></i> ' + errMsg;
                        } else {
                            alert(errMsg);
                        }
                    }
                })
                .catch(function (err) {
                    console.error('Inquiry submission error:', err);
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnText;
                    }
                    modalForm.submit();
                });
            });
        }
    });

    // --- Keyboard Navigation ---
    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.product-modal.modal-open').forEach(modal => closeModal(modal));
        }
    });
});
