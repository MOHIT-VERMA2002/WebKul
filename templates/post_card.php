<?php
// templates/post_card.php
// This is not a full page, but a snippet to be included by an AJAX handler.
// It receives $newPost and $user variables.

$interactions = $postObj->getInteractionCounts($newPost['id']);
?>
<div class="post-card" data-post-id="<?php echo $newPost['id']; ?>">
    <div class="post-header">
        <div class="post-user-info">
            <img src="uploads/profile_pics/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="User">
            <div>
                <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                <small>Posted on <?php echo date('d M Y', strtotime($newPost['created_at'])); ?></small>
            </div>
        </div>
        <button class="delete-post-btn">×</button>
    </div>
    <p class="post-description"><?php echo htmlspecialchars($newPost['description']); ?></p>
    <img src="uploads/post_images/<?php echo htmlspecialchars($newPost['image_path']); ?>" alt="Post Image" class="post-image">
    <div class="post-actions">
        <button class="like-btn">👍 Like <span class="like-count"><?php echo $interactions['likes']; ?></span></button>
        <button class="dislike-btn">👎 Dislike <span class="dislike-count"><?php echo $interactions['dislikes']; ?></span></button>
    </div>
</div>
