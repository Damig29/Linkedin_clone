<header>
    <div class="navbar">
        <div class="nav-left">
            <div class="linkedin-logo">
                <a href="">
                    <img src="images/linkedinicon.svg" alt="LinkedIn" />
                </a>
            </div>
            <div class="search-box">
                <svg aria-hidden="true" width="15px" data-prefix="far" data-icon="search" role="img"
                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"
                    class="svg-inline--fa fa-search fa-w-16 fa-7x">
                    <path fill="#00000099"
                        d="M508.5 468.9L387.1 347.5c-2.3-2.3-5.3-3.5-8.5-3.5h-13.2c31.5-36.5 50.6-84 50.6-136C416 93.1 322.9 0 208 0S0 93.1 0 208s93.1 208 208 208c52 0 99.5-19.1 136-50.6v13.2c0 3.2 1.3 6.2 3.5 8.5l121.4 121.4c4.7 4.7 12.3 4.7 17 0l22.6-22.6c4.7-4.7 4.7-12.3 0-17zM208 368c-88.4 0-160-71.6-160-160S119.6 48 208 48s160 71.6 160 160-71.6 160-160 160z"
                        class=""></path>
                </svg>
                <!-- <i class="fas fa-search"></i> -->
                <input type="text" placeholder="Search" />
            </div>
        </div>
        <div class="nav-right">
            <a href="index.php">
                <div class="nav-item<?php if (isset(
                    $current_page) && $current_page == 'index.php') echo ' active'; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" data-supported-dps="24x24"
                        fill="currentColor" class="mercado-match" width="24" height="24" focusable="false">
                        <path
                            d="M23 9v2h-2v7a3 3 0 01-3 3h-4v-6h-4v6H6a3 3 0 01-3-3v-7H1V9l11-7 5 3.18V2h3v5.09z">
                        </path>
                    </svg>
                    <!-- <i class="fas fa-home"></i> -->
                    <span>Home</span>
                </div>
            </a>
            <a href="network.php">
                <div class="nav-item<?php if (isset($current_page) && $current_page == 'network.php') echo ' active'; ?>">
                    <img src="images/people.svg" alt="">
                    <span>My Network</span>
                </div>
            </a>
            <a href="jobs.php">
                <div class="nav-item<?php if (isset($current_page) && $current_page == 'jobs.php') echo ' active'; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="18" fill="none" focusable="false"
                        class="lazy-loaded" aria-busy="false">
                        <path
                            d="M15 4V3c0-1.7-1.3-3-3-3H8C6.3 0 5 1.3 5 3v1H0v4c0 1.7 1.3 3 3 3h14c1.7 0 3-1.3 3-3V4h-5ZM7 3c0-.6.4-1 1-1h4c.6 0 1 .4 1 1v1H7V3Zm10 9c1.2 0 2.3-.5 3-1.4V15c0 1.7-1.3 3-3 3H3c-1.7 0-3-1.3-3-3v-4.4c.7.9 1.8 1.4 3 1.4h14Z"
                            fill="currentColor"></path>
                    </svg>
                    <!-- <i class="fas fa-briefcase"></i> -->
                    <span>Jobs</span>
                </div>
            </a>
            <a href="message.php">
                <div class="nav-item<?php if (isset($current_page) && $current_page == 'message.php') echo ' active'; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" data-supported-dps="24x24"
                        fill="currentColor" class="mercado-match" width="24" height="24" focusable="false">
                        <path
                            d="M16 4H8a7 7 0 000 14h4v4l8.16-5.39A6.78 6.78 0 0023 11a7 7 0 00-7-7zm-8 8.25A1.25 1.25 0 119.25 11 1.25 1.25 0 018 12.25zm4 0A1.25 1.25 0 1113.25 11 1.25 1.25 0 0112 12.25zm4 0A1.25 1.25 0 1117.25 11 1.25 1.25 0 0116 12.25z">
                        </path>
                    </svg>
                    <!-- <i class="fas fa-comment-dots"></i> -->
                    <span>Messaging</span>
                </div>
            </a>
            <a href="notification.php">
                <div class="nav-item<?php if (isset($current_page) && $current_page == 'notification.php') echo ' active'; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" data-supported-dps="24x24"
                        fill="currentColor" class="mercado-match" width="24" height="24" focusable="false">
                        <path
                            d="M22 19h-8.28a2 2 0 11-3.44 0H2v-1a4.52 4.52 0 011.17-2.83l1-1.17h15.7l1 1.17A4.42 4.42 0 0122 18zM18.21 7.44A6.27 6.27 0 0012 2a6.27 6.27 0 00-6.21 5.44L5 13h14z">
                        </path>
                    </svg>
                    <!-- <i class="fas fa-bell"></i> -->
                    <!-- <span class="notification-count">19</span> -->
                    <span>Notifications</span>
                </div>
            </a>
            <div class="profile-container nav-item">
                <img src="<?= $_SESSION['user_avatar'] ?>" alt="Profile" class="profile-icon" />
                <a href="javascript:void(0);" onclick="toggleDropdown()" class="dropbtn">
                    Me <i class="fas fa-caret-down"></i>
                </a>
                <div class="profile-dropdown">
                    <div class="Profile-item">
                        <div class="profile-head">
                            <div class="profile-contain">
                                <img src="<?= $_SESSION['user_avatar'] ?>" alt="Profile Picture" class="pic" />
                                <div class="profile-info">
                                    <p class="name"><?= $_SESSION['user_name'] ?></p>
                                    <span class="profile-bio"><?= $_SESSION['user_title'] ?></span>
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
                                <img src="images/premium.png" width="20" alt="" /><a href="">Try 1 month of
                                    Premium for NGN0</a>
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
            </div>
            <a href="" class="nav-item business-menu dropdown" id="business-link">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" data-supported-dps="24x24"
                    fill="currentColor" class="mercado-match" width="24" height="24" focusable="false">
                    <path
                        d="M3 3h4v4H3zm7 4h4V3h-4zm7-4v4h4V3zM3 14h4v-4H3zm7 0h4v-4h-4zm7 0h4v-4h-4zM3 21h4v-4H3zm7 0h4v-4h-4zm7 0h4v-4h-4z">
                    </path>
                </svg>
                <span>For Business <i class="fas fa-caret-down"></i></span>
            </a>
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
            <a href="">
                <div class="nav-item premium-link">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" viewBox="0 0 24 24"
                        id="premium-chip-v2-medium" aria-hidden="true" role="none" data-supported-dps="24x24">
                        <path
                            d="M20.01 20.01c.63-.63.99-1.48.99-2.38V6.38C21 4.51 19.49 3 17.62 3H6.38c-.9 0-1.75.36-2.38.99l16.02 16.02z"
                            fill="#e7a33e"></path>
                        <path
                            d="M3.99 3.99C3.36 4.62 3 5.48 3 6.38v11.25c0 1.87 1.51 3.38 3.38 3.38h11.25c.9 0 1.75-.36 2.38-.99L3.99 3.99z"
                            fill="#c37d16"></path>
                    </svg>
                    <span>Try Premium for NGN0</span>
                </div>
            </a>
        </div>
    </div>
</header>