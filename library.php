<?php
// Direct database connection (no session check)
$user_id = 1; // Replace with session ID or user ID logic as needed

// Database connection
$conn = new mysqli("localhost", "root", "", "spotify_login");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch liked songs for the logged-in user
$sql = "SELECT songs.* FROM songs 
        JOIN liked_songs ON songs.id = liked_songs.song_id
        WHERE liked_songs.user_id = ?";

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
    <title>Your Liked Songs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #121212; color: white; font-family: Arial, sans-serif; margin: 0; padding: 0; }
        .sidebar { width: 200px; height: 100vh; background-color: #000; padding: 20px; position: fixed; display: flex; flex-direction: column; gap: 20px; }
        .sidebar a { color: white; text-decoration: none; font-size: 18px; transition: 0.3s; }
        .sidebar a:hover { color: #1db954; }
        .main-content { margin-left: 220px; padding: 20px; }
        .top-bar { display: flex; justify-content: flex-end; padding: 10px; }
        .search-bar { display: flex; align-items: center; background: #282828; padding: 10px; border-radius: 20px; width: 60%; position: relative; }
        .search-bar input { background: transparent; border: none; outline: none; color: white; padding: 10px; flex-grow: 1; font-size: 16px; }
        .search-bar button { background: transparent; border: none; cursor: pointer; color: #1db954; font-size: 24px; position: absolute; right: 15px; }
        .section { margin-bottom: 40px; }
        .section h2 { color: #1db954; }
        .songs-container { display: flex; gap: 20px; overflow-x: auto; flex-wrap: wrap; }
        .card { background: #181818; padding: 15px; border-radius: 10px; width: 200px; text-align: center; transition: 0.3s; cursor: pointer; }
        .card:hover { background: #282828; }
        .card img { width: 100%; border-radius: 8px; }
        .card p span { font-size: 14px; color: #b3b3b3; }
        .footer { background: #000; padding: 20px; text-align: center; position: fixed; bottom: 0; width: 100%; }
        audio { display: none; }
    </style>
</head>
<body>

<nav class="sidebar">
    <a href="homepage.php">Home</a>
    <a href="library.php" style="color: #1db954;">Your Library</a>
    <a href="login.php">Logout</a>
</nav>

<main class="main-content">
    <div class="top-bar">
        <div class="search-bar">
            <form method="post" action="">
                <input type="text" name="search" placeholder="Search for songs..." value="">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <section class="section">
        <h2>Your Liked Songs</h2>
        <div class="songs-container">
            <?php
            if ($result->num_rows > 0) {
                $index = 0;
                while ($row = $result->fetch_assoc()) {
                    echo '
                    <div class="card" onclick="playSong(' . $index . ')">
                        <img src="' . htmlspecialchars($row["artwork_url"]) . '" alt="' . htmlspecialchars($row["title"]) . '">
                        <p>' . htmlspecialchars($row["title"]) . '<br><span>' . htmlspecialchars($row["artist"]) . '</span></p>
                    </div>
                    <audio id="audio' . $index . '" src="' . htmlspecialchars($row["file_path"]) . '"></audio>
                    ';
                    $index++;
                }
            } else {
                echo "<p>No liked songs found.</p>";
            }
            ?>
        </div>
    </section>
</main>

<footer class="footer">
    <p>Created for a Music Experience</p>
</footer>

<script>
    let currentAudio = null;

    function playSong(index) {
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
        }
        const newAudio = document.getElementById('audio' + index);
        newAudio.play();
        currentAudio = newAudio;
    }
</script>

</body>
</html>
