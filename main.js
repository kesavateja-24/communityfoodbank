// Wait for DOM to load
document.addEventListener('DOMContentLoaded', () => {
    initHomePage();
});

// Main initialization function
function initHomePage() {
    initMobileMenu();
    initScrollEffects();
    initCounters();
    loadFoodItems();
    loadTestimonials();
    initSmoothScroll();
    initButtons();
}

// Mobile menu functionality
function initMobileMenu() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    const header = document.getElementById('header');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            navMenu.classList.toggle('nav__menu--active');
            navToggle.classList.toggle('nav__toggle--active');
            document.body.classList.toggle('menu-open');
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navMenu.classList.remove('nav__menu--active');
                navToggle.classList.remove('nav__toggle--active');
                document.body.classList.remove('menu-open');
            }
        });

        // Close menu when clicking a link
        document.querySelectorAll('.nav__link').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('nav__menu--active');
                navToggle.classList.remove('nav__toggle--active');
                document.body.classList.remove('menu-open');
            });
        });
    }
}

// Scroll effects for header
function initScrollEffects() {
    const header = document.getElementById('header');
    let lastScroll = 0;

    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;

        // Add/remove scrolled class
        if (currentScroll > 100) {
            header.classList.add('header--scrolled');
        } else {
            header.classList.remove('header--scrolled');
        }

        // Hide/show header on scroll
        if (currentScroll > lastScroll && currentScroll > 200) {
            header.style.transform = 'translateY(-100%)';
        } else {
            header.style.transform = 'translateY(0)';
        }

        lastScroll = currentScroll;
    });
}

// Counter animation for stats
function initCounters() {
    const counters = document.querySelectorAll('.stat-card__number');
    let animated = false;

    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !animated) {
                animated = true;
                counters.forEach(counter => {
                    const target = parseInt(counter.dataset.target);
                    animateCounter(counter, 0, target, 2000);
                });
            }
        });
    }, observerOptions);

    if (counters.length > 0) {
        observer.observe(counters[0].parentElement.parentElement);
    }
}

// Animate counter
function animateCounter(element, start, end, duration) {
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;

    const timer = setInterval(() => {
        current += increment;
        if (current >= end) {
            current = end;
            clearInterval(timer);
        }
        element.textContent = Math.round(current).toLocaleString();
    }, 16);
}

// Load food items dynamically
function loadFoodItems() {
    const foodGrid = document.getElementById('foodGrid');
    
    if (!foodGrid) return;

    const foodItems = [
        { name: 'Fresh Vegetables', icon: '🥕', count: 25 },
        { name: 'Dairy Products', icon: '🥛', count: 15 },
        { name: 'Bakery Items', icon: '🍞', count: 30 },
        { name: 'Canned Goods', icon: '🥫', count: 50 }
    ];

    foodItems.forEach(item => {
        const card = createFoodCard(item);
        foodGrid.appendChild(card);
    });
}

// Create food card element
function createFoodCard(item) {
    const card = document.createElement('div');
    card.className = 'food-card';
    card.innerHTML = `
        <div class="food-card__image">${item.icon}</div>
        <div class="food-card__content">
            <h3 class="food-card__title">${item.name}</h3>
            <p class="food-card__count">${item.count} items available</p>
        </div>
    `;

    card.addEventListener('click', () => {
        showItemDetails(item);
    });

    return card;
}

// Load testimonials
function loadTestimonials() {
    const slider = document.getElementById('testimonialSlider');
    const dots = document.getElementById('sliderDots');

    if (!slider || !dots) return;

    const testimonials = [
        {
            text: "This food bank has been a lifeline for my family. The staff is always kind and respectful.",
            author: "Maria S.",
            role: "Community Member"
        },
        {
            text: "Volunteering here has shown me the true meaning of community. Highly recommend!",
            author: "John D.",
            role: "Volunteer"
        },
        {
            text: "The fresh produce and variety of options make all the difference. Thank you!",
            author: "Robert M.",
            role: "Recipient"
        },
        {
            text: "I'm so grateful for the support. They treat everyone with dignity and respect.",
            author: "Sarah J.",
            role: "Community Member"
        }
    ];

    // Create testimonial cards
    testimonials.forEach((testimonial, index) => {
        const card = createTestimonialCard(testimonial);
        slider.appendChild(card);

        // Create dot
        const dot = document.createElement('span');
        dot.className = `slider__dot ${index === 0 ? 'active' : ''}`;
        dot.dataset.index = index;
        dot.addEventListener('click', () => {
            scrollToTestimonial(index);
        });
        dots.appendChild(dot);
    });

    // Update dots on scroll
    slider.addEventListener('scroll', () => {
        const scrollPosition = slider.scrollLeft;
        const cardWidth = 350 + 24; // card width + gap
        const activeIndex = Math.round(scrollPosition / cardWidth);

        document.querySelectorAll('.slider__dot').forEach((dot, index) => {
            dot.classList.toggle('active', index === activeIndex);
        });
    });
}

// Create testimonial card
function createTestimonialCard(testimonial) {
    const card = document.createElement('div');
    card.className = 'testimonial-card';
    card.innerHTML = `
        <div class="testimonial__quote">"</div>
        <p class="testimonial__text">${testimonial.text}</p>
        <p class="testimonial__author">${testimonial.author}</p>
        <p class="testimonial__role">${testimonial.role}</p>
    `;
    return card;
}

// Scroll to specific testimonial
function scrollToTestimonial(index) {
    const slider = document.getElementById('testimonialSlider');
    const cardWidth = 350 + 24; // card width + gap
    slider.scrollTo({
        left: index * cardWidth,
        behavior: 'smooth'
    });
}

// Show item details
function showItemDetails(item) {
    // You can replace this with a modal or navigation
    alert(`🍽️ ${item.name}\n${item.count} items available\nWould you like to request this item?`);
}

// Smooth scroll for navigation links
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));

            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

                // Update active link
                document.querySelectorAll('.nav__link').forEach(link => {
                    link.classList.remove('active');
                });
                if (this.classList.contains('nav__link')) {
                    this.classList.add('active');
                }
            }
        });
    });
}

// Initialize button functionality
function initButtons() {
    // Request food button
    const requestBtn = document.getElementById('requestFoodBtn');
    if (requestBtn) {
        requestBtn.addEventListener('click', (e) => {
            e.preventDefault();
            handleFoodRequest();
        });
    }

    // Login button
    const loginBtn = document.getElementById('loginBtn');
    if (loginBtn) {
        loginBtn.addEventListener('click', (e) => {
            e.preventDefault();
            handleLogin();
        });
    }

    // Register button
    const registerBtn = document.getElementById('registerBtn');
    if (registerBtn) {
        registerBtn.addEventListener('click', (e) => {
            e.preventDefault();
            handleRegister();
        });
    }
}

// Handle food request
function handleFoodRequest() {
    const isLoggedIn = checkAuthStatus();

    if (isLoggedIn) {
        alert('Redirecting to food request page...');
        // window.location.href = '/request-food.html';
    } else {
        const shouldLogin = confirm('Please login or register to request food. Would you like to login now?');
        if (shouldLogin) {
            handleLogin();
        }
    }
}

// Handle login
function handleLogin() {
    alert('Login functionality - Redirecting to login page...');
    // window.location.href = '/login.html';
}

// Handle register
function handleRegister() {
    alert('Register functionality - Redirecting to registration page...');
    // window.location.href = '/register.html';
}

// Check authentication status (mock function)
function checkAuthStatus() {
    // In production, check localStorage/session or make API call
    return localStorage.getItem('isLoggedIn') === 'true';
}

// Add animation on scroll
function initScrollAnimations() {
    const elements = document.querySelectorAll('.stat-card, .step-card, .food-card');

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.2,
        rootMargin: '0px'
    });

    elements.forEach(element => {
        observer.observe(element);
    });
}

// Call animations
initScrollAnimations();

// Back to top button functionality (optional)
function createBackToTop() {
    const btn = document.createElement('button');
    btn.className = 'back-to-top';
    btn.innerHTML = '↑';
    btn.setAttribute('aria-label', 'Back to top');
    btn.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--primary-green);
        color: white;
        border: none;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        box-shadow: var(--shadow-lg);
        z-index: 99;
        transition: all var(--transition-normal);
    `;

    document.body.appendChild(btn);

    window.addEventListener('scroll', () => {
        if (window.pageYOffset > 500) {
            btn.style.display = 'flex';
        } else {
            btn.style.display = 'none';
        }
    });

    btn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// Uncomment to add back to top button
// createBackToTop();

// Handle window resize
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
        const navMenu = document.getElementById('navMenu');
        const navToggle = document.getElementById('navToggle');
        if (navMenu && navToggle) {
            navMenu.classList.remove('nav__menu--active');
            navToggle.classList.remove('nav__toggle--active');
            document.body.classList.remove('menu-open');
        }
    }
});