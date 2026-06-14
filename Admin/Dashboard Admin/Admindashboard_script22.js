function toggleSidebar() {
    document.querySelector("aside").classList.toggle("active");
}

function initializeCircularProgress() {
    const svgCircles = document.querySelectorAll('.percentage-circle-svg');
    console.log(`Found ${svgCircles.length} circular progress elements to initialize`);
    
    svgCircles.forEach((circle, index) => {
        const percentage = parseFloat(circle.getAttribute('data-percentage'));
        const progressCircle = circle.querySelector('.progress-circle');
        
        if (progressCircle && !isNaN(percentage)) {
            const radius = 45;
            const circumference = 2 * Math.PI * radius;
            const offset = circumference - (percentage / 100) * circumference;
            
            console.log(`Circle ${index + 1}: Percentage = ${percentage}%, Circumference = ${circumference}, Offset = ${offset}`);
            
            // Set initial state
            progressCircle.style.strokeDasharray = `${circumference}`;
            progressCircle.style.strokeDashoffset = `${circumference}`;
            
            // Force reflow
            progressCircle.getBoundingClientRect();
            
            // Animate to final state with delay for staggered animation
            setTimeout(() => {
                progressCircle.style.transition = 'stroke-dashoffset 1.5s ease-in-out';
                progressCircle.style.strokeDashoffset = `${offset}`;
            }, 200 + (index * 100));
            
        } else {
            console.warn(`Progress circle not found or invalid percentage for circle ${index + 1}:`, progressCircle, percentage);
        }
    });
}

// Initialize Voting Chart
function initializeVotingChart() {
    const ctx = document.getElementById('votingChart');
    if (!ctx) {
        console.log('Voting chart canvas not found');
        return;
    }
    
    const chartContainer = document.querySelector('.chart-container');
    if (chartContainer) {
        chartContainer.classList.add('loaded');
    }
    
    // Get department stats from PHP
    const departmentStats = <?php echo json_encode($department_stats); ?>;
    console.log('Department stats:', departmentStats);
    
    const labels = departmentStats.map(dept => dept.code);
    const percentages = departmentStats.map(dept => dept.percentage);
    const votedStudents = departmentStats.map(dept => dept.voted_students);
    const totalStudents = departmentStats.map(dept => dept.total_students);
    
    const backgroundColors = percentages.map(p => {
        if (p >= 70) return '#4caf50';
        if (p >= 40) return '#ff9800';
        return '#f44336';
    });
    
    try {
        new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Voting Percentage (%)',
                    data: percentages,
                    backgroundColor: backgroundColors,
                    borderColor: backgroundColors.map(color => color),
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    label: 'Voted Students',
                    data: votedStudents,
                    backgroundColor: 'rgba(33, 150, 243, 0.2)',
                    borderColor: 'rgba(33, 150, 243, 1)',
                    borderWidth: 1,
                    type: 'line',
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Percentage (%)'
                        },
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Number of Voters'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            afterBody: function(context) {
                                const index = context[0].dataIndex;
                                return `Voted: ${votedStudents[index]}/${totalStudents[index]} students`;
                            }
                        }
                    }
                }
            }
        });
        console.log('Voting chart initialized successfully');
    } catch (error) {
        console.error('Error initializing voting chart:', error);
    }
}

function animateProgressBars() {
    const progressBars = document.querySelectorAll('.voting-progress-fill');
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0';
        setTimeout(() => {
            bar.style.width = width;
        }, 500);
    });
}

function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        const value = Math.floor(progress * (end - start) + start);
        element.textContent = value;
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing dashboard components...');
    
    // Initialize circular progress with a slight delay to ensure DOM is ready
    setTimeout(() => {
        initializeCircularProgress();
    }, 300);
    
    // Initialize other components
    initializeVotingChart();
    animateProgressBars();
    
    // Number animation for stats
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const element = entry.target;
                const finalValue = parseInt(element.textContent);
                animateValue(element, 0, finalValue, 2000);
                observer.unobserve(element);
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('.stat-number').forEach(el => {
        observer.observe(el);
    });
    
    // Add click handlers to percentage cards
    const percentageCards = document.querySelectorAll('.percentage-card');
    percentageCards.forEach(card => {
        card.addEventListener('click', function() {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
    });
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.querySelector('aside');
        const hamburger = document.querySelector('.hamburger');
        
        if (window.innerWidth <= 768 && 
            sidebar.classList.contains('active') && 
            !sidebar.contains(event.target) && 
            !hamburger.contains(event.target)) {
            sidebar.classList.remove('active');
        }
    });
    
    console.log('Dashboard initialization complete');
});

window.addEventListener('resize', function() {
    const chart = Chart.getChart('votingChart');
    if (chart) {
        chart.resize();
    }
    
    const sidebar = document.querySelector('aside');
    if (window.innerWidth > 768 && sidebar.classList.contains('active')) {
        sidebar.classList.remove('active');
    }
});

function debugDashboard() {
    console.log('=== Dashboard Debug Info ===');
    console.log('Circular progress elements:', document.querySelectorAll('.percentage-circle-svg').length);
    console.log('Percentage cards:', document.querySelectorAll('.percentage-card').length);
    console.log('Chart canvas:', document.getElementById('votingChart') ? 'Found' : 'Not found');
    console.log('Stat numbers:', document.querySelectorAll('.stat-number').length);
    
    // Debug circular progress states
    const circles = document.querySelectorAll('.percentage-circle-svg');
    circles.forEach((circle, index) => {
        const percentage = circle.getAttribute('data-percentage');
        const progressCircle = circle.querySelector('.progress-circle');
        const computedStyle = progressCircle ? window.getComputedStyle(progressCircle) : null;
        
        console.log(`Circle ${index + 1}:`, {
            percentage,
            progressCircle: !!progressCircle,
            strokeDasharray: computedStyle?.strokeDasharray,
            strokeDashoffset: computedStyle?.strokeDashoffset
        });
    });
}

// Debug after initialization
setTimeout(debugDashboard, 2000);