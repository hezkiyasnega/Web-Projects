<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Voltra Tech</title>
    
    <!-- Load Tailwind CSS for utility classes -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Define color variables for consistency */
        :root {
            --color-dark-bg: #0f172a; /* Slate 900 */
            --color-dark-surface: #1e293b; /* Slate 800 */
            --color-primary-blue: #3b82f6; /* Blue 500 */
            --color-secondary-orange: #f97316; /* Orange 500 */
            --color-text-light: #f1f5f9; /* Slate 100 */
        }

        /* Base styles */
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--color-dark-bg);
            color: var(--color-text-light);
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
            padding-left: 1rem;
            padding-right: 1rem;
        }

        /* Header Styles */
        .header {
            background-color: var(--color-dark-surface);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo Styles */
        .logo {
            flex-shrink: 0;
            font-size: 0; 
            line-height: 0;
        }
        .logo-image {
            height: 60px;
            width: 150px;
            object-fit: cover;
            padding: 2px;
        }

        /* Search Bar */
        .search-container {
            flex-grow: 1;
            display: flex;
            align-items: center;
            max-width: 600px;
            margin: 0 2rem;
            background-color: #334155; /* Slate 700 */
            border-radius: 0.5rem;
            overflow: hidden;
            height: 40px;
        }
        @media (max-width: 768px) {
            .search-container { display: none; }
        }

        .search-input {
            flex-grow: 1;
            padding: 0.5rem 1rem;
            border: none;
            background: transparent;
            color: var(--color-text-light);
            outline: none;
        }

        .search-button {
            background-color: var(--color-primary-blue);
            color: white;
            padding: 0 1rem;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s;
        }
        .search-button:hover { background-color: #2563eb; /* Blue 600 */ }

        /* Navigation Menu */
        .nav-menu {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex-shrink: 0;
        }

        .nav-link {
            color: var(--color-text-light);
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: color 0.2s;
        }
        .nav-link:hover { color: var(--color-primary-blue); }

        .cart {
            font-weight: 700;
            color: #fcd34d; /* Amber 300 */
        }

        /* Dropdown Base Styles */
        .dropdown-container {
            position: relative;
            z-index: 30;
        }

        .dropdown-trigger {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
            color: var(--color-text-light);
            font-size: 0.875rem;
            font-weight: 500;
        }
        .dropdown-trigger:hover { background-color: #334155; /* Slate 700 */ }

        .flag-icon {
            width: 1.25rem;
            height: 0.875rem;
            border-radius: 2px;
            margin-right: 0.25rem;
        }

        .modal-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 0.75rem;
            background-color: var(--color-dark-surface);
            padding: 1.25rem;
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            border: 1px solid #334155;
            min-width: 280px;
            z-index: 40;
        }

        /* Account Button Specific Styling */
        .account-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 9999px; /* Full rounded */
            transition: background-color 0.2s;
            color: var(--color-text-light);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .account-btn:hover { background-color: #334155; }
        
        /* Account Dropdown specific width */
        .account-modal {
            min-width: 300px;
            right: -10px; /* Adjust slightly for better alignment with the icon */
        }
        
        /* Hide element utility */
        .hidden { display: none !important; }

        /* About Us Page Specific Styles */
        .hero-section {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 4rem 0;
            text-align: center;
            margin-bottom: 3rem;
            border-radius: 0 0 1rem 1rem;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(to right, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: #94a3b8;
            max-width: 600px;
            margin: 0 auto 2rem;
        }

        .section {
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            border-radius: 1rem;
        }
        .section-primary {
            background-color: var(--color-dark-surface);
        }
        .section-accent {
            background-color: #1f2d40; /* Slightly lighter surface for accent */
        }

        .heading-xl {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--color-primary-blue);
            padding-bottom: 0.5rem;
            display: inline-block;
        }

        .heading-lg {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .grid-layout-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        @media (max-width: 1024px) {
            .grid-layout-2 { grid-template-columns: 1fr; }
        }

        .grid-layout-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        @media (max-width: 1024px) {
            .grid-layout-3 { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .grid-layout-3 { grid-template-columns: 1fr; }
        }

        .grid-layout-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        @media (max-width: 1024px) {
            .grid-layout-4 { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .grid-layout-4 { grid-template-columns: 1fr; }
        }

        .value-card {
            background-color: #334155;
            padding: 2rem;
            border-radius: 1rem;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .value-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .team-member {
            background-color: #334155;
            border-radius: 1rem;
            overflow: hidden;
            text-align: center;
            transition: transform 0.3s;
        }

        .team-member:hover {
            transform: translateY(-5px);
        }

        .team-photo {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }

        .team-info {
            padding: 1.5rem;
        }

        .team-name {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .team-role {
            color: #3b82f6;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .stats-container {
            display: flex;
            justify-content: space-around;
            text-align: center;
            margin: 3rem 0;
        }

        .stat-item {
            padding: 1rem;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            color: #94a3b8;
        }

        .timeline {
            position: relative;
            max-width: 800px;
            margin: 0 auto;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #334155;
            transform: translateX(-50%);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 3rem;
            width: 45%;
        }

        .timeline-item:nth-child(odd) {
            left: 0;
        }

        .timeline-item:nth-child(even) {
            left: 55%;
        }

        .timeline-content {
            background-color: #334155;
            padding: 1.5rem;
            border-radius: 0.5rem;
            position: relative;
        }

        .timeline-year {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: #3b82f6;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 1rem;
            font-weight: 600;
        }

        .timeline-item:nth-child(odd) .timeline-year {
            right: -120px;
        }

        .timeline-item:nth-child(even) .timeline-year {
            left: -120px;
        }

        .action-button {
            display: inline-block;
            background-color: var(--color-primary-blue);
            color: white;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s, transform 0.1s;
            text-decoration: none;
        }
        .action-button:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 1.5rem;
            border-top: 1px solid #334155;
            color: #94a3b8; /* Slate 400 */
            font-size: 0.875rem;
            margin-top: 2rem;
        }

        /* Language Dropdown Custom Styles */
        .lang-option-label {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .lang-option-label:hover {
            background-color: #334155;
        }
        .lang-radio {
            accent-color: var(--color-primary-blue);
        }

    </style>
</head>
<body>

    <header class="header">
        <div class="container header-content">
            <!-- Logo -->
            <div class="logo">
                <a href="index.html">
                    <img src="logo.jpg" 
                         alt="Voltra Tech Logo" 
                         class="logo-image" 
                    >
                </a>
            </div>
            
            <div class="search-container">
                <input type="text" 
                       id="search-input"
                       placeholder="Search tech, gadgets, components, and more..." 
                       class="search-input">
                
                <button id="search-button" 
                        aria-label="Search"
                        class="search-button">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>
            </div>

            <nav class="nav-menu">
                
                <!-- Language Dropdown -->
                <div class="dropdown-container">
                    <button id="lang-dropdown-trigger" class="dropdown-trigger" aria-expanded="false" aria-controls="lang-modal">
                        <img src="https://flagcdn.com/us.svg" id="current-flag" class="flag-icon" alt="US Flag">
                        <span id="current-lang-code">EN</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="margin-left: 0.25rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div id="lang-modal" class="modal-dropdown hidden">
                        <p class="font-bold text-sm mb-3">Change language <a href="#" class="text-primary-blue hover:underline font-normal text-xs ml-1" style="font-weight: 400; font-size: 0.75rem; margin-left: 0.25rem; color: var(--color-primary-blue);">Learn more</a></p>

                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <label class="lang-option-label">
                                <input type="radio" name="language" value="en" class="lang-radio" checked>
                                <span style="margin-left: 0.5rem; font-size: 0.875rem;">English - EN</span>
                            </label>
                            <label class="lang-option-label">
                                <input type="radio" name="language" value="es" class="lang-radio">
                                <span style="margin-left: 0.5rem; font-size: 0.875rem;">español - ES</span>
                            </label>
                        </div>

                        <div style="border-top: 1px solid #334155; margin: 0.75rem 0;"></div>

                        <p class="font-bold text-sm mb-3">Change currency <a href="#" class="text-primary-blue hover:underline font-normal text-xs ml-1" style="font-weight: 400; font-size: 0.75rem; margin-left: 0.25rem; color: var(--color-primary-blue);">Learn more</a></p>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; font-size: 0.875rem;">
                            <span>$ - USD US Dollar</span>
                            <a href="#" style="color: var(--color-primary-blue);">Change</a>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem;">
                            <img src="https://flagcdn.com/us.svg" class="flag-icon" alt="US Flag" style="height: 0.875rem; width: 1.25rem;">
                            <p>You are shopping on <span style="font-weight: 600;">Voltra.com</span></p>
                        </div>
                        <a href="#" style="color: var(--color-primary-blue); font-size: 0.875rem; margin-top: 0.75rem; display: block;">Change country/region.</a>
                    </div>
                </div>

                <!-- Account Dropdown -->
                <div class="dropdown-container relative">
                    <button id="account-dropdown-trigger" class="account-btn dropdown-trigger" aria-expanded="false" aria-controls="account-modal">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </button>
                    
                    <div id="account-modal" class="modal-dropdown account-modal hidden">
                        <!-- Section 1: Sign In/Account CTA -->
                        <div class="p-4 border-b border-gray-700">
                            <p class="text-lg font-bold mb-2">Welcome!</p>
                            <button onclick="window.location.href='../register.php'" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 rounded-lg transition duration-150">
                                Sign In or Create Account
                            </button>
                        </div>
    
                        <!-- Section 2: Quick Links -->
                        <nav class="space-y-1 py-2">
                            <a href="#" class="flex items-center px-4 py-2 text-gray-300 hover:bg-gray-700 transition duration-150 rounded-lg mx-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z" />
                                </svg>
                                Purchase History
                            </a>
                            <a href="#" class="flex items-center px-4 py-2 text-gray-300 hover:bg-gray-700 transition duration-150 rounded-lg mx-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c1.657 0 3 .895 3 2s-1.343 2-3 2-3-.895-3-2 1.343-2 3-2zM9 20a6 6 0 0 0 6 0" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 11s2-2 9-2 9 2 9 2-2 2-9 2-9-2-9-2z" />
                                </svg>
                                My Subscriptions
                            </a>
                            <a href="#" class="flex items-center px-4 py-2 text-gray-300 hover:bg-gray-700 transition duration-150 rounded-lg mx-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                                </svg>
                                Account Settings
                            </a>
                        </nav>
    
                        <!-- Section 3: Help -->
                        <div class="p-4 border-t border-gray-700">
                            <a href="#" class="text-sm text-gray-400 hover:text-blue-400 transition">Help Center</a>
                        </div>
                    </div>
                </div>
                
                <!-- Cart Link - Updated to redirect to login -->
                <a href="#" class="nav-link cart" id="cart-link">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20" style="margin-right: 0.25rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.2 4.418A2 2 0 007.4 22h8.2a2 2 0 001.76-2582L17 13M10 21h4"/>
                    </svg>
                    Cart
                </a>
            </nav>
        </div>
    </header>

    <main class="container">
        <!-- Hero Section -->
        <section class="hero-section">
            <h1 class="hero-title">About Voltra Tech</h1>
            <p class="hero-subtitle">Empowering the future through technology and innovation, founded by passionate Computer Science students in 2025</p>
            <a href="#our-story" class="action-button">Discover Our Story</a>
        </section>

        <!-- Our Story Section -->
        <section id="our-story" class="section section-primary">
            <h2 class="heading-xl">Our Story</h2>
            <div class="grid-layout-2">
                <div>
                    <p class="text-lg mb-4">
                        Founded in 2025, Voltra Tech began as a university project between four Computer Science students with a shared vision: to make cutting-edge technology accessible to everyone. What started as a passion project has quickly grown into an innovative tech company.
                    </p>
                    <p class="text-lg mb-4">
                        Our journey began in a university lab, where we developed custom software solutions and built high-performance computers for fellow students and local businesses. Our commitment to quality and innovation quickly gained attention across campus and beyond.
                    </p>
                    <p class="text-lg">
                        Today, Voltra Tech is expanding rapidly, offering everything from high-performance computing solutions to innovative software applications. Despite our growth, we remain true to our academic roots, combining theoretical knowledge with practical applications to solve real-world problems.
                    </p>
                </div>
                <div>
                    <img src="https://placehold.co/600x400/1e293b/3b82f6?text=Student+Innovation+Lab" alt="Student Innovation Lab" class="rounded-lg w-full h-auto">
                </div>
            </div>
        </section>

        <!-- Mission & Vision Section -->
        <section class="section section-accent">
            <div class="grid-layout-2">
                <div class="value-card">
                    <div class="value-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="heading-lg">Our Mission</h3>
                    <p>To bridge the gap between academic knowledge and real-world technology applications by creating innovative, accessible tech solutions that empower individuals and businesses to thrive in the digital age.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                    <h3 class="heading-lg">Our Vision</h3>
                    <p>To become a leading technology innovator that transforms academic excellence into practical solutions, creating a future where technology enhances every aspect of human life and learning.</p>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section class="section section-primary">
            <h2 class="heading-xl text-center">By The Numbers</h2>
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Projects Completed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">4</div>
                    <div class="stat-label">Dedicated Founders</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Student-Led</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">2025</div>
                    <div class="stat-label">Year Founded</div>
                </div>
            </div>
        </section>

        <!-- Our Values Section -->
        <section class="section section-accent">
            <h2 class="heading-xl text-center">Our Values</h2>
            <div class="grid-layout-3">
                <div class="value-card">
                    <div class="value-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h3 class="heading-lg">Excellence</h3>
                    <p>We apply our academic knowledge with precision, ensuring every solution meets the highest standards of quality and performance.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="heading-lg">Innovation</h3>
                    <p>We combine cutting-edge computer science principles with creative problem-solving to develop novel technological solutions.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h3 class="heading-lg">Collaboration</h3>
                    <p>We believe in the power of teamwork, combining our diverse skills and perspectives to create solutions greater than the sum of their parts.</p>
                </div>
            </div>
        </section>

        <!-- Timeline Section -->
        <section class="section section-primary">
            <h2 class="heading-xl text-center">Our Journey</h2>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h3 class="heading-lg">Foundation</h3>
                        <p>Voltra Tech was founded by four Computer Science students with a shared passion for technology and innovation.</p>
                    </div>
                    <div class="timeline-year">2025</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h3 class="heading-lg">First Major Project</h3>
                        <p>Successfully developed and deployed our first commercial software solution for a local business.</p>
                    </div>
                    <div class="timeline-year">2025</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h3 class="heading-lg">University Recognition</h3>
                        <p>Received university award for innovation and entrepreneurship in technology.</p>
                    </div>
                    <div class="timeline-year">2025</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h3 class="heading-lg">Expansion</h3>
                        <p>Expanded our services to include hardware solutions and custom PC builds.</p>
                    </div>
                    <div class="timeline-year">2025</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <h3 class="heading-lg">Future Vision</h3>
                        <p>Planning to launch our first proprietary software product and expand to international markets.</p>
                    </div>
                    <div class="timeline-year">2026</div>
                </div>
            </div>
        </section>

        <!-- Team Section -->
        <section class="section section-accent">
            <h2 class="heading-xl text-center">Meet Our Founders</h2>
            <div class="grid-layout-4">
                <div class="team-member">
                    <img src="https://placehold.co/400x250/334155/3b82f6?text=Hezkias+Nega" alt="Hezkias Nega" class="team-photo">
                    <div class="team-info">
                        <h3 class="team-name">Hezkias Nega</h3>
                        <p class="team-role">Co-Founder & CEO</p>
                        <p>Visionary leader with expertise in software architecture and project management. Passionate about creating technology that makes a difference.</p>
                    </div>
                </div>
                <div class="team-member">
                    <img src="https://placehold.co/400x250/334155/3b82f6?text=Nahom+Sahle" alt="Nahom Sahle" class="team-photo">
                    <div class="team-info">
                        <h3 class="team-name">Nahom Sahle</h3>
                        <p class="team-role">Co-Founder & CTO</p>
                        <p>Technical expert specializing in system design, algorithms, and emerging technologies. Leads our research and development initiatives.</p>
                    </div>
                </div>
                <div class="team-member">
                    <img src="https://placehold.co/400x250/334155/3b82f6?text=Eyasu+Elias" alt="Eyasu Elias" class="team-photo">
                    <div class="team-info">
                        <h3 class="team-name">Eyasu Elias</h3>
                        <p class="team-role">Co-Founder & Lead Developer</p>
                        <p>Full-stack developer with exceptional problem-solving skills. Focuses on creating seamless user experiences and robust backend systems.</p>
                    </div>
                </div>
                <div class="team-member">
                    <img src="https://placehold.co/400x250/334155/3b82f6?text=Yeabsira+Geremew" alt="Yeabsira Geremew" class="team-photo">
                    <div class="team-info">
                        <h3 class="team-name">Yeabsira Geremew</h3>
                        <p class="team-role">Co-Founder & Operations Lead</p>
                        <p>Operations specialist with strong analytical skills. Manages project workflows, client relations, and business development strategies.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="section section-primary text-center">
            <h2 class="heading-xl">Join the Voltra Tech Journey</h2>
            <p class="text-lg mb-8 max-w-2xl mx-auto">
                Experience the innovation and dedication of student-led technology development. Partner with us to bring your technological visions to life with solutions crafted by passionate Computer Science experts.
            </p>
            <div class="flex justify-center gap-4 flex-wrap">
                <a href="index.html" class="action-button">Explore Our Products</a>
                <a href="#" class="action-button" style="background-color: #475569;">Contact Our Team</a>
            </div>
        </section>
    </main>
    
    <footer class="footer">
        <div class="container" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 2rem;">
            
            <!-- Column 1: Voltra Info -->
            <div style="min-width: 150px;">
                <h4 class="text-base font-bold mb-3 text-white">Voltra Tech</h4>
                <ul class="space-y-2 text-left">
                    <li><a href="aboutus.php" class="text-gray-400 hover:text-primary-blue transition">About Us</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Press</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Investor Relations</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Careers</a></li>
                </ul>
            </div>

            <!-- Column 2: Customer Service -->
            <div style="min-width: 150px;">
                <h4 class="text-base font-bold mb-3 text-white">Customer Service</h4>
                <ul class="space-y-2 text-left">
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Contact Us</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Shipping & Returns</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">FAQ</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Support Center</a></li>
                </ul>
            </div>

            <!-- Column 3: Policy & Legal -->
            <div style="min-width: 150px;">
                <h4 class="text-base font-bold mb-3 text-white">Legal & Policy</h4>
                <ul class="space-y-2 text-left">
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Privacy Policy</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Terms of Use</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Accessibility</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary-blue transition">Cookie Settings</a></li>
                </ul>
            </div>
            
            <!-- Column 4: Newsletter Signup -->
            <div style="max-width: 300px; width: 100%;">
                <h4 class="text-base font-bold mb-3 text-white">Stay Connected</h4>
                <p class="text-sm text-gray-400 mb-3">Sign up for our newsletter to get the latest updates on our student-led innovations.</p>
                <div style="display: flex; gap: 0.5rem;">
                    <input type="email" placeholder="Your email address" 
                           style="flex-grow: 1; padding: 0.5rem; border-radius: 0.25rem; background-color: #334155; border: 1px solid #475569; color: white;"
                    >
                    <button 
                        style="padding: 0.5rem 1rem; background-color: var(--color-primary-blue); color: white; border-radius: 0.25rem; font-weight: 600; transition: background-color 0.2s;"
                        class="hover:bg-blue-600"
                    >
                        Sign Up
                    </button>
                </div>
            </div>

        </div>

        <div style="margin-top: 3rem; border-top: 1px solid #334155; padding-top: 1rem;">
            <p>&copy; 2025 Voltra Tech, Inc. All rights reserved.</p>
            <p class="text-xs text-gray-600 mt-1">Student-Led Innovation Since 2025</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        // --- Cart Redirection Logic ---
        document.getElementById('cart-link').addEventListener('click', function(e) {
            e.preventDefault();
            window.location.href = '../login.php';
        });

        // --- Dropdown Logic ---
        const langTrigger = document.getElementById('lang-dropdown-trigger');
        const langModal = document.getElementById('lang-modal');
        const accountTrigger = document.getElementById('account-dropdown-trigger');
        const accountModal = document.getElementById('account-modal');
        const currentLangCode = document.getElementById('current-lang-code');
        const currentFlag = document.getElementById('current-flag');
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
                
                // Close modal after selection
                langModal.classList.add('hidden');
                langTrigger.setAttribute('aria-expanded', 'false');
            });
        });
    </script>
</body>
</html>