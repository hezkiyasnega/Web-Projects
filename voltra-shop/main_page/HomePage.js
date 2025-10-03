document.addEventListener('DOMContentLoaded', () => {
    const shopGamingBtn = document.getElementById('view-kitchen-btn'); 
    const accountIconBtn = document.getElementById('account-icon-btn');
    const searchButton = document.getElementById('search-button'); 
    const searchInput = document.getElementById('search-input'); 
    
    const langDropdownTrigger = document.getElementById('lang-dropdown-trigger');
    const langModal = document.getElementById('lang-modal');
    const langRadios = document.querySelectorAll('.lang-radio');
    const currentLangCodeEl = document.getElementById('current-lang-code');
    const currentFlagEl = document.getElementById('current-flag');

    const flagMap = {
        'en': 'https://flagcdn.com/us.svg',
        'es': 'https://flagcdn.com/es.svg'
    };

    let currentLanguage = 'en';

    // --- Language Switcher ---
    function updateLanguage(lang) {
        if (lang !== 'en' && lang !== 'es') {
            console.warn(`Language switch failed: '${lang}' is a visual placeholder.`);
            return;
        }
        
        currentLanguage = lang;

        currentLangCodeEl.textContent = lang.toUpperCase();
        currentFlagEl.src = flagMap[lang];
        currentFlagEl.alt = `${lang.toUpperCase()} Flag`;
        
        langRadios.forEach(radio => {
            radio.checked = radio.value === lang;
        });

        document.querySelectorAll('[data-en]').forEach(el => {
            el.textContent = el.getAttribute('data-' + lang);
        });

        document.querySelectorAll('[data-en-placeholder]').forEach(el => {
            el.placeholder = el.getAttribute('data-' + lang + '-placeholder');
        });
        
        const titleEl = document.querySelector('title');
        if (titleEl && titleEl.hasAttribute('data-' + lang)) {
            titleEl.textContent = titleEl.getAttribute('data-' + lang);
        }
    }

    function toggleLangModal() {
        langModal.classList.toggle('visible');
        const isVisible = langModal.classList.contains('visible');
        langDropdownTrigger.setAttribute('aria-expanded', isVisible);
    }
    
    function closeLangModal(event) {
        if (langModal.classList.contains('visible') && 
            !langDropdownTrigger.contains(event.target) && 
            !langModal.contains(event.target)) 
        {
            langModal.classList.remove('visible');
            langDropdownTrigger.setAttribute('aria-expanded', false);
        }
    }

    // --- Modal Messages ---
    function showMessage(key) {
        const searchTxt = searchInput.value.trim();
        
        const messages = {
            'en': {
                'navTitle': "Voltra Navigation",
                'navMessage': "Welcome to Voltra! This action would navigate you to the full Gaming & Streaming Gear category page.",
                'accountTitle': "Account & Sign In",
                'accountMessage': "This button would typically lead to a Sign In / Sign Up page or an account dashboard for logged-in users.",
                'searchTitle': "Search Navigation",
                'searchMessage': searchTxt 
                    ? `Simulating navigation to search results for: "${searchTxt}".`
                    : "Simulating navigation to the general Search Results page.",
                'closeBtn': 'Close'
            },
            'es': {
                'navTitle': "Navegación Voltra",
                'navMessage': "¡Bienvenido a Voltra! Esta acción te llevaría a la página completa de la categoría Equipos de Gaming y Streaming.",
                'accountTitle': "Cuenta e Inicio de Sesión",
                'accountMessage': "Este botón generalmente lleva a la página de Registro/Inicio de Sesión o a un panel de control de la cuenta.",
                'searchTitle': "Navegación de Búsqueda",
                'searchMessage': searchTxt 
                    ? `Simulando navegación a resultados de búsqueda para: "${searchTxt}".`
                    : "Simulando navegación a la página general de Resultados de Búsqueda.",
                'closeBtn': 'Cerrar'
            }
        };
        
        const lang = currentLanguage;
        const title = messages[lang][key + 'Title'];
        const message = messages[lang][key + 'Message'];
        const closeText = messages[lang]['closeBtn'];
        
        const modal = document.createElement('div');
        modal.className = "modal-overlay";
        modal.innerHTML = `
            <div class="modal-content">
                <h4 class="modal-title">${title}</h4>
                <p class="modal-message">${message}</p>
                <button id="close-modal-btn" class="modal-close-btn">
                    ${closeText}
                </button>
            </div>
        `;
        
        document.body.appendChild(modal);

        const closeModal = () => {
            modal.classList.add('fade-out');
            setTimeout(() => modal.remove(), 300);
        };

        document.getElementById('close-modal-btn').addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
        
        if (key === 'search') {
            searchInput.value = '';
        }
    }

    // --- Event Listeners ---
    langDropdownTrigger.addEventListener('click', toggleLangModal);
    langModal.addEventListener('change', (e) => {
        if (e.target.classList.contains('lang-radio')) {
            updateLanguage(e.target.value);
        }
    });
    document.addEventListener('click', closeLangModal);

    shopGamingBtn.addEventListener('click', () => {
        showMessage('nav');
    });
    
    accountIconBtn.addEventListener('click', () => {
        showMessage('account');
    });
    
    searchButton.addEventListener('click', (e) => {
        e.preventDefault();
        showMessage('search');
    });
    
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            showMessage('search');
        }
    });
    
    // --- Audio Immersion Card Navigation ---
    const audioImmersionCard = document.getElementById("audio-immersion-card");
    const audioImmersionText = document.getElementById("audio-immersion-text");

    function goToHeadsetPage() {
        window.location.href = "Home_headSet.html";
    }

    if (audioImmersionCard) {
        audioImmersionCard.style.cursor = "pointer";
        audioImmersionCard.addEventListener("click", goToHeadsetPage);
    }
    if (audioImmersionText) {
        audioImmersionText.style.cursor = "pointer";
        audioImmersionText.addEventListener("click", (e) => {
            e.stopPropagation(); 
            goToHeadsetPage();
        });
    }

    // --- Init Language ---
    updateLanguage(currentLanguage);
});

// --- Slider ---
document.addEventListener('DOMContentLoaded', () => {
    const sliderWrapper = document.getElementById('slider-wrapper');
    const prevButton = document.getElementById('prev-slide');
    const nextButton = document.getElementById('next-slide');
    const sliderDotsContainer = document.getElementById('slider-dots');
    const slideItems = document.querySelectorAll('.slider-item');
    const totalSlides = slideItems.length;
    let currentSlide = 0;
    let slideInterval; 

    function initializeDots() {
        sliderDotsContainer.innerHTML = ''; 
        for (let i = 0; i < totalSlides; i++) {
            const dot = document.createElement('span');
            dot.className = 'dot';
            dot.setAttribute('data-index', i);
            dot.addEventListener('click', () => goToSlide(i));
            sliderDotsContainer.appendChild(dot);
        }
    }

    function updateDots() {
        document.querySelectorAll('.dot').forEach((dot, index) => {
            dot.classList.remove('active');
            if (index === currentSlide) {
                dot.classList.add('active');
            }
        });
    }

    function goToSlide(index, auto = false) {
        if (index < 0) {
            currentSlide = totalSlides - 1;
        } else if (index >= totalSlides) {
            currentSlide = 0;
        } else {
            currentSlide = index;
        }
        
        const offset = -currentSlide * (100 / totalSlides);
        sliderWrapper.style.transform = `translateX(${offset}%)`;
        
        updateDots();
        
        if (!auto) {
            resetAutoSlide();
        }
    }

    function resetAutoSlide() {
        clearInterval(slideInterval);
        slideInterval = setInterval(() => {
            goToSlide(currentSlide + 1, true); 
        }, 5000);
    }

    prevButton.addEventListener('click', () => {
        goToSlide(currentSlide - 1);
    });
    nextButton.addEventListener('click', () => {
        goToSlide(currentSlide + 1);
    });

    initializeDots();
    goToSlide(0);
});

// --- Custom Promo Modal ---
const modalEl = document.getElementById('custom-modal');
const modalTitleEl = document.getElementById('modal-title');
const modalMessageEl = document.getElementById('modal-message');

window.simulateAction = function(promotionName) {
    modalTitleEl.textContent = "Action Required";
    modalMessageEl.textContent = `You clicked the action button for the promotion: "${promotionName}". This would navigate you to the related deals page.`;
    
    modalEl.classList.remove('hidden');
    setTimeout(() => {
        modalEl.classList.add('opacity-100');
        modalEl.querySelector('div').classList.remove('scale-95');
        modalEl.querySelector('div').classList.add('scale-100');
    }, 10);
}

window.closeModal = function() {
    modalEl.classList.remove('opacity-100');
    modalEl.querySelector('div').classList.remove('scale-100');
    modalEl.querySelector('div').classList.add('scale-95');

    setTimeout(() => {
        modalEl.classList.add('hidden');
    }, 300);
}

// --- Mechanical Keys Card Navigation ---
const mechanicalKeysCard = document.getElementById("mechanical-keys-card");
const mechanicalKeysText = document.getElementById("mechanical-keys-text");

function goToKeyboardPage() {
    window.location.href = "http://localhost/voltra-shop/Keyboard.php"; // change to your page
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

// --- Ultrawide Display Card Navigation ---
const ultrawideDisplayCard = document.getElementById("ultrawide-display-card");
const ultrawideDisplayText = document.getElementById("ultrawide-display-text");

function goToDisplayPage() {
    window.location.href = "Home_UltraWideDisplay.html"; // change to your page
}

if (ultrawideDisplayCard) {
    ultrawideDisplayCard.style.cursor = "pointer";
    ultrawideDisplayCard.addEventListener("click", goToDisplayPage);
}
if (ultrawideDisplayText) {
    ultrawideDisplayText.style.cursor = "pointer";
    ultrawideDisplayText.addEventListener("click", (e) => {
        e.stopPropagation();
        goToDisplayPage();
    });
}

// --- 4K Streaming Cam Card Navigation ---
const streamingCamCard = document.getElementById("streaming-cam-card");
const streamingCamText = document.getElementById("streaming-cam-text");

function goToStreamingPage() {
    window.location.href = "Home_webCam.html"; // change to your actual page
}

if (streamingCamCard) {
    streamingCamCard.style.cursor = "pointer";
    streamingCamCard.addEventListener("click", goToStreamingPage);
}
if (streamingCamText) {
    streamingCamText.style.cursor = "pointer";
    streamingCamText.addEventListener("click", (e) => {
        e.stopPropagation();
        goToStreamingPage();
    });
}

