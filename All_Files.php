php<?php
// setup.php - Run this once to create database tables
$host = "localhost"; // Change this to your actual database host (e.g., if it's a cloud DB like AWS RDS, use the endpoint)
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    type ENUM('employer', 'jobseeker') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// Create companies table for employers
$sql = "CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    company_name VARCHAR(255) NOT NULL,
    description TEXT,
    location VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql);

// Create profiles table for job seekers
$sql = "CREATE TABLE IF NOT EXISTS profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(255),
    skills TEXT,
    resume_url VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql);

// Create jobs table
$sql = "CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    requirements TEXT NOT NULL,
    salary_min INT,
    salary_max INT,
    location VARCHAR(255) NOT NULL,
    category VARCHAR(255) NOT NULL,
    industry VARCHAR(255) NOT NULL,
    job_type ENUM('full-time', 'part-time', 'remote') NOT NULL,
    experience VARCHAR(100) NOT NULL,
    employer_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql);

// Create applications table
$sql = "CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    user_id INT NOT NULL,
    resume_url VARCHAR(255) NOT NULL,
    status ENUM('applied', 'shortlisted', 'rejected') DEFAULT 'applied',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql);

echo "Database tables created successfully.";
$conn->close();
?>
php<?php
// index.php - Homepage displaying featured job listings and trending categories
session_start();

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch featured jobs (latest 5)
$featured_sql = "SELECT * FROM jobs ORDER BY created_at DESC LIMIT 5";
$featured_result = $conn->query($featured_sql);

// Fetch trending categories (top 5 by count)
$trending_sql = "SELECT category, COUNT(*) as count FROM jobs GROUP BY category ORDER BY count DESC LIMIT 5";
$trending_result = $conn->query($trending_sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Portal - Home</title>
    <style>
        /* Amazing CSS: Modern, clean, professional design with gradients, shadows, and animations */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            color: #333;
        }
        header {
            background: #007bff;
            color: white;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        nav {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        nav a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        nav a:hover {
            color: #ffdd57;
        }
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        .section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            transition: transform 0.3s;
        }
        .section:hover {
            transform: translateY(-5px);
        }
        h2 {
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .job-list, .category-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .job-card, .category-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            transition: box-shadow 0.3s;
        }
        .job-card:hover, .category-card:hover {
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .job-card h3 {
            margin: 0 0 10px;
            color: #333;
        }
        .job-card p {
            margin: 5px 0;
            font-size: 14px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0056b3;
        }
        /* Responsive design */
        @media (max-width: 768px) {
            .job-list, .category-list {
                grid-template-columns: 1fr;
            }
            header {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>Job Portal - Inspired by Rozee.pk</h1>
        <nav>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profile.php">Profile</a>
                <?php if ($_SESSION['type'] == 'employer'): ?>
                    <a href="post_job.php">Post Job</a>
                    <a href="view_applications.php">View Applications</a>
                <?php else: ?>
                    <a href="search_jobs.php">Search Jobs</a>
                    <a href="track_applications.php">Track Applications</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="signup.php">Signup</a>
                <a href="search_jobs.php">Search Jobs</a>
            <?php endif; ?>
        </nav>
    </header>
    <div class="container">
        <div class="section">
            <h2>Featured Jobs</h2>
            <div class="job-list">
                <?php if ($featured_result->num_rows > 0): ?>
                    <?php while ($job = $featured_result->fetch_assoc()): ?>
                        <div class="job-card">
                            <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                            <p>Location: <?php echo htmlspecialchars($job['location']); ?></p>
                            <p>Salary: <?php echo $job['salary_min'] . ' - ' . $job['salary_max']; ?></p>
                            <p>Type: <?php echo htmlspecialchars($job['job_type']); ?></p>
                            <a href="job_details.php?id=<?php echo $job['id']; ?>"><button>View Details</button></a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No featured jobs available.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="section">
            <h2>Trending Categories</h2>
            <div class="category-list">
                <?php if ($trending_result->num_rows > 0): ?>
                    <?php while ($cat = $trending_result->fetch_assoc()): ?>
                        <div class="category-card">
                            <h3><?php echo htmlspecialchars($cat['category']); ?></h3>
                            <p><?php echo $cat['count']; ?> jobs</p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No trending categories.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        // JS for any dynamic behavior, e.g., smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>
php<?php
// signup.php - User signup with type selection
session_start();
if (isset($_SESSION['user_id'])) {
    echo "<script>window.location.href = 'index.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $type = $_POST['type'];

    $sql = "INSERT INTO users (email, password, type) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $email, $password, $type);
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['type'] = $type;

        if ($type == 'employer') {
            $sql_company = "INSERT INTO companies (user_id, company_name) VALUES (?, 'Default Company')";
            $stmt_company = $conn->prepare($sql_company);
            $stmt_company->bind_param("i", $user_id);
            $stmt_company->execute();
        } else {
            $sql_profile = "INSERT INTO profiles (user_id) VALUES (?)";
            $stmt_profile = $conn->prepare($sql_profile);
            $stmt_profile->bind_param("i", $user_id);
            $stmt_profile->execute();
        }

        echo "<script>window.location.href = 'profile.php';</script>";
    } else {
        $message = "Error: " . $conn->error;
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup</title>
    <style>
        /* Amazing CSS: Sleek form with animations */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 400px;
            transition: transform 0.3s;
        }
        .form-container:hover {
            transform: scale(1.02);
        }
        h2 {
            text-align: center;
            color: #007bff;
        }
        input, select {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            transition: border 0.3s;
        }
        input:focus, select:focus {
            border: 1px solid #007bff;
        }
        button {
            width: 100%;
            background: #007bff;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0056b3;
        }
        p {
            text-align: center;
            color: red;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .form-container {
                width: 90%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Signup</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="type" required>
                <option value="">Select Type</option>
                <option value="employer">Employer</option>
                <option value="jobseeker">Job Seeker</option>
            </select>
            <button type="submit">Signup</button>
        </form>
        <p><?php echo $message; ?></p>
        <p>Already have an account? <a href="login.php">Login</a></p>
    </div>
    <script>
        // JS for form validation or redirection if needed
        document.querySelector('form').addEventListener('submit', function(e) {
            // Basic client-side validation
            if (document.querySelector('select').value === '') {
                e.preventDefault();
                alert('Please select user type');
            }
        });
    </script>
</body>
</html>
php<?php
// login.php - User login
session_start();
if (isset($_SESSION['user_id'])) {
    echo "<script>window.location.href = 'index.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['type'] = $user['type'];
            echo "<script>window.location.href = 'index.php';</script>";
        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "No user found.";
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        /* Similar amazing CSS as signup */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 400px;
            transition: transform 0.3s;
        }
        .form-container:hover {
            transform: scale(1.02);
        }
        h2 {
            text-align: center;
            color: #007bff;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            transition: border 0.3s;
        }
        input:focus {
            border: 1px solid #007bff;
        }
        button {
            width: 100%;
            background: #007bff;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0056b3;
        }
        p {
            text-align: center;
            color: red;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .form-container {
                width: 90%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Login</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <p><?php echo $message; ?></p>
        <p>Don't have an account? <a href="signup.php">Signup</a></p>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
php<?php
// logout.php - Logout user
session_start();
session_destroy();
echo "<script>window.location.href = 'index.php';</script>";
?>
php<?php
// profile.php - Profile management based on type
session_start();
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href = 'login.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$type = $_SESSION['type'];
$user_id = $_SESSION['user_id'];
$message = "";

if ($type == 'employer') {
    // Fetch company profile
    $sql = "SELECT * FROM companies WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $company = $result->fetch_assoc();
    $stmt->close();

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $company_name = $_POST['company_name'];
        $description = $_POST['description'];
        $location = $_POST['location'];

        $update_sql = "UPDATE companies SET company_name = ?, description = ?, location = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssi", $company_name, $description, $location, $user_id);
        if ($update_stmt->execute()) {
            $message = "Profile updated successfully.";
            // Refresh company data
            $company['company_name'] = $company_name;
            $company['description'] = $description;
            $company['location'] = $location;
        } else {
            $message = "Error updating profile.";
        }
        $update_stmt->close();
    }
} else {
    // Fetch seeker profile
    $sql = "SELECT * FROM profiles WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();
    $stmt->close();

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $full_name = $_POST['full_name'];
        $skills = $_POST['skills'];

        $update_sql = "UPDATE profiles SET full_name = ?, skills = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssi", $full_name, $skills, $user_id);

        // Handle resume upload
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
            $upload_dir = 'resumes/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $resume_url = $upload_dir . basename($_FILES['resume']['name']);
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $resume_url)) {
                $update_sql = "UPDATE profiles SET full_name = ?, skills = ?, resume_url = ? WHERE user_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("sssi", $full_name, $skills, $resume_url, $user_id);
            } else {
                $message = "Error uploading resume.";
            }
        }

        if ($update_stmt->execute()) {
            $message = "Profile updated successfully.";
            // Refresh profile data
            $profile['full_name'] = $full_name;
            $profile['skills'] = $skills;
            if (isset($resume_url)) $profile['resume_url'] = $resume_url;
        } else {
            $message = "Error updating profile.";
        }
        $update_stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <style>
        /* Amazing CSS for profile */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h2 {
            color: #007bff;
        }
        form {
            display: flex;
            flex-direction: column;
        }
        label {
            margin: 10px 0 5px;
        }
        input, textarea {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            transition: border 0.3s;
        }
        input:focus, textarea:focus {
            border: 1px solid #007bff;
        }
        button {
            margin-top: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0056b3;
        }
        p {
            text-align: center;
            color: green;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><?php echo ucfirst($type); ?> Profile</h2>
        <form method="POST" enctype="multipart/form-data">
            <?php if ($type == 'employer'): ?>
                <label>Company Name</label>
                <input type="text" name="company_name" value="<?php echo htmlspecialchars($company['company_name'] ?? ''); ?>" required>
                <label>Description</label>
                <textarea name="description"><?php echo htmlspecialchars($company['description'] ?? ''); ?></textarea>
                <label>Location</label>
                <input type="text" name="location" value="<?php echo htmlspecialchars($company['location'] ?? ''); ?>">
            <?php else: ?>
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($profile['full_name'] ?? ''); ?>">
                <label>Skills (comma-separated)</label>
                <textarea name="skills"><?php echo htmlspecialchars($profile['skills'] ?? ''); ?></textarea>
                <label>Upload Resume</label>
                <input type="file" name="resume" accept=".pdf,.doc,.docx">
                <?php if (isset($profile['resume_url'])): ?>
                    <p>Current Resume: <a href="<?php echo $profile['resume_url']; ?>" target="_blank">View</a></p>
                <?php endif; ?>
            <?php endif; ?>
            <button type="submit">Update Profile</button>
        </form>
        <p><?php echo $message; ?></p>
        <a href="index.php"><button>Back to Home</button></a>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
php<?php
// post_job.php - Employer posts a job
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'employer') {
    echo "<script>window.location.href = 'login.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $requirements = $_POST['requirements'];
    $salary_min = $_POST['salary_min'];
    $salary_max = $_POST['salary_max'];
    $location = $_POST['location'];
    $category = $_POST['category'];
    $industry = $_POST['industry'];
    $job_type = $_POST['job_type'];
    $experience = $_POST['experience'];
    $employer_id = $_SESSION['user_id'];

    $sql = "INSERT INTO jobs (title, description, requirements, salary_min, salary_max, location, category, industry, job_type, experience, employer_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssiisssssi", $title, $description, $requirements, $salary_min, $salary_max, $location, $category, $industry, $job_type, $experience, $employer_id);
    if ($stmt->execute()) {
        $message = "Job posted successfully.";
    } else {
        $message = "Error: " . $conn->error;
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Job</title>
    <style>
        /* Amazing CSS for form */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h2 {
            color: #007bff;
        }
        form {
            display: flex;
            flex-direction: column;
        }
        label {
            margin: 10px 0 5px;
        }
        input, textarea, select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            transition: border 0.3s;
        }
        input:focus, textarea:focus, select:focus {
            border: 1px solid #007bff;
        }
        button {
            margin-top: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0056b3;
        }
        p {
            text-align: center;
            color: green;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Post a Job</h2>
        <form method="POST">
            <label>Title</label>
            <input type="text" name="title" required>
            <label>Description</label>
            <textarea name="description" required></textarea>
            <label>Requirements</label>
            <textarea name="requirements" required></textarea>
            <label>Salary Min</label>
            <input type="number" name="salary_min">
            <label>Salary Max</label>
            <input type="number" name="salary_max">
            <label>Location</label>
            <input type="text" name="location" required>
            <label>Category</label>
            <input type="text" name="category" required>
            <label>Industry</label>
            <input type="text" name="industry" required>
            <label>Job Type</label>
            <select name="job_type" required>
                <option value="full-time">Full-time</option>
                <option value="part-time">Part-time</option>
                <option value="remote">Remote</option>
            </select>
            <label>Experience</label>
            <input type="text" name="experience" required placeholder="e.g., 2-5 years">
            <button type="submit">Post Job</button>
        </form>
        <p><?php echo $message; ?></p>
        <a href="index.php"><button>Back to Home</button></a>
    </div>
    <script>
        // JS for form
    </script>
</body>
</html>
php<?php
// search_jobs.php - Job search with filters
session_start();

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Build query based on filters
$where = [];
$params = [];
$types = "";

if (isset($_GET['category']) && $_GET['category'] != '') {
    $where[] = "category LIKE ?";
    $params[] = "%" . $_GET['category'] . "%";
    $types .= "s";
}
if (isset($_GET['location']) && $_GET['location'] != '') {
    $where[] = "location LIKE ?";
    $params[] = "%" . $_GET['location'] . "%";
    $types .= "s";
}
if (isset($_GET['industry']) && $_GET['industry'] != '') {
    $where[] = "industry LIKE ?";
    $params[] = "%" . $_GET['industry'] . "%";
    $types .= "s";
}
if (isset($_GET['salary_min']) && $_GET['salary_min'] != '') {
    $where[] = "salary_max >= ?";
    $params[] = $_GET['salary_min'];
    $types .= "i";
}
if (isset($_GET['salary_max']) && $_GET['salary_max'] != '') {
    $where[] = "salary_min <= ?";
    $params[] = $_GET['salary_max'];
    $types .= "i";
}
if (isset($_GET['job_type']) && $_GET['job_type'] != '') {
    $where[] = "job_type = ?";
    $params[] = $_GET['job_type'];
    $types .= "s";
}
if (isset($_GET['experience']) && $_GET['experience'] != '') {
    $where[] = "experience LIKE ?";
    $params[] = "%" . $_GET['experience'] . "%";
    $types .= "s";
}

$sql = "SELECT * FROM jobs";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Jobs</title>
    <style>
        /* Amazing CSS for search */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: auto;
        }
        .filter-form {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 30px;
        }
        input, select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            grid-column: span 2;
            background: #007bff;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .job-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .job-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }
        .job-card h3 {
            margin: 0 0 10px;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            button {
                grid-column: 1;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Search Jobs</h2>
        <form class="filter-form" method="GET">
            <input type="text" name="category" placeholder="Category">
            <input type="text" name="location" placeholder="Location">
            <input type="text" name="industry" placeholder="Industry">
            <input type="number" name="salary_min" placeholder="Min Salary">
            <input type="number" name="salary_max" placeholder="Max Salary">
            <select name="job_type">
                <option value="">Job Type</option>
                <option value="full-time">Full-time</option>
                <option value="part-time">Part-time</option>
                <option value="remote">Remote</option>
            </select>
            <input type="text" name="experience" placeholder="Experience">
            <button type="submit">Search</button>
        </form>
        <div class="job-list">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($job = $result->fetch_assoc()): ?>
                    <div class="job-card">
                        <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                        <p>Location: <?php echo htmlspecialchars($job['location']); ?></p>
                        <p>Salary: <?php echo $job['salary_min'] . ' - ' . $job['salary_max']; ?></p>
                        <p>Type: <?php echo htmlspecialchars($job['job_type']); ?></p>
                        <a href="job_details.php?id=<?php echo $job['id']; ?>"><button>View Details</button></a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No jobs found.</p>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // JS for dynamic if needed
    </script>
</body>
</html>
php<?php
// job_details.php - View job details and apply if seeker
session_start();

if (!isset($_GET['id'])) {
    echo "<script>window.location.href = 'index.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$job_id = $_GET['id'];
$sql = "SELECT * FROM jobs WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$result = $stmt->get_result();
$job = $result->fetch_assoc();
$stmt->close();

$conn->close();

if (!$job) {
    echo "<script>window.location.href = 'index.php';</script>";
    die();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Details</title>
    <style>
        /* Amazing CSS */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h2 {
            color: #007bff;
        }
        p {
            line-height: 1.6;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0056b3;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><?php echo htmlspecialchars($job['title']); ?></h2>
        <p><strong>Location:</strong> <?php echo htmlspecialchars($job['location']); ?></p>
        <p><strong>Salary:</strong> <?php echo $job['salary_min'] . ' - ' . $job['salary_max']; ?></p>
        <p><strong>Type:</strong> <?php echo htmlspecialchars($job['job_type']); ?></p>
        <p><strong>Category:</strong> <?php echo htmlspecialchars($job['category']); ?></p>
        <p><strong>Industry:</strong> <?php echo htmlspecialchars($job['industry']); ?></p>
        <p><strong>Experience:</strong> <?php echo htmlspecialchars($job['experience']); ?></p>
        <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($job['description'])); ?></p>
        <p><strong>Requirements:</strong> <?php echo nl2br(htmlspecialchars($job['requirements'])); ?></p>
        <?php if (isset($_SESSION['type']) && $_SESSION['type'] == 'jobseeker'): ?>
            <a href="apply_job.php?id=<?php echo $job['id']; ?>"><button>Apply Now</button></a>
        <?php endif; ?>
        <a href="search_jobs.php"><button>Back to Search</button></a>
    </div>
    <script>
        // JS
    </script>
</body>
</html>
php<?php
// apply_job.php - Apply for job (uses profile resume)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'jobseeker' || !isset($_GET['id'])) {
    echo "<script>window.location.href = 'login.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get profile resume
$user_id = $_SESSION['user_id'];
$sql_profile = "SELECT resume_url FROM profiles WHERE user_id = ?";
$stmt_profile = $conn->prepare($sql_profile);
$stmt_profile->bind_param("i", $user_id);
$stmt_profile->execute();
$result_profile = $stmt_profile->get_result();
$profile = $result_profile->fetch_assoc();
$stmt_profile->close();

if (empty($profile['resume_url'])) {
    echo "<script>alert('Please upload a resume in your profile first.'); window.location.href = 'profile.php';</script>";
    die();
}

$job_id = $_GET['id'];
$resume_url = $profile['resume_url'];

// Check if already applied
$sql_check = "SELECT * FROM applications WHERE job_id = ? AND user_id = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("ii", $job_id, $user_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
if ($result_check->num_rows > 0) {
    echo "<script>alert('You have already applied for this job.'); window.location.href = 'search_jobs.php';</script>";
    die();
}
$stmt_check->close();

// Apply
$sql = "INSERT INTO applications (job_id, user_id, resume_url) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $job_id, $user_id, $resume_url);
if ($stmt->execute()) {
    echo "<script>alert('Application submitted successfully.'); window.location.href = 'track_applications.php';</script>";
} else {
    echo "<script>alert('Error applying.'); window.location.href = 'job_details.php?id=$job_id';</script>";
}
$stmt->close();

$conn->close();
?>
php<?php
// view_applications.php - Employer views applications for their jobs
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'employer') {
    echo "<script>window.location.href = 'login.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$employer_id = $_SESSION['user_id'];

// Fetch employer's jobs
$jobs_sql = "SELECT id, title FROM jobs WHERE employer_id = ?";
$jobs_stmt = $conn->prepare($jobs_sql);
$jobs_stmt->bind_param("i", $employer_id);
$jobs_stmt->execute();
$jobs_result = $jobs_stmt->get_result();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['app_id']) && isset($_POST['status'])) {
    $app_id = $_POST['app_id'];
    $status = $_POST['status'];
    $update_sql = "UPDATE applications SET status = ? WHERE id = ? AND job_id IN (SELECT id FROM jobs WHERE employer_id = ?)";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $status, $app_id, $employer_id);
    $update_stmt->execute();
    $update_stmt->close();
}

// Fetch applications for selected job or all
$applications = [];
if (isset($_GET['job_id'])) {
    $job_id = $_GET['job_id'];
    $app_sql = "SELECT a.*, p.full_name, j.title FROM applications a 
                JOIN profiles p ON a.user_id = p.user_id 
                JOIN jobs j ON a.job_id = j.id 
                WHERE a.job_id = ? AND j.employer_id = ?";
    $app_stmt = $conn->prepare($app_sql);
    $app_stmt->bind_param("ii", $job_id, $employer_id);
} else {
    $app_sql = "SELECT a.*, p.full_name, j.title FROM applications a 
                JOIN profiles p ON a.user_id = p.user_id 
                JOIN jobs j ON a.job_id = j.id 
                WHERE j.employer_id = ?";
    $app_stmt = $conn->prepare($app_sql);
    $app_stmt->bind_param("i", $employer_id);
}
$app_stmt->execute();
$app_result = $app_stmt->get_result();
while ($app = $app_result->fetch_assoc()) {
    $applications[] = $app;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Applications</title>
    <style>
        /* Amazing CSS */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: auto;
        }
        select {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        /* Responsive */
        @media (max-width: 768px) {
            table {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>View Applications</h2>
        <form method="GET">
            <select name="job_id" onchange="this.form.submit()">
                <option value="">All Jobs</option>
                <?php while ($job = $jobs_result->fetch_assoc()): ?>
                    <option value="<?php echo $job['id']; ?>" <?php if (isset($_GET['job_id']) && $_GET['job_id'] == $job['id']) echo 'selected'; ?>><?php echo htmlspecialchars($job['title']); ?></option>
                <?php endwhile; ?>
            </select>
        </form>
        <table>
            <tr>
                <th>Job Title</th>
                <th>Applicant Name</th>
                <th>Resume</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php foreach ($applications as $app): ?>
                <tr>
                    <td><?php echo htmlspecialchars($app['title']); ?></td>
                    <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                    <td><a href="<?php echo $app['resume_url']; ?>" target="_blank">View Resume</a></td>
                    <td><?php echo htmlspecialchars($app['status']); ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                            <button type="submit" name="status" value="shortlisted">Shortlist</button>
                            <button type="submit" name="status" value="rejected">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($applications)): ?>
                <tr><td colspan="5">No applications.</td></tr>
            <?php endif; ?>
        </table>
        <a href="index.php"><button>Back to Home</button></a>
    </div>
    <script>
        // JS
    </script>
</body>
</html>
php<?php
// track_applications.php - Job seeker tracks applications
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'jobseeker') {
    echo "<script>window.location.href = 'login.php';</script>";
    die();
}

$host = "localhost"; // Change to your actual host
$user = "up0ghncfmfakv";
$pass = "vznwqmh2glra";
$db = "dbudg9b5o5x3ky";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT a.*, j.title FROM applications a JOIN jobs j ON a.job_id = j.id WHERE a.user_id = ? ORDER BY a.applied_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Applications</title>
    <style>
        /* Amazing CSS */
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(to bottom right, #f0f4f8, #d9e2ec);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        /* Responsive */
        @media (max-width: 768px) {
            table {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Your Applications</h2>
        <table>
            <tr>
                <th>Job Title</th>
                <th>Applied On</th>
                <th>Status</th>
                <th>Resume</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($app = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($app['title']); ?></td>
                        <td><?php echo $app['applied_at']; ?></td>
                        <td><?php echo htmlspecialchars($app['status']); ?></td>
                        <td><a href="<?php echo $app['resume_url']; ?>" target="_blank">View</a></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No applications yet.</td></tr>
            <?php endif; ?>
        </table>
        <a href="index.php"><button>Back to Home</button></a>
    </div>
    <script>
        // JS
    </script>
</body>
</html>
