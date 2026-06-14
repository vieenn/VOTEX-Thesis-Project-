<?php
// load_positions.php
include '../../database.php';

if (isset($_GET['org_id'])) {
    $org_id = intval($_GET['org_id']);
    
    // Get organization details
    $org_query = "SELECT o.*, c.categoryName FROM organizations o 
                  LEFT JOIN categories c ON o.category_ID = c.category_ID 
                  WHERE o.organization_ID = $org_id";
    $org_result = $conn->query($org_query);
    $organization = $org_result->fetch_assoc();
    
    if ($organization) {
        // Determine which positions to show based on organization type
        if ($organization['categoryName'] == 'NAO' && $organization['department_ID'] === NULL) {
            // NAO organizations with NULL department (visible to all) use USG-style positions
            $positions_query = "SELECT * FROM positions WHERE (organization_ID IS NULL AND category_ID = 4) ORDER BY positionName";
            
            // Check if NAO positions exist, if not, create them from USG positions
            $check_nao_positions = $conn->query("SELECT COUNT(*) as count FROM positions WHERE category_ID = 4 AND organization_ID IS NULL");
            $nao_positions_count = $check_nao_positions->fetch_assoc()['count'];
            
            if ($nao_positions_count == 0) {
                // Insert USG-style positions for NAO
                $usg_positions = $conn->query("SELECT positionName FROM positions WHERE category_ID = 1 AND organization_ID IS NULL");
                while($usg_pos = $usg_positions->fetch_assoc()) {
                    $conn->query("INSERT INTO positions (positionName, category_ID, organization_ID) VALUES ('{$usg_pos['positionName']}', 4, NULL)");
                }
            }
        } elseif ($organization['categoryName'] == 'NAO' && $organization['department_ID'] !== NULL) {
            // Department-specific NAO organizations (like MAHICA, AWS) use AO-style positions
            $positions_query = "SELECT * FROM positions WHERE (organization_ID IS NULL AND category_ID = 2) ORDER BY positionName";
        } else {
            // All other organizations use their category's positions
            $positions_query = "SELECT * FROM positions WHERE (organization_ID = $org_id OR (organization_ID IS NULL AND category_ID = {$organization['category_ID']})) ORDER BY positionName";
        }
        
        $positions_result = $conn->query($positions_query);
        
        if ($positions_result->num_rows > 0): ?>
            <div class="positions-list">
                <?php while($position = $positions_result->fetch_assoc()): ?>
                    <div class="position-item">
                        <span class="position-name"><?php echo $position['positionName']; ?></span>
                        <div class="position-actions">
                            <button class="action-btn-small btn-warning" onclick="openEditPositionModal(<?php echo $position['position_ID']; ?>, '<?php echo addslashes($position['positionName']); ?>', <?php echo $org_id; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="organization_Management.php?delete_position=<?php echo $position['position_ID']; ?>&org_id=<?php echo $org_id; ?>&view=list" 
                               class="action-btn-small btn-secondary" 
                               onclick="return confirm('Are you sure you want to delete this position?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Add Position Form -->
            <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e8eaf6;">
                <form method="POST" action="organization_Management.php" style="display: flex; gap: 10px; align-items: center;">
                    <input type="hidden" name="category_ID" value="<?php echo $organization['category_ID']; ?>">
                    <input type="hidden" name="organization_ID" value="<?php echo $org_id; ?>">
                    <input type="text" name="positionName" placeholder="Enter new position name" required style="flex: 1;">
                    <button type="submit" class="btn btn-success btn-sm" name="add_position">
                        <i class="fas fa-plus"></i> Add Position
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-tie"></i>
                <p>No positions added yet</p>
            </div>
            
            <!-- Add Position Form (even when no positions exist) -->
            <div style="margin-top: 20px;">
                <form method="POST" action="organization_Management.php" style="display: flex; gap: 10px; align-items: center;">
                    <input type="hidden" name="category_ID" value="<?php echo $organization['category_ID']; ?>">
                    <input type="hidden" name="organization_ID" value="<?php echo $org_id; ?>">
                    <input type="text" name="positionName" placeholder="Enter new position name" required style="flex: 1;">
                    <button type="submit" class="btn btn-success btn-sm" name="add_position">
                        <i class="fas fa-plus"></i> Add Position
                    </button>
                </form>
            </div>
        <?php endif;
    }
}
?>