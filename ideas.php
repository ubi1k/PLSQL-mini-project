<?php
// 1. DATABASE CONFIGURATION
// These are the default XAMPP settings.
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tech_ideas";

// Initialize variables for editing state
$is_editing = false;
$edit_idea = null;
$error_message = '';

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. HANDLING DELETION (DELETE operation)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM ideas WHERE id = ?");
    $stmt->bind_param("i", $id); 
    
    if ($stmt->execute()) {
        header("Location: ideas.php");
        exit();
    } else {
        $error_message = "Error deleting record: " . $conn->error;
    }
    $stmt->close();
}

// 3. HANDLING EDIT REQUEST (PRE-LOAD DATA)
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $is_editing = true;
    
    $stmt = $conn->prepare("SELECT id, title, idea_text FROM ideas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $edit_idea = $result->fetch_assoc();
    }
    $stmt->close();
}

// 4. HANDLING FORM SUBMISSION (CREATE or UPDATE)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $title = $conn->real_escape_string($_POST['title']);
    $idea_text = $conn->real_escape_string($_POST['idea_text']);

    if (!empty($title) && !empty($idea_text)) {
        
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            // --- UPDATE OPERATION (U in CRUD) ---
            $id = intval($_POST['id']);
            $sql = "UPDATE ideas SET title = ?, idea_text = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $title, $idea_text, $id);
            
            if ($stmt->execute()) {
                // Success
                header("Location: ideas.php");
                exit();
            } else {
                $error_message = "Error updating record: " . $conn->error;
            }
            $stmt->close();
        } else {
            // --- CREATE OPERATION (C in CRUD) ---
            $sql = "INSERT INTO ideas (title, idea_text) VALUES ('$title', '$idea_text')";

            if ($conn->query($sql) === TRUE) {
                header("Location: ideas.php");
                exit();
            } else {
                $error_message = "Error: " . $sql . "<br>" . $conn->error;
            }
        }
    } else {
        $error_message = "Please fill in both the title and the idea.";
    }
}


// 5. FETCHING DATA (READ operation)
$sql_select = "SELECT id, title, idea_text, created_at FROM ideas ORDER BY created_at DESC";
$result = $conn->query($sql_select);

$ideas = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $ideas[] = $row;
    }
}

// Close connection (Do this before HTML output)
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Idea Board | XAMPP Project</title>
    <style>
        /* Basic CSS Styling for a clean look */
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f0f2f5;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        h1 {
            color: #1e40af; /* Tailwind-like blue */
            text-align: center;
            margin-bottom: 30px;
        }
        /* Form Styling */
        .form-section {
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 30px;
            background: #f9fafb;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box; 
            font-size: 16px;
        }
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        .submit-btn {
            background-color: <?php echo $is_editing ? '#f97316' : '#1e40af'; ?>; /* Orange if editing, Blue if creating */
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .submit-btn:hover {
             background-color: <?php echo $is_editing ? '#ea580c' : '#1d3680'; ?>;
        }
        .error {
            color: #ef4444; 
            margin-bottom: 15px;
            font-weight: 500;
        }
        /* Ideas List Styling */
        .idea-card {
            background: #fff;
            border: 1px solid #d1d5db;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
        }
        .idea-card h3 {
            margin-top: 0;
            color: #059669; 
            border-bottom: 1px dashed #e5e7eb;
            padding-bottom: 5px;
        }
        .idea-card p {
            white-space: pre-wrap; 
            margin-bottom: 5px;
            flex-grow: 1; 
        }
        .idea-actions {
            display: flex;
            justify-content: flex-end; 
            align-items: center;
            margin-top: 10px;
            gap: 10px;
        }
        .delete-btn, .edit-btn {
            text-decoration: none;
            font-size: 0.9em;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        .edit-btn {
            color: #3b82f6;
            border: 1px solid #bfdbfe;
        }
        .edit-btn:hover {
            background-color: #eff6ff;
            color: #1e40af;
        }
        .delete-btn {
            color: #ef4444; 
            border: 1px solid #fca5a5;
        }
        .delete-btn:hover {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .timestamp {
            font-size: 0.8em;
            color: #6b7280;
            text-align: right;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>🚀 Tech Idea Board</h1>

    <div class="form-section">
        <h2><?php echo $is_editing ? '✍️ Edit Idea' : '✨ Submit a New Idea'; ?></h2>
        <?php if (!empty($error_message)): ?>
            <div class="error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form method="POST" action="ideas.php">
            <!-- Hidden field to tell PHP whether to CREATE or UPDATE -->
            <?php if ($is_editing && $edit_idea): ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_idea['id']); ?>">
            <?php endif; ?>

            <input type="text" name="title" placeholder="Idea Title" 
                   value="<?php echo $is_editing ? htmlspecialchars($edit_idea['title']) : ''; ?>" required>
                   
            <textarea name="idea_text" placeholder="Describe the idea or project..." required><?php echo $is_editing ? htmlspecialchars($edit_idea['idea_text']) : ''; ?></textarea>
            
            <button type="submit" class="submit-btn">
                <?php echo $is_editing ? 'Save Changes' : 'Post Idea'; ?>
            </button>
        </form>
    </div>

    <h2>Existing Ideas</h2>
    <div class="ideas-list">
        <?php if (empty($ideas)): ?>
            <p>No ideas posted yet. Be the first!</p>
        <?php else: ?>
            <?php foreach ($ideas as $idea): ?>
                <div class="idea-card">
                    <h3><?php echo htmlspecialchars($idea['title']); ?></h3>
                    <p><?php echo nl2br(htmlspecialchars($idea['idea_text'])); ?></p>
                    <div class="idea-actions">
                         <!-- Edit Link -->
                        <a href="ideas.php?action=edit&id=<?php echo $idea['id']; ?>" class="edit-btn">
                            Edit
                        </a>
                         <!-- Delete Link -->
                        <a href="ideas.php?action=delete&id=<?php echo $idea['id']; ?>" class="delete-btn" 
                           onclick="return confirm('For real, wanna delete this idea?');">
                            Delete
                        </a>
                    </div>
                    <div class="timestamp">Posted: <?php echo date('M d, Y H:i A', strtotime($idea['created_at'])); ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>