<?php
session_start();

// DATABASE CONNECTION 
$DB_HOST = "localhost"; 
$DB_NAME = "sms_db";    
$DB_USER = "root";   
$DB_PASS = "";          

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Exception $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

// HELPER FUNCTIONS
function logActivity($message) {
    $line = "[" . date("Y-m-d H:i:s") . "] " . $message . PHP_EOL;
    file_put_contents("logs.txt", $line, FILE_APPEND);
}

//USER REGISTRATION 
if (isset($_POST['register'])) {
    $username = htmlspecialchars($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    try {
        $stmt->execute([$username, $password]);
        echo "<p style='color:green'>Registration successful. You can now login.</p>";
        logActivity("New user registered: $username");
    } catch (Exception $e) {
        echo "<p style='color:red'>Username already exists!</p>";
    }
}

//USER LOGIN
if (isset($_POST['login'])) {
    $username = htmlspecialchars($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['username'] = $username;
        setcookie("last_login", date("Y-m-d H:i:s"), time()+86400, "/");
        logActivity("User logged in: $username");
    } else {
        echo "<p style='color:red'>Invalid username or password.</p>";
    }
}

// LOGOUT
if (isset($_GET['logout'])) {
    logActivity("User logged out: " . $_SESSION['username']);
    session_destroy();
    header("Location: ?"); exit;
}

// ADD STUDENT 
if (isset($_POST['add_student']) && isset($_SESSION['username'])) {
    $name = htmlspecialchars($_POST['name']);
    $age = (int) $_POST['age'];
    $grade = htmlspecialchars($_POST['grade']);

    if (!empty($name) && $age > 0 && !empty($grade)) {
        $stmt = $pdo->prepare("INSERT INTO students (name, age, grade) VALUES (?, ?, ?)");
        $stmt->execute([$name, $age, $grade]);
        logActivity("Student added: $name by " . $_SESSION['username']);
    } else {
        echo "<p style='color:red'>Fill all fields correctly!</p>";
    }
}

//  DELETE STUDENT 
if (isset($_GET['delete']) && isset($_SESSION['username'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM students WHERE id=?");
    $stmt->execute([$id]);
    logActivity("Student deleted (ID=$id) by " . $_SESSION['username']);
}

// EXPORT JSON
if (isset($_GET['export']) && isset($_SESSION['username'])) {
    header('Content-Type: application/json');
    $stmt = $pdo->query("SELECT * FROM students");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Management System</title>
    <link rel="stylesheet"  href="style.css">
    <style>
        body { font-family: Arial; margin:20px; }
        form { margin:10px 0; padding:10px; border:1px solid #ccc; }
        table { border-collapse: collapse; width: 100%; margin-top:20px; }
        th, td { border:1px solid #ccc; padding:8px; text-align:center; }
    </style>
</head>
<body>
<h1>Student Management System</h1>

<?php if (!isset($_SESSION['username'])): ?>
    <h2>Register</h2>
    <form method="POST">
        Username: <input type="text" name="username" required>
        Password: <input type="password" name="password" required>
        <button type="submit" name="register">Register</button>
    </form>

    <h2>Login</h2>
    <form method="POST">
        Username: <input type="text" name="username" required>
        Password: <input type="password" name="password" required>
        <button type="submit" name="login">Login</button>
    </form>
<?php else: ?>
    <p>Welcome, <b><?= htmlspecialchars($_SESSION['username']) ?></b> |
       <a href="?logout=1">Logout</a></p>
    <?php if (isset($_COOKIE['last_login'])): ?>
        <p>Last login: <?= htmlspecialchars($_COOKIE['last_login']) ?></p>
    <?php endif; ?>

    <h2>Add Student</h2>
    <form method="POST">
        Name: <input type="text" name="name" required>
        Age: <input type="number" name="age" required>
        Grade: <input type="text" name="grade" required>
        <button type="submit" name="add_student">Add</button>
    </form>

    <h2>Students List</h2>
    <table>
        <tr><th>ID</th><th>Name</th><th>Age</th><th>Grade</th><th>Action</th></tr>
        <?php
        $stmt = $pdo->query("SELECT * FROM students");
        foreach ($stmt as $row): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= $row['age'] ?></td>
                <td><?= htmlspecialchars($row['grade']) ?></td>
                <td><a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this student?')">Delete</a></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p><a href="?export=1">Export to JSON</a></p>

    <h2>Last 5 Activities</h2>
    <pre>
    <?php
    if (file_exists("logs.txt")) {
        $lines = array_slice(file("logs.txt"), -5);
        foreach ($lines as $line) echo htmlspecialchars($line);
    }
    ?>
    </pre>
<?php endif; ?>

<script src="script.js"></script>
</body>
</html>
