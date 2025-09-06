<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spotify Auth</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background: url('https://i.makeagif.com/media/11-09-2017/toq4-R.gif') no-repeat center center/cover;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
        }

        .auth-container {
            position: relative;
            background-color: rgba(0, 0, 0, 0.85);
            padding: 40px;
            border-radius: 25px;
            text-align: center;
            width: 500px;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.5);
            z-index: 1;
        }

        .auth-container h2 {
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 24px;
        }

        input, button {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: none;
            border-radius: 30px;
            outline: none;
            font-size: 16px;
        }

        button {
            background-color: #1DB954;
            color: white;
            cursor: pointer;
            font-size: 18px;
            transition: 0.3s;
        }

        button:hover {
            background-color: #17a74a;
        }

        .toggle-link {
            margin-top: 15px;
            font-size: 14px;
        }

        .toggle-link a {
            color: #1DB954;
            text-decoration: none;
        }

        .toggle-link a:hover {
            text-decoration: underline;
        }

        .message {
            margin: 10px 0;
            color: #1db954;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="overlay"></div>
    <div class="auth-container">
        <?php
        session_start();

        $host = "localhost";
        $db_user = "root";
        $db_pass = "";
        $db_name = "spotify_login";
        $conn = new mysqli($host, $db_user, $db_pass);

        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        $conn->query("CREATE DATABASE IF NOT EXISTS $db_name");
        $conn->select_db($db_name);

        $conn->query("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $message = "";

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $username = $conn->real_escape_string($_POST['username']);
            $password = $_POST['password'];
            $action = $_POST['action'];

            if ($action == "login") {
                $result = $conn->query("SELECT * FROM users WHERE username='$username'");
                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    if (password_verify($password, $user['password'])) {
                        $_SESSION['user'] = $username;
                        header("Location: homepage.php");
                        exit;
                    } else {
                        $message = "Incorrect password.";
                    }
                } else {
                    $message = "User not found.";
                }
            } elseif ($action == "register") {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $check = $conn->query("SELECT * FROM users WHERE username='$username'");
                if ($check->num_rows > 0) {
                    $message = "Username already exists.";
                } else {
                    $insert = $conn->query("INSERT INTO users (username, password) VALUES ('$username', '$hashed')");
                    if ($insert) {
                        $message = "Account created! You can now log in.";
                    } else {
                        $message = "Error creating account.";
                    }
                }
            }
        }
        ?>

        <h2 id="form-title">Login to Spotify</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" id="auth-form">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="hidden" name="action" id="action" value="login">
            <button type="submit">Login</button>
        </form>
        <div class="toggle-link">
            <span id="toggle-text">Don't have an account? </span>
            <a href="#" onclick="toggleForm()">Create one</a>
        </div>
    </div>

    <script>
        let formTitle = document.getElementById('form-title');
        let actionInput = document.getElementById('action');
        let button = document.querySelector('button');
        let toggleText = document.getElementById('toggle-text');
        let link = document.querySelector('.toggle-link a');

        function toggleForm() {
            if (actionInput.value === "login") {
                formTitle.innerText = "Create a Spotify Account";
                actionInput.value = "register";
                button.innerText = "Register";
                toggleText.innerText = "Already have an account? ";
                link.innerText = "Login";
            } else {
                formTitle.innerText = "Login to Spotify";
                actionInput.value = "login";
                button.innerText = "Login";
                toggleText.innerText = "Don't have an account? ";
                link.innerText = "Create one";
            }
        }
    </script>
</body>
</html>