<?php
session_start();

// Initialize cache in session if not exists
if (!isset($_SESSION['verse_cache'])) {
    $_SESSION['verse_cache'] = [];
}

$verse_data = null;
$error_message = null;
$cache_hit = false;

// Common Bible books for dropdown
$bible_books = [
    'Genesis', 'Exodus', 'Leviticus', 'Numbers', 'Deuteronomy',
    'Joshua', 'Judges', 'Ruth', '1 Samuel', '2 Samuel',
    '1 Kings', '2 Kings', '1 Chronicles', '2 Chronicles',
    'Ezra', 'Nehemiah', 'Esther', 'Job', 'Psalms', 'Proverbs',
    'Ecclesiastes', 'Song of Solomon', 'Isaiah', 'Jeremiah',
    'Lamentations', 'Ezekiel', 'Daniel', 'Hosea', 'Joel',
    'Amos', 'Obadiah', 'Jonah', 'Micah', 'Nahum', 'Habakkuk',
    'Zephaniah', 'Haggai', 'Zechariah', 'Malachi',
    'Matthew', 'Mark', 'Luke', 'John', 'Acts', 'Romans',
    '1 Corinthians', '2 Corinthians', 'Galatians', 'Ephesians',
    'Philippians', 'Colossians', '1 Thessalonians', '2 Thessalonians',
    '1 Timothy', '2 Timothy', 'Titus', 'Philemon', 'Hebrews',
    'James', '1 Peter', '2 Peter', '1 John', '2 John', '3 John',
    'Jude', 'Revelation'
];

$translations = [
    'kjv' => 'King James Version',
    'web' => 'World English Bible',
    'oeb-us' => 'Open English Bible (US)',
    'clementine' => 'Clementine Latin Vulgate',
    'almeida' => 'João Ferreira de Almeida'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book = trim($_POST['book'] ?? '');
    $chapter = trim($_POST['chapter'] ?? '');
    $verse = trim($_POST['verse'] ?? '');
    $translation = $_POST['translation'] ?? '';
    
    if (!empty($book) && !empty($chapter) && !empty($verse)) {
        // Construct API URL
        $reference = urlencode($book) . '+' . $chapter . ':' . $verse;
        $api_url = "https://bible-api.com/" . $reference;
        
        // Add translation parameter if selected
        if (!empty($translation)) {
            $api_url .= "?translation=" . $translation;
        }
        
        // Check cache first
        $cache_key = $api_url;
        if (isset($_SESSION['verse_cache'][$cache_key])) {
            $verse_data = $_SESSION['verse_cache'][$cache_key];
            $cache_hit = true;
        } else {
            // Fetch from API
            try {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $api_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                
                if (curl_errno($ch)) {
                    $error_message = "Network error: " . curl_error($ch);
                } else {
                    if ($http_code === 200) {
                        $verse_data = json_decode($response, true);
                        
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $error_message = "Error parsing API response.";
                        } elseif (isset($verse_data['error'])) {
                            $error_message = "Verse not found. Please check your reference and try again.";
                            $verse_data = null;
                        } else {
                            // Cache the result (limit cache to 20 items)
                            if (count($_SESSION['verse_cache']) >= 20) {
                                array_shift($_SESSION['verse_cache']);
                            }
                            $_SESSION['verse_cache'][$cache_key] = $verse_data;
                        }
                    } else {
                        $error_message = "Invalid verse reference. Please verify the book name, chapter, and verse numbers.";
                    }
                }
                
                curl_close($ch);
            } catch (Exception $e) {
                $error_message = "An error occurred: " . $e->getMessage();
            }
        }
    } else {
        $error_message = "Please fill in all required fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Holy Scripture Explorer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Lora:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Lora', serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(218, 165, 32, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(184, 134, 11, 0.08) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .container {
            max-width: 900px;
            width: 100%;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.4), 0 0 1px rgba(218, 165, 32, 0.3);
            overflow: hidden;
            position: relative;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(218, 165, 32, 0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #0f3460 0%, #1a1a2e 100%);
            color: #f4f1de;
            padding: 50px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(218, 165, 32, 0.1) 0%, transparent 70%);
            animation: pulse 15s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.3; }
            50% { transform: scale(1.1) rotate(180deg); opacity: 0.5; }
        }
        
        .bible-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            position: relative;
            z-index: 1;
        }
        
        .bible-icon svg {
            width: 100%;
            height: 100%;
            filter: drop-shadow(0 4px 12px rgba(218, 165, 32, 0.3));
        }
        
        .header h1 {
            font-family: 'Cinzel', serif;
            font-size: 2.8em;
            margin-bottom: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            position: relative;
            z-index: 1;
            background: linear-gradient(135deg, #daa520 0%, #f4f1de 50%, #daa520 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: shimmer 3s ease-in-out infinite;
        }
        
        @keyframes shimmer {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .header p {
            font-size: 1.15em;
            opacity: 0.95;
            font-style: italic;
            position: relative;
            z-index: 1;
            color: #daa520;
            letter-spacing: 0.5px;
        }
        
        .content {
            padding: 50px 40px;
            background: linear-gradient(to bottom, #fefefe 0%, #f9f7f3 100%);
        }
        
        .form-group {
            margin-bottom: 28px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #1a1a2e;
            font-size: 1.05em;
            font-family: 'Cinzel', serif;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e8e4d9;
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Lora', serif;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
            color: #1a1a2e;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #daa520;
            box-shadow: 0 0 0 4px rgba(218, 165, 32, 0.1);
            transform: translateY(-2px);
        }
        
        .form-group select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%231a1a2e' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 20px;
            padding-right: 45px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        
        .submit-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #0f3460 0%, #1a1a2e 100%);
            color: #daa520;
            border: 2px solid #daa520;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            font-family: 'Cinzel', serif;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .submit-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(218, 165, 32, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(218, 165, 32, 0.3);
            background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%);
        }
        
        .submit-btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .submit-btn:active {
            transform: translateY(-1px);
        }
        
        .submit-btn span {
            position: relative;
            z-index: 1;
        }
        
        .error {
            background: linear-gradient(135deg, #fff5f5 0%, #ffe5e5 100%);
            border-left: 5px solid #c53030;
            padding: 18px 22px;
            margin-bottom: 28px;
            border-radius: 12px;
            color: #742a2a;
            box-shadow: 0 4px 12px rgba(197, 48, 48, 0.1);
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .error strong {
            font-family: 'Cinzel', serif;
            display: block;
            margin-bottom: 5px;
        }
        
        .verse-result {
            background: linear-gradient(135deg, #fefdfb 0%, #f4f1de 100%);
            border-radius: 16px;
            padding: 40px;
            margin-top: 40px;
            border: 3px solid #daa520;
            box-shadow: 0 8px 32px rgba(218, 165, 32, 0.15);
            position: relative;
            animation: fadeInUp 0.5s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .verse-result::before {
            content: '"';
            position: absolute;
            top: 10px;
            left: 15px;
            font-size: 80px;
            color: rgba(218, 165, 32, 0.15);
            font-family: 'Cinzel', serif;
            line-height: 1;
        }
        
        .verse-reference {
            font-size: 1.75em;
            font-weight: 700;
            color: #0f3460;
            margin-bottom: 20px;
            font-family: 'Cinzel', serif;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .verse-text {
            font-size: 1.35em;
            line-height: 2;
            color: #1a1a2e;
            margin-bottom: 25px;
            position: relative;
            z-index: 1;
            text-align: justify;
        }
        
        .verse-text::first-letter {
            font-size: 2.5em;
            font-weight: 700;
            color: #daa520;
            float: left;
            line-height: 0.9;
            margin: 8px 10px 0 0;
            font-family: 'Cinzel', serif;
        }
        
        .verse-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            font-size: 0.95em;
            color: #5a5a5a;
            padding-top: 20px;
            border-top: 2px solid rgba(218, 165, 32, 0.3);
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            background: white;
            padding: 8px 16px;
            border-radius: 20px;
            border: 1px solid rgba(218, 165, 32, 0.2);
        }
        
        .meta-item strong {
            color: #1a1a2e;
            font-family: 'Cinzel', serif;
        }
        
        .cache-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            font-family: 'Cinzel', serif;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(45, 106, 79, 0.3);
        }
        
        .footer {
            background: linear-gradient(to bottom, #f9f7f3 0%, #f4f1de 100%);
            padding: 30px;
            text-align: center;
            color: #5a5a5a;
            font-size: 0.95em;
            border-top: 2px solid rgba(218, 165, 32, 0.2);
        }
        
        .footer a {
            color: #0f3460;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        
        .footer a:hover {
            color: #daa520;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .header {
                padding: 35px 25px;
            }
            
            .content {
                padding: 30px 25px;
            }
            
            .verse-result {
                padding: 25px;
            }
            
            .bible-icon {
                width: 60px;
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="bible-icon">
                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="14" y="8" width="36" height="48" rx="2" fill="#1a1a2e" stroke="#daa520" stroke-width="2"/>
                    <path d="M20 8 L20 56" stroke="#daa520" stroke-width="1.5"/>
                    <rect x="16" y="10" width="32" height="44" rx="1" fill="#0f3460"/>
                    <path d="M32 20 L32 36 M24 28 L40 28" stroke="#daa520" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="32" cy="28" r="12" stroke="#daa520" stroke-width="1.5" fill="none" opacity="0.3"/>
                    <rect x="22" y="42" width="20" height="2" rx="1" fill="#daa520" opacity="0.6"/>
                    <rect x="22" y="46" width="20" height="2" rx="1" fill="#daa520" opacity="0.4"/>
                    <rect x="22" y="50" width="14" height="2" rx="1" fill="#daa520" opacity="0.4"/>
                </svg>
            </div>
            <h1>Holy Scripture</h1>
            <p>Discover the timeless wisdom of God's Word</p>
        </div>
        
        <div class="content">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="book">Sacred Book</label>
                    <select name="book" id="book" required>
                        <option value="">— Choose a Book —</option>
                        <?php foreach ($bible_books as $book): ?>
                            <option value="<?= htmlspecialchars($book) ?>" 
                                <?= (isset($_POST['book']) && $_POST['book'] === $book) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($book) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="chapter">Chapter</label>
                        <input type="number" name="chapter" id="chapter" 
                               min="1" placeholder="Enter chapter" required
                               value="<?= htmlspecialchars($_POST['chapter'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="verse">Verse(s)</label>
                        <input type="text" name="verse" id="verse" 
                               placeholder="e.g., 16 or 16-18" required
                               value="<?= htmlspecialchars($_POST['verse'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="translation">Translation</label>
                    <select name="translation" id="translation">
                        <option value="">Default Translation</option>
                        <?php foreach ($translations as $code => $name): ?>
                            <option value="<?= htmlspecialchars($code) ?>"
                                <?= (isset($_POST['translation']) && $_POST['translation'] === $code) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="submit-btn">
                    <span>Search Scripture</span>
                </button>
            </form>
            
            <?php if ($error_message): ?>
                <div class="error">
                    <strong>Notice</strong>
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($verse_data): ?>
                <div class="verse-result">
                    <div class="verse-reference">
                        <?= htmlspecialchars($verse_data['reference'] ?? 'Unknown Reference') ?>
                        <?php if ($cache_hit): ?>
                            <span class="cache-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                </svg>
                                Cached
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="verse-text">
                        <?= nl2br(htmlspecialchars($verse_data['text'] ?? 'No text available')) ?>
                    </div>
                    
                    <div class="verse-meta">
                        <?php if (isset($verse_data['translation_name'])): ?>
                            <div class="meta-item">
                                <strong>Translation:</strong> 
                                <?= htmlspecialchars($verse_data['translation_name']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($verse_data['verses']) && is_array($verse_data['verses'])): ?>
                            <div class="meta-item">
                                <strong>Verses:</strong> 
                                <?= count($verse_data['verses']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            Scripture text provided by <a href="https://bible-api.com" target="_blank">bible-api.com</a>
            <br>
            <em>Created for educational purposes with reverence and respect</em>
        </div>
    </div>
</body>
</html>