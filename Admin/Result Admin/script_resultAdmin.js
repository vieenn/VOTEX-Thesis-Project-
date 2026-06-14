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

// Status filter change handler
document.getElementById('statusFilter').addEventListener('change', function() {
    const status = this.value;
    const resultsContainers = document.querySelectorAll('.results-container');
    
    resultsContainers.forEach(container => {
        const containerStatus = container.getAttribute('data-status');
        
        if (status === 'all' || containerStatus === status) {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    });
});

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
    }
}

// Load election results via AJAX
function loadElectionResults(electionId, button) {
    const resultsContainer = document.getElementById('results-' + electionId);
    
    // Toggle visibility
    if (resultsContainer.style.display === 'block') {
        resultsContainer.style.display = 'none';
        resultsContainer.innerHTML = '';
        button.innerHTML = '<i class="fas fa-chart-bar"></i> Show Results';
        return;
    }
    
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    button.disabled = true;
    
    // Create AJAX request to the same page
    const xhr = new XMLHttpRequest();
    xhr.open('POST', '', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onload = function() {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-chart-bar"></i> Hide Results';
        
        if (xhr.status === 200) {
            resultsContainer.innerHTML = xhr.responseText;
            resultsContainer.style.display = 'block';
            
            // Animate vote bars and year bars after content is loaded
            setTimeout(() => {
                animateVoteBars();
                animateYearBars();
            }, 300);
        } else {
            resultsContainer.innerHTML = '<div class="error-message">Error loading results</div>';
            resultsContainer.style.display = 'block';
        }
    };
    
    xhr.onerror = function() {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-chart-bar"></i> Show Results';
        resultsContainer.innerHTML = '<div class="error-message">Network error loading results</div>';
        resultsContainer.style.display = 'block';
    };
    
    xhr.send('action=get_results&election_id=' + electionId);
}

// Animate vote bars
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

// Animate year-level bars
function animateYearBars() {
    const yearSegments = document.querySelectorAll('.year-segment');
    yearSegments.forEach(segment => {
        const targetWidth = segment.getAttribute('data-percentage') + '%';
        segment.style.width = '0%';
        setTimeout(() => {
            segment.style.transition = 'width 0.8s ease-in-out';
            segment.style.width = targetWidth;
        }, 200);
    });
}

function toggleSidebar() {
    document.querySelector("aside").classList.toggle("active");
}

// Initial filter
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('statusFilter').dispatchEvent(new Event('change'));
    
    // Add click animations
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

// Intersection Observer for animations
function animateOnScroll() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    // Observe elements that need scroll animation
    document.querySelectorAll('.results-container, .position-results, .candidate-row').forEach(el => {
        observer.observe(el);
    });
}

// Initialize scroll animations when DOM is loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', animateOnScroll);
} else {
    animateOnScroll();
}


function printElectionWinners() {
    const elections = document.querySelectorAll('.results-container');
    if (elections.length === 0) {
        alert("No elections to print.");
        return;
    }

    let contentToPrint = '';

    elections.forEach(election => {
        const resultsDiv = election.querySelector('.results-content');
        if (!resultsDiv || resultsDiv.offsetParent === null) return; // skip hidden

        // Only continue if there are winners inside
        const winnerElems = resultsDiv.querySelectorAll('.winner');
        if (winnerElems.length === 0) return; // skip elections with no results

        const title = election.querySelector('.election-title')?.innerText || 'Election';
        contentToPrint += `<h2 style="text-align:center; margin-bottom:10px;">${title}</h2>`;

        contentToPrint += `
            <table style="width:100%; border-collapse: collapse; margin-bottom: 20px;">
                <thead>
                    <tr style="background-color:#f2f2f2;">
                        <th style="padding:5px 10px; border: 1px solid #ccc; width:40%;">Position</th>
                        <th style="padding:5px 10px; border: 1px solid #ccc;">Winner</th>
                    </tr>
                </thead>
                <tbody>
        `;

        winnerElems.forEach((winner, index) => {
    // Get the parent position container
    const positionDiv = winner.closest('.position-results');
    const positionName = positionDiv?.querySelector('.position-title')?.innerText || 'Position';

    const candidateName = winner.querySelector('.candidate-name')?.innerText || 'TBD';
    const bgColor = index % 2 === 0 ? '#fff' : '#f9f9f9'; // alternate row color

    contentToPrint += `
        <tr style="background-color:${bgColor};">
            <td style="padding:5px 10px; border: 1px solid #ccc;"><strong>${positionName}</strong></td>
            <td style="padding:5px 10px; border: 1px solid #ccc;">${candidateName}</td>
        </tr>
    `;
});


        contentToPrint += `</tbody></table>`;
        contentToPrint += '<hr style="margin:30px 0; page-break-after: always;">';
    });

    if (!contentToPrint) {
        alert("No elections have results to print.");
        return;
    }

    const printWindow = window.open('', '', 'width=900,height=700');
    printWindow.document.write('<html><head><title>Election Winners</title>');
    printWindow.document.write('<style>body{font-family: Poppins, sans-serif;} table{font-size:14px;} h2{font-size:20px;}</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write(contentToPrint);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}





