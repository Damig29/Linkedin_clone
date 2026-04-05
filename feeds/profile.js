window.addEventListener("load", function () {
    setTimeout(() => {
        const loader = document.querySelector(".loader");

        const wrapper = document.querySelector("#wrapper");
        loader.style.opacity = "0";

        //wait for fade-out to finish before removing from display
        setTimeout(() => {
            loader.style.display = "none";
            wrapper.style.display = "block";

            //Trigger fade-in
            setTimeout(() => {
                wrapper.style.opacity = "1";
            }, 50);

        }, 500);
    }, 1200);
});


document.addEventListener('DOMContentLoaded', function() {
    // Toggle messaging widget
    const messagingHeader = document.querySelector('.messaging-header');
    const messagingContent = document.querySelector('.messaging-content');
    const toggleBtn = document.querySelector('.toggle-btn i');
    
    let messagingOpen = true;
    
    messagingHeader.addEventListener('click', function() {
        messagingOpen = !messagingOpen;
        
        if (messagingOpen) {
            messagingContent.style.display = 'none';
            toggleBtn.className = 'fas fa-chevron-up';
        } else {
            messagingContent.style.display = 'block';
            toggleBtn.className = 'fas fa-chevron-down';
        }
    });
    
    // Show more buttons functionality
    const showMoreButtons = document.querySelectorAll('.show-more-btn');
    
    showMoreButtons.forEach(button => {
        button.addEventListener('click', function() {
            const sectionContent = this.previousElementSibling;
            const hiddenItems = sectionContent.querySelectorAll('.hidden-item');
            
            if (hiddenItems.length > 0) {
                hiddenItems.forEach(item => {
                    item.classList.remove('hidden-item');
                });
                
                this.innerHTML = 'Show less <i class="fas fa-chevron-up"></i>';
            } else {
                const items = sectionContent.children;
                
                // Hide items after the first 2
                for (let i = 2; i < items.length; i++) {
                    items[i].classList.add('hidden-item');
                }
                
                // Update the button text based on the section
                if (this.parentElement.classList.contains('experience-section')) {
                    this.innerHTML = 'Show all experiences (4) <i class="fas fa-chevron-down"></i>';
                } else if (this.parentElement.classList.contains('skills-section')) {
                    this.innerHTML = 'Show all skills (12) <i class="fas fa-chevron-down"></i>';
                } else if (this.parentElement.classList.contains('recommendations-section')) {
                    this.innerHTML = 'Show all recommendations (3) <i class="fas fa-chevron-down"></i>';
                }
            }
        });
    });
    
    // Sticky header on scroll
    const header = document.querySelector('.header');
    let lastScrollTop = 0;
    
    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        if (scrollTop > lastScrollTop) {
            // Scrolling down
            if (scrollTop > 100) {
                header.classList.add('header-hidden');
            }
        } else {
            // Scrolling up
            header.classList.remove('header-hidden');
        }
        
        lastScrollTop = scrollTop;
    });
    
    // Add CSS for header animation
    const style = document.createElement('style');
    style.innerHTML = `
        .header-hidden {
            transform: translateY(-100%);
            transition: transform 0.3s ease-in-out;
        }
        
        .header {
            transform: translateY(0);
            transition: transform 0.3s ease-in-out;
        }
        
        .hidden-item {
            display: none;
        }
    `;
    document.head.appendChild(style);
    
    // Simulate loading more content
    function simulateLoading(button) {
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        button.disabled = true;
        
        setTimeout(() => {
            button.innerHTML = 'Show less <i class="fas fa-chevron-up"></i>';
            button.disabled = false;
        }, 1500);
    }
    
    // Add event listeners for edit buttons
    const editButtons = document.querySelectorAll('.edit-btn');
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const sectionTitle = this.closest('.section-header').querySelector('h2').textContent;
            alert(`Edit ${sectionTitle} section`);
        });
    });
    
    // Add event listeners for add buttons
    const addButtons = document.querySelectorAll('.add-btn');
    
    addButtons.forEach(button => {
        button.addEventListener('click', function() {
            const sectionTitle = this.closest('.section-header').querySelector('h2').textContent;
            alert(`Add to ${sectionTitle} section`);
        });
    });
    
    // Profile photo hover effect
    const profilePhoto = document.querySelector('.profile-photo img');
    
    profilePhoto.addEventListener('mouseenter', function() {
        this.style.opacity = '0.9';
    });
    
    profilePhoto.addEventListener('mouseleave', function() {
        this.style.opacity = '1';
    });
    
    // Follow buttons functionality
    const followButtons = document.querySelectorAll('.btn-outline:contains("Follow")');
    
    followButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (this.innerHTML.includes('Follow')) {
                this.innerHTML = '<i class="fas fa-check"></i> Following';
                this.style.backgroundColor = '#0a66c2';
                this.style.color = 'white';
                this.style.borderColor = '#0a66c2';
            } else {
                this.innerHTML = '<i class="fas fa-plus"></i> Follow';
                this.style.backgroundColor = 'white';
                this.style.color = 'rgba(0, 0, 0, 0.6)';
                this.style.borderColor = 'rgba(0, 0, 0, 0.6)';
            }
        });
    });
    
    // Polyfill for :contains selector
    jQuery.expr[':'].contains = function(a, i, m) {
        return jQuery(a).text().toUpperCase().indexOf(m[3].toUpperCase()) >= 0;
    };
});

// Simulate jQuery for the polyfill
const jQuery = {
    expr: {
        ':': {
            contains: function(element, index, match) {
                return element.textContent.toUpperCase().indexOf(match[3].toUpperCase()) >= 0;
            }
        }
    }
};


document.addEventListener('DOMContentLoaded', function() {
    // Get all connect buttons
    const connectButtons = document.querySelectorAll('.connect-btn');
    const showAllButton = document.querySelector('.show-all-btn');

    // Store timers for each person item
    const pendingTimers = new Map();
    
    // For demo purposes, we'll use 10 seconds instead of 3 minutes
    // Change this to 180000 for actual 3 minutes
    const DISAPPEAR_DELAY = 10000; // 10 seconds for demo
    
    // Add click event listeners to connect buttons
    connectButtons.forEach(button => {
        button.addEventListener('click', function() {
            handleConnectClick(this);
        });
    });

    // Add click event listener to show all button
    if (showAllButton) {
        showAllButton.addEventListener('click', function() {
            handleShowAllClick();
        });
    }

    // Handle connect button clicks
    function handleConnectClick(button) {
        const personItem = button.closest('.person-item');
        const personName = personItem.querySelector('.person-name').textContent;
        
        // Only proceed if the button is not already in pending state
        if (!button.classList.contains('pending')) {
            // Change to pending state
            button.classList.add('pending');
            
            // Create timer icon SVG
            const timerIcon = `
                <svg class="timer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            `;
            
            // Set button content with timer icon
            button.innerHTML = timerIcon + 'Pending';
            button.disabled = true;
            
            console.log(`Connection request sent to ${personName}`);
            
            // Start the timer to make the person item disappear
            const timerId = setTimeout(() => {
                // First add a disappearing class for animation
                personItem.classList.add('disappearing');
                
                // After animation completes, hide the element completely
                setTimeout(() => {
                    personItem.classList.add('hidden');
                    
                    // After hiding, remove from DOM
                    setTimeout(() => {
                        personItem.remove();
                        
                        // Check if there are no more person items
                        const remainingItems = document.querySelectorAll('.person-item:not(.hidden)');
                        if (remainingItems.length === 0) {
                            const cardContent = document.querySelector('.card-content');
                            const emptyMessage = document.createElement('div');
                            emptyMessage.className = 'empty-message';
                            emptyMessage.textContent = 'No more suggestions available';
                            emptyMessage.style.padding = '20px';
                            emptyMessage.style.textAlign = 'center';
                            emptyMessage.style.color = '#666';
                            cardContent.insertBefore(emptyMessage, document.querySelector('.show-all-container'));
                        }
                    }, 500);
                }, 500);
                
                // Remove the timer from the map
                pendingTimers.delete(personItem.id);
                
            }, DISAPPEAR_DELAY);
            
            // Store the timer ID
            if (!personItem.id) {
                personItem.id = 'person-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
            }
            pendingTimers.set(personItem.id, timerId);
        }
    }

    // Handle show all button click
    function handleShowAllClick() {
        console.log('Show all people clicked');
        // In a real application, this would navigate to a full list page
        alert('This would show all suggested connections in a real application.');
    }

    // Add hover effects for better interactivity
    connectButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            if (!this.classList.contains('pending')) {
                this.style.backgroundColor = 'rgba(112, 181, 249, 0.15)';
            }
        });

        button.addEventListener('mouseleave', function() {
            if (!this.classList.contains('pending')) {
                this.style.backgroundColor = 'transparent';
            }
        });
    });

    // Add loading state simulation
    function simulateLoading() {
        const card = document.querySelector('.suggestions-card');
        card.style.opacity = '0.7';
        card.style.pointerEvents = 'none';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.pointerEvents = 'auto';
        }, 1000);
    }

    // Optional: Add keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            const focusedElement = document.activeElement;
            if (focusedElement.classList.contains('connect-btn') || 
                focusedElement.classList.contains('show-all-btn')) {
                e.preventDefault();
                focusedElement.click();
            }
        }
    });

    // Add accessibility improvements
    connectButtons.forEach((button, index) => {
        button.setAttribute('aria-label', `Connect with person ${index + 1}`);
        button.setAttribute('tabindex', '0');
    });

    if (showAllButton) {
        showAllButton.setAttribute('aria-label', 'Show all suggested connections');
        showAllButton.setAttribute('tabindex', '0');
    }
    
    // Function to cancel a pending connection
    function cancelPendingConnection(personId) {
        if (pendingTimers.has(personId)) {
            clearTimeout(pendingTimers.get(personId));
            pendingTimers.delete(personId);
            
            const personItem = document.getElementById(personId);
            if (personItem) {
                const button = personItem.querySelector('.connect-btn');
                button.classList.remove('pending');
                button.disabled = false;
                button.innerHTML = '<span class="plus-icon">+</span>Connect';
            }
        }
    }
    
    // Optional: Add a way to cancel pending connections (for demo purposes)
    // You could add this functionality with a right-click or a small cancel button
    document.addEventListener('contextmenu', function(e) {
        const button = e.target.closest('.connect-btn');
        if (button && button.classList.contains('pending')) {
            e.preventDefault();
            const personItem = button.closest('.person-item');
            if (personItem && personItem.id) {
                cancelPendingConnection(personItem.id);
                console.log('Pending connection canceled');
            }
        }
    });
});

// Optional: Add intersection observer for animations
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe person items for scroll animations
document.addEventListener('DOMContentLoaded', function() {
    const personItems = document.querySelectorAll('.person-item');
    personItems.forEach((item, index) => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        item.style.transition = `opacity 0.3s ease ${index * 0.1}s, transform 0.3s ease ${index * 0.1}s`;
        observer.observe(item);
    });
});