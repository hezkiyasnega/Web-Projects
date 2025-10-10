// --- Language Switching Logic ---
const dataElements = document.querySelectorAll('[data-en], [data-en-placeholder]');
const langRadios = document.querySelectorAll('input[name="language"]');
const langDropdownTrigger = document.getElementById('lang-dropdown-trigger');
const langModal = document.getElementById('lang-modal');
const currentLangCode = document.getElementById('current-lang-code');
const currentFlag = document.getElementById('current-flag');
const searchInput = document.getElementById('search-input');

let currentLang = 'en';

// Flags map
const flags = {
    en: 'us',
    es: 'es',
};

// Function to update texts based on current language
function updateTextContent(lang) {
    dataElements.forEach(element => {
        const dataKey = element.tagName === 'INPUT' && element.hasAttribute('placeholder')
            ? `data-${lang}-placeholder`
            : `data-${lang}`;

        if (element.hasAttribute(dataKey)) {
            if (element.tagName === 'INPUT' && element.hasAttribute('placeholder')) {
                element.placeholder = element.getAttribute(dataKey);
            } else {
                element.textContent = element.getAttribute(dataKey);
            }
        }
    });

    currentLangCode.textContent = lang.toUpperCase();
    const flagCode = flags[lang] || 'us';
    currentFlag.src = `https://flagcdn.com/${flagCode}.svg`;
    currentFlag.alt = `${lang.toUpperCase()} Flag`;
    
    // Update document title
    document.title = document.querySelector('title').getAttribute(`data-${lang}`);
}

// Event listener for language radio buttons
langRadios.forEach(radio => {
    radio.addEventListener('change', (event) => {
        if (event.target.value === 'ar' || event.target.value === 'de' || event.target.value === 'zh') {
            // Do nothing for disabled languages
            event.preventDefault();
            return;
        }
        currentLang = event.target.value;
        updateTextContent(currentLang);
        langModal.classList.add('hidden'); // Close modal after selection
    });
});

// Toggle language modal
langDropdownTrigger.addEventListener('click', () => {
    const isHidden = langModal.classList.toggle('hidden');
    langDropdownTrigger.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
});

// Close modal when clicking outside
document.addEventListener('click', (event) => {
    if (!langDropdownTrigger.contains(event.target) && !langModal.contains(event.target)) {
        langModal.classList.add('hidden');
        langDropdownTrigger.setAttribute('aria-expanded', 'false');
    }
});

// Initialize text content on load
document.addEventListener('DOMContentLoaded', () => {
    updateTextContent(currentLang);
});


// --- Account Dropdown Logic ---
const accountDropdownTrigger = document.getElementById('account-dropdown-trigger');
const accountModal = document.getElementById('account-modal');

accountDropdownTrigger.addEventListener('click', (event) => {
    event.stopPropagation(); // Prevent the body click listener from immediately closing it
    const isHidden = accountModal.classList.toggle('hidden');
    accountDropdownTrigger.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
});

// Close account modal when clicking outside
document.addEventListener('click', (event) => {
    if (!accountDropdownTrigger.contains(event.target) && !accountModal.contains(event.target)) {
        accountModal.classList.add('hidden');
        accountDropdownTrigger.setAttribute('aria-expanded', 'false');
    }
});


// --- Highlight Slider Logic ---
const sliderWrapper = document.getElementById('slider-wrapper');
const prevButton = document.getElementById('prev-slide');
const nextButton = document.getElementById('next-slide');
const dotsContainer = document.getElementById('slider-dots');
const slides = document.querySelectorAll('.slider-item');
const totalSlides = slides.length;
let currentIndex = 0;
let slideInterval;

function updateSlider() {
    const offset = -currentIndex * 100;
    sliderWrapper.style.transform = `translateX(${offset}%)`;
    updateDots();
}

function nextSlide() {
    currentIndex = (currentIndex + 1) % totalSlides;
    updateSlider();
}

function prevSlide() {
    currentIndex = (currentIndex - 1 + totalSlides) % totalSlides;
    updateSlider();
}

// Dot creation and update
function createDots() {
    slides.forEach((_, index) => {
        const dot = document.createElement('span');
        dot.classList.add('dot');
        if (index === 0) dot.classList.add('active');
        dot.addEventListener('click', () => {
            currentIndex = index;
            updateSlider();
            resetInterval();
        });
        dotsContainer.appendChild(dot);
    });
}

function updateDots() {
    dotsContainer.querySelectorAll('.dot').forEach((dot, index) => {
        dot.classList.toggle('active', index === currentIndex);
    });
}

// Autoplay functionality
function startInterval() {
    slideInterval = setInterval(nextSlide, 5000); // Change slide every 5 seconds
}

function resetInterval() {
    clearInterval(slideInterval);
    startInterval();
}

// Initialize
if (totalSlides > 0) {
    createDots();
    startInterval();
}

prevButton.addEventListener('click', () => {
    prevSlide();
    resetInterval();
});

nextButton.addEventListener('click', () => {
    nextSlide();
    resetInterval();
});


// --- Custom Modal / Error/Action Handler Logic (Replaces alert()) ---
const customModal = document.getElementById('custom-modal');
const modalTitle = document.getElementById('modal-title');
const modalMessage = document.getElementById('modal-message');

window.simulateAction = function(actionName) {
    showModal(
        'Action Simulated', 
        `You clicked to shop for: "${actionName}". In a real store, this would navigate you to the appropriate product page or collection.`
    );
}

function showModal(title, message) {
    modalTitle.textContent = title;
    modalMessage.textContent = message;
    customModal.classList.remove('hidden');
    // Trigger transition effects
    setTimeout(() => {
        customModal.style.opacity = '1';
        customModal.querySelector('div').style.transform = 'scale(1)';
    }, 10);
}

window.closeModal = function() {
    // Trigger transition effects
    customModal.style.opacity = '0';
    customModal.querySelector('div').style.transform = 'scale(0.95)';
    setTimeout(() => {
        customModal.classList.add('hidden');
    }, 300);
}




function updateSlider() {
    const offset = -currentIndex * 100;
    sliderWrapper.style.transform = `translateX(${offset}%)`;
    updateDots();
}

function updateDots() {
    const dots = dotsContainer.querySelectorAll('.dot');
    dots.forEach((dot, index) => {
        dot.classList.toggle('active', index === currentIndex);
    });
}

function goToSlide(index) {
    currentIndex = (index + slides.length) % slides.length;
    updateSlider();
}

function createDots() {
    slides.forEach((_, index) => {
        const dot = document.createElement('div');
        dot.classList.add('dot');
        dot.addEventListener('click', () => goToSlide(index));
        dotsContainer.appendChild(dot);
    });
    updateDots();
}

prevButton.addEventListener('click', () => goToSlide(currentIndex - 1));
nextButton.addEventListener('click', () => goToSlide(currentIndex + 1));



// Stop auto-slide on hover
const slider = document.getElementById('highlight-slider');
slider.addEventListener('mouseenter', () => clearInterval(slideInterval));
slider.addEventListener('mouseleave', () => {
    slideInterval = setInterval(() => goToSlide(currentIndex + 1), 5000);
});

// Initialize slider on load
createDots();
updateSlider();


// --- Dropdown Logic ---
const langTrigger = document.getElementById('lang-dropdown-trigger');

const accountTrigger = document.getElementById('account-dropdown-trigger');

const languageRadios = document.querySelectorAll('.lang-radio');

function toggleDropdown(modal, trigger) {
    const isHidden = modal.classList.contains('hidden');
    // Hide all modals first
    [langModal, accountModal].forEach(m => {
        if (m !== modal) m.classList.add('hidden');
    });

    // Toggle the requested modal
    if (isHidden) {
        modal.classList.remove('hidden');
        trigger.setAttribute('aria-expanded', 'true');
    } else {
        modal.classList.add('hidden');
        trigger.setAttribute('aria-expanded', 'false');
    }
}

langTrigger.addEventListener('click', (e) => {
    e.stopPropagation();
    toggleDropdown(langModal, langTrigger);
});

accountTrigger.addEventListener('click', (e) => {
    e.stopPropagation();
    toggleDropdown(accountModal, accountTrigger);
});

document.addEventListener('click', (e) => {
    if (!langTrigger.contains(e.target) && !langModal.contains(e.target)) {
        langModal.classList.add('hidden');
        langTrigger.setAttribute('aria-expanded', 'false');
    }
    if (!accountTrigger.contains(e.target) && !accountModal.contains(e.target)) {
        accountModal.classList.add('hidden');
        accountTrigger.setAttribute('aria-expanded', 'false');
    }
});

// Language Changer (Mocking translation)
languageRadios.forEach(radio => {
    radio.addEventListener('change', (e) => {
        const newLang = e.target.value;
        
        // Update header display
        currentLangCode.textContent = newLang.toUpperCase();
        
        // Mock flag change (only support en/es for the two flags we have)
        if (newLang === 'es') {
            currentFlag.src = "https://flagcdn.com/es.svg";
            currentFlag.alt = "ES Flag";
        } else {
            currentFlag.src = "https://flagcdn.com/us.svg";
            currentFlag.alt = "US Flag";
        }
        
        // Mock simple element translation
        document.querySelectorAll('[data-en]').forEach(el => {
            if (el.dataset[newLang]) {
                if (el.placeholder) {
                    el.placeholder = el.dataset[`${newLang}Placeholder`] || el.dataset[newLang];
                } else {
                    el.textContent = el.dataset[newLang];
                }
            }
        });
        
        // Close modal after selection
        langModal.classList.add('hidden');
        langTrigger.setAttribute('aria-expanded', 'false');
        simulateAction(`Language set to ${newLang.toUpperCase()}`);
    });
});

// --- Modal/Message Box Logic ---


function showModal(title, message) {
    modalTitle.textContent = title;
    modalMessage.textContent = message;
    customModal.classList.remove('hidden', 'opacity-0');
    customModal.querySelector('div').classList.remove('scale-95');
    customModal.querySelector('div').classList.add('scale-100');
}

window.closeModal = function() {
    customModal.classList.add('opacity-0');
    customModal.querySelector('div').classList.remove('scale-100');
    customModal.querySelector('div').classList.add('scale-95');
    setTimeout(() => {
        customModal.classList.add('hidden');
    }, 300);
}

window.simulateAction = function(actionName) {
    showModal('Action Simulated', `You clicked: "${actionName}". In a live application, this would trigger a navigation, product filter, or form submission.`);
}

// --- Mechanical Keys Card Navigation ---
const mechanicalKeysCard = document.getElementById("mechanical-keys-card");
const mechanicalKeysText = document.getElementById("mechanical-keys-text");

function goToKeyboardPage() {
    window.location.href = "Keyboard.php"; // change to your page
}

if (mechanicalKeysCard) {
    mechanicalKeysCard.style.cursor = "pointer";
    mechanicalKeysCard.addEventListener("click", goToKeyboardPage);
}
if (mechanicalKeysText) {
    mechanicalKeysText.style.cursor = "pointer";
    mechanicalKeysText.addEventListener("click", (e) => {
        e.stopPropagation();
        goToKeyboardPage();
    });
}
