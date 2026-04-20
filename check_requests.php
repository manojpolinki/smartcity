<?php
// check_requests.php - Debug script to check service requests
require_once 'config/db.php';

echo "<h2>Service Requests in Database</h2>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr style='background: #2c6e2f; color: white;'>
        <th>ID</th>
        <th>User ID</th>
        <th>Service ID</th>
        <th>Request Details</th>
        <th>Status</th>
        <th>Date</th>
      </tr>";

try {
    $stmt = $pdo->query("SELECT * FROM service_requests ORDER BY id DESC");
    while ($row = $stmt->fetch()) {
        $color = '';
        if ($row['status'] == 'pending') $color = '#fef3c7';
        elseif ($row['status'] == 'approved') $color = '#dbeafe';
        elseif ($row['status'] == 'completed') $color = '#dcfce7';
        elseif ($row['status'] == 'rejected') $color = '#fee2e2';
        
        echo "<tr style='background: $color'>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['user_id']}</td>";
        echo "<td>{$row['service_id']}</td>";
        echo "<td>" . htmlspecialchars(substr($row['request_details'], 0, 50)) . "...</td>";
        echo "<td><strong>{$row['status']}</strong></td>";
        echo "<td>{$row['requested_at']}</td>";
        echo "</tr>";
    }
} catch (PDOException $e) {
    echo "<tr><td colspan='6'>Error: " . $e->getMessage() . "</td></tr>";
}
echo "</table>";

echo "<h2>Update Status Test</h2>";
echo "<form method='POST'>
        <input type='number' name='request_id' placeholder='Request ID' required>
        <select name='new_status'>
            <option value='pending'>Pending</option>
            <option value='approved'>Approved</option>
            <option value='in_progress'>In Progress</option>
            <option value='completed'>Completed</option>
            <option value='rejected'>Rejected</option>
        </select>
        <button type='submit' name='update'>Update Status</button>
      </form>";

if (isset($_POST['update'])) {
    $id = $_POST['request_id'];
    $status = $_POST['new_status'];
    $stmt = $pdo->prepare("UPDATE service_requests SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $id])) {
        echo "<p style='color: green'>✅ Request #$id updated to $status</p>";
        echo "<meta http-equiv='refresh' content='2'>";
    } else {
        echo "<p style='color: red'>❌ Update failed</p>";
    }
}

echo "<p><a href='dashboard-government.php'>Go to Government Dashboard</a></p>";
?>