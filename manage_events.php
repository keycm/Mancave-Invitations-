<?php
include 'config.php';

try {
    $action = $_POST['action'] ?? '';

    // --- UPDATE SECTION INFO (Image + Text + Tag) ---
    if ($action === 'update_section_info') {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        
        // 1. Save text description
        $desc = trim($_POST['section_description'] ?? '');
        if (!empty($desc)) {
            file_put_contents('uploads/events_desc.txt', $desc);
        }

        // 2. Save tag title
        $tag = trim($_POST['section_tag'] ?? '');
        if (!empty($tag)) {
            file_put_contents('uploads/events_tag.txt', $tag);
        }

        // 3. Save Image if uploaded (optional)
        if (isset($_FILES['section_image']) && $_FILES['section_image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['section_image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) throw new Exception("Invalid file type. Only JPG, PNG, WEBP allowed.");

            $target = "uploads/events_section.jpg"; 
            if (!move_uploaded_file($_FILES['section_image']['tmp_name'], $target)) {
                throw new Exception("Failed to save image file.");
            }
        }
        
        header("Location: content.php?success=SectionUpdated#events");
        exit;
    }

    // --- JSON API RESPONSES BELOW ---
    header('Content-Type: application/json');

    if ($action === 'save') {
        $id = $_POST['id'] ?? '';
        $title = $_POST['title'] ?? '';
        $date = $_POST['event_date'] ?? '';
        
        // Combine Start and End time
        $start = $_POST['start_time'] ?? '';
        $end = $_POST['end_time'] ?? '';
        $time = $start . '|' . $end; // Saved together so DB doesn't need to change
        
        $location = $_POST['location'] ?? '';

        if (empty($title) || empty($date)) throw new Exception("Title and Date are required.");

        if ($id) {
            $stmt = $conn->prepare("UPDATE events SET title=?, event_date=?, event_time=?, location=? WHERE id=?");
            $stmt->bind_param("ssssi", $title, $date, $time, $location, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO events (title, event_date, event_time, location) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $title, $date, $time, $location);
        }

        if ($stmt->execute()) echo json_encode(['success' => true]);
        else throw new Exception($stmt->error);
        $stmt->close();
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        // 1. Fetch Event Data
        $res = $conn->query("SELECT * FROM events WHERE id=$id");
        if ($row = $res->fetch_assoc()) {
            // 2. Prepare Trash Data
            $trashName = $row['title'] . '|' . json_encode($row);
            
            // 3. Insert into Trash
            $stmt = $conn->prepare("INSERT INTO trash_bin (item_id, item_name, source, deleted_at) VALUES (?, ?, 'events', NOW())");
            $stmt->bind_param("is", $id, $trashName);
            $stmt->execute();
            $stmt->close();
            
            // 4. Delete from Events
            $conn->query("DELETE FROM events WHERE id=$id");
            echo json_encode(['success' => true]);
        } else {
            throw new Exception("Event not found");
        }
        exit;
    }

} catch (Exception $e) {
    // If headers not sent (e.g. upload error), redirect with error
    if (!headers_sent() && isset($_POST['action']) && $_POST['action'] === 'update_section_info') {
        header("Location: content.php?error=" . urlencode($e->getMessage()) . "#events");
        exit;
    }
    // Otherwise return JSON
    if (!headers_sent()) header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>