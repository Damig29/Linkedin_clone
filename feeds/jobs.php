<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jobs | LinkedIn</title>
    <link rel="stylesheet" href="../fontawesome-free-6.5.2-web/css/all.min.css">
    <link rel="icon" href="https://static.licdn.com/aero-v1/sc/h/al2o9zrvru7skd8hech3p_ybat">
    <link rel="stylesheet" href="jobs.css">
</head>

<body>

    <!-- Header Navigation -->
    <header class="header jobs-header">
        <div class="header-container">
            <div class="header-left">
                <a href="#" class="linkedin-logo">
                    <i class="fa-brands fa-linkedin"></i>
                </a>
                <div class="jobs-search-bar">
                    <div class="search-input-wrapper">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" placeholder="Title, skill, or company">
                    </div>
                    <div class="search-input-wrapper">
                        <i class="fa-solid fa-location-dot"></i>
                        <input type="text" placeholder="City, state, or zip code">
                    </div>
                </div>
            </div>
            <nav class="header-right">
                <a href="#" class="nav-item">
                    <!-- <i class="fa-solid fa-house"></i> -->
                    <img src="images/home.svg" alt="">
                    <span>Home</span>
                </a>
                <a href="network.php" class="nav-item">
                    <img src="images/people.svg" alt="">
                    <!-- <i class="fa-solid fa-user-group"></i> -->
                    <span>My Network</span>
                </a>
                <a href="#" class="nav-item active">
                    <img src="images/job.svg" alt="">
                    <!-- <i class="fa-solid fa-briefcase"></i> -->
                    <span>Jobs</span>
                </a>
                <a href="#" class="nav-item">
                    <img src="images/message.svg" alt="">
                    <!-- <i class="fa-solid fa-comment-dots"></i> -->
                    <span>Messaging</span>
                </a>
                <a href="#" class="nav-item">
                    <img src="images/bellicon.svg" alt="">
                    <!-- <i class="fa-solid fa-bell"></i> -->
                    <span>Notifications</span>
                </a>
                <a href="#" class="nav-item dropdown profile-container" id="profile-link">
                    <img src="images/profile.jpg" alt="user" class="nav-profile-pic profile-icon">
                    <span>Me <i class="fa-solid fa-caret-down"></i></span>
                </a>
                <div class="nav-divider"></div>
                <!-- For Business Dropdown Wrapper -->
                <div class="nav-item-wrapper">
                    <a href="#" class="nav-item dropdown" id="business-link">
                        <img src="images/squares.svg" alt="">
                        <!-- <i class="fa-solid fa-grip"></i> -->
                        <span>For Business <i class="fa-solid fa-caret-down"></i></span>
                    </a>
                    <!-- The Dropdown Menu -->
                    <div class="business-dropdown" id="business-dropdown">
                        <div class="business-dropdown-content">
                            <div class="dropdown-column apps-column">
                                <h3>My Apps</h3>
                                <a href="#" class="app-item">
                                    <i class="fa-solid fa-compass"></i> Find Leads
                                </a>
                                <a href="#" class="app-item">
                                    <i class="fa-solid fa-users"></i> Groups
                                </a>
                                <h4>Talent</h4>
                                <a href="#" class="app-item">
                                    <i class="fa-solid fa-chart-simple"></i> Talent Insights
                                </a>
                                <a href="#" class="app-item">
                                    <i class="fa-solid fa-file-lines"></i> Post a job
                                </a>
                                <h4>Sales</h4>
                                <a href="#" class="app-item">
                                    <i class="fa-solid fa-check-to-slot"></i> Services Marketplace
                                </a>
                                <h4>Marketing</h4>
                                <a href="#" class="app-item">
                                    <i class="fa-solid fa-bullseye"></i> Advertise
                                </a>
                            </div>
                            <div class="dropdown-column explore-column">
                                <h3>Explore more for business</h3>
                                <a href="#" class="explore-item">
                                    <h4>Hire on LinkedIn</h4>
                                    <p>Find, attract and recruit talent</p>
                                </a>
                                <a href="#" class="explore-item">
                                    <h4>Sell with LinkedIn</h4>
                                    <p>Unlock sales opportunities</p>
                                </a>
                                <a href="#" class="explore-item">
                                    <h4>Post a job with AI</h4>
                                    <p>Let AI help shortlist applicants</p>
                                </a>
                                <a href="#" class="explore-item">
                                    <h4>Advertise on LinkedIn</h4>
                                    <p>Acquire customers and grow your business</p>
                                </a>
                                <a href="#" class="explore-item">
                                    <h4>Get started with Premium</h4>
                                    <p>Expand and leverage your network</p>
                                </a>
                                <a href="#" class="explore-item">
                                    <h4>Learn with LinkedIn</h4>
                                    <p>Courses to develop your employees</p>
                                </a>
                                <a href="#" class="explore-item">
                                    <h4>Admin Center</h4>
                                    <p>Manage billing and account details</p>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="#" class="nav-item nav-premium">
                    <img src="images/premium.png" width="20px" alt="">
                    Try Premium for NGN0
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container jobs-layout">
        <!-- Left Sidebar -->
        <aside class="left-sidebar">
            <div class="card profile-card">
                <div class="profile-bg"></div>
                <div class="profile-info">
                    <div class="profile-pic-wrapper">
                        <img src="images/profile.jpg" alt="Ajagbe Oladipupo" class="profile-pic">
                    </div>
                    <p class="name">Ajagbe Oladipupo</p>
                    <p class="location">Lagos, Lagos State</p>
                    <p class="school"><i class="fa-solid fa-building-columns"></i> GlobalTech World Institute</p>
                </div>
            </div>
            <div class="card jobs-nav-card">
                <ul>
                    <li><a href="#"><i class="fa-solid fa-list"></i> Preferences</a></li>
                    <li><a href="#"><i class="fa-solid fa-bookmark"></i> My jobs</a></li>
                    <li><a href="#"><img src="images/premium.png" alt="" width="20px"> My Career Insights</a></li>
                    <li class="post-job-link"><a href="#"><i class="fa-solid fa-pen-to-square"></i> Post a free job</a></li>
                </ul>
            </div>
            
            <footer class="sidebar-footer">
                <a href="#">About</a>
                <a href="#">Accessibility</a>
                <a href="#">Help Center</a>
                <a href="#">Privacy & Terms <i class="fa-solid fa-caret-down"></i></a>
                <a href="#">Ad Choices</a>
                <a href="#">Advertising</a>
                <a href="#">Business Services <i class="fa-solid fa-caret-down"></i></a>
                <a href="#">Get the LinkedIn app</a>
                <a href="#">More</a>
                <p class="copyright">
                    <span class="linkedin-text-logo">Linked<i class="fa-brands fa-linkedin"></i></span>
                    LinkedIn Corporation © 2025
                </p>
            </footer>
        </aside>

        <!-- Center Content -->
        <section class="main-content">
            <div class="card job-search-prompt-card">
                <div class="prompt-text">
                    <h3>Ajagbe, are you looking for a new job?</h3>
                    <p>Add your preferences to find relevant jobs and get notified about new open roles.</p>
                    <div class="prompt-buttons">
                        <button class="btn-primary">Actively looking</button>
                        <button class="btn-secondary">Casually browsing</button>
                    </div>
                </div>
                <img src="images/causual-browsing.svg" alt="Job search illustration" class="prompt-image">
                <button class="card-close-btn">×</button>
            </div>

            <div class="card job-picks-card">
                <div class="card-header">
                    <h3>Top job picks for you</h3>
                    <p>Based on your profile, preferences, and activity like applies, searches, and saves</p>
                </div>
                <ul class="job-listing">
                    <li class="job-listing-item">
                        <img src="images/getbusha_logo.jpg" alt="AVID Service Hub" class="job-logo">
                        <div class="job-details">
                            <h4>Senior Creative Designer</h4>
                            <p>AVID Service Hub · Lagos State, Nigeria (Remote)</p>
                            <p class="job-meta-tag green"><i class="fa-solid fa-circle-check"></i> Actively reviewing
                                applicants</p>
                            <p class="job-meta-tag">Promoted · <i class="fa-brands fa-linkedin"></i> Easy Apply</p>
                        </div>
                        <button class="card-close-btn">×</button>
                    </li>
                    <li class="job-listing-item">
                        <img src="images/1750442808442.jpg" alt="RocketDevs" class="job-logo">
                        <div class="job-details">
                            <h4>Full Stack Developer</h4>
                            <p>RocketDevs · Lagos, Lagos State, Nigeria (Remote)</p>
                            <p class="job-meta-tag">Promoted</p>
                        </div>
                        <button class="card-close-btn">×</button>
                    </li>
                    <li class="job-listing-item">
                        <img src="images/1687539369289.jpg" alt="Elite Software Automation" class="job-logo">
                        <div class="job-details">
                            <h4>Software Design Engineer <i class="fa-solid fa-circle-check" title="Verified"></i></h4>
                            <p>Elite Software Automation · Nigeria (Remote) · $50K/yr - $100K/yr</p>
                            <p class="job-meta-tag">Promoted</p>
                        </div>
                        <button class="card-close-btn">×</button>
                    </li>
                </ul>
                <div class="card-footer">
                    <a href="#">Show all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="card verify-prompt-card">
                <div class="prompt-text">
                    <h3>Verify to stand out in your job search</h3>
                    <p>Verified members get 80% more profile views on average.</p>
                    <button class="btn-primary"><i class="fa-solid fa-circle-check"></i> Verify now</button>
                </div>
                <img src="images/verify-members.svg" alt="Verification illustration" class="prompt-image">
                <button class="card-close-btn">×</button>
            </div>


            <!-- Center Content -->
            <section class="main-content">
                <div class="card suggested-searches-card">
                    <div class="card-header">
                        <h3>Suggested job searches</h3>
                    </div>
                    <div class="search-tags">
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> remote</a>
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> Full Stack
                            Engineer</a>
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> Javascript
                            Developer</a>
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> Back End
                            Developer</a>
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> Mobile Engineer</a>
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> Mobile Application
                            Developer</a>
                        <a href="#" class="search-tag"><i class="fa-solid fa-magnifying-glass"></i> Frontend
                            Developer</a>
                    </div>
                    <button class="card-close-btn">×</button>
                </div>

                <div class="card premium-card">
                    <div class="premium-header">
                        <span class="premium-label"><i class="fa-solid fa-square-poll-vertical"></i> PREMIUM</span>
                        <h3>Jobs where you'd be a top applicant</h3>
                        <p>Based on your chances of hearing back</p>
                    </div>
                    <div class="stand-out-section">
                        <h4>Stand out to recruiters with jobs personalized for you</h4>
                        <div class="premium-visuals">
                            <i class="fa-solid fa-circle-user"></i>
                            <div class="member-photos">
                                <img src="images/profile.jpg" alt="member 1">
                                <img src="images/profile.jpg" alt="member 2">
                                <img src="images/profile.jpg" alt="member 3">
                            </div>
                            <span>Millions of members use Premium</span>
                        </div>
                        <button class="btn-premium-cta">Try Premium for NGN0</button>
                        <p class="trial-info">1-month free with 24/7 support. Cancel anytime. We'll remind you 7 days
                            before your trial ends.</p>
                    </div>
                    <ul class="job-listing">
                        <li class="job-listing-item">
                            <img src="images/1687539369289.jpg" alt="RocketDevs" class="job-logo">
                            <div class="job-details">
                                <h4>Full Stack Developer</h4>
                                <p>RocketDevs · Lagos State, Nigeria (Remote)</p>
                                <p class="job-meta-tag">2 days ago</p>
                            </div>
                            <button class="card-close-btn">×</button>
                        </li>
                        <li class="job-listing-item">
                            <div class="job-logo-placeholder">L</div>
                            <div class="job-details">
                                <h4>Junior Frontend Developer</h4>
                                <p>Loubby AI · Nigeria (Remote)</p>
                                <p class="job-meta-tag">1 week ago</p>
                            </div>
                            <button class="card-close-btn">×</button>
                        </li>
                    </ul>
                    <div class="card-footer">
                        <a href="#">Show all <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>

            </section>
        </section>
        </section>
    </main>

    <div class="profile-dropdown">
        <div class="Profile-item">
            <div class="profile-head">
                <div class="profile-contain">
                    <img src="images/profile.jpg" alt="Profile Picture" class="pic" />
                    <div class="profile-info">
                        <p class="name">Ajagbe Oladipupo</p>
                        <span class="profile-bio">--</span>
                    </div>
                </div>
                <div class="profile-buttons">
                    <button class="view">View Profile</button>
                    <button class="verify">Verify</button>
                </div>
            </div>
            <div class="account">
                <h4>Account</h4>
                <p>
                    <img src="images/premium.png" width="24" alt="" /><a href="">Try 1 month of Premium for NGN0</a>
                </p>
                <ul>
                    <li>
                        <a class="profile-link" href="">Setting & Privacy</a>
                    </li>
                    <li><a class="profile-link" href="">Help</a></li>
                    <li><a class="profile-link" href="">Language</a></li>
                </ul>
            </div>
            <div class="manage">
                <h4>Manage</h4>
                <ul>
                    <li>
                        <a class="profile-link" href="">Post & Activities</a>
                    </li>
                    <li>
                        <a class="profile-link" href="">Job Posting Account</a>
                    </li>
                </ul>
            </div>
            <div class="logout">
                <a class="profile-link" href="logout.php">Sign Out</a>
            </div>
        </div>
    </div>

    <script>
        // Add your JavaScript code here
        document.addEventListener('DOMContentLoaded', () => {

            // --- Reusable logic for closing cards ---
            const closeButtons = document.querySelectorAll('.card-close-btn');

            closeButtons.forEach(button => {
                button.addEventListener('click', (event) => {
                    // Find the closest parent card and hide it
                    const card = event.target.closest('.card');
                    if (card) {
                        card.style.display = 'none';
                    }
                });
            });

            // NOTE: The "For Business" dropdown logic from the previous step
            // would still be here in a real application, as the header is persistent.
            // For this demonstration, we focus on the new functionality.

        });

        // Profile dropdown functionality
        function toggleDropdown() {
            const dropdown = document.querySelector(".profile-dropdown");
            dropdown.classList.toggle("show");
        }

        document.getElementById('profile-link').addEventListener('click', function(e) {
            e.preventDefault();
            toggleDropdown();
        });

        window.onclick = function(event) {
            if (!event.target.matches('.profile-icon') && !event.target.matches('.profile-link') && !event.target.matches('.dropbtn')) {
                const dropdowns = document.getElementsByClassName("profile-dropdown");
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains("show")) {
                        openDropdown.classList.remove("show");
                    }
                }
            }
        };
    </script>

</body>

</html>