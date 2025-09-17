<?php
// Freelance Marketplace - index.php (improved CSS version)
session_start();

// Database connection
$dsn = "mysql:host=127.0.0.1;dbname=dbeoyzq7rmp25y;charset=utf8mb4";
$dbUser = "ui2l7qdzubiqm";
$dbPass = "da0yqxeahvvr";
try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Create tables if not exist
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role ENUM('client','freelancer'),
    skills TEXT,
    experience TEXT,
    portfolio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);");

$pdo->exec("CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    title VARCHAR(200),
    description TEXT,
    budget DECIMAL(10,2),
    deadline DATE,
    status ENUM('open','in_progress','completed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id)
);");

$pdo->exec("CREATE TABLE IF NOT EXISTS proposals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT,
    freelancer_id INT,
    cover_letter TEXT,
    bid_amount DECIMAL(10,2),
    status ENUM('pending','accepted','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id),
    FOREIGN KEY (freelancer_id) REFERENCES users(id)
);");

$pdo->exec("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT,
    receiver_id INT,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);");

$pdo->exec("CREATE TABLE IF NOT EXISTS contracts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT,
    client_id INT,
    freelancer_id INT,
    status ENUM('active','completed','cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id),
    FOREIGN KEY (client_id) REFERENCES users(id),
    FOREIGN KEY (freelancer_id) REFERENCES users(id)
);");

// Helper: escape HTML
function e($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }

// Handle signup
if (isset($_POST['signup'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $role = $_POST['role'];
    $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
    try {
        $stmt->execute([$name,$email,$password,$role]);
        echo "<div class='alert success'>Signup successful. Please login.</div>";
    } catch (Exception $ex) {
        echo "<div class='alert error'>Error: ".$ex->getMessage()."</div>";
    }
}

// Handle login
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = $user;
    } else {
        echo "<div class='alert error'>Invalid credentials</div>";
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Page router
$page = $_GET['page'] ?? 'home';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Freelance Marketplace</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { margin:0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f7f9fc; color:#333; }
        header { background:#4a90e2; color:#fff; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; }
        header a { color:#fff; margin:0 10px; text-decoration:none; font-weight:500; }
        header a:hover { text-decoration:underline; }
        .container { max-width:1200px; margin:20px auto; padding:20px; background:#fff; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.1); }
        h1,h2,h3 { color:#2c3e50; }
        .btn { padding:10px 20px; border-radius:8px; border:none; cursor:pointer; font-weight:600; transition:0.3s; }
        .btn-primary { background:#4a90e2; color:#fff; }
        .btn-primary:hover { background:#357abd; }
        .btn-danger { background:#e74c3c; color:#fff; }
        .btn-danger:hover { background:#c0392b; }
        .card { background:#fafafa; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.05); margin-bottom:20px; }
        .alert { padding:10px 15px; border-radius:6px; margin:10px 0; }
        .alert.success { background:#2ecc71; color:#fff; }
        .alert.error { background:#e74c3c; color:#fff; }
        form input, form textarea, form select { width:100%; padding:10px; margin:8px 0; border-radius:6px; border:1px solid #ccc; }
        form input:focus, form textarea:focus, form select:focus { outline:none; border-color:#4a90e2; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:20px; }
        footer { text-align:center; padding:15px; margin-top:30px; background:#f0f0f0; border-top:1px solid #ddd; border-radius:12px; }
    </style>
</head>
<body>
<header>
    <div><strong>Freelance Marketplace</strong></div>
    <nav>
        <a href="index.php">Home</a>
        <?php if(isset($_SESSION['user'])): ?>
            <a href="?page=dashboard">Dashboard</a>
            <a href="?logout=1">Logout</a>
        <?php else: ?>
            <a href="?page=login">Login</a>
            <a href="?page=signup">Signup</a>
        <?php endif; ?>
    </nav>
</header>
<div class="container">
<?php
if ($page == 'home') {
    echo "<h1>Welcome to Freelance Marketplace</h1>";
    echo "<p>Find jobs or hire freelancers easily.</p>";
    $jobs = $pdo->query("SELECT jobs.*, users.name as client FROM jobs JOIN users ON users.id=jobs.client_id ORDER BY jobs.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    echo "<h2>Featured Jobs</h2><div class='grid'>";
    foreach ($jobs as $job) {
        echo "<div class='card'><h3>".e($job['title'])."</h3><p>".e($job['description'])."</p><p><b>Budget:</b> $".e($job['budget'])."</p><a class='btn btn-primary' href='?page=job&id=".$job['id']."'>View Job</a></div>";
    }
    echo "</div>";
}
elseif ($page == 'signup') {
    ?>
    <h2>Signup</h2>
    <form method="post">
        <input type="text" name="name" placeholder="Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role"><option value="client">Client</option><option value="freelancer">Freelancer</option></select>
        <button class="btn btn-primary" type="submit" name="signup">Signup</button>
    </form>
    <?php
}
elseif ($page == 'login') {
    ?>
    <h2>Login</h2>
    <form method="post">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button class="btn btn-primary" type="submit" name="login">Login</button>
    </form>
    <?php
}
elseif ($page == 'dashboard' && isset($_SESSION['user'])) {
    $u = $_SESSION['user'];
    echo "<h2>Welcome, ".e($u['name'])." (".e($u['role']).")</h2>";
    if ($u['role']=="client") {
        ?>
        <h3>Post a Job</h3>
        <form method="post" action="?page=postjob">
            <input type="text" name="title" placeholder="Job Title" required>
            <textarea name="description" placeholder="Description" required></textarea>
            <input type="number" step="0.01" name="budget" placeholder="Budget" required>
            <input type="date" name="deadline" required>
            <button class="btn btn-primary" type="submit" name="create_job">Post Job</button>
        </form>
        <?php
        $jobs = $pdo->prepare("SELECT * FROM jobs WHERE client_id=?");
        $jobs->execute([$u['id']]);
        echo "<h3>Your Jobs</h3><div class='grid'>";
        foreach ($jobs as $job) {
            echo "<div class='card'><h3>".e($job['title'])."</h3><p>Status: ".e($job['status'])."</p></div>";
        }
        echo "</div>";
    } else {
        $jobs = $pdo->query("SELECT * FROM jobs WHERE status='open' ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Available Jobs</h3><div class='grid'>";
        foreach ($jobs as $job) {
            echo "<div class='card'><h3>".e($job['title'])."</h3><p>".e($job['description'])."</p><a class='btn btn-primary' href='?page=job&id=".$job['id']."'>Apply</a></div>";
        }
        echo "</div>";
    }
}
elseif ($page == 'postjob' && isset($_POST['create_job'])) {
    $stmt = $pdo->prepare("INSERT INTO jobs (client_id,title,description,budget,deadline) VALUES (?,?,?,?,?)");
    $stmt->execute([$_SESSION['user']['id'], $_POST['title'], $_POST['description'], $_POST['budget'], $_POST['deadline']]);
    echo "<div class='alert success'>Job posted successfully!</div><a href='?page=dashboard'>Back to Dashboard</a>";
}
elseif ($page == 'job') {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id=?");
    $stmt->execute([$id]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($job) {
        echo "<h2>".e($job['title'])."</h2><p>".e($job['description'])."</p><p><b>Budget:</b> $".e($job['budget'])."</p>";
        if (isset($_SESSION['user']) && $_SESSION['user']['role']=="freelancer") {
            ?>
            <h3>Apply</h3>
            <form method="post" action="?page=apply&id=<?=$id?>">
                <textarea name="cover_letter" placeholder="Cover Letter" required></textarea>
                <input type="number" step="0.01" name="bid_amount" placeholder="Bid Amount" required>
                <button class="btn btn-primary" type="submit" name="apply">Submit Proposal</button>
            </form>
            <?php
        }
    }
}
elseif ($page == 'apply' && isset($_POST['apply'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("INSERT INTO proposals (job_id,freelancer_id,cover_letter,bid_amount) VALUES (?,?,?,?)");
    $stmt->execute([$id,$_SESSION['user']['id'],$_POST['cover_letter'],$_POST['bid_amount']]);
    echo "<div class='alert success'>Proposal submitted successfully!</div><a href='?page=dashboard'>Back to Dashboard</a>";
}
?>
</div>
<footer>
    <p>&copy; <?=date('Y')?> Freelance Marketplace. All rights reserved.</p>
</footer>
</body>
</html>
