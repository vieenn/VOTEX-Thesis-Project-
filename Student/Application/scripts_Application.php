<script>
document.addEventListener('DOMContentLoaded', function() {
  
  const formTypeBtns = document.querySelectorAll('.form-type-btn');
  const formSections = document.querySelectorAll('.form-section');
  
  formTypeBtns.forEach(btn => {
    btn.addEventListener('click', function() {
      const formType = this.getAttribute('data-form');
      
      formTypeBtns.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      
      formSections.forEach(section => section.classList.remove('active'));
      document.getElementById(`${formType}-form`).classList.add('active');
    });
  });
  
  // Initialize image uploaders
  setupImageUpload('independent');
  setupImageUpload('partylist');
  
  // Remove image functionality
  document.getElementById('independent-remove-btn').addEventListener('click', function() {
    removeImage('independent');
  });
  
  document.getElementById('partylist-remove-btn').addEventListener('click', function() {
    removeImage('partylist');
  });
  
  // Form validation
  document.getElementById('independent-form').addEventListener('submit', function(e) {
    if (!validateForm('independent')) {
      e.preventDefault();
    }
  });
  
  document.getElementById('partylist-form').addEventListener('submit', function(e) {
    if (!validateForm('partylist')) {
      e.preventDefault();
    }
  });
  
  // Modal functionality
  document.getElementById('modalCloseBtn').addEventListener('click', function() {
    document.getElementById('responseModal').style.display = 'none';
  });
  
  // Category change handlers
  document.getElementById('category').addEventListener('change', function() {
    handleCategoryChange(this.value, 'organization', 'position');
  });
  
  document.getElementById('partylistCategory').addEventListener('change', function() {
    handleCategoryChange(this.value, 'partylistOrganization', 'partylistPosition');
  });
  
  // Organization change handlers
  document.getElementById('organization').addEventListener('change', function() {
    const orgId = this.value;
    const categoryId = document.getElementById('category').value;
    if (orgId && categoryId) {
      loadPositions(categoryId, orgId, 'position');
    }
  });
  
  document.getElementById('partylistOrganization').addEventListener('change', function() {
    const orgId = this.value;
    const categoryId = document.getElementById('partylistCategory').value;
    if (orgId && categoryId) {
      loadPositions(categoryId, orgId, 'partylistPosition');
    }
  });
  
  // Handle category change - FIXED VERSION with NAO support
  function handleCategoryChange(categoryId, orgSelectId, positionSelectId) {
    const orgSelect = document.getElementById(orgSelectId);
    const positionSelect = document.getElementById(positionSelectId);
    
    // Reset position selection
    positionSelect.innerHTML = '<option value="" disabled selected>Select Position</option>';
    positionSelect.disabled = true;
    
    // Reset and enable organization dropdown
    orgSelect.disabled = false;
    orgSelect.value = '';
    
    // Filter organizations based on selected category
    const allOptions = orgSelect.querySelectorAll('option');
    allOptions.forEach(option => {
      if (option.value === "") {
        option.style.display = 'block'; // Keep the placeholder
      } else {
        const optionCategory = option.getAttribute('data-category');
        // Show organizations that match the selected category
        if (optionCategory == categoryId) {
          option.style.display = 'block';
          option.disabled = false;
        } else {
          option.style.display = 'none';
          option.disabled = true;
        }
      }
    });
    
    // For USG category (ID 1), automatically select "None" organization and load positions
    if (categoryId == '1') {
      const noneOption = orgSelect.querySelector('option[data-category="1"]');
      if (noneOption) {
        orgSelect.value = noneOption.value;
        orgSelect.disabled = true; // Disable organization selection for USG
        loadPositions(categoryId, noneOption.value, positionSelectId);
      }
    }
    
    // For AO category (ID 2), enable organization selection and auto-select if only one option
    if (categoryId == '2') {
      orgSelect.disabled = false;
      
      // If there's only one available organization for AO, auto-select it
      const availableAOs = Array.from(allOptions).filter(opt => 
        opt.value && opt.style.display !== 'none' && !opt.disabled && opt.getAttribute('data-category') == '2'
      );
      
      if (availableAOs.length === 1) {
        orgSelect.value = availableAOs[0].value;
        // Automatically load positions for the selected organization
        loadPositions(categoryId, availableAOs[0].value, positionSelectId);
      }
    }
    
    // For CBAA category (ID 3), enable organization selection
    if (categoryId == '3') {
      orgSelect.disabled = false;
    }
    
    // For NAO category (ID 4), enable organization selection
    if (categoryId == '4') {
      orgSelect.disabled = false;
    }
    
    // If no organizations are available for the selected category, disable organization dropdown
    const availableOptions = Array.from(allOptions).filter(opt => 
      opt.value && opt.style.display !== 'none' && !opt.disabled
    );
    
    if (availableOptions.length === 0 && categoryId !== '1') {
      orgSelect.disabled = true;
      orgSelect.innerHTML = '<option value="" disabled selected>No organizations available</option>';
    }
  }
  
  // Image upload functionality
  function setupImageUpload(formType) {
    const uploadBox = document.getElementById(`${formType}-upload-box`);
    const fileInput = document.getElementById(`${formType}-photo`);
    const preview = document.getElementById(`${formType}-preview`);
    const previewImg = preview.querySelector('img');
    
    uploadBox.addEventListener('click', function() {
      fileInput.click();
    });
    
    fileInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        if (file.size > 2 * 1024 * 1024) {
          alert('File size must be less than 2MB');
          this.value = '';
          return;
        }
        
        const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!validTypes.includes(file.type)) {
          alert('Please select a valid image file (JPG, PNG, JPEG)');
          this.value = '';
          return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
          previewImg.src = e.target.result;
          preview.style.display = 'block';
          uploadBox.style.display = 'none';
        }
        reader.readAsDataURL(file);
      }
    });
  }
  
  // Remove image
  function removeImage(formType) {
    const fileInput = document.getElementById(`${formType}-photo`);
    const preview = document.getElementById(`${formType}-preview`);
    const uploadBox = document.getElementById(`${formType}-upload-box`);
    
    fileInput.value = '';
    preview.style.display = 'none';
    uploadBox.style.display = 'block';
  }
  
  // Reset form
  function resetForm(formType) {
    const form = document.getElementById(`${formType}-form`);
    form.reset();
    
    const orgSelect = document.getElementById(formType === 'independent' ? 'organization' : 'partylistOrganization');
    const positionSelect = document.getElementById(formType === 'independent' ? 'position' : 'partylistPosition');
    
    // Reset organization dropdown to show all options
    const allOptions = orgSelect.querySelectorAll('option');
    allOptions.forEach(option => {
      option.style.display = 'block';
      option.disabled = false;
    });
    
    // Reset dropdown states
    orgSelect.disabled = true;
    positionSelect.disabled = true;
    
    removeImage(formType);
  }
  
  // Validate form
  function validateForm(formType) {
    const positionSelect = document.getElementById(formType === 'independent' ? 'position' : 'partylistPosition');
    if (!positionSelect.value || positionSelect.disabled) {
      alert('Please select a position');
      return false;
    }
    
    const fileInput = document.getElementById(`${formType}-photo`);
    if (!fileInput.value) {
      alert('Please upload a candidate photo');
      return false;
    }
    
    if (formType === 'partylist') {
      const partylistName = document.getElementById('partylistName').value;
      if (!partylistName.trim()) {
        alert('Please enter a partylist name');
        return false;
      }
    }
    
    return true;
  }
  
  // Load positions via AJAX
  function loadPositions(categoryId, orgId, positionSelectId) {
    const positionSelect = document.getElementById(positionSelectId);
    positionSelect.innerHTML = '<option value="" disabled selected>Loading positions...</option>';
    positionSelect.disabled = true;
    
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'get_positions.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onreadystatechange = function() {
      if (xhr.readyState === 4 && xhr.status === 200) {
        try {
          const positions = JSON.parse(xhr.responseText);
          positionSelect.innerHTML = '<option value="" disabled selected>Select Position</option>';
          
          if (positions.length === 0) {
            positionSelect.innerHTML = '<option value="" disabled selected>No positions available</option>';
          } else {
            positions.forEach(position => {
              const option = document.createElement('option');
              option.value = position.position_ID;
              option.textContent = position.positionName;
              positionSelect.appendChild(option);
            });
          }
          
          positionSelect.disabled = false;
        } catch (e) {
          console.error('Error parsing positions:', e);
          positionSelect.innerHTML = '<option value="" disabled selected>Error loading positions</option>';
        }
      }
    };
    
    xhr.send(`category_id=${categoryId}&organization_id=${orgId || ""}`);
  }
});

function toggleSidebar() {
  document.querySelector("aside").classList.toggle("active");
}
</script>