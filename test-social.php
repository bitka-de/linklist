<?php
session_start();

// Fake-Session für Test
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'TESTUSER';

echo "<h2>🧪 Social Media Link System Test</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>📝 Eingaben empfangen:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    // Social Media Plattformen
    $socialMediaPlatforms = [
        'instagram' => [
            'name' => 'Instagram',
            'icon' => '📷',
            'url_pattern' => 'https://instagram.com/{username}',
            'placeholder' => 'Dein Instagram Username'
        ],
        'github' => [
            'name' => 'GitHub', 
            'icon' => '👨‍💻',
            'url_pattern' => 'https://github.com/{username}',
            'placeholder' => 'Dein GitHub Username'
        ]
    ];
    
    if ($_POST['action'] === 'add_social_link') {
        $platform = $_POST['social_platform'];
        $username = $_POST['social_username'];
        $displayName = $_POST['social_display_name'] ?? '';
        
        if (isset($socialMediaPlatforms[$platform])) {
            $platformData = $socialMediaPlatforms[$platform];
            $url = str_replace('{username}', urlencode($username), $platformData['url_pattern']);
            $title = !empty($displayName) ? $displayName : $platformData['name'];
            $icon = $platformData['icon'];
            
            echo "<h3>✅ Generierte Link-Daten:</h3>";
            echo "<div style='background: #f0f8f0; padding: 20px; border-radius: 8px; border-left: 4px solid #4CAF50;'>";
            echo "<strong>Titel:</strong> {$title}<br>";
            echo "<strong>URL:</strong> <a href='{$url}' target='_blank'>{$url}</a><br>";
            echo "<strong>Icon:</strong> {$icon}<br>";
            echo "<strong>Kategorie:</strong> social<br>";
            echo "<strong>Beschreibung:</strong> Folge mir auf {$platformData['name']}<br>";
            echo "</div>";
        }
    }
} else {
    echo "<p><strong>Gehe zu <a href='create-links.php'>create-links.php</a> um das vollständige System zu testen!</strong></p>";
}

echo "<h3>🔗 Verfügbare Social Media Plattformen:</h3>";
echo "<ul>";
$platforms = ['Instagram', 'Facebook', 'Twitter/X', 'LinkedIn', 'YouTube', 'TikTok', 'GitHub', 'Discord', 'Telegram', 'WhatsApp', 'Snapchat', 'Pinterest', 'Reddit', 'Twitch', 'Spotify', 'SoundCloud', 'Behance', 'Dribbble', 'Vimeo', 'Medium', 'XING', 'Clubhouse', 'Patreon', 'OnlyFans', 'Threads'];
foreach ($platforms as $platform) {
    echo "<li>{$platform}</li>";
}
echo "</ul>";
?>