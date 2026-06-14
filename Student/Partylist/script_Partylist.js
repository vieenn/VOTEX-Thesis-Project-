// Filter organizations depending on category
function filterOrganizationsByCategory(orgSelect, categoryId) {
    const allOptions = orgSelect.querySelectorAll('option');
    
    // Hide and disable all options first
    allOptions.forEach(option => {
        if (option.value !== "") {
            option.style.display = 'none';
            option.disabled = true;
        }
    });
    
    // Show and enable options for the selected category
    allOptions.forEach(option => {
        if (option.value !== "" && option.getAttribute('data-category') == categoryId) {
            option.style.display = 'block';
            option.disabled = false;
        }
    });
    
    // Reset selection
    orgSelect.value = '';
}

function updateResultsCount() {
    const resultsCount = document.getElementById('resultsCount');
    if (resultsCount) {
        if (window.location.href.includes('type=independent')) {
            const independentCandidates = document.querySelectorAll('.independent-candidate');
            resultsCount.textContent = `${independentCandidates.length} Candidates`;
        } else {
            const partylistCards = document.querySelectorAll('.partylist-card');
            resultsCount.textContent = `${partylistCards.length} Partylists`;
        }
    }
}

function previewImage(imageSrc, candidateName, candidatePosition, candidateCategory = '') {
    const modal = document.getElementById('imagePreviewModal');
    const imageContainer = document.getElementById('previewImageContainer');
    const candidateNameElement = document.getElementById('previewCandidateName');
    const candidateDetailsElement = document.getElementById('previewCandidateDetails');
    const noImageText = document.getElementById('noImageText');
    
    // Set candidate info
    candidateNameElement.textContent = candidateName;
    
    // Set candidate details
    let details = candidatePosition;
    if (candidateCategory) {
        details += ' • ' + candidateCategory;
    }
    candidateDetailsElement.textContent = details;
    
    if (imageSrc) {
        // Show image
        imageContainer.innerHTML = `<img src="${imageSrc}" alt="${candidateName}">`;
        noImageText.style.display = 'none';
    } else {
        // Show placeholder
        imageContainer.innerHTML = `
            <div class="preview-placeholder">
                <i class="fas fa-user-slash"></i>
                <div>No Profile Image</div>
            </div>
        `;
        noImageText.style.display = 'block';
    }
    
    // Show modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closePreview() {
    const modal = document.getElementById('imagePreviewModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
document.getElementById('imagePreviewModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePreview();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePreview();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const filterButtons = document.querySelectorAll('.filter-btn');
    const categorySelect = document.getElementById('category');
    const organizationGroup = document.getElementById('organization-group');
    const organizationSelect = document.getElementById('organization');
    
    // Update results count on page load
    updateResultsCount();
    
    // Filter button event listeners
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<div class="loading"></div> Loading...';
            
            setTimeout(() => {
                const type = this.getAttribute('data-type');
                updateUrl({ type: type, category: categorySelect.value, organization: organizationSelect?.value });
            }, 300);
        });
    });
    
    // Category filter change
    categorySelect.addEventListener('change', function() {
        const categoryId = this.value;
        
        // Show/hide organization filter based on category
        if (organizationGroup) {
            if (categoryId == 2 || categoryId == 3) { // AO (ID 2) or CBAA (ID 3)
                organizationGroup.style.display = 'flex';
                
                // Filter organizations
                if (organizationSelect) {
                    filterOrganizationsByCategory(organizationSelect, categoryId);
                }
            } else {
                organizationGroup.style.display = 'none';
                if (organizationSelect) {
                    organizationSelect.value = '';
                }
            }
        }
        
        // Update URL
        updateUrl({
            type: '<?php echo $filter_type; ?>',
            category: categoryId,
            organization: organizationSelect?.value || ''
        });
    });
    
    // Organization filter change
    if (organizationSelect) {
        organizationSelect.addEventListener('change', function() {
            updateUrl({
                type: '<?php echo $filter_type; ?>',
                category: categorySelect.value,
                organization: this.value
            });
        });
    }
    
    // Update URL function
    function updateUrl(params) {
        const url = new URL(window.location);
        
        // Update or remove parameters
        Object.keys(params).forEach(key => {
            if (params[key]) {
                url.searchParams.set(key, params[key]);
            } else {
                url.searchParams.delete(key);
            }
        });
        
        // Navigate to updated URL
        window.location.href = url.toString();
    }
    
    // Initialize organization filter if needed
    if (organizationGroup && organizationSelect) {
        const currentCategory = categorySelect.value;
        if (currentCategory == 2 || currentCategory == 3) {
            organizationGroup.style.display = 'flex';
            filterOrganizationsByCategory(organizationSelect, currentCategory);
        }
    }
});

function toggleSidebar() {
    document.querySelector("aside").classList.toggle("active");
}