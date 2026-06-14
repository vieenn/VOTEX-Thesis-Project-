<?php

// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$category_query = "SELECT * FROM categories";
$result_category = $conn->query($category_query);

$org_query = "SELECT * FROM organizations WHERE organizationName != 'None'";
$result_org = $conn->query($org_query);

$filter_type = isset($_GET['type']) && in_array($_GET['type'], ['independent', 'partylist']) 
               ? $_GET['type'] 
               : 'partylist';

$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$selected_org = isset($_GET['organization']) ? (int)$_GET['organization'] : null;

// Check if selected category should show organizations
$show_org = false;
if ($selected_category) {
    $category_check_query = "SELECT categoryName FROM categories WHERE category_ID = $selected_category";
    $category_result = $conn->query($category_check_query);
    if ($category_result->num_rows > 0) {
        $category_data = $category_result->fetch_assoc();
        // Show organization dropdown for CBAA and AO categories
        if (in_array($category_data['categoryName'], ['CBAA', 'AO'])) {
            $show_org = true;
        }
    }
}

ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Partylist - Votex</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style_Partylist.css">
</head>
<body>
    
    <div class="hamburger" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </div>
  
    <aside>
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 3rem;">
                <img src="../../LOGO/sec-logo.png" alt="SEC Logo" style="height:48px;width:auto;">
                <span style="color: white; font-weight: bold; font-size: 16px;">VOTEX</span>
            </div>
            <nav>
                <a href="../Dashboard Student/dashboard_Student.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="#" class="active"><i class="fas fa-users"></i> Candidates</a>
                <a href="../Application/application.php"><i class="fas fa-file-alt"></i> Application</a>
                <a href="../Result Student/result_Student.php"><i class="fas fa-chart-bar"></i> Results</a>
            </nav>
        </div>
        <div>
            <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
            <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main>
        <h1>Partylist Overview</h1>
        
        <div class="filter-container fade-in">
            <div class="filter-buttons">
                <button class="filter-btn <?php echo $filter_type === 'partylist' ? 'active' : ''; ?>" data-type="partylist">
                    <i class="fas fa-users"></i> Partylist
                </button>
                <button class="filter-btn <?php echo $filter_type === 'independent' ? 'active' : ''; ?>" data-type="independent">
                    <i class="fas fa-user"></i> Independent
                </button>
            </div>
            
            <form method="GET" action="" class="filter-options" id="filterForm">
                <!-- Hidden input to preserve type -->
                <input type="hidden" name="type" value="<?php echo $filter_type; ?>">
                
                <div class="filter-group">
                    <label for="category"><i class="fas fa-tag"></i> Category</label>
                    <select id="category" name="category">
                        <option value="">Select Category</option>
                        <?php 
                        $result_category->data_seek(0);
                        while($row = $result_category->fetch_assoc()): ?>
                            <option value="<?php echo $row['category_ID']; ?>" 
                                    data-category-name="<?php echo htmlspecialchars($row['categoryName']); ?>"
                                    <?php echo $selected_category == $row['category_ID'] ? 'selected' : ''; ?>>
                                <?php echo $row['categoryName']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <!-- Organization dropdown - show only for CBAA and AO categories -->
                <div class="filter-group organization-group" style="<?php echo $show_org ? '' : 'display: none;'; ?>">
                    <label for="organization"><i class="fas fa-building"></i> Organization</label>
                    <select id="organization" name="organization">
                        <option value="">Select Organization</option>
                        <?php 
                        $result_org->data_seek(0);
                        while($row = $result_org->fetch_assoc()): 
                            // Only show organizations that belong to the selected category
                            if (!$selected_category || $row['category_ID'] == $selected_category):
                        ?>
                            <option value="<?php echo $row['organization_ID']; ?>" 
                                    data-category="<?php echo $row['category_ID']; ?>" 
                                    <?php echo $selected_org == $row['organization_ID'] ? 'selected' : ''; ?>>
                                <?php echo $row['organizationName']; ?>
                            </option>
                        <?php 
                            endif;
                        endwhile; 
                        ?>
                    </select>
                </div>
            </form>
        </div>

        <div class="results-container fade-in">
            <div class="results-header">
                <h2 class="results-title">
                    <?php
                    if ($filter_type === 'partylist') {
                        echo '<i class="fas fa-users"></i> Partylist Candidates';
                    } else {
                        echo '<i class="fas fa-user"></i> Independent Candidates';
                    }
                    ?>
                </h2>
                <div class="results-count">
                    <?php
                    // Count results
                    if ($filter_type === 'partylist') {
                        $count_sql = "SELECT COUNT(DISTINCT p.partylist_ID) as count
                                    FROM partylists p
                                    WHERE p.partylist_ID IN (SELECT DISTINCT partylist_ID FROM candidates WHERE status = 'approved')";
                        
                        if ($selected_category) {
                            $count_sql .= " AND p.category_ID = $selected_category";
                        }
                        
                        if ($selected_org && $show_org) {
                            $count_sql .= " AND p.organization_ID = $selected_org";
                        }
                        
                        $count_result = $conn->query($count_sql);
                        $count_data = $count_result->fetch_assoc();
                        $result_count = $count_data['count'];
                        
                    } else {
                        $count_sql = "SELECT COUNT(*) as count
                                    FROM candidates c
                                    WHERE c.application_type = 'independent' AND c.partylist_ID IS NULL AND c.status = 'approved'";
                        
                        if ($selected_category) {
                            $count_sql .= " AND c.category_ID = $selected_category";
                        }
                        
                        if ($selected_org && $show_org) {
                            $count_sql .= " AND c.organization_ID = $selected_org";
                        }
                        
                        $count_result = $conn->query($count_sql);
                        $count_data = $count_result->fetch_assoc();
                        $result_count = $count_data['count'];
                    }
                    
                    echo $result_count . ' ' . ($result_count == 1 ? 'result' : 'results') . ' found';
                    ?>
                </div>
            </div>
            
            <div class="results-content">
                <?php
                if ($filter_type === 'partylist') {
                    $partylist_sql = "SELECT p.partylist_ID, p.partylistName, cat.categoryName, org.organizationName
                                    FROM partylists p
                                    LEFT JOIN categories cat ON p.category_ID = cat.category_ID
                                    LEFT JOIN organizations org ON p.organization_ID = org.organization_ID
                                    WHERE p.partylist_ID IN (SELECT DISTINCT partylist_ID FROM candidates WHERE status = 'approved')";
                    
                    if ($selected_category) {
                        $partylist_sql .= " AND p.category_ID = $selected_category";
                    }
                    
                    if ($selected_org && $show_org) {
                        $partylist_sql .= " AND p.organization_ID = $selected_org";
                    }
                    
                    $partylist_sql .= " ORDER BY p.partylistName";
                    
                    $partylist_result = $conn->query($partylist_sql);
                    
                    if ($partylist_result->num_rows > 0) {
                        echo '<div class="partylist-grid">';
                        $card_index = 0;
                        while($partylist = $partylist_result->fetch_assoc()) {
                            $partylist_id = $partylist['partylist_ID'];
                            
                            $candidates_sql = "SELECT c.*, pos.positionName, pos.position_ID
                                            FROM candidates c 
                                            LEFT JOIN positions pos ON c.position_ID = pos.position_ID 
                                            WHERE c.partylist_ID = $partylist_id AND c.status = 'approved'
                                            ORDER BY pos.position_ID ASC, c.firstname, c.lastname";
                            $candidates_result = $conn->query($candidates_sql);
                            
                            echo '<div class="partylist-card card-animate" style="animation-delay: ' . ($card_index * 0.1) . 's">';
                            echo '<div class="partylist-header">';
                            echo '<div class="partylist-logo">' . substr($partylist['partylistName'], 0, 2) . '</div>';
                            echo '<div class="partylist-info">';
                            echo '<h3>' . htmlspecialchars($partylist['partylistName']) . '</h3>';
                            echo '<p>' . htmlspecialchars($partylist['categoryName']) . 
                                 ($partylist['organizationName'] ? ' - ' . htmlspecialchars($partylist['organizationName']) : '') . '</p>';
                            echo '</div>';
                            echo '</div>';
                            
                            echo '<div class="candidate-list">';
                            if ($candidates_result->num_rows > 0) {
                                while($candidate = $candidates_result->fetch_assoc()) {
                                    echo '<div class="candidate-item">';
                                    
                                    $photo_path = $candidate['photo_path'];
                                    $candidate_name = htmlspecialchars($candidate['firstname'] . ' ' . $candidate['lastname']);
                                    $candidate_position = htmlspecialchars($candidate['positionName']);
                                    
                                    if (!empty($photo_path)) {
                                        echo '<img src="../Application/' . htmlspecialchars($photo_path) . '" alt="Candidate Photo" class="candidate-photo" onclick="previewImage(this.src, \'' . $candidate_name . '\', \'' . $candidate_position . '\')" onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">';
                                        echo '<div class="photo-initials" style="display: none;" onclick="previewImage(null, \'' . $candidate_name . '\', \'' . $candidate_position . '\')">';
                                        echo substr($candidate['firstname'], 0, 1) . substr($candidate['lastname'], 0, 1);
                                        echo '</div>';
                                    } else {
                                        echo '<div class="photo-initials" onclick="previewImage(null, \'' . $candidate_name . '\', \'' . $candidate_position . '\')">';
                                        echo substr($candidate['firstname'], 0, 1) . substr($candidate['lastname'], 0, 1);
                                        echo '</div>';
                                    }
                                    echo '<div class="candidate-info">';
                                    echo '<p class="candidate-name">' . $candidate_name . '</p>';
                                    echo '<p class="candidate-position">' . $candidate_position . '</p>';
                                    echo '</div>';
                                    echo '</div>';
                                }
                            } else {
                                echo '<p>No approved candidates found for this partylist.</p>';
                            }
                            echo '</div>';
                            echo '</div>';
                            $card_index++;
                        }
                        echo '</div>';
                    } else {
                        echo '<div class="no-results">';
                        echo '<i class="fas fa-users"></i>';
                        echo '<h3>No Partylists Found</h3>';
                        echo '<p>No partylists found matching your criteria. Try adjusting your filters.</p>';
                        echo '</div>';
                    }
                } else {
                    // Independent candidates query
                    $independent_sql = "SELECT c.*, cat.categoryName, org.organizationName, pos.positionName
                                        FROM candidates c
                                        LEFT JOIN categories cat ON c.category_ID = cat.category_ID
                                        LEFT JOIN organizations org ON c.organization_ID = org.organization_ID
                                        LEFT JOIN positions pos ON c.position_ID = pos.position_ID
                                        WHERE c.application_type = 'independent' AND c.partylist_ID IS NULL AND c.status = 'approved'";
                    
                    if ($selected_category) {
                        $independent_sql .= " AND c.category_ID = $selected_category";
                    }
                    
                    if ($selected_org && $show_org) {
                        $independent_sql .= " AND c.organization_ID = $selected_org";
                    }
                    
                    $independent_sql .= " ORDER BY cat.categoryName, org.organizationName, pos.position_ID ASC, c.firstname, c.lastname";
                    
                    $independent_result = $conn->query($independent_sql);
                    
                    if ($independent_result->num_rows > 0) {
                        echo '<div class="independent-grid">';
                        $candidate_index = 0;
                        while($candidate = $independent_result->fetch_assoc()) {
                            echo '<div class="independent-candidate card-animate" style="animation-delay: ' . ($candidate_index * 0.1) . 's">';
                            
                            $photo_path = $candidate['photo_path'];
                            $candidate_name = htmlspecialchars($candidate['firstname'] . ' ' . $candidate['lastname']);
                            $candidate_position = htmlspecialchars($candidate['positionName']);
                            $candidate_category = ($candidate['categoryName'] === 'AO') ? htmlspecialchars($candidate['organizationName']) : htmlspecialchars($candidate['categoryName']);
                            
                            if (!empty($photo_path)) {
                                echo '<img src="../../Student/Application/' . htmlspecialchars($photo_path) . '" alt="Candidate Photo" class="candidate-photo" onclick="previewImage(this.src, \'' . $candidate_name . '\', \'' . $candidate_position . '\', \'' . $candidate_category . '\')" onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">';
                                echo '<div class="photo-initials" style="display: none;" onclick="previewImage(null, \'' . $candidate_name . '\', \'' . $candidate_position . '\', \'' . $candidate_category . '\')">';
                                echo substr($candidate['firstname'], 0, 1) . substr($candidate['lastname'], 0, 1);
                                echo '</div>';
                            } else {
                                echo '<div class="photo-initials" onclick="previewImage(null, \'' . $candidate_name . '\', \'' . $candidate_position . '\', \'' . $candidate_category . '\')">';
                                echo substr($candidate['firstname'], 0, 1) . substr($candidate['lastname'], 0, 1);
                                echo '</div>';
                            }
                            echo '<div class="candidate-details">';
                            echo '<h3>' . $candidate_name . '</h3>';
                            echo '<p>' . $candidate_position . '</p>';
                            echo '<span class="category-badge">' . $candidate_category . '</span>';
                            echo '</div>';
                            echo '</div>';
                            $candidate_index++;
                        }
                        echo '</div>';
                    } else {
                        echo '<div class="no-results">';
                        echo '<i class="fas fa-user"></i>';
                        echo '<h3>No Independent Candidates</h3>';
                        echo '<p>No independent candidates found matching your criteria. Try adjusting your filters.</p>';
                        echo '</div>';
                    }
                }
                ?>
            </div>
        </div>
    </main>

    <div class="image-preview-modal" id="imagePreviewModal">
        <div class="image-preview-content">
            <button class="close-preview" onclick="closePreview()">&times;</button>
            <div id="previewImageContainer"></div>
            <div class="preview-candidate-name" id="previewCandidateName"></div>
            <div class="preview-candidate-details" id="previewCandidateDetails"></div>
            <div class="no-image-text" id="noImageText" style="display: none;">No image available for this candidate</div>
        </div>
    </div>

    <script>
        // JavaScript to handle category change and dynamic organization filtering
        document.addEventListener('DOMContentLoaded', function() {
            const categorySelect = document.getElementById('category');
            const organizationSelect = document.getElementById('organization');
            const filterForm = document.getElementById('filterForm');
            
            // Function to update organization dropdown based on selected category
            function updateOrganizationDropdown() {
                const selectedOption = categorySelect.options[categorySelect.selectedIndex];
                const categoryName = selectedOption.getAttribute('data-category-name');
                const organizationGroup = document.querySelector('.organization-group');
                
                // Show organization dropdown only for CBAA and AO categories
                if (categoryName && (categoryName === 'CBAA' || categoryName === 'AO')) {
                    organizationGroup.style.display = 'flex';
                    
                    // Enable all options first
                    for (let option of organizationSelect.options) {
                        option.style.display = 'block';
                    }
                    
                    // If a category is selected, filter organizations
                    if (categorySelect.value) {
                        const categoryId = categorySelect.value;
                        for (let option of organizationSelect.options) {
                            if (option.value === '') continue; // Skip the "Select Organization" option
                            
                            const orgCategoryId = option.getAttribute('data-category');
                            if (orgCategoryId === categoryId) {
                                option.style.display = 'block';
                            } else {
                                option.style.display = 'none';
                            }
                        }
                    }
                    
                    // Reset organization selection if it doesn't match the category
                    const selectedOrgOption = organizationSelect.options[organizationSelect.selectedIndex];
                    if (selectedOrgOption.value !== '' && selectedOrgOption.getAttribute('data-category') !== categorySelect.value) {
                        organizationSelect.value = '';
                    }
                } else {
                    organizationGroup.style.display = 'none';
                    organizationSelect.value = '';
                }
            }
            
            // Initial check on page load
            updateOrganizationDropdown();
            
            // Add event listener for category changes
            categorySelect.addEventListener('change', function() {
                updateOrganizationDropdown();
                // Auto-submit form when category changes
                filterForm.submit();
            });

            // Add event listener for organization changes
            organizationSelect.addEventListener('change', function() {
                filterForm.submit();
            });
            
            // Filter buttons functionality
            const filterButtons = document.querySelectorAll('.filter-btn');
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const type = this.getAttribute('data-type');
                    const url = new URL(window.location.href);
                    url.searchParams.set('type', type);
                    // Preserve category and organization filters
                    if (categorySelect.value) {
                        url.searchParams.set('category', categorySelect.value);
                    }
                    if (organizationSelect.value) {
                        url.searchParams.set('organization', organizationSelect.value);
                    }
                    window.location.href = url.toString();
                });
            });
        });

        // Image preview functions
        function previewImage(src, name, position, category = '') {
            const modal = document.getElementById('imagePreviewModal');
            const imageContainer = document.getElementById('previewImageContainer');
            const candidateName = document.getElementById('previewCandidateName');
            const candidateDetails = document.getElementById('previewCandidateDetails');
            const noImageText = document.getElementById('noImageText');
            
            // Clear previous content
            imageContainer.innerHTML = '';
            
            if (src) {
                const img = document.createElement('img');
                img.src = src;
                img.alt = 'Candidate Photo';
                imageContainer.appendChild(img);
                noImageText.style.display = 'none';
            } else {
                const placeholder = document.createElement('div');
                placeholder.className = 'preview-placeholder';
                placeholder.innerHTML = '<i class="fas fa-user"></i><span>No Photo Available</span>';
                imageContainer.appendChild(placeholder);
                noImageText.style.display = 'block';
            }
            
            candidateName.textContent = name;
            candidateDetails.textContent = position + (category ? ` • ${category}` : '');
            
            modal.style.display = 'flex';
        }

        function closePreview() {
            document.getElementById('imagePreviewModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('imagePreviewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePreview();
            }
        });

        // Sidebar toggle function
        function toggleSidebar() {
            const sidebar = document.querySelector('aside');
            sidebar.classList.toggle('active');
        }
    </script>
</body>
</html>
<?php 
ob_end_flush();
$conn->close(); 