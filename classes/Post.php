<?php
// classes/Post.php
// Purpose: Manages all post-related actions like creation, deletion, and interactions.

class Post {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Create a new post.
     * @param int $userId
     * @param string $description
     * @param array $imageFile
     * @return int|string - The new post ID on success, error message on failure.
     */
    public function create($userId, $description, $imageFile) {
        // --- Validate Image ---
        if (!isset($imageFile) || $imageFile['error'] !== 0) {
            return "An image is required to create a post.";
        }

        // --- Handle Image Upload ---
        $uploadDir = '../uploads/post_images/';
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        $fileName = basename($imageFile['name']);
        $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($imageFile['size'] > 5242880) { // 5MB limit
            return "Post image size must be less than 5MB.";
        }
        if (!in_array($fileType, $allowedTypes)) {
            return "Invalid image type for post.";
        }

        $imagePath = uniqid('post_') . '.' . $fileType;
        if (!move_uploaded_file($imageFile['tmp_name'], $uploadDir . $imagePath)) {
            return "Failed to upload post image.";
        }

        // --- Insert Post into Database ---
        $this->db->query('INSERT INTO posts (user_id, description, image_path) VALUES (:user_id, :description, :image_path)');
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':description', $description);
        $this->db->bind(':image_path', $imagePath);

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        } else {
            return "Could not create post.";
        }
    }

    /**
     * Get all posts for a specific user.
     * @param int $userId
     * @return array
     */
    public function getPostsByUserId($userId) {
        $this->db->query('SELECT * FROM posts WHERE user_id = :user_id ORDER BY created_at DESC');
        $this->db->bind(':user_id', $userId);
        return $this->db->resultSet();
    }
    
    /**
     * Get a single post by its ID.
     * @param int $postId
     * @return array
     */
    public function getPostById($postId) {
        $this->db->query('SELECT * FROM posts WHERE id = :id');
        $this->db->bind(':id', $postId);
        return $this->db->single();
    }

    /**
     * Delete a post.
     * @param int $postId
     * @param int $userId - The ID of the user attempting to delete the post.
     * @return bool
     */
    public function delete($postId, $userId) {
        $post = $this->getPostById($postId);

        // --- Authorization Check ---
        if (!$post || $post['user_id'] != $userId) {
            return false; // User does not own this post
        }

        // --- Delete Image File from Server ---
        $imageFilePath = '../uploads/post_images/' . $post['image_path'];
        if (file_exists($imageFilePath)) {
            unlink($imageFilePath);
        }

        // --- Delete Post from Database ---
        $this->db->query('DELETE FROM posts WHERE id = :id');
        $this->db->bind(':id', $postId);
        return $this->db->execute();
    }

    /**
     * Handle a user interaction (like/dislike) with a post.
     * @param int $postId
     * @param int $userId
     * @param string $type - 'like' or 'dislike'
     */
    public function interact($postId, $userId, $type) {
        // Check for existing interaction
        $this->db->query('SELECT * FROM post_interactions WHERE post_id = :post_id AND user_id = :user_id');
        $this->db->bind(':post_id', $postId);
        $this->db->bind(':user_id', $userId);
        $existing = $this->db->single();

        if ($existing) {
            // If user clicks the same button again, remove interaction
            if ($existing['interaction_type'] == $type) {
                $this->db->query('DELETE FROM post_interactions WHERE id = :id');
                $this->db->bind(':id', $existing['id']);
            } else {
                // If user clicks the other button, update interaction
                $this->db->query('UPDATE post_interactions SET interaction_type = :type WHERE id = :id');
                $this->db->bind(':type', $type);
                $this->db->bind(':id', $existing['id']);
            }
        } else {
            // No existing interaction, so insert a new one
            $this->db->query('INSERT INTO post_interactions (post_id, user_id, interaction_type) VALUES (:post_id, :user_id, :type)');
            $this->db->bind(':post_id', $postId);
            $this->db->bind(':user_id', $userId);
            $this->db->bind(':type', $type);
        }
        $this->db->execute();
    }

    /**
     * Get the counts of likes and dislikes for a post.
     * @param int $postId
     * @return array - ['likes' => count, 'dislikes' => count]
     */
    public function getInteractionCounts($postId) {
        // Count likes
        $this->db->query("SELECT COUNT(*) as count FROM post_interactions WHERE post_id = :post_id AND interaction_type = 'like'");
        $this->db->bind(':post_id', $postId);
        $likes = $this->db->single()['count'];

        // Count dislikes
        $this->db->query("SELECT COUNT(*) as count FROM post_interactions WHERE post_id = :post_id AND interaction_type = 'dislike'");
        $this->db->bind(':post_id', $postId);
        $dislikes = $this->db->single()['count'];

        return ['likes' => $likes, 'dislikes' => $dislikes];
    }
}
?>
