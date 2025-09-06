<?php
session_start();

// Assume user is logged in
$user_id = 1; // Replace with real user ID from session (e.g., $_SESSION['user_id'])

// Database connection
$conn = new mysqli("localhost", "root", "", "spotify_login");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Capture search query if it's set
$searchQuery = isset($_POST['search']) ? $_POST['search'] : '';

// Save the search query as a cookie to retain it between page refreshes
if ($searchQuery) {
    setcookie('searchQuery', $searchQuery, time() + 3600); // 1 hour expiry
} else {
    // Clear the cookie if no search query
    setcookie('searchQuery', '', time() - 3600);
}

// Fetch liked songs for the logged-in user
$sql = "SELECT songs.* FROM songs 
        JOIN liked_songs ON songs.id = liked_songs.song_id
        WHERE liked_songs.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$liked_songs_result = $stmt->get_result();
$liked_songs = [];
while ($row = $liked_songs_result->fetch_assoc()) {
    $liked_songs[] = $row['id'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['like_song_id'])) {
    $song_id = $_POST['like_song_id'];

    // Check if the song is already liked
    if (in_array($song_id, $liked_songs)) {
        // Unliking the song: remove from the liked_songs table
        $sql = "DELETE FROM liked_songs WHERE user_id = ? AND song_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $song_id);
        $stmt->execute();
    } else {
        // Liking the song: insert into the liked_songs table
        $sql = "INSERT INTO liked_songs (user_id, song_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $song_id);
        $stmt->execute();
    }

    // Refresh liked songs after updating
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Modify the query to search for songs based on the search term
$sql = "SELECT * FROM songs WHERE title LIKE ? OR artist LIKE ?";
$stmt = $conn->prepare($sql);
$searchTerm = "%$searchQuery%"; // Add wildcard for LIKE query
$stmt->bind_param("ss", $searchTerm, $searchTerm);
$stmt->execute();
$result = $stmt->get_result();

// Hardcoded artists and playlists
$matchedArtists = [
    ["name" => "Jennie", "img" => "https://i.scdn.co/image/ab67616100005174cab652097be01bf194cdf11d"],
    ["name" => "The Weeknd", "img" => "https://upload.wikimedia.org/wikipedia/en/c/c1/The_Weeknd_-_After_Hours.png"],
    ["name" => "Taylor Swift", "img" => "https://i.scdn.co/image/ab67616d00001e02318443aab3531a0558e79a4d"],
    ["name" => "Ed Sheeran", "img" => "https://i.scdn.co/image/ab6761610000e5eb784daff754ecfe0464ddbeb9"],
    ["name" => "Lady Gaga", "img" => "https://i.scdn.co/image/ab67616d0000b2738093238ec0c71ef7c95c8fb1"],
];

$matchedPlaylists = [
    ["name" => "Top Hits", "img" => "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQVwP8mLTnk2Zdq8bgpAnu6o5aV7T5zMzHnCw&s"],
    ["name" => "Chill Vibes", "img" => "https://image-cdn-ak.spotifycdn.com/image/ab67706c0000da84208adb263349d9c836439816"],
    ["name" => "Jazz", "img" => "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSsO-Wzwl7tLiRojpmgnJE4fvHUMTbzyHOeFg&s"],
    ["name" => "Good Vibes", "img" => "https://www.zestaneon.com/cdn/shop/products/good-vibe-only-led-neon-quotes-buy-custom-led-light-good-vibe-only-neon-quotes-sign-zesta-neon-zesta-neon-29346378121392.jpg?v=1639667343"],
    ["name" => "My Playlist", "img" => "https://i.pinimg.com/564x/02/28/95/0228956fa8e4082a2c17cf8050a9240e.jpg"],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spotify-Inspired Homepage</title>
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
        .playlist-container, .artist-container, .songs-container { display: flex; gap: 20px; overflow-x: auto; }
        .card { background: #181818; padding: 15px; border-radius: 10px; width: 180px; text-align: center; transition: 0.3s; }
        .card:hover { background: #282828; }
        .card img { width: 100%; border-radius: 8px; }
        .card p span { font-size: 14px; color: #b3b3b3; }
        .footer { background: #000; padding: 20px; text-align: center; position: fixed; bottom: 0; width: 100%; }
        .like-btn {
            cursor: pointer;
            font-size: 20px;
            margin-top: 10px;
            transition: color 0.3s;
            background: none;
            border: none;
            padding: 0;
            color: white;
            display: inline-block;
        }
        .like-btn.liked { color: #1db954; }
        .like-btn:hover { color: #1db954; }
    </style>
</head>
<body>
<nav class="sidebar">
    <a href="homepage.php" style="color: #1db954;">Home</a>
    <a href="library.php">Your Library</a>
    <a href="login.php">Logout</a>
</nav>


<main class="main-content">
    <div class="top-bar">
        <div class="search-bar">
            <form method="post" action="">
                <input type="text" name="search" placeholder="Search for songs.." value="<?php echo isset($_COOKIE['searchQuery']) ? htmlspecialchars($_COOKIE['searchQuery']) : ''; ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <section class="section">
        <h2>Trending Songs</h2>
        <div class="songs-container">
            <?php
            if ($result->num_rows > 0) {
                $i = 0;
                while ($row = $result->fetch_assoc()) {
                    if (stripos($row["artist"], "Taylor Swift") !== false) {
                        continue; // Skip Taylor Swift songs
                    }
                    $likedClass = in_array($row['id'], $liked_songs) ? 'liked' : '';
                    echo '
                    <div class="card" onclick="playSong(' . $i . ')">
                        <img src="' . htmlspecialchars($row["artwork_url"]) . '" alt="' . htmlspecialchars($row["title"]) . '">
                        <p>' . htmlspecialchars($row["title"]) . '<br><span>' . htmlspecialchars($row["artist"]) . '</span></p>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="like_song_id" value="' . $row["id"] . '">
                            <button type="submit" class="like-btn ' . $likedClass . '">
                                <i class="fas fa-heart"></i>
                            </button>
                        </form>
                        <audio id="audio' . $i . '" class="song-audio" preload="auto">
                            <source src="' . htmlspecialchars($row["file_path"]) . '" type="audio/mpeg">
                        </audio>
                    </div>';
                    $i++;
                }
            } else {
                echo "<p>No songs found for this search.</p>";
            }
            ?>
        </div>
    </section>

    <script>
        const audios = document.querySelectorAll(".song-audio");
        function playSong(index) {
            audios.forEach((audio, i) => {
                if (i === index) {
                    audio.play();
                } else {
                    audio.pause();
                    audio.currentTime = 0;
                }
            });
        }
    </script>

    <section class="section">
        <h2>Trending Artists</h2>
        <div class="artist-container">
            <?php foreach ($matchedArtists as $artist): ?>
                <div class="card">
                    <a href="taylor_swift.php" style="color: white; text-decoration: none;">
                        <img src="<?= $artist['img'] ?>" alt="<?= $artist['name'] ?>">
                        <p><?= $artist['name'] ?></p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>


    <section class="section">
        <h2>Featured Playlists</h2>
        <div class="playlist-container">
        <?php foreach ($matchedPlaylists as $pl): ?>
            <a href="library.php" style="color: white; text-decoration: none;">
                <div class="card">
                    <img src="<?= $pl['img'] ?>" alt="<?= $pl['name'] ?>">
                    <p><?= $pl['name'] ?></p>
                </div>
            </a>
        <?php endforeach; ?>

        </div>
    </section>
</main>

<footer class="footer">
    <p>Created for a Music Experience</p>
</footer>
</body>
</html>
