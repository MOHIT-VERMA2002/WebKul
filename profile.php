<?php
require_once 'config.php';

// --- Authorization Check ---
// If user is not logged in, redirect to login page.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$userObj = new User();
$postObj = new Post();

$user = $userObj->getUserById($user_id);
$posts = $postObj->getPostsByUserId($user_id);

// Calculate age from Date of Birth
$dob = new DateTime($user['dob']);
$today = new DateTime('today');
$age = $dob->diff($today)->y;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <h1>Social Network</h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <main class="container profile-grid">
        <!-- Profile Sidebar -->
        <aside class="profile-sidebar">
            <div class="profile-card">
                <div class="profile-pic-wrapper">
                    <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" id="profile-img" alt="Profile Picture">
                    <form id="profile-pic-form" style="display: none;">
                        <input type="file" id="new-profile-pic" name="new_profile_pic" accept="image/*">
                    </form>
                    <button id="change-pic-btn" class="change-pic-btn">✏️</button>
                </div>
                
                <div class="profile-info">
                    <h2 class="editable" data-field="full_name" data-value="<?php echo htmlspecialchars($user['full_name']); ?>">
                        <?php echo htmlspecialchars($user['full_name']); ?>
                    </h2>
                    <p class="email"><?php echo htmlspecialchars($user['email']); ?></p>
                    <p class="age editable" data-field="dob" data-value="<?php echo htmlspecialchars($user['dob']); ?>">
                        Age: <?php echo $age; ?>
                    </p>
                </div>
            </div>
        </aside>

        <!-- Main Content: Posts -->
        <section class="main-content">
            <!-- Add Post Form -->
            <div class="add-post-card">
                <h3>Add Post</h3>
                <form id="add-post-form" enctype="multipart/form-data">
                    <textarea name="description" placeholder="What's on your mind?"></textarea>
                    <div class="add-post-actions">
                        <label for="post-image-input" class="add-image-btn">Add Image</label>
                        <input type="file" id="post-image-input" name="post_image" accept="image/*" required>
                        <button type="submit" class="btn-primary">Post</button>
                    </div>
                    <img id="post-image-preview" class="post-image-preview" src="" alt="Image Preview">
                </form>
            </div>

            <!-- Post Feed -->
            <div id="post-feed">
                <?php if (empty($posts)): ?>
                    <p class="no-posts">You haven't made any posts yet.</p>
                <?php else: ?>
                    <?php foreach ($posts as $post): 
                        $interactions = $postObj->getInteractionCounts($post['id']);
                    ?>
                    <div class="post-card" data-post-id="<?php echo $post['id']; ?>">
                        <div class="post-header">
                            <div class="post-user-info">
                                <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="User">
                                <div>
                                    <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                    <small>Posted on <?php echo date('d M Y', strtotime($post['created_at'])); ?></small>
                                </div>
                            </div>
                            <button class="delete-post-btn">×</button>
                        </div>
                        <p class="post-description"><?php echo htmlspecialchars($post['description']); ?></p>
                        <img src="uploads/post_images/<?php echo htmlspecialchars($post['image_path']); ?>" alt="Post Image" class="post-image">
                        <div class="post-actions">
                            <button class="like-btn">👍 Like <span class="like-count"><?php echo $interactions['likes']; ?></span></button>
                            <button class="dislike-btn">👎 Dislike <span class="dislike-count"><?php echo $interactions['dislikes']; ?></span></button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
