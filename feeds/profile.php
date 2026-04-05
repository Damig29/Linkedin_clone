<!-- <?php
session_start();

include('../inc/connection.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit;
}

?> -->

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | LinkedIn </title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="/fontawesome-free-6.5.2-web/css/all.min.css">
</head>

<body>
    <!-- Loader Overlay -->

    <div class="loader">
        <div class="container">
            <img src="images/linkedin.svg" alt="" />
            <div class="loader-bar">
                <div class="loader-fill"></div>
            </div>
        </div>
    </div>

    <div id="wrapper">
        <!-- Header Navigation -->
        <?php
            include('inc/header.php');
        ?>

        <main class="main-content">
            <div class="container">
                <div class="content-grid">
                    <div class="main-column">
                        <!-- Profile Section -->
                        <section class="profile-section">
                            <div class="profile-background">
                                <img src="images/cover-profile.svg" alt="Background">
                                <button class="edit-background-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" id="camera-small"
                                        aria-hidden="true" role="none" data-supported-dps="16x16" fill="#0a66c2"
                                        width="16px">
                                        <path
                                            d="M10 9a2 2 0 11-2-2 2 2 0 012 2zm5-2.5V14H1V6.5A2.5 2.5 0 013.5 4h.75L5 2h6l.75 2h.75A2.5 2.5 0 0115 6.5zM11 9a3 3 0 10-3 3 3 3 0 003-3z">
                                        </path>
                                    </svg>
                                </button>
                            </div>
                            <div class="profile-content">
                                <!-- Profile Photo Section -->
                                <button class="profile-edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" id="edit-medium"
                                        aria-hidden="true" role="none" data-supported-dps="24x24" fill="currentColor"
                                        width="22px">
                                        <path
                                            d="M21.13 2.86a3 3 0 00-4.17 0l-13 13L2 22l6.19-2L21.13 7a3 3 0 000-4.16zM6.77 18.57l-1.35-1.34L16.64 6 18 7.35z">
                                        </path>
                                    </svg>
                                </button>
                                <div class="profile-photo-section">
                                    <div class="profile-photo">
                                        <img src="images/profile.jpg" alt="">
                                        <div class="frame">
                                        </div>
                                    </div>
                                    <button class="plus-btn">
                                        <svg class="plus-icon" viewBox="0 0 24 24">
                                            <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Name and Verification -->
                                <div class="name-section">
                                    <div>
                                        <h1 class="name">Ajagbe Oladipupo</h1>
                                        <span>--</span>
                                    </div>
                                    <button class="verification-btn">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16px" viewBox="0 0 16 16"
                                            id="verified-small" aria-hidden="true" role="none"
                                            data-supported-dps="16x16" fill="currentColor">
                                            <path
                                                d="M8 15l-.86-.29C3.24 13.41 1 10.62 1 7V2.49L8 0l7 2.49V7c0 3.62-2.23 6.41-6.13 7.71L8 15zM3 3.9V7c0 3.53 2.6 5.09 4.78 5.82l.23.08.23-.08C10.01 12.23 13 10.71 13 7V3.9L8 2.11 3 3.9zM9.43 5L7.01 8.02l-1.1-1.1L4.5 8.34l2.67 2.67 4.83-6H9.43z">
                                            </path>
                                        </svg>
                                        Add verification badge
                                    </button>
                                </div>
                                <!-- Location and Contact -->
                                <div class="location-section">
                                    Lagos, Lagos State, Nigeria • <a href="#" class="contact-link">Contact info</a>
                                </div>

                                <!-- Connections -->
                                <div class="connections">
                                    <a href="#" class="connections-link">3 connections</a>
                                </div>

                                <!-- Action Buttons -->
                                <div class="action-buttons">
                                    <button class="btn btn-primary">Open to</button>
                                    <button class="btn btn-outline-blue">Add profile section</button>
                                    <button class="btn btn-outline-blue">Enhance profile</button>
                                    <button class="btn btn-outline-gray">Resources</button>
                                </div>

                                <!-- Open to Work Section -->
                                <div class="open-to-work">
                                    <button class="open-to-work-edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16px" viewBox="0 0 16 16"
                                            id="edit-small" aria-hidden="true" role="none" data-supported-dps="16x16"
                                            fill="currentColor">
                                            <path
                                                d="M14.13 1.86a3 3 0 00-4.17 0l-7 7L1 15l6.19-2 6.94-7a3 3 0 000-4.16zm-8.36 9.71l-1.35-1.34L9.64 5 11 6.35z">
                                            </path>
                                        </svg>
                                    </button>
                                    <h3>Open to work</h3>
                                    <p>Web Developer, Graphic Designer, Brand Designer and User Interface Designer roles
                                    </p>
                                    <a href="#" class="show-details">Show details</a>
                                </div>
                            </div>
                        </section>

                        <!-- About Section -->
                        <section class="dashboard">
                            <div class="dashboard-container">
                                <!-- Suggested for you section -->
                                <div class="card">
                                    <div class="section-header">
                                        <h2 class="section-title">Suggested for you</h2>
                                        <div class="privacy-indicator">
                                            <svg class="eye-icon" viewBox="0 0 24 24">
                                                <path
                                                    d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z" />
                                            </svg>
                                            Private to you
                                        </div>
                                    </div>

                                    <!-- <div class="suggestions-container">
                                        <div class="suggestions-grid">
                                            <div class="suggestion-card">
                                                <div class="suggestion-header">
                                                    <div class="suggestion-icon">
                                                        <svg viewBox="0 0 24 24">
                                                            <path
                                                                d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                                        </svg>
                                                    </div>
                                                    <h3 class="suggestion-title">Which industry do you work in?</h3>
                                                </div>
                                                <p class="suggestion-description">
                                                    Members who add an industry receive up to 2.5 times as many profile
                                                    views.
                                                </p>
                                                <button class="suggestion-btn">Add industry</button>
                                            </div>

                                            <div class="suggestion-card">
                                                <div class="suggestion-header">
                                                    <div class="suggestion-icon">
                                                        <svg viewBox="0 0 24 24">
                                                            <path
                                                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm3.5 6L12 10.5 8.5 8 12 5.5 15.5 8zM12 13.5c-1.25 0-2.5-.5-2.5-1.5s1.25-1.5 2.5-1.5 2.5.5 2.5 1.5-1.25 1.5-2.5 1.5z" />
                                                        </svg>
                                                    </div>
                                                    <h3 class="suggestion-title">Add a profile photo to help others
                                                        recognize you</h3>
                                                </div>
                                                <p class="suggestion-description">
                                                    Members with a profile photo receive up to 2.3 times as many profile
                                                    views.
                                                </p>
                                                <button class="suggestion-btn">Add photo</button>
                                            </div>
                                        </div>

                                        <button class="carousel-nav prev" id="prevBtn" onclick="previousSuggestion()">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z" />
                                            </svg>
                                        </button>

                                        <button class="carousel-nav next" id="nextBtn" onclick="nextSuggestion()">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z" />
                                            </svg>
                                        </button>
                                    </div> -->
                                </div>

                                <!-- Analytics section -->
                                <div class="card">
                                    <div class="section-header">
                                        <h2 class="section-title">Analytics</h2>
                                        <div class="privacy-indicator">
                                            <svg class="eye-icon" viewBox="0 0 24 24">
                                                <path
                                                    d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z" />
                                            </svg>
                                            Private to you
                                        </div>
                                    </div>

                                    <div class="analytics-grid">
                                        <div class="analytics-item">
                                            <svg class="analytics-icon" viewBox="0 0 24 24">
                                                <path
                                                    d="M16 4c0-1.11.89-2 2-2s2 .89 2 2-.89 2-2 2-2-.89-2-2zm4 18v-6h2.5l-2.54-7.63A2.996 2.996 0 0 0 17.06 7c-.8 0-1.54.37-2.01.97l-2.05 2.58c-.26.33-.26.8 0 1.13l2.05 2.58c.47.6 1.21.97 2.01.97.83 0 1.58-.34 2.12-.89L21 22h-1zm-6 0H8v-2h2v-2H8v-2h2v-2H8V8h2V6H8V4h6v18z" />
                                            </svg>
                                            <div class="analytics-content">
                                                <h3>0 profile views</h3>
                                                <p>Update your profile to attract viewers.</p>
                                            </div>
                                        </div>

                                        <div class="analytics-item">
                                            <svg class="analytics-icon" viewBox="0 0 24 24">
                                                <path d="M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z" />
                                            </svg>
                                            <div class="analytics-content">
                                                <h3>19 post impressions</h3>
                                                <p>Check out who's engaging with your posts.</p>
                                                <div class="analytics-subtitle">Past 7 days</div>
                                            </div>
                                        </div>
                                    </div>

                                    <a href="#" class="show-all-link">
                                        Show all analytics
                                        <svg class="arrow-icon" viewBox="0 0 24 24">
                                            <path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z" />
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </section>

                        <!-- Experience Section -->
                        <section class="experience-section content-card">
                            <div class="section-header">
                                <h2>Experience</h2>
                                <div>
                                    <button class="add-btn"><i class="fas fa-plus"></i></button>
                                    <button class="edit-btn"><i class="fas fa-pencil-alt"></i></button>
                                </div>
                            </div>
                            <div class="section-content">
                                <div class="experience-item">
                                    <div class="experience-logo">
                                        <img src="https://via.placeholder.com/56" alt="Company Logo">
                                    </div>
                                    <div class="experience-details">
                                        <h3>Senior Software Engineer</h3>
                                        <p class="company-name">Tech Company · Full-time</p>
                                        <p class="date-range">Jan 2020 - Present · 3 yrs 6 mos</p>
                                        <p class="location">San Francisco, California, United States</p>
                                        <p class="description">Led the development of a React-based web application that
                                            improved user engagement by 40%. Collaborated with cross-functional teams to
                                            deliver features on time and within budget.</p>
                                        <div class="skills-used">
                                            <span>Skills: </span>
                                            <span>JavaScript · React.js · Node.js · AWS · MongoDB</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="experience-item">
                                    <div class="experience-logo">
                                        <img src="https://via.placeholder.com/56" alt="Company Logo">
                                    </div>
                                    <div class="experience-details">
                                        <h3>Software Engineer</h3>
                                        <p class="company-name">Previous Company · Full-time</p>
                                        <p class="date-range">Jun 2017 - Dec 2019 · 2 yrs 7 mos</p>
                                        <p class="location">San Francisco, California, United States</p>
                                        <p class="description">Developed and maintained web applications using
                                            JavaScript, React, and Node.js. Implemented responsive designs and optimized
                                            application performance.</p>
                                        <div class="skills-used">
                                            <span>Skills: </span>
                                            <span>JavaScript · React.js · CSS · HTML5 · Git</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button class="show-more-btn">Show all experiences (4) <i
                                    class="fas fa-chevron-down"></i></button>
                        </section>

                        <!-- Education Section -->
                        <section class="education-section content-card">
                            <div class="section-header">
                                <h2>Education</h2>
                                <div>
                                    <button class="add-btn"><i class="fas fa-plus"></i></button>
                                    <button class="edit-btn"><i class="fas fa-pencil-alt"></i></button>
                                </div>
                            </div>
                            <div class="section-content">
                                <div class="education-item">
                                    <div class="education-logo">
                                        <img src="https://via.placeholder.com/56" alt="University Logo">
                                    </div>
                                    <div class="education-details">
                                        <h3>University of California, Berkeley</h3>
                                        <p class="degree">Bachelor of Science - BS, Computer Science</p>
                                        <p class="date-range">2013 - 2017</p>
                                        <p class="activities">Activities and societies: Computer Science Club, Hackathon
                                            Team</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Skills Section -->
                        <section class="skills-section content-card">
                            <div class="section-header">
                                <h2>Skills</h2>
                                <div>
                                    <button class="add-btn"><i class="fas fa-plus"></i></button>
                                    <button class="edit-btn"><i class="fas fa-pencil-alt"></i></button>
                                </div>
                            </div>
                            <div class="section-content">
                                <div class="skill-item">
                                    <h3>JavaScript</h3>
                                    <p class="endorsements">
                                        <i class="fas fa-check-circle"></i> Endorsed by 15 colleagues
                                    </p>
                                </div>
                                <div class="skill-item">
                                    <h3>React.js</h3>
                                    <p class="endorsements">
                                        <i class="fas fa-check-circle"></i> Endorsed by 12 colleagues
                                    </p>
                                </div>
                                <div class="skill-item">
                                    <h3>Node.js</h3>
                                    <p class="endorsements">
                                        <i class="fas fa-check-circle"></i> Endorsed by 10 colleagues
                                    </p>
                                </div>
                                <div class="skill-item">
                                    <h3>HTML5</h3>
                                    <p class="endorsements">
                                        <i class="fas fa-check-circle"></i> Endorsed by 8 colleagues
                                    </p>
                                </div>
                                <div class="skill-item">
                                    <h3>CSS3</h3>
                                    <p class="endorsements">
                                        <i class="fas fa-check-circle"></i> Endorsed by 8 colleagues
                                    </p>
                                </div>
                            </div>
                            <button class="show-more-btn">Show all skills (12) <i
                                    class="fas fa-chevron-down"></i></button>
                        </section>

                        <!-- Recommendations Section -->
                        <section class="recommendations-section content-card">
                            <div class="section-header">
                                <h2>Recommendations</h2>
                                <button class="add-btn"><i class="fas fa-plus"></i> Request a recommendation</button>
                            </div>
                            <div class="section-content">
                                <h3>Received (3)</h3>
                                <div class="recommendation-item">
                                    <div class="recommender-photo">
                                        <img src="https://via.placeholder.com/56" alt="Recommender Photo">
                                    </div>
                                    <div class="recommendation-details">
                                        <h4>Jane Smith</h4>
                                        <p class="recommender-title">Engineering Manager at Tech Company</p>
                                        <p class="recommendation-date">April 10, 2022</p>
                                        <p class="recommendation-text">John is an exceptional software engineer who
                                            consistently delivers high-quality code. His expertise in React and Node.js
                                            has been invaluable to our team. He's also a great team player who's always
                                            willing to help others.</p>
                                    </div>
                                </div>
                            </div>
                            <button class="show-more-btn">Show all recommendations (3) <i
                                    class="fas fa-chevron-down"></i></button>
                        </section>
                    </div>

                    <div class="sidebar">
                        <!-- Profile Completion -->
                        <section class="profile-completion sidebar-card">
                            <div class="profile-section-header">
                                <div class="language">
                                    <div>
                                        <h2>Profile Language</h2>
                                        <span>English</span>
                                    </div>
                                    <div class="edit">
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" id="edit-medium"
                                                aria-hidden="true" role="none" data-supported-dps="24x24"
                                                fill="currentColor" width="22px">
                                                <path
                                                    d="M21.13 2.86a3 3 0 00-4.17 0l-13 13L2 22l6.19-2L21.13 7a3 3 0 000-4.16zM6.77 18.57l-1.35-1.34L16.64 6 18 7.35z">
                                                </path>
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                                <hr>
                                <div class="profile-link">
                                    <div>
                                        <h2>Public profile & URL</h2>
                                        <span>www.linkedin.com/in/ajagbe-oladipupo-745368264</span>
                                    </div>
                                    <div class="edit">
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" id="edit-medium"
                                                aria-hidden="true" role="none" data-supported-dps="24x24"
                                                fill="currentColor" width="22px">
                                                <path
                                                    d="M21.13 2.86a3 3 0 00-4.17 0l-13 13L2 22l6.19-2L21.13 7a3 3 0 000-4.16zM6.77 18.57l-1.35-1.34L16.64 6 18 7.35z">
                                                </path>
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Ads -->
                        <section class="ads sidebar-card">
                            <div class="ads-section-header">
                                <a href="">
                                    Ad
                                    <svg viewBox="0 0 16 16" width="16" height="16" xmlns="http://www.w3.org/2000/svg">
                                        <g>
                                            <g>
                                                <path
                                                    d="M3,9.5A1.5,1.5,0,1,1,4.5,8,1.5,1.5,0,0,1,3,9.5ZM11.5,8A1.5,1.5,0,1,0,13,6.5,1.5,1.5,0,0,0,11.5,8Zm-5,0A1.5,1.5,0,1,0,8,6.5,1.5,1.5,0,0,0,6.5,8Z">
                                                </path>
                                            </g>
                                        </g>
                                    </svg>
                                </a>
                            </div>
                            <div class="ads-section-content">
                                <p>Ajagbe, here's a 1-month free trial of LinkedIn Premium</p>
                                <div class="premium-link">
                                    <a href="">
                                        <img src="images/premium5082.jpg" alt="">
                                    </a>
                                </div>
                                <span>Job search smarter with Premium</span>
                                <button type="sumbit">Try for free</button>
                            </div>
                        </section>

                        <!-- People Also Viewed -->
                        <section class="people-viewed sidebar-card">
                            <div class="viewerws-section-header">
                                <p>Who your viewers also viewed</p>
                                <div class="privacy-indicator-viewed">
                                    <svg class="eye" viewBox="0 0 24 24" width="15px">
                                        <path
                                            d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z" />
                                    </svg>
                                    Private to you
                                </div>
                            </div>
                            <ul class="people-list">
                                <li class="person-item">
                                    <img src="images/profile.jpg" alt="Person" class="person-photo">
                                    <div class="person-info">
                                        <div class="info-header">
                                            <h3>Sarah Johnson</h3><span class="viewed">· 2rd+</span>
                                        </div>
                                        <p>Senior Frontend Developer at Tech Company</p>
                                        <button class="btn btn-sm btn-outline">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                id="connect-small" aria-hidden="true" role="none"
                                                data-supported-dps="16x16" fill="currentColor">
                                                <path
                                                    d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                </path>
                                            </svg>
                                            Connect
                                        </button>
                                    </div>
                                </li>
                                <hr>
                                <li class="person-item">
                                    <img src="images/profile.jpg" alt="Person" class="person-photo">
                                    <div class="person-info">
                                        <h3>Michael Brown</h3>
                                        <p>Full Stack Developer at Startup Inc.</p>
                                        <button class="btn btn-sm btn-outline">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                id="connect-small" aria-hidden="true" role="none"
                                                data-supported-dps="16x16" fill="currentColor">
                                                <path
                                                    d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                </path>
                                            </svg>
                                            Connect
                                        </button>
                                    </div>
                                </li>
                                <hr>
                                <li class="unlock-item">
                                    <img src="images/key.svg" alt="" width="40" height="40">
                                    <div class="unlock-info">
                                        <p class="unlock-header">Unlock the full list</p>
                                        <p class="key-note">See who else is often viewed alongside you</p>
                                        <button type="submit">Try Premium for NGN0</button>
                                        <p class="trial-note">
                                            1-month free trial with 24/7 support. We’ll remind you 7 days before your
                                            trial ends.
                                        </p>
                                    </div>
                                </li>
                                <hr>
                                <li class="person-item locked-item blur">
                                    <img src="images/profile.jpg" alt="Person" class="person-photo">
                                    <div class="person-info">
                                        <h3>Emily Davis</h3>
                                        <p>UX Designer at Design Studio</p>
                                        <button class="btn btn-sm btn-outline">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                id="connect-small" aria-hidden="true" role="none"
                                                data-supported-dps="16x16" fill="currentColor">
                                                <path
                                                    d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                </path>
                                            </svg>
                                            Follow
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </section>

                        <!-- People You may Know -->
                        <section class="connect sidebar-card">
                            <div class="suggestions-card">
                                <div class="card-header">
                                    <h2 class="card-title">People you may know</h2>
                                </div>
                                <div class="card-content">
                                    <div class="person-item">
                                        <div class="avatar-container">
                                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=48&h=48&fit=crop&crop=face"
                                                alt="Abdulmalik Amzat" class="avatar">
                                        </div>
                                        <div class="person-info">
                                            <div class="person-details">
                                                <div class="name-container">
                                                    <h3 class="person-name">Abdulmalik Amzat</h3>
                                                    <svg class="checkmark" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                                <p class="person-title">Building something that would fascinate Charles
                                                    Babbage | I..
                                                </p>
                                            </div>
                                            <button class="connect-btn">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                    id="connect-small" aria-hidden="true" role="none"
                                                    data-supported-dps="16x16" fill="currentColor">
                                                    <path
                                                        d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                    </path>
                                                </svg>
                                                Connect
                                            </button>
                                        </div>
                                    </div>

                                    <div class="person-item">
                                        <div class="avatar-container">
                                            <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=48&h=48&fit=crop&crop=face"
                                                alt="Ibrahim Nasir" class="avatar">
                                        </div>
                                        <div class="person-info">
                                            <div class="person-details">
                                                <div class="name-container">
                                                    <h3 class="person-name">Ibrahim Nasir</h3>
                                                </div>
                                                <p class="person-title">--</p>
                                            </div>
                                            <button class="connect-btn">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                    id="connect-small" aria-hidden="true" role="none"
                                                    data-supported-dps="16x16" fill="currentColor">
                                                    <path
                                                        d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                    </path>
                                                </svg>
                                                Connect
                                            </button>
                                        </div>
                                    </div>

                                    <div class="person-item">
                                        <div class="avatar-container">
                                            <img src="https://images.unsplash.com/photo-1519244703995-f4e0f30006d5?w=48&h=48&fit=crop&crop=face"
                                                alt="Damilare Ogunlana" class="avatar">
                                        </div>
                                        <div class="person-info">
                                            <div class="person-details">
                                                <div class="name-container">
                                                    <h3 class="person-name">Damilare Ogunlana</h3>
                                                    <span class="linkedin-badge">in</span>
                                                </div>
                                                <p class="person-title">Network Engineer | Cybersecurity Analyst |...
                                                </p>
                                            </div>
                                            <button class="connect-btn">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                    id="connect-small" aria-hidden="true" role="none"
                                                    data-supported-dps="16x16" fill="currentColor">
                                                    <path
                                                        d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                    </path>
                                                </svg>
                                                Connect
                                            </button>
                                        </div>
                                    </div>

                                    <div class="person-item">
                                        <div class="avatar-container">
                                            <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?w=48&h=48&fit=crop&crop=face"
                                                alt="UCHE UDEH" class="avatar">
                                        </div>
                                        <div class="person-info">
                                            <div class="person-details">
                                                <div class="name-container">
                                                    <h3 class="person-name">UCHE UDEH</h3>
                                                    <svg class="checkmark" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                    <svg class="shield" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                                <p class="person-title">🔥 Digital Marketer B2B / B2C SaaS Writer | SEO
                                                    Content...</p>
                                            </div>
                                            <button class="connect-btn">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                    id="connect-small" aria-hidden="true" role="none"
                                                    data-supported-dps="16x16" fill="currentColor">
                                                    <path
                                                        d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                    </path>
                                                </svg>
                                                Connect
                                            </button>
                                        </div>
                                    </div>

                                    <div class="person-item">
                                        <div class="avatar-container">
                                            <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=48&h=48&fit=crop&crop=face"
                                                alt="Bruno Moreira" class="avatar">
                                        </div>
                                        <div class="person-info">
                                            <div class="person-details">
                                                <div class="name-container">
                                                    <h3 class="person-name">Bruno Moreira</h3>
                                                </div>
                                                <p class="person-title">Concept Art & Ilustração | Animador 2D</p>
                                            </div>
                                            <button class="connect-btn">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" viewBox="0 0 16 16"
                                                    id="connect-small" aria-hidden="true" role="none"
                                                    data-supported-dps="16x16" fill="currentColor">
                                                    <path
                                                        d="M9 4a3 3 0 11-3-3 3 3 0 013 3zM6.75 8h-1.5A2.25 2.25 0 003 10.25V15h6v-4.75A2.25 2.25 0 006.75 8zM13 8V6h-1v2h-2v1h2v2h1V9h2V8z">
                                                    </path>
                                                </svg>
                                                Connect
                                            </button>
                                        </div>
                                    </div>

                                    <div class="show-all-container">
                                        <button class="show-all-btn">Show all</button>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </main>

        <!-- Messaging Widget -->
        <div class="messaging-widget">
            <div class="messaging-header">
                <div class="messaging-title">
                    <img src="images/profile.jpg" alt="">
                    <span>Messaging</span>
                </div>
                <div class="messaging-actions">
                    <button><i class="fas fa-ellipsis-h"></i></button>
                    <button><i class="fas fa-edit"></i></button>
                    <button class="toggle-btn"><i class="fas fa-chevron-up"></i></button>
                </div>
            </div>
            <div class="messaging-content">
                <div class="search-messages">
                    <input type="text" placeholder="Search messages">
                </div>
                <div class="message-list">
                    <div class="message-item unread">
                        <img src="images/profile.jpg" alt="Contact" class="contact-photo">
                        <div class="message-info">
                            <div class="message-header">
                                <h3>Sarah Johnson</h3>
                                <span class="message-time">2h</span>
                            </div>
                            <p class="message-preview">Hey John, I wanted to discuss the project...</p>
                        </div>
                    </div>
                    <div class="message-item">
                        <img src="images/profile.jpg" alt="Contact" class="contact-photo">
                        <div class="message-info">
                            <div class="message-header">
                                <h3>Michael Brown</h3>
                                <span class="message-time">1d</span>
                            </div>
                            <p class="message-preview">Thanks for your help with the code review!</p>
                        </div>
                    </div>
                    <div class="message-item">
                        <img src="images/profile.jpg" alt="Contact" class="contact-photo">
                        <div class="message-info">
                            <div class="message-header">
                                <h3>Emily Davis</h3>
                                <span class="message-time">3d</span>
                            </div>
                            <p class="message-preview">Let's catch up next week!</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>