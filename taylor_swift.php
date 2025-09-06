<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Taylor Swift</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #121212;
            color: white;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        .main-content {
            padding: 40px;
            margin-left: 220px;
        }

        .artist-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .artist-header img {
            width: 200px;
            border-radius: 50%;
        }

        .artist-header h1 {
            margin-top: 20px;
            font-size: 2.5rem;
        }

        .songs-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }

        .card {
            background-color: #181818;
            border-radius: 10px;
            padding: 20px;
            width: 200px;
            text-align: center;
            transition: background 0.3s;
            cursor: pointer;
        }

        .card:hover {
            background-color: #282828;
        }

        .card img {
            width: 100%;
            border-radius: 10px;
            height: 200px;
            object-fit: cover;
        }

        .card p {
            margin-top: 10px;
            font-size: 16px;
        }

        .back-link {
            position: fixed;
            top: 20px;
            left: 20px;
            font-size: 18px;
            color: #1db954;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        audio {
            display: none;
        }
    </style>
</head>
<body>

<a class="back-link" href="homepage.php"><i class="fas fa-arrow-left"></i> Back to Home</a>

<div class="main-content">
    <div class="artist-header">
        <img src="https://i.scdn.co/image/ab67616d00001e02318443aab3531a0558e79a4d" alt="Taylor Swift">
        <h1>Taylor Swift</h1>
        <p>Explore the best tracks from the global pop icon Taylor Swift.</p>
    </div>

    <div class="songs-container">
        <?php
        $conn = new mysqli("localhost", "root", "", "spotify_login");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        $sql = "SELECT * FROM songs WHERE artist = 'Taylor Swift'";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            $i = 0;
            while ($row = $result->fetch_assoc()) {
                echo '
                <div class="card" onclick="playSong(' . $i . ')">
                    <img src="' . htmlspecialchars($row["artwork_url"]) . '" alt="' . htmlspecialchars($row["title"]) . '">
                    <p>' . htmlspecialchars($row["title"]) . '</p>
                    <audio id="audio' . $i . '" class="song-audio" preload="auto">
                        <source src="' . htmlspecialchars($row["file_path"]) . '" type="audio/mpeg">
                    </audio>
                </div>';
                $i++;
            }
        } else {
            echo "<p>No songs found for Taylor Swift.</p>";
        }

        $conn->close();
        ?>
    </div>
</div>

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

</body>
</html>
