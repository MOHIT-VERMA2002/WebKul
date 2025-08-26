<?php
// classes/User.php
// Purpose: Manages all user-related actions like registration, login, and profile updates.

class User {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Register a new user.
     * @param array $data - User registration data (full_name, email, password, dob).
     * @param array $file - The uploaded profile picture file.
     * @return bool|string - True on success, error message string on failure.
     */
    public function register($data, $file) {
        // --- Server-side Validation ---
        if (empty($data['full_name']) || empty($data['email']) || empty($data['password']) || empty($data['dob'])) {
            return "All fields are required.";
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return "Invalid email format.";
        }
        if (strlen($data['password']) < 6) {
            return "Password must be at least 6 characters long.";
        }
        if ($this->findUserByEmail($data['email'])) {
            return "Email is already taken.";
        }

        // --- Handle Profile Picture Upload ---
        $profilePicName = 'default.png'; // Default picture
        if (isset($file['name']) && $file['error'] == 0) {
            $uploadDir = __DIR__ . '/../uploads/profile_pics/'; // absolute path
            $uploadDirRelative = 'uploads/profile_pics/';       // relative path for DB
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
            $fileName = basename($file['name']);
            $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($file['size'] > 2097152) { // 2MB limit
                return "Profile picture size must be less than 2MB.";
            }
            if (!in_array($fileType, $allowedTypes)) {
                return "Invalid file type. Only JPG, PNG, and GIF are allowed.";
            }

            // Create a unique filename to prevent overwriting
            $profilePicName = uniqid('user_') . '.' . $fileType;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $profilePicName)) {
                return "Failed to upload profile picture.";
            }

            // Save relative path in DB
            $profilePicName = $uploadDirRelative . $profilePicName;
        }

        // --- Hash Password ---
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

        // --- Insert User into Database ---
        $this->db->query('INSERT INTO users (full_name, email, password, dob, profile_picture) VALUES (:name, :email, :password, :dob, :pic)');
        $this->db->bind(':name', $data['full_name']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':dob', $data['dob']);
        $this->db->bind(':pic', $profilePicName);

        if ($this->db->execute()) {
            return true;
        } else {
            return "Something went wrong. Please try again.";
        }
    }

    /**
     * Log in a user.
     * @param string $email
     * @param string $password
     * @return bool - True on success, false on failure.
     */
    public function login($email, $password) {
        $user = $this->findUserByEmail($email);

        if ($user) {
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Create session
                $_SESSION['user_id'] = $user['id'];
                return true;
            }
        }
        return false;
    }

    /**
     * Find a user by their email address.
     * @param string $email
     * @return mixed - User data array if found, false otherwise.
     */
    public function findUserByEmail($email) {
        $this->db->query('SELECT * FROM users WHERE email = :email');
        $this->db->bind(':email', $email);
        return $this->db->single();
    }

    /**
     * Get user data by their ID.
     * @param int $id
     * @return mixed - User data array if found, false otherwise.
     */
    public function getUserById($id) {
        $this->db->query('SELECT id, full_name, email, dob, profile_picture FROM users WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    /**
     * Update user profile information.
     * @param int $userId
     * @param string $field
     * @param string $value
     * @return bool
     */
    public function updateProfileField($userId, $field, $value) {
        // Whitelist editable fields to prevent malicious updates
        $allowedFields = ['full_name', 'dob'];
        if (!in_array($field, $allowedFields)) {
            return false;
        }

        $this->db->query("UPDATE users SET {$field} = :value WHERE id = :id");
        $this->db->bind(':value', $value);
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }

    /**
     * Update user profile picture.
     * @param int $userId
     * @param array $file
     * @return string|bool - New filename on success, error message on fail.
     */
    public function updateProfilePicture($userId, $file) {
        $uploadDir = __DIR__ . '/../uploads/profile_pics/'; // absolute path
        $uploadDirRelative = 'uploads/profile_pics/';       // relative path for DB
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif','jfif'];
        $fileName = basename($file['name']);
        $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($file['size'] > 2097152) { // 2MB
            return "File is too large.";
        }
        if (!in_array($fileType, $allowedTypes)) {
            return "Invalid file type.";
        }

        $newFileName = uniqid('user_') . '.' . $fileType;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
            $this->db->query('UPDATE users SET profile_picture = :pic WHERE id = :id');
            $this->db->bind(':pic', $uploadDirRelative . $newFileName);
            $this->db->bind(':id', $userId);
            if ($this->db->execute()) {
                return $uploadDirRelative . $newFileName;
            }
        }
        return "Failed to upload file.";
    }
}
?>
