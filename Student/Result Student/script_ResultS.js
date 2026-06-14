// script_ResultS.js

// Search functionality
document.getElementById('searchInput').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const electionContainers = document.querySelectorAll('.results-container');
    
    electionContainers.forEach(container => {
        const title = container.getAttribute('data-title');
        if (title.includes(searchTerm)) {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    });
});

// Category filter change handler
document.getElementById('categoryFilter').addEventListener('change', function() {
    const categoryId = this.value;
    const organizationContainer = document.getElementById('organizationFilterContainer');
    const organizationFilter = document.getElementById('organizationFilter');
    const resultsContainers = document.querySelectorAll('.results-container');
    
    // Show/hide organization filter based on category selection
    if (categoryId === '2' || categoryId === '3') { // AO or CBAA
        organizationContainer.style.display = 'block';
        
        // Populate organization dropdown
        organizationFilter.innerHTML = '<option value="all">All Organizations</option>';
        
        if (organizationsByCategory[categoryId]) {
            organizationsByCategory[categoryId].forEach(org => {
                organizationFilter.innerHTML += `<option value="${org.organization_ID}">${org.organizationName}</option>`;
            });
        }
    } else {
        organizationContainer.style.display = 'none';
        organizationFilter.value = 'all';
    }
    
    // Filter results
    filterResults();
});

// Organization filter change handler
document.getElementById('organizationFilter').addEventListener('change', function() {
    filterResults();
});

function filterResults() {
    const categoryId = document.getElementById('categoryFilter').value;
    const organizationId = document.getElementById('organizationFilter').value;
    const resultsContainers = document.querySelectorAll('.results-container');
    
    resultsContainers.forEach(container => {
        const containerCategory = container.getAttribute('data-category');
        const containerOrganization = container.getAttribute('data-organization');
        
        let shouldShow = true;
        
        // Category filter
        if (categoryId !== 'all' && containerCategory !== categoryId) {
            shouldShow = false;
        }
        
        // Organization filter (only if category is AO or CBAA and organization filter is active)
        if ((categoryId === '2' || categoryId === '3') && organizationId !== 'all') {
            if (containerOrganization !== organizationId) {
                shouldShow = false;
            }
        }
        
        container.style.display = shouldShow ? 'block' : 'none';
    });
}

// Toggle election results visibility
function toggleElectionResults(header) {
    const container = header.parentElement;
    const content = container.querySelector('.election-content');
    const toggle = header.querySelector('.collapse-toggle');
    
    content.classList.toggle('collapsed');
    toggle.classList.toggle('collapsed');
    
    // Update icon
    const icon = toggle.querySelector('i');
    if (content.classList.contains('collapsed')) {
        icon.className = 'fas fa-chevron-right';
    } else {
        icon.className = 'fas fa-chevron-down';
        
        // Animate vote bars when content is expanded
        setTimeout(() => {
            animateVoteBars();
        }, 300);
    }
}

// Fixed vote bar animation
function animateVoteBars() {
    const voteBars = document.querySelectorAll('.vote-bar');
    
    voteBars.forEach(bar => {
        const targetWidth = bar.getAttribute('data-percentage') + '%';
        bar.style.width = '0%';
        
        // Use setTimeout to ensure the initial width is set before animating
        setTimeout(() => {
            bar.style.transition = 'width 1s ease-in-out';
            bar.style.width = targetWidth;
        }, 100);
    });
}

// Initial setup
document.addEventListener('DOMContentLoaded', function() {
    // Animate vote bars after a short delay to ensure DOM is ready
    setTimeout(() => {
        animateVoteBars();
    }, 500);
    
    filterResults();
    
    // Add click animation to cards
    document.querySelectorAll('.results-container').forEach(container => {
        container.addEventListener('click', function(e) {
            if (e.target.closest('.election-header')) {
                this.style.transform = 'scale(0.99)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            }
        });
    });
});

function toggleSidebar() {
    document.querySelector("aside").classList.toggle("active");
}