// Function to filter organizations based on selected category
function filterOrganizationsByCategory(orgSelect, categoryId) {
  const allOptions = orgSelect.querySelectorAll('option');
  
  // Hide all organization options except the first one
  allOptions.forEach(option => {
    if (option.value !== "" && option.value !== "0") {
      option.style.display = 'none';
      option.disabled = true;
    }
  });
  
  // Show only organizations that belong to the selected category
  allOptions.forEach(option => {
    const optionCategory = option.getAttribute('data-category');
    if (option.value !== "" && option.value !== "0" && optionCategory == categoryId) {
      option.style.display = 'block';
      option.disabled = false;
    }
  });
}

// Function to dismiss messages manually
function dismissMessage(messageId) {
  const message = document.getElementById(messageId);
  if (message) {
    message.style.display = 'none';
  }
}

// Function to auto-dismiss messages after 5 seconds
function autoDismissMessages() {
  const messages = document.querySelectorAll('.message.auto-dismiss');
  messages.forEach(message => {
    setTimeout(() => {
      if (message.style.display !== 'none') {
        message.style.display = 'none';
      }
    }, 5000);
  });
}

// Function to open edit modal with election data
function openEditModal(electionId, title, categoryId, organizationId, startTime, endTime) {
  // Set form values - only start and end times can be edited
  document.getElementById('edit_election_id').value = electionId;
  document.getElementById('edit_electionTitle').value = title;
  document.getElementById('edit_electionCategory').value = categoryId;
  document.getElementById('edit_startTime').value = startTime;
  document.getElementById('edit_endTime').value = endTime;
  
  // Set hidden fields to preserve data
  document.getElementById('edit_category_hidden').value = categoryId;
  document.getElementById('edit_organization_hidden').value = organizationId || '';
  
  // Handle organization selection - COMPLETELY DISABLED FOR EDITING
  const orgSelect = document.getElementById('edit_electionOrganization');
  
  // First, enable all options to ensure we can set the value
  orgSelect.querySelectorAll('option').forEach(option => {
    option.disabled = false;
    option.style.display = 'block';
  });
  
  // Set the organization value
  if (organizationId && organizationId !== 'null' && organizationId !== '') {
    orgSelect.value = organizationId;
  } else {
    orgSelect.value = '';
  }
  
  // NOW DISABLE THE ENTIRE SELECT ELEMENT - this prevents any changes
  orgSelect.disabled = true;
  orgSelect.style.backgroundColor = '#f8f9fa';
  orgSelect.style.cursor = 'not-allowed';
  
  // Also disable category dropdown
  document.getElementById('edit_electionCategory').disabled = true;
  document.getElementById('edit_electionCategory').style.backgroundColor = '#f8f9fa';
  document.getElementById('edit_electionCategory').style.cursor = 'not-allowed';
  
  // Title field is readonly
  document.getElementById('edit_electionTitle').readOnly = true;
  document.getElementById('edit_electionTitle').style.backgroundColor = '#f8f9fa';
  document.getElementById('edit_electionTitle').style.cursor = 'not-allowed';
  
  // Show modal with animation
  const modal = document.getElementById('editModal');
  modal.style.display = 'flex';
  setTimeout(() => {
    modal.classList.add('show');
  }, 10);
}

// Function to close edit modal
function closeEditModal() {
  const modal = document.getElementById('editModal');
  modal.classList.remove('show');
  setTimeout(() => {
    modal.style.display = 'none';
  }, 300);
}

// Function to reset the election form
function resetElectionForm() {
  document.getElementById('election-form').reset();
  document.getElementById('electionOrganization').disabled = true;
  document.getElementById('electionOrganization').required = false;
}

function toggleSidebar() {
  document.querySelector("aside").classList.toggle("active");
}

// Set up everything when the page finishes loading
document.addEventListener('DOMContentLoaded', function() {
  // Auto-dismiss messages
  autoDismissMessages();
  
  // View toggle functionality
  const toggleBtns = document.querySelectorAll('.toggle-btn');
  const viewSections = document.querySelectorAll('.view-section');
  
  // Add click event to each toggle button
  toggleBtns.forEach(btn => {
    btn.addEventListener('click', function() {
      const viewType = this.getAttribute('data-view');
      
      // Update active button styling
      toggleBtns.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      
      // Show the correct view section with transition
      viewSections.forEach(section => {
        section.classList.remove('active');
      });
      
      setTimeout(() => {
        document.getElementById(`${viewType}-view`).classList.add('active');
      }, 50);
    });
  });
  
  // Handle category selection changes for create form
  document.getElementById('electionCategory').addEventListener('change', function() {
    const categoryId = this.value;
    const orgSelect = document.getElementById('electionOrganization');
    
    // Enable organization dropdown for categories 2 (AO), 3 (CBAA), and 4 (NAO)
    // Disable for category 1 (USG)
    if (categoryId == 2 || categoryId == 3 || categoryId == 4) {
      orgSelect.disabled = false;
      orgSelect.required = true;
      orgSelect.style.backgroundColor = '';
      orgSelect.style.cursor = '';
      
      // Filter organizations based on selected category
      filterOrganizationsByCategory(orgSelect, categoryId);
    } else {
      // For USG (category 1) and any other categories, disable the dropdown
      orgSelect.disabled = true;
      orgSelect.required = false;
      orgSelect.value = '';
      orgSelect.style.backgroundColor = '#f8f9fa';
      orgSelect.style.cursor = 'not-allowed';
    }
  });
  
  // Initialize organization field based on current category selection
  const initialCategory = document.getElementById('electionCategory').value;
  const orgSelect = document.getElementById('electionOrganization');
  
  // Enable organization dropdown for categories 2 (AO), 3 (CBAA), and 4 (NAO)
  // Disable for category 1 (USG) by default
  if (initialCategory == 2 || initialCategory == 3 || initialCategory == 4) {
    orgSelect.disabled = false;
    orgSelect.required = true;
    orgSelect.style.backgroundColor = '';
    orgSelect.style.cursor = '';
    filterOrganizationsByCategory(orgSelect, initialCategory);
  } else {
    orgSelect.disabled = true;
    orgSelect.required = false;
    orgSelect.style.backgroundColor = '#f8f9fa';
    orgSelect.style.cursor = 'not-allowed';
  }
  
  // Validate create form before submission
  document.getElementById('election-form').addEventListener('submit', function(e) {
    // Check that end time is after start time
    const startTime = new Date(document.getElementById('startTime').value);
    const endTime = new Date(document.getElementById('endTime').value);
    
    if (startTime >= endTime) {
      e.preventDefault();
      alert('End time must be after start time');
      return;
    }
    
    // Note: Duplicate election check for active/upcoming elections is handled server-side
    // Archived and ended elections can have duplicates
  });
  
  // Validate edit form before submission
  document.getElementById('edit-election-form').addEventListener('submit', function(e) {
    // Check that end time is after start time
    const startTime = new Date(document.getElementById('edit_startTime').value);
    const endTime = new Date(document.getElementById('edit_endTime').value);
    
    if (startTime >= endTime) {
      e.preventDefault();
      alert('End time must be after start time');
      return;
    }
    
    // Note: Duplicate election check for active/upcoming elections is handled server-side
    // Archived and ended elections can have duplicates
  });
  
  // Close edit modal when clicking outside of it
  const editModal = document.getElementById('editModal');
  if (editModal) {
    editModal.addEventListener('click', function(e) {
      if (e.target === editModal) {
        closeEditModal();
      }
    });
  }
  
  // PREVENT ANY CHANGES TO ORGANIZATION DROPDOWN IN EDIT MODAL
  const editOrgSelect = document.getElementById('edit_electionOrganization');
  if (editOrgSelect) {
    // Disable the select completely
    editOrgSelect.disabled = true;
    
    // Add event listeners to prevent any changes
    editOrgSelect.addEventListener('mousedown', function(e) {
      e.preventDefault();
      return false;
    });
    
    editOrgSelect.addEventListener('click', function(e) {
      e.preventDefault();
      return false;
    });
    
    editOrgSelect.addEventListener('keydown', function(e) {
      e.preventDefault();
      return false;
    });
    
    editOrgSelect.addEventListener('focus', function(e) {
      e.preventDefault();
      this.blur();
      return false;
    });
  }
  
  // Enhanced confirmation messages for archive/retrieve actions
  const archiveLinks = document.querySelectorAll('a[href*="archive_id"]');
  archiveLinks.forEach(link => {
    link.addEventListener('click', function(e) {
      // Allow the default confirmation dialog to show
      // Archived elections can have duplicates - no additional validation needed
    });
  });
  
  const retrieveLinks = document.querySelectorAll('a[href*="retrieve_id"]');
  retrieveLinks.forEach(link => {
    link.addEventListener('click', function(e) {
      // Allow the default confirmation dialog to show
      // Archived elections can be retrieved regardless of duplicates - no additional validation needed
    });
  });
});