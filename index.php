<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Milagroso Youth Event Registration</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
     <link rel="icon" type="image/png" href="public/MYER_Logo.png">
    <link rel="stylesheet" href="CSS/Users/index.css">
    <link rel="stylesheet" href="CSS/Users/footer.css">
</head>
<body>

    <div class="landing-page-container">
        <!-- ==========================================================================
             Header & Navigation
             ========================================================================== -->
        <header class="main-header">
            <div class="logo-section">
                <a href="#home" class="logo-brand-link">
                    <img src="public/MYER_Logo.png" alt="Milagroso Youth Logo" class="site-logo">
                    <div class="logo-text-group">
                        <span class="logo-stacked">
                            <strong>MILAGROSO</strong>
                            <strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;YOUTH</strong>
                        </span>
                        <span class="logo-divider">|</span>
                        <span class="logo-subtitle">Event Registration</span>
                    </div>
                </a>
            </div>

            <nav class="header-nav">
                <ul>
                    <li><a href="#home" class="nav-link active" data-scroll="home">Home</a></li>
                    <li><a href="#events" class="nav-link" data-scroll="events">Events</a></li>
                    <li><a href="#about" class="nav-link" data-scroll="about">About</a></li>
                    <li><a href="#contact-footer" class="nav-link" data-scroll="contact-footer">Contact</a></li>
                    <li><a href="src/Users/login.php" class="nav-btn-link">Login</a></li>
                    <li><a href="src/Users/register.php" class="nav-btn-link highlight">Register</a></li>
                </ul>
            </nav>
        </header>

        <!-- ==========================================================================
             Hero Section (Centered Text Layout)
             ========================================================================== -->
        <main class="main-content" id="home">
            <div class="content-inner">
                
                <!-- Left Column Text - Center Aligned -->
                <section class="text-section">
                    <h1 class="hero-title">
                        Empowering Milagroso Youth through <span class="highlight-underline">Community Events</span>
                    </h1>
                    <p class="hero-subtitle">A platform based in Barangay Milagroso, PH.</p>
                    <p class="hero-description">
                        Discover and register for exciting youth activities, skills workshops, 
                        leadership summits, and sports events in Milagroso. Join a vibrant community 
                        for change.
                    </p>

                    <div class="action-buttons">
                        <a href="#events" class="btn-secondary" id="btn-view-events" data-scroll="events">
                            <i class="fa-solid fa-calendar-days"></i> View Events
                        </a>
                        
                        <a href="register.php" class="btn-primary">
                            <i class="fa-solid fa-user-plus"></i> Register Now
                        </a>
                    </div>
                </section>

                <!-- Right Column Graphic Stage -->
                <section class="illustration-section">
                    <div class="hero-graphic-stage">
                        <div class="star-burst top-star">✦</div>
                        <div class="star-burst bottom-star">★</div>
                        <div class="sporty-card">
                            <img 
                                src="public/VectorCharacter .png" 
                                alt="Milagroso Sporty Youth Character" 
                                class="sporty-character-img"
                            />
                        </div>
                    </div>
                </section>
                
            </div>
        </main>

        <!-- ==========================================================================
             Events Grid Section (Static Fake Event Cards with View Details)
             ========================================================================== -->
        <section class="events-section" id="events">
            <div class="events-container">
                <div class="section-title-group">
                    <h2 class="section-title">Upcoming Community Events</h2>
                    <p class="section-subtitle">Join us in making an impact. Select an event to check details or register!</p>
                </div>

                <div class="events-grid">
                    
                    <!-- Event Card 1 -->
                    <div class="event-card">
                        <div class="event-card-image">
                            <img src="public/VectorCharacter .png" alt="Basketball Tournament">
                            <span class="event-category">Sports & Wellness</span>
                        </div>
                        <div class="event-card-body">
                            <div class="event-date">
                                <i class="fa-regular fa-calendar"></i> October 25, 2026
                            </div>
                            <h3 class="event-title">Milagroso Youth Basketball Tournament</h3>
                            <p class="event-description">Annual barangay sports league for youth empowerment, sportsmanship, and physical fitness.</p>
                            <div class="event-location">
                                <i class="fa-solid fa-location-dot"></i> Covered Court, Milagroso
                            </div>
                            <div class="event-card-actions">
                                <a href="event-details.php?id=1" class="btn-card-details" style="width: 100%;">
                                    <i class="fa-solid fa-circle-info"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Event Card 2 -->
                    <div class="event-card">
                        <div class="event-card-image">
                            <img src="public/VectorCharacter .png" alt="Coding Workshop">
                            <span class="event-category">Education & Tech</span>
                        </div>
                        <div class="event-card-body">
                            <div class="event-date">
                                <i class="fa-regular fa-calendar"></i> November 05, 2026
                            </div>
                            <h3 class="event-title">Basic Web Development Skills Workshop</h3>
                            <p class="event-description">Learn foundational HTML, CSS, and web design concepts to build your very own online portfolio.</p>
                            <div class="event-location">
                                <i class="fa-solid fa-location-dot"></i> Barangay IT Center, Milagroso
                            </div>
                            <div class="event-card-actions">
                                <a href="event-details.php?id=2" class="btn-card-details" style="width: 100%;">
                                    <i class="fa-solid fa-circle-info"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Event Card 3 -->
                    <div class="event-card">
                        <div class="event-card-image">
                            <img src="public/VectorCharacter .png" alt="Leadership Summit">
                            <span class="event-category">Leadership</span>
                        </div>
                        <div class="event-card-body">
                            <div class="event-date">
                                <i class="fa-regular fa-calendar"></i> November 18, 2026
                            </div>
                            <h3 class="event-title">Milagroso Youth Leadership Summit</h3>
                            <p class="event-description">Empowering the next generation of community change-makers through inspiring talks and teamwork activities.</p>
                            <div class="event-location">
                                <i class="fa-solid fa-location-dot"></i> Barangay Cultural Hall
                            </div>
                            <div class="event-card-actions">
                                <a href="event-details.php?id=3" class="btn-card-details" style="width: 100%;">
                                    <i class="fa-solid fa-circle-info"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ==========================================================================
             About Us Section
             ========================================================================== -->
        <section class="about-section" id="about">
            <div class="about-container">
                <div class="about-grid">
                    
                    <!-- Left Visual Stat Cards -->
                    <div class="about-visuals">
                        <div class="badge-card card-primary">
                            <div class="badge-icon"><i class="fa-solid fa-users"></i></div>
                            <div class="badge-content">
                                <h3>1,200+</h3>
                                <p>Youth Members Connected</p>
                            </div>
                        </div>

                        <div class="badge-card card-secondary">
                            <div class="badge-icon"><i class="fa-solid fa-trophy"></i></div>
                            <div class="badge-content">
                                <h3>50+</h3>
                                <p>Barangay Community Events</p>
                            </div>
                        </div>

                        <div class="badge-card card-accent">
                            <div class="badge-icon"><i class="fa-solid fa-handshake"></i></div>
                            <div class="badge-content">
                                <h3>100%</h3>
                                <p>Youth-Led Initiatives</p>
                            </div>
                        </div>
                    </div>

                    <!-- Right Text Content -->
                    <div class="about-text-content">
                        <span class="about-tag">WHO WE ARE</span>
                        <h2 class="about-title">Building a Brighter Future for Barangay Milagroso</h2>
                        <p class="about-lead">
                            The <strong>Milagroso Youth Event Portal</strong> is a centralized platform designed to bring sports, leadership programs, and creative workshops straight to young citizens.
                        </p>
                        <p class="about-description">
                            Our mission is to foster community growth, encourage active youth engagement, and provide equal opportunities for everyone in Barangay Milagroso to showcase their talents and skills.
                        </p>

                        <div class="about-pillars">
                            <div class="pillar-item">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Easy Online Event Registration</span>
                            </div>
                            <div class="pillar-item">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Verified Barangay Leadership Programs</span>
                            </div>
                            <div class="pillar-item">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Real-Time Event Updates & Announcements</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
           <?php include 'footer.html'; ?>
    </div>

    <!-- Main JavaScript -->
    <script src="JS/main.js"></script>
</body>
</html>