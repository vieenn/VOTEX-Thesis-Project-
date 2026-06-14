// Global variables for modals
let currentDeleteStudentId = null;
let currentDeleteStudentName = null;

// --- Filter and Sort Functions ---

function applyFilters() {
    const yearFilter = document.getElementById('yearFilter').value;
    const deptFilter = document.getElementById('deptFilter').value;
    
    // Get current URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    
    // Update or add filters
    if (yearFilter) {
        urlParams.set('year_filter', yearFilter);
    } else {
        urlParams.delete('year_filter');
    }
    
    if (deptFilter) {
        urlParams.set('dept_filter', deptFilter);
    } else {
        urlParams.delete('dept_filter');
    }
    
    // Keep existing sort parameters
    const sortBy = urlParams.get('sort_by') || 'id';
    const sortOrder = urlParams.get('sort_order') || 'DESC';
    
    // Redirect to the same page with new filters
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function clearFilters() {
    // Remove all filter parameters and redirect
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.delete('year_filter');
    urlParams.delete('dept_filter');
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function removeFilter(filterType) {
    const urlParams = new URLSearchParams(window.location.search);
    
    if (filterType === 'year_filter') {
        urlParams.delete('year_filter');
        document.getElementById('yearFilter').value = '';
    } else if (filterType === 'dept_filter') {
        urlParams.delete('dept_filter');
        document.getElementById('deptFilter').value = '';
    }
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function toggleSort(column) {
    const urlParams = new URLSearchParams(window.location.search);
    const currentSort = urlParams.get('sort_by') || 'id';
    const currentOrder = urlParams.get('sort_order') || 'DESC';
    
    // If clicking the same column, toggle order
    if (currentSort === column) {
        urlParams.set('sort_order', currentOrder === 'ASC' ? 'DESC' : 'ASC');
    } else {
        // If clicking a different column, set it as the sort column with default order
        urlParams.set('sort_by', column);
        urlParams.set('sort_order', 'ASC');
    }
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function toggleStudentSort() {
    // This function is called when clicking on student info, which sorts by firstName
    toggleSort('firstName');
}

// --- Modal Display Functions ---

function showDeleteModalFromButton(buttonElement) {
    const studentId = buttonElement.getAttribute('data-studentid');
    const studentName = buttonElement.getAttribute('data-studentname');
    showDeleteModal(studentId, studentName);
}

// Show delete all modal
function showDeleteAllModal() {
    const modal = document.getElementById('deleteAllModal');
    modal.style.display = 'flex';
    modal.classList.add('show');
}

function closeDeleteAllModal() {
    const modal = document.getElementById('deleteAllModal');
    modal.style.display = 'none';
    modal.classList.remove('show');
}

// Show delete single modal
function showDeleteModal(studentId, studentName) {
    currentDeleteStudentId = studentId; 
    currentDeleteStudentName = studentName;
    
    document.getElementById('deleteStudentId').value = studentId;
    document.getElementById('deleteStudentName').textContent = studentName;
    
    const modal = document.getElementById('deleteModal');
    modal.style.display = 'flex';
    modal.classList.add('show');
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.style.display = 'none';
    modal.classList.remove('show');
}

// --- AJAX Delete Logic ---

// Confirm and delete a single student
function confirmDeleteStudent() {
    const studentId = document.getElementById('deleteStudentId').value;

    if (!studentId || studentId === '0') {
        alert('No valid student selected for deletion.');
        return;
    }

    const formData = new FormData();
    formData.append('delete_single', true);
    formData.append('student_id', studentId);

    fetch('delete.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(result => {
        console.log('Delete single student response:', result);
        if (result.trim().includes('Student deleted successfully!')) {
            alert('✅ Student deleted successfully!');
            location.reload();
        } else {
            alert('❌ Error deleting student. Server Response: ' + result);
            closeDeleteModal(); 
        }
    })
    .catch(error => {
        console.error('Error deleting student:', error);
        alert('A network error occurred. Please check the console.');
    });
}

// Confirm and delete all students
function confirmDeleteAll() {
    if (!confirm('⚠️ This will permanently delete ALL student records. Continue?')) {
        return;
    }

    const formData = new FormData();
    formData.append('delete_all', true);

    fetch('delete.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(result => {
        console.log('Delete all students response:', result);
        if (result.trim().includes('All students deleted successfully!')) {
            alert('✅ All students deleted successfully!');
            location.reload();
        } else {
            alert('❌ Error deleting all students. Server Response: ' + result);
            closeDeleteAllModal();
        }
    })
    .catch(error => {
        console.error('Error deleting all students:', error);
        alert('A network error occurred. Please check the console.');
    });
}

// --- Document Load/Utility Functions ---

document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.querySelector('tbody'); 
    
    if (searchInput && tableBody) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = tableBody.querySelectorAll('tr'); 
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
    
    // Checkbox functionality
    const selectAllCheckbox = document.getElementById('selectAll');
    const studentCheckboxes = document.querySelectorAll('.student-checkbox');
    
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            studentCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Modal close on outside click
    window.addEventListener('click', function(event) {
        const deleteAllModal = document.getElementById('deleteAllModal');
        const deleteModal = document.getElementById('deleteModal');
        
        if (event.target === deleteAllModal) closeDeleteAllModal();
        if (event.target === deleteModal) closeDeleteModal();
    });

    // Auto-hide success alerts
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.display = 'none';
        }, 5000);
    }
});

function toggleSidebar() {
    document.querySelector("aside").classList.toggle("active");
}

// Confirm and delete a single student
function confirmDeleteStudent() {
    const studentId = document.getElementById('deleteStudentId').value;

    if (!studentId || studentId === '0') {
        alert('No valid student selected for deletion.');
        return;
    }

    const formData = new FormData();
    formData.append('delete_single', true);
    formData.append('student_id', studentId);

    fetch('delete.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        console.log('Delete single student response:', result);
        if (result.success) {
            alert('✅ ' + result.message + '\n' + (result.image_deletion ? 'Image: ' + result.image_deletion : ''));
            location.reload();
        } else {
            alert('❌ ' + result.message);
            closeDeleteModal(); 
        }
    })
    .catch(error => {
        console.error('Error deleting student:', error);
        alert('A network error occurred. Please check the console.');
    });
}

// Confirm and delete all students
function confirmDeleteAll() {
    if (!confirm('⚠️ This will permanently delete ALL student records and their images. Continue?')) {
        return;
    }

    const formData = new FormData();
    formData.append('delete_all', true);

    fetch('delete.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        console.log('Delete all students response:', result);
        if (result.success) {
            alert('✅ ' + result.message + '\n' + (result.images_deleted ? result.images_deleted : ''));
            location.reload();
        } else {
            alert('❌ ' + result.message);
            closeDeleteAllModal();
        }
    })
    .catch(error => {
        console.error('Error deleting all students:', error);
        alert('A network error occurred. Please check the console.');
    });
}