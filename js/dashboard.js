// Dashboard JavaScript

// Mobile sidebar toggle
const createMobileToggle = () => {
    if (window.innerWidth <= 992) {
        // Check if toggle button already exists
        if (!document.querySelector('.mobile-toggle')) {
            const toggle = document.createElement('button');
            toggle.className = 'mobile-toggle';
            toggle.innerHTML = '<i class="fas fa-bars"></i>';
            toggle.style.cssText = `
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 1001;
                background: #e74c3c;
                color: white;
                border: none;
                width: 40px;
                height: 40px;
                border-radius: 8px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.2rem;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            `;
            
            document.body.appendChild(toggle);
            
            toggle.addEventListener('click', () => {
                const sidebar = document.querySelector('.sidebar');
                sidebar.classList.toggle('active');
            });
            
            // Close sidebar when clicking outside
            document.addEventListener('click', (e) => {
                const sidebar = document.querySelector('.sidebar');
                const toggle = document.querySelector('.mobile-toggle');
                
                if (sidebar.classList.contains('active') && 
                    !sidebar.contains(e.target) && 
                    !toggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            });
        }
    } else {
        // Remove mobile toggle on larger screens
        const toggle = document.querySelector('.mobile-toggle');
        if (toggle) {
            toggle.remove();
        }
    }
};

// Dropdown functionality for sidebar items
const initDropdowns = () => {
    const dropdownItems = document.querySelectorAll('.nav-item.has-dropdown');
    
    dropdownItems.forEach(item => {
        item.addEventListener('click', (e) => {
            e.preventDefault();
            const icon = item.querySelector('.dropdown-icon');
            
            // Toggle rotation
            if (icon.style.transform === 'rotate(180deg)') {
                icon.style.transform = 'rotate(0deg)';
            } else {
                icon.style.transform = 'rotate(180deg)';
            }
            
            // Here you would typically show/hide submenu items
            // For now, just toggle the icon
        });
    });
};

// Animate stat cards on page load
const animateStats = () => {
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 50);
    });
};

// Search functionality
const initSearch = () => {
    const searchInput = document.querySelector('.search-box input');
    
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            // Add your search logic here
            console.log('Searching for:', searchTerm);
        });
    }
};

// Notification icon click
const initNotifications = () => {
    const notificationIcon = document.querySelector('.notification-icon');
    
    if (notificationIcon) {
        notificationIcon.addEventListener('click', () => {
            // Add notification panel logic here
            alert('Notifications panel would open here');
        });
    }
};

// User profile dropdown
const initUserProfile = () => {
    const userProfile = document.querySelector('.user-profile');
    
    if (userProfile) {
        userProfile.addEventListener('click', () => {
            // Add user menu logic here
            console.log('User profile clicked');
        });
    }
};

// Update activity time (e.g., "2 minutes ago" updates)
const updateActivityTimes = () => {
    const activityTimes = document.querySelectorAll('.activity-time');
    
    // This would typically update based on actual timestamps
    // For now, it's just a placeholder function
    activityTimes.forEach(time => {
        // Update logic here
    });
};

// Quick action button handlers
const initQuickActions = () => {
    const actionButtons = document.querySelectorAll('.action-btn');
    
    actionButtons.forEach(button => {
        button.addEventListener('click', () => {
            const actionName = button.querySelector('span').textContent;
            console.log('Action clicked:', actionName);
            // Add your action handlers here
            
            // Example: Show a toast notification
            showToast(`${actionName} clicked!`);
        });
    });
};

// Simple toast notification
const showToast = (message) => {
    // Check if toast container exists
    let toastContainer = document.querySelector('.toast-container');
    
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        toastContainer.style.cssText = `
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 9999;
        `;
        document.body.appendChild(toastContainer);
    }
    
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    toast.style.cssText = `
        background: #2c3e50;
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        animation: slideInRight 0.3s ease;
    `;
    
    toastContainer.appendChild(toast);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
};

// Add CSS animations
const addAnimations = () => {
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .sidebar.active {
            transform: translateX(0) !important;
        }
    `;
    document.head.appendChild(style);
};

// Initialize everything when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    createMobileToggle();
    initDropdowns();
    animateStats();
    initSearch();
    initNotifications();
    initUserProfile();
    initQuickActions();
    addAnimations();
    
    // Update activity times every minute
    setInterval(updateActivityTimes, 60000);
});

// Handle window resize
window.addEventListener('resize', () => {
    createMobileToggle();
});

// Auto-save functionality (if needed)
let autoSaveTimer;
const autoSave = () => {
    clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(() => {
        console.log('Auto-saving...');
        // Add auto-save logic here
    }, 2000);
};

// Export functions if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        showToast,
        animateStats
    };
}
