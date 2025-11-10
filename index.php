<?php
require_once 'auth.php';
require_once 'functions.php';

// Check if user is logged in
require_user_login();

$animeData = null;
$mangaData = null;
$searchResults = null;
$error = null;
$searchQuery = '';
$activeTab = 'id';
$contentType = 'anime'; // Default content type

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle content type switching
    if (!empty($_POST['content_type'])) {
        $contentType = $_POST['content_type'];
    }
    
    if (!empty($_POST['item_id'])) {
        $activeTab = 'id';
        $itemId = trim($_POST['item_id']);
        
        if ($contentType === 'anime') {
            $animeData = fetchAnimeData($itemId);
            if (isset($animeData['error'])) {
                $error = $animeData['error'];
                $animeData = null;
            }
        } else {
            $mangaData = fetchMangaData($itemId);
            if (isset($mangaData['error'])) {
                $error = $mangaData['error'];
                $mangaData = null;
            }
        }
    }
    
    if (!empty($_POST['search_title'])) {
        $activeTab = 'title';
        $searchQuery = trim($_POST['search_title']);
        
        if ($contentType === 'anime') {
            $searchResults = searchAnimeByTitle($searchQuery);
        } else {
            $searchResults = searchMangaByTitle($searchQuery);
        }
        
        if (isset($searchResults['error'])) {
            $error = $searchResults['error'];
            $searchResults = null;
        }
    }
}

// Get popular content for demonstration
$popularAnime = getPopularAnime();
$popularManga = getPopularManga();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AnimeDB - Discover Your Favorite Anime & Manga</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Creative Cyberpunk Anime Theme for Index */
        :root {
            --neon-pink: #ff00ff;
            --neon-blue: #00ffff;
            --neon-green: #00ff00;
            --neon-purple: #bf00ff;
            --neon-orange: #ff6b35;
            --cyber-dark: #0a0a12;
            --cyber-darker: #050508;
            --cyber-card: rgba(16, 16, 32, 0.9);
            --cyber-border: rgba(255, 255, 255, 0.1);
            --demon-red: #dc2626;
            --demon-dark: #1e1b2e;
            --demon-purple: #7c3aed;
            --demon-blue: #2563eb;
            --demon-gold: #d97706;
            --jujutsu-purple: #8b5cf6;
            --jujutsu-pink: #ec4899;
            --jujutsu-blue: #06b6d4;
        }

        body {
            background: 
                /* Base cyberpunk gradient */
                linear-gradient(135deg, var(--cyber-darker) 0%, var(--cyber-dark) 50%, #1a1a2e 100%),
                /* Grid overlay */
                url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(0,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>'),
                /* Binary rain effect */
                url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" opacity="0.03"><text x="10" y="20" font-family="monospace" font-size="12" fill="%2300ffff">0101</text><text x="50" y="45" font-family="monospace" font-size="10" fill="%2300ff00">1010</text><text x="80" y="70" font-family="monospace" font-size="8" fill="%23ff00ff">1100</text><text x="120" y="95" font-family="monospace" font-size="14" fill="%23bf00ff">0110</text><text x="30" y="120" font-family="monospace" font-size="11" fill="%2300ffff">1001</text><text x="150" y="150" font-family="monospace" font-size="9" fill="%2300ff00">0011</text></svg>');
            background-attachment: fixed;
            position: relative;
            overflow-x: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #f7fafc;
        }

        /* Animated Background Elements */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 0, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(0, 255, 0, 0.05) 0%, transparent 50%);
            animation: floatBackground 20s ease-in-out infinite;
            pointer-events: none;
            z-index: -1;
        }

        @keyframes floatBackground {
            0%, 100% {
                transform: translate(0, 0) scale(1);
            }
            33% {
                transform: translate(-10px, -10px) scale(1.02);
            }
            66% {
                transform: translate(10px, 10px) scale(0.98);
            }
        }

        /* Cyberpunk Scan Lines */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: repeating-linear-gradient(
                0deg,
                transparent,
                transparent 2px,
                rgba(0, 255, 255, 0.03) 2px,
                rgba(0, 255, 255, 0.03) 4px
            );
            pointer-events: none;
            z-index: -1;
            animation: scanLines 2s linear infinite;
        }

        @keyframes scanLines {
            0% {
                transform: translateY(-100%);
            }
            100% {
                transform: translateY(100%);
            }
        }

        /* Floating Cyber Orbs */
        .cyber-orbs {
            position: fixed;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .cyber-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.3;
            animation: floatOrb 15s ease-in-out infinite;
        }

        .orb-1 {
            width: 300px;
            height: 300px;
            background: var(--neon-pink);
            top: 10%;
            left: 5%;
            animation-delay: 0s;
        }

        .orb-2 {
            width: 200px;
            height: 200px;
            background: var(--neon-blue);
            top: 60%;
            right: 10%;
            animation-delay: 5s;
        }

        .orb-3 {
            width: 250px;
            height: 250px;
            background: var(--neon-green);
            bottom: 20%;
            left: 15%;
            animation-delay: 10s;
        }

        @keyframes floatOrb {
            0%, 100% {
                transform: translate(0, 0) scale(1);
            }
            25% {
                transform: translate(50px, -30px) scale(1.1);
            }
            50% {
                transform: translate(-30px, 50px) scale(0.9);
            }
            75% {
                transform: translate(-50px, -20px) scale(1.05);
            }
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
            z-index: 1;
        }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, 
                rgba(30, 27, 46, 0.95) 0%, 
                rgba(44, 23, 82, 0.9) 50%, 
                rgba(70, 23, 82, 0.85) 100%),
                url('download (19).jpg') center/cover no-repeat;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 
                0 8px 32px rgba(0, 0, 0, 0.3),
                0 0 0 1px rgba(255, 255, 255, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
            border: 1px solid var(--cyber-border);
            backdrop-filter: blur(20px);
            min-height: auto;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, 
                transparent, 
                var(--demon-red), 
                var(--jujutsu-purple), 
                var(--demon-blue), 
                transparent
            );
            animation: borderGlow 2s ease-in-out infinite;
        }
        
        .welcome-content {
            z-index: 1;
            text-align: center;
        }
        
        .welcome-title {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 15px;
            background: linear-gradient(135deg, 
                #fbbf24 0%, 
                #dc2626 25%, 
                #7c3aed 50%, 
                #2563eb 75%, 
                #06b6d4 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 
                0 0 30px rgba(220, 38, 38, 0.5),
                0 0 60px rgba(124, 58, 237, 0.3),
                0 0 90px rgba(37, 99, 235, 0.2);
            letter-spacing: 2px;
            line-height: 1.1;
            position: relative;
            display: inline-block;
        }

        .welcome-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 3px;
            background: linear-gradient(90deg, 
                transparent, 
                var(--demon-red), 
                var(--jujutsu-purple), 
                var(--demon-red), 
                transparent);
            border-radius: 2px;
            animation: titleUnderline 3s ease-in-out infinite;
        }

        @keyframes titleUnderline {
            0%, 100% { 
                width: 120px;
                opacity: 0.7;
            }
            50% { 
                width: 160px;
                opacity: 1;
            }
        }
        
        .greeting {
            font-size: 1.6rem;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #f7fafc 0%, #e2e8f0 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 
                0 2px 15px rgba(255, 255, 255, 0.3),
                0 0 30px rgba(139, 92, 246, 0.2);
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .role {
            display: inline-block;
            background: linear-gradient(135deg, 
                rgba(220, 38, 38, 0.3) 0%, 
                rgba(124, 58, 237, 0.3) 100%);
            color: #fbbf24;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 1.1rem;
            margin-bottom: 25px;
            border: 2px solid rgba(251, 191, 36, 0.3);
            backdrop-filter: blur(10px);
            font-weight: 600;
            text-shadow: 0 0 10px rgba(251, 191, 36, 0.5);
            box-shadow: 
                0 0 15px rgba(220, 38, 38, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, 
                rgba(30, 27, 46, 0.8) 0%, 
                rgba(44, 23, 82, 0.6) 100%);
            border-radius: 12px;
            padding: 20px 15px;
            text-align: center;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(124, 58, 237, 0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(220, 38, 38, 0.1), 
                transparent);
            transition: left 0.6s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-8px) scale(1.05);
            box-shadow: 
                0 15px 30px rgba(220, 38, 38, 0.3),
                0 0 60px rgba(124, 58, 237, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            border-color: rgba(251, 191, 36, 0.5);
        }

        .stat-card:hover::before {
            left: 100%;
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #fbbf24 0%, #dc2626 50%, #7c3aed 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 0 15px rgba(220, 38, 38, 0.3);
            display: block;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #e2e8f0;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-shadow: 0 0 8px rgba(139, 92, 246, 0.3);
        }

        /* Updated Header (Smaller) */
        .header {
            background: rgba(10, 10, 18, 0.8) !important;
            backdrop-filter: blur(20px);
            border: 1px solid var(--cyber-border);
            box-shadow: 
                0 0 30px rgba(255, 0, 255, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
            text-align: center;
            margin-bottom: 30px;
            padding: 25px 20px;
            border-radius: 16px;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--neon-pink), var(--neon-blue), transparent);
            animation: headerScan 3s linear infinite;
        }

        @keyframes headerScan {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            position: relative;
            z-index: 10;
        }

        .header-text {
            flex: 1;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 50%, var(--neon-green) 100%) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
            background-clip: text !important;
            text-shadow: 
                0 0 20px rgba(255, 0, 255, 0.5),
                0 0 40px rgba(0, 255, 255, 0.3) !important;
        }

        .header p {
            font-size: 1.1rem;
            color: #e2e8f0;
            opacity: 0.9;
        }

        /* Content Type Selector */
        .content-type-selector {
            margin-bottom: 30px;
        }

        .content-type-form {
            display: flex;
            justify-content: center;
        }

        .content-type-buttons {
            display: flex;
            background: var(--cyber-card);
            border-radius: 12px;
            padding: 4px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid var(--cyber-border);
        }

        .content-type-btn {
            padding: 12px 24px;
            border: none;
            background: transparent;
            color: #a0aec0;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
        }

        .content-type-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .content-type-btn:hover::before {
            left: 100%;
        }

        .content-type-btn.active {
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%) !important;
            border-color: transparent !important;
            box-shadow: 
                0 0 20px rgba(255, 0, 255, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2) !important;
            color: white;
        }

        .content-type-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.1);
            color: #f7fafc;
        }

        /* Cyberpunk Cards */
        .search-section,
        .results-section,
        .anime-details,
        .instructions,
        .footer {
            background: var(--cyber-card) !important;
            backdrop-filter: blur(20px);
            border: 1px solid var(--cyber-border);
            box-shadow: 
                0 8px 32px rgba(0, 0, 0, 0.3),
                0 0 0 1px rgba(255, 255, 255, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .search-section::before,
        .results-section::before,
        .anime-details::before,
        .instructions::before,
        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, 
                transparent, 
                var(--neon-pink), 
                var(--neon-blue), 
                var(--neon-green), 
                transparent
            );
            animation: borderGlow 2s ease-in-out infinite;
        }

        @keyframes borderGlow {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
            color: #f7fafc;
        }

        /* Search Tabs */
        .search-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            background: rgba(74, 85, 104, 0.5);
            padding: 4px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--cyber-border);
        }

        .tab-btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            background: transparent;
            color: #a0aec0;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .tab-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .tab-btn:hover::before {
            left: 100%;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%) !important;
            border-color: transparent !important;
            box-shadow: 
                0 0 20px rgba(255, 0, 255, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2) !important;
            color: white;
        }

        .tab-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.1);
            color: #f7fafc;
        }

        /* Tab Content */
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Search Forms */
        .search-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            min-width: 250px;
            padding: 14px 16px;
            border: 2px solid var(--cyber-border);
            border-radius: 12px;
            background: rgba(16, 16, 32, 0.8);
            color: #f7fafc;
            font-size: 1rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--neon-blue);
            box-shadow: 
                0 0 20px rgba(0, 255, 255, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            background: rgba(20, 20, 40, 0.9);
        }

        .search-input::placeholder {
            color: #718096;
        }

        .search-btn {
            padding: 14px 24px;
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            white-space: nowrap;
            box-shadow: 
                0 0 20px rgba(255, 0, 255, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 
                0 0 30px rgba(255, 0, 255, 0.5),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }

        /* Messages */
        .error, .warning {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .error {
            background: linear-gradient(135deg, #fc8181 0%, #f56565 100%);
            color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .warning {
            background: linear-gradient(135deg, #f6e05e 0%, #ecc94b 100%);
            color: #744210;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Results Section */
        .results-section {
            margin-bottom: 40px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .section-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #f7fafc;
        }

        .results-count {
            background: var(--neon-pink);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
            box-shadow: 0 0 10px rgba(255, 0, 255, 0.3);
        }

        /* Anime/Manga Grid */
        .anime-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        /* Anime/Manga Cards Cyberpunk Style */
        .anime-card {
            background: var(--cyber-card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--cyber-border);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.2);
        }

        .anime-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.05), transparent);
            transition: left 0.6s ease;
        }

        .anime-card:hover::before {
            left: 100%;
        }

        .anime-card:hover {
            transform: translateY(-5px);
            border-color: var(--neon-pink);
            box-shadow: 
                0 10px 30px rgba(255, 0, 255, 0.2),
                0 0 0 1px rgba(255, 0, 255, 0.1);
        }

        .anime-image-container {
            position: relative;
            width: 100%;
            height: 350px;
            overflow: hidden;
            background: rgba(74, 85, 104, 0.5);
        }

        .anime-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .anime-card:hover .anime-image {
            transform: scale(1.05);
        }

        .anime-image.placeholder-image {
            object-fit: contain;
            padding: 20px;
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%);
        }

        .image-placeholder,
        .poster-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%);
            color: white;
            text-align: center;
            padding: 20px;
            font-weight: 600;
            font-size: 1.1rem;
            line-height: 1.4;
        }

        .placeholder-badge {
            margin-top: 10px;
            padding: 4px 8px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            backdrop-filter: blur(10px);
        }

        .anime-card-content {
            padding: 20px;
        }

        .anime-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 12px;
            color: #f7fafc;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .anime-info {
            color: #a0aec0;
            font-size: 0.9rem;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        /* Cyberpunk Type Badges */
        .anime-type-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 12px;
            text-transform: uppercase;
        }

        .anime-type-badge.anime {
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-purple) 100%);
            color: white;
            box-shadow: 0 0 10px rgba(255, 0, 255, 0.3);
        }

        .anime-type-badge.manga {
            background: linear-gradient(135deg, var(--neon-blue) 0%, var(--neon-green) 100%);
            color: white;
            box-shadow: 0 0 10px rgba(0, 255, 255, 0.3);
        }

        .anime-meta {
            margin-top: 15px;
        }

        /* Details Page */
        .anime-details {
            background: var(--cyber-card);
        }

        .back-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            background: rgba(74, 85, 104, 0.5);
            color: #f7fafc;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid var(--cyber-border);
            backdrop-filter: blur(10px);
        }

        .back-btn:hover {
            background: var(--neon-pink);
            color: white;
            transform: translateX(-5px);
        }

        /* Content Type Indicator */
        .content-type-indicator {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .content-type-indicator.anime {
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-purple) 100%);
            color: white;
            box-shadow: 0 0 15px rgba(255, 0, 255, 0.4);
        }

        .content-type-indicator.manga {
            background: linear-gradient(135deg, var(--neon-blue) 0%, var(--neon-green) 100%);
            color: white;
            box-shadow: 0 0 15px rgba(0, 255, 255, 0.4);
        }

        .anime-details-header {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-bottom: 30px;
            align-items: start;
        }

        .anime-poster {
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 25px rgba(0, 0, 0, 0.3);
        }

        .anime-poster-image {
            width: 100%;
            height: 450px;
            object-fit: cover;
        }

        .anime-poster-image.placeholder-image {
            object-fit: contain;
            padding: 40px;
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%);
        }

        .anime-details-info {
            flex: 1;
        }

        .anime-details-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: #f7fafc;
            line-height: 1.2;
        }

        .anime-details-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .meta-item {
            background: rgba(74, 85, 104, 0.5);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #a0aec0;
            backdrop-filter: blur(10px);
            border: 1px solid var(--cyber-border);
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .detail-section {
            background: rgba(74, 85, 104, 0.5);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid var(--cyber-border);
            backdrop-filter: blur(10px);
        }

        .detail-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #f7fafc;
            border-bottom: 2px solid var(--neon-pink);
            padding-bottom: 8px;
        }

        .detail-section p {
            color: #a0aec0;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .cast-list {
            display: grid;
            gap: 12px;
        }

        .cast-item {
            background: var(--cyber-card);
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid var(--neon-pink);
            backdrop-filter: blur(10px);
        }

        .cast-item strong {
            color: #f7fafc;
            font-size: 0.9rem;
        }

        .cast-item span {
            color: #a0aec0;
            font-size: 0.875rem;
        }

        /* Instructions Section */
        .instructions {
            margin-top: 50px;
        }

        .instructions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .instruction-card {
            background: rgba(74, 85, 104, 0.5);
            padding: 30px 25px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--cyber-border);
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .instruction-card:hover {
            transform: translateY(-5px);
            border-color: var(--neon-pink);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.2);
        }

        .instruction-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .instruction-card h4 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 12px;
            color: #f7fafc;
        }

        .instruction-card p {
            color: #a0aec0;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        /* Cyberpunk Footer */
        .footer {
            background: rgba(10, 10, 18, 0.9);
            border-top: 1px solid var(--cyber-border);
            margin-top: 50px;
            padding: 30px 20px;
            text-align: center;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .footer-text {
            color: #a0aec0;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-text::before {
            content: '🎬';
            font-size: 1.1rem;
        }

        /* Enhanced Logout Button Cyberpunk Style */
        .footer .logout-btn {
            background: linear-gradient(135deg, #ff0080 0%, #8000ff 50%, #0080ff 100%);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 50px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
            text-align: center;
            box-shadow: 
                0 0 20px rgba(255, 0, 128, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .footer .logout-btn::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(
                transparent,
                rgba(255, 255, 255, 0.3),
                transparent 30%
            );
            animation: rotate 3s linear infinite;
        }

        .footer .logout-btn:hover {
            background: linear-gradient(135deg, #ff0066 0%, #6600ff 50%, #0066ff 100%);
            box-shadow: 
                0 0 30px rgba(255, 0, 128, 0.6),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
            transform: translateY(-2px) scale(1.05);
            letter-spacing: 1px;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .footer .logout-btn:active {
            transform: translateY(-1px) scale(1.02);
        }

        .footer .logout-btn .btn-icon {
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }

        .footer .logout-btn:hover .btn-icon {
            transform: translateX(3px) rotate(-10deg);
        }

        /* Pulse animation for attention */
        @keyframes pulse-glow {
            0%, 100% {
                box-shadow: 
                    0 4px 15px rgba(255, 107, 107, 0.3),
                    0 0 0 1px rgba(255, 255, 255, 0.1),
                    inset 0 2px 0 rgba(255, 255, 255, 0.2);
            }
            50% {
                box-shadow: 
                    0 4px 20px rgba(255, 107, 107, 0.5),
                    0 0 0 1px rgba(255, 255, 255, 0.2),
                    inset 0 2px 0 rgba(255, 255, 255, 0.3);
            }
        }

        .footer .logout-btn.pulse {
            animation: pulse-glow 2s infinite;
        }

        /* Custom Scrollbar Cyberpunk */
        ::-webkit-scrollbar {
            width: 12px;
        }

        ::-webkit-scrollbar-track {
            background: var(--cyber-dark);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--neon-pink) 0%, var(--neon-blue) 100%);
            border-radius: 6px;
            border: 2px solid var(--cyber-dark);
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--neon-purple) 0%, var(--neon-green) 100%);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .welcome-section {
                padding: 50px 30px;
            }
            
            .welcome-title {
                font-size: 3.5rem;
            }
            
            .greeting {
                font-size: 2rem;
            }
            
            .role {
                font-size: 1.1rem;
                padding: 12px 24px;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .stat-card {
                padding: 25px 20px;
            }
            
            .stat-number {
                font-size: 2.8rem;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .header p {
                font-size: 1rem;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-input {
                min-width: 100%;
            }
            
            .anime-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
            
            .anime-details-header {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .anime-poster {
                max-width: 300px;
                margin: 0 auto;
            }
            
            .anime-poster-image {
                height: 400px;
            }
            
            .anime-details-title {
                font-size: 2rem;
            }
            
            .details-grid {
                grid-template-columns: 1fr;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .back-section {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .instructions-grid {
                grid-template-columns: 1fr;
            }
            
            .footer-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .cyber-orb {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .welcome-section {
                padding: 40px 20px;
            }
            
            .welcome-title {
                font-size: 2.8rem;
            }
            
            .greeting {
                font-size: 1.6rem;
            }
            
            .role {
                font-size: 1rem;
                padding: 10px 20px;
            }
            
            .header {
                padding: 20px 15px;
            }
            
            .header h1 {
                font-size: 1.8rem;
            }
            
            .search-section {
                padding: 20px;
            }
            
            .anime-grid {
                grid-template-columns: 1fr;
            }
            
            .anime-image-container {
                height: 300px;
            }
            
            .anime-details {
                padding: 20px;
            }
            
            .anime-details-title {
                font-size: 1.75rem;
            }
            
            .content-type-buttons {
                flex-direction: column;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Cyberpunk Background Elements -->
    <div class="cyber-orbs">
        <div class="cyber-orb orb-1"></div>
        <div class="cyber-orb orb-2"></div>
        <div class="cyber-orb orb-3"></div>
    </div>

    <!-- Floating Binary Code -->
    <div id="binary-rain"></div>

    <div class="container">
        <!-- Updated Welcome Section with Demon Slayer/Jujutsu Kaisen Style -->
        <section class="welcome-section">
            <div class="welcome-content">
                <h1 class="welcome-title">WELCOME</h1>
                <p class="greeting">Hello, <strong><?php echo htmlspecialchars(get_current_username()); ?></strong>!</p>
                <div class="role">Role: <?php echo htmlspecialchars(get_current_user_role()); ?></div>
                
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-number">1000+</div>
                        <div class="stat-label">Anime Series</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">500+</div>
                        <div class="stat-label">Manga Titles</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Updated Header Section (Smaller) -->
        <header class="header">
            <div class="header-content">
                <div class="header-text">
                    <h1>🎬 AnimeDB 📚</h1>
                    <p>Discover detailed information about your favorite anime series and manga</p>
                </div>
            </div>
        </header>

        <!-- Content Type Selector -->
        <section class="content-type-selector">
            <form method="POST" class="content-type-form">
                <div class="content-type-buttons">
                    <button type="submit" name="content_type" value="anime" 
                            class="content-type-btn <?php echo $contentType === 'anime' ? 'active' : ''; ?>">
                        🎬 Anime
                    </button>
                    <button type="submit" name="content_type" value="manga" 
                            class="content-type-btn <?php echo $contentType === 'manga' ? 'active' : ''; ?>">
                        📚 Manga
                    </button>
                </div>
            </form>
        </section>

        <!-- Search Section -->
        <section class="search-section">
            <h2 class="section-title">Find <?php echo ucfirst($contentType); ?></h2>
            
            <div class="search-tabs">
                <button class="tab-btn <?php echo $activeTab === 'id' ? 'active' : ''; ?>" onclick="switchTab('id')">
                    Search by ID
                </button>
                <button class="tab-btn <?php echo $activeTab === 'title' ? 'active' : ''; ?>" onclick="switchTab('title')">
                    Search by Title
                </button>
            </div>

            <!-- Search by ID -->
            <div class="tab-content <?php echo $activeTab === 'id' ? 'active' : ''; ?>" id="tab-id">
                <form method="POST" class="search-form">
                    <input type="hidden" name="content_type" value="<?php echo $contentType; ?>">
                    <input type="text" 
                           name="item_id" 
                           class="search-input" 
                           placeholder="Enter <?php echo ucfirst($contentType); ?> ID (e.g., 144 for Cowboy Bebop, 700 for Death Note...)"
                           value="<?php echo isset($_POST['item_id']) ? htmlspecialchars($_POST['item_id']) : ''; ?>">
                    <button type="submit" class="search-btn">Search <?php echo ucfirst($contentType); ?></button>
                </form>
            </div>

            <!-- Search by Title -->
            <div class="tab-content <?php echo $activeTab === 'title' ? 'active' : ''; ?>" id="tab-title">
                <form method="POST" class="search-form">
                    <input type="hidden" name="content_type" value="<?php echo $contentType; ?>">
                    <input type="text" 
                           name="search_title" 
                           class="search-input" 
                           placeholder="Enter <?php echo $contentType; ?> title (e.g., Naruto, One Piece...)"
                           value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="search-btn">Search Titles</button>
                </form>
            </div>
        </section>

        <!-- Error Messages -->
        <?php if ($error): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Search Results -->
        <?php if ($searchResults && !empty($searchResults)): ?>
            <section class="results-section">
                <div class="section-header">
                    <h2>Search Results for "<?php echo htmlspecialchars($searchQuery); ?>"</h2>
                    <span class="results-count"><?php echo count($searchResults); ?> results found</span>
                </div>
                
                <div class="anime-grid">
                    <?php foreach ($searchResults as $result): ?>
                        <div class="anime-card">
                            <div class="anime-image-container">
                                <?php if (isset($result['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($result['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($result['display_title']); ?>" 
                                         class="anime-image <?php echo !$result['image_verified'] ? 'placeholder-image' : ''; ?>"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="image-placeholder" style="display: none;">
                                        <?php echo htmlspecialchars(substr($result['display_title'], 0, 30)); ?>
                                        <?php if (!$result['image_verified']): ?>
                                            <div class="placeholder-badge">📚 Placeholder</div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="image-placeholder">
                                        <?php echo htmlspecialchars(substr($result['display_title'], 0, 30)); ?>
                                        <div class="placeholder-badge">📚 Placeholder</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="anime-card-content">
                                <h3 class="anime-title"><?php echo htmlspecialchars($result['display_title']); ?></h3>
                                <p class="anime-info"><strong>ANN ID:</strong> <?php echo htmlspecialchars($result['id']); ?></p>
                                <p class="anime-type-badge <?php echo $result['type']; ?>">
                                    <?php echo strtoupper($result['type']); ?>
                                </p>
                                <div class="anime-meta">
                                    <form method="POST" style="width: 100%;">
                                        <input type="hidden" name="content_type" value="<?php echo $result['type']; ?>">
                                        <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($result['id']); ?>">
                                        <button type="submit" class="search-btn" style="width: 100%;">View Details</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php elseif ($searchResults && empty($searchResults)): ?>
            <div class="warning">
                No results found for "<?php echo htmlspecialchars($searchQuery); ?>"
            </div>
        <?php endif; ?>

        <!-- Anime Details -->
        <?php if ($animeData): ?>
            <section class="anime-details">
                <div class="back-section">
                    <a href="index.php" class="back-btn">
                        ← Back to Search
                    </a>
                    <span class="content-type-indicator anime">🎬 ANIME</span>
                </div>
                
                <div class="anime-details-header">
                    <div class="anime-poster">
                        <?php if (isset($animeData['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($animeData['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($animeData['main_title'] ?? $animeData['name'] ?? 'Unknown Title'); ?>"
                                 class="anime-poster-image <?php echo !$animeData['image_verified'] ? 'placeholder-image' : ''; ?>"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="poster-placeholder" style="display: none;">
                                <?php echo htmlspecialchars($animeData['main_title'] ?? $animeData['name'] ?? 'Unknown Title'); ?>
                                <?php if (!$animeData['image_verified']): ?>
                                    <div class="placeholder-badge">🎬 Placeholder Image</div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="poster-placeholder">
                                <?php echo htmlspecialchars($animeData['main_title'] ?? $animeData['name'] ?? 'Unknown Title'); ?>
                                <div class="placeholder-badge">🎬 Placeholder Image</div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="anime-details-info">
                        <h1 class="anime-details-title">
                            <?php echo htmlspecialchars($animeData['main_title'] ?? $animeData['name'] ?? 'Unknown Title'); ?>
                        </h1>
                        
                        <div class="anime-details-meta">
                            <?php if (isset($animeData['vintage'])): ?>
                                <span class="meta-item">📅 <?php echo htmlspecialchars($animeData['vintage']); ?></span>
                            <?php endif; ?>
                            <?php if (isset($animeData['episodes'])): ?>
                                <span class="meta-item">🎬 <?php echo htmlspecialchars($animeData['episodes']); ?> episodes</span>
                            <?php endif; ?>
                            <?php if (isset($animeData['genres'])): ?>
                                <span class="meta-item">🏷️ <?php echo htmlspecialchars($animeData['genres']); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (isset($animeData['plot_summary'])): ?>
                            <div class="detail-section">
                                <h3>Synopsis</h3>
                                <p><?php echo htmlspecialchars($animeData['plot_summary']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="details-grid">
                    <?php if (isset($animeData['studios'])): ?>
                        <div class="detail-section">
                            <h3>Production</h3>
                            <p><strong>Studio:</strong> <?php echo htmlspecialchars($animeData['studios']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($animeData['cast'])): ?>
                        <div class="detail-section">
                            <h3>Cast & Crew</h3>
                            <div class="cast-list">
                                <?php foreach ($animeData['cast'] as $role => $persons): ?>
                                    <?php foreach ($persons as $person): ?>
                                        <div class="cast-item">
                                            <strong><?php echo htmlspecialchars($role); ?>:</strong><br>
                                            <span><?php echo htmlspecialchars($person); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($animeData['other_info'])): ?>
                        <div class="detail-section">
                            <h3>Additional Information</h3>
                            <?php foreach ($animeData['other_info'] as $type => $value): ?>
                                <p><strong><?php echo htmlspecialchars($type); ?>:</strong> <?php echo htmlspecialchars($value); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Manga Details -->
        <?php if ($mangaData): ?>
            <section class="anime-details">
                <div class="back-section">
                    <a href="index.php" class="back-btn">
                        ← Back to Search
                    </a>
                    <span class="content-type-indicator manga">📚 MANGA</span>
                </div>
                
                <div class="anime-details-header">
                    <div class="anime-poster">
                        <?php if (isset($mangaData['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($mangaData['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($mangaData['main_title'] ?? $mangaData['name'] ?? 'Unknown Title'); ?>"
                                 class="anime-poster-image <?php echo !$mangaData['image_verified'] ? 'placeholder-image' : ''; ?>"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="poster-placeholder" style="display: none;">
                                <?php echo htmlspecialchars($mangaData['main_title'] ?? $mangaData['name'] ?? 'Unknown Title'); ?>
                                <?php if (!$mangaData['image_verified']): ?>
                                    <div class="placeholder-badge">📚 Placeholder Image</div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="poster-placeholder">
                                <?php echo htmlspecialchars($mangaData['main_title'] ?? $mangaData['name'] ?? 'Unknown Title'); ?>
                                <div class="placeholder-badge">📚 Placeholder Image</div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="anime-details-info">
                        <h1 class="anime-details-title">
                            <?php echo htmlspecialchars($mangaData['main_title'] ?? $mangaData['name'] ?? 'Unknown Title'); ?>
                        </h1>
                        
                        <div class="anime-details-meta">
                            <?php if (isset($mangaData['vintage'])): ?>
                                <span class="meta-item">📅 <?php echo htmlspecialchars($mangaData['vintage']); ?></span>
                            <?php endif; ?>
                            <?php if (isset($mangaData['volumes'])): ?>
                                <span class="meta-item">📚 <?php echo htmlspecialchars($mangaData['volumes']); ?> volumes</span>
                            <?php endif; ?>
                            <?php if (isset($mangaData['genres'])): ?>
                                <span class="meta-item">🏷️ <?php echo htmlspecialchars($mangaData['genres']); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (isset($mangaData['plot_summary'])): ?>
                            <div class="detail-section">
                                <h3>Synopsis</h3>
                                <p><?php echo htmlspecialchars($mangaData['plot_summary']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="details-grid">
                    <?php if (isset($mangaData['publisher'])): ?>
                        <div class="detail-section">
                            <h3>Publication</h3>
                            <p><strong>Publisher:</strong> <?php echo htmlspecialchars($mangaData['publisher']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($mangaData['demographic'])): ?>
                        <div class="detail-section">
                            <h3>Demographic</h3>
                            <p><strong>Target Audience:</strong> <?php echo htmlspecialchars($mangaData['demographic']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($mangaData['staff'])): ?>
                        <div class="detail-section">
                            <h3>Staff</h3>
                            <div class="cast-list">
                                <?php foreach ($mangaData['staff'] as $role => $persons): ?>
                                    <?php foreach ($persons as $person): ?>
                                        <div class="cast-item">
                                            <strong><?php echo htmlspecialchars($role); ?>:</strong><br>
                                            <span><?php echo htmlspecialchars($person); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($mangaData['other_info'])): ?>
                        <div class="detail-section">
                            <h3>Additional Information</h3>
                            <?php foreach ($mangaData['other_info'] as $type => $value): ?>
                                <p><strong><?php echo htmlspecialchars($type); ?>:</strong> <?php echo htmlspecialchars($value); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Popular Content Section -->
        <?php if (!$animeData && !$mangaData && !$searchResults): ?>
            <!-- Popular Anime -->
            <section class="results-section">
                <h2 class="section-title">🎬 Verified Popular Anime</h2>
                <p style="text-align: center; color: #a0aec0; margin-bottom: 30px;">
                    These are actual anime with verified ANN IDs. Click to view detailed information from the Anime News Network database.
                </p>
                
                <div class="anime-grid">
                    <?php foreach ($popularAnime as $anime): ?>
                        <?php if (!isset($anime['error'])): ?>
                            <div class="anime-card">
                                <div class="anime-image-container">
                                    <?php if (isset($anime['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($anime['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($anime['main_title'] ?? $anime['name'] ?? 'Unknown Title'); ?>" 
                                             class="anime-image <?php echo !$anime['image_verified'] ? 'placeholder-image' : ''; ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="image-placeholder" style="display: none;">
                                            <?php echo htmlspecialchars(substr($anime['main_title'] ?? $anime['name'] ?? 'Unknown Title', 0, 30)); ?>
                                            <?php if (!$anime['image_verified']): ?>
                                                <div class="placeholder-badge">🎬 Placeholder</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="image-placeholder">
                                            <?php echo htmlspecialchars(substr($anime['main_title'] ?? $anime['name'] ?? 'Unknown Title', 0, 30)); ?>
                                            <?php if (isset($anime['verified'])): ?>
                                                <div style="font-size: 0.8em; margin-top: 5px; opacity: 0.8;">✓ Verified ID</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="anime-card-content">
                                    <h3 class="anime-title"><?php echo htmlspecialchars($anime['main_title'] ?? $anime['name'] ?? 'Unknown Title'); ?></h3>
                                    <?php if (isset($anime['vintage'])): ?>
                                        <p class="anime-info">📅 <?php echo htmlspecialchars($anime['vintage']); ?></p>
                                    <?php endif; ?>
                                    <?php if (isset($anime['id'])): ?>
                                        <p class="anime-info">🆔 ANN ID: <?php echo htmlspecialchars($anime['id']); ?></p>
                                    <?php endif; ?>
                                    <div class="anime-meta">
                                        <form method="POST" style="width: 100%;">
                                            <input type="hidden" name="content_type" value="anime">
                                            <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($anime['id']); ?>">
                                            <button type="submit" class="search-btn" style="width: 100%;">View Details</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Popular Manga -->
            <section class="results-section" style="margin-top: 50px;">
                <h2 class="section-title">📚 Verified Popular Manga</h2>
                <p style="text-align: center; color: #a0aec0; margin-bottom: 30px;">
                    Explore popular manga series with verified ANN IDs and detailed information.
                </p>
                
                <div class="anime-grid">
                    <?php foreach ($popularManga as $manga): ?>
                        <?php if (!isset($manga['error'])): ?>
                            <div class="anime-card">
                                <div class="anime-image-container">
                                    <?php if (isset($manga['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($manga['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($manga['main_title'] ?? $manga['name'] ?? 'Unknown Title'); ?>" 
                                             class="anime-image <?php echo !$manga['image_verified'] ? 'placeholder-image' : ''; ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="image-placeholder" style="display: none;">
                                            <?php echo htmlspecialchars(substr($manga['main_title'] ?? $manga['name'] ?? 'Unknown Title', 0, 30)); ?>
                                            <?php if (!$manga['image_verified']): ?>
                                                <div class="placeholder-badge">📚 Placeholder</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="image-placeholder">
                                            <?php echo htmlspecialchars(substr($manga['main_title'] ?? $manga['name'] ?? 'Unknown Title', 0, 30)); ?>
                                            <?php if (isset($manga['verified'])): ?>
                                                <div style="font-size: 0.8em; margin-top: 5px; opacity: 0.8;">✓ Verified ID</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="anime-card-content">
                                    <h3 class="anime-title"><?php echo htmlspecialchars($manga['main_title'] ?? $manga['name'] ?? 'Unknown Title'); ?></h3>
                                    <?php if (isset($manga['vintage'])): ?>
                                        <p class="anime-info">📅 <?php echo htmlspecialchars($manga['vintage']); ?></p>
                                    <?php endif; ?>
                                    <?php if (isset($manga['id'])): ?>
                                        <p class="anime-info">🆔 ANN ID: <?php echo htmlspecialchars($manga['id']); ?></p>
                                    <?php endif; ?>
                                    <div class="anime-meta">
                                        <form method="POST" style="width: 100%;">
                                            <input type="hidden" name="content_type" value="manga">
                                            <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($manga['id']); ?>">
                                            <button type="submit" class="search-btn" style="width: 100%;">View Details</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Instructions Section -->
            <section class="instructions">
                <h2 class="section-title">How to Use AnimeDB</h2>
                <div class="instructions-grid">
                    <div class="instruction-card">
                        <div class="instruction-icon">🔍</div>
                        <h4>Search by ID</h4>
                        <p>Use Anime News Network IDs to find specific anime or manga series with detailed information.</p>
                    </div>
                    <div class="instruction-card">
                        <div class="instruction-icon">📝</div>
                        <h4>Search by Title</h4>
                        <p>Find anime or manga by title to discover their ANN IDs and access comprehensive details.</p>
                    </div>
                    <div class="instruction-card">
                        <div class="instruction-icon">🎯</div>
                        <h4>Browse Popular</h4>
                        <p>Explore our curated collection of popular anime and manga series with verified information.</p>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- Footer with Creative Logout -->
        <footer class="footer">
            <div class="footer-content">
                <div class="footer-text">
                    © 2025 AnimeDB - Your Ultimate Anime & Manga Database
                </div>
                <a href="logout.php" class="logout-btn pulse" id="creativeLogout">
                    <span class="btn-icon">🚪</span>
                    <span class="btn-text">Logout</span>
                </a>
            </div>
        </footer>
    </div>

    <script>
        function switchTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Update tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById('tab-' + tabName).classList.add('active');
        }

        // Dynamic Binary Rain Effect
        document.addEventListener('DOMContentLoaded', function() {
            const binaryRain = document.getElementById('binary-rain');
            const characters = '0101010101100110';
            
            for (let i = 0; i < 50; i++) {
                const binary = document.createElement('div');
                binary.textContent = characters.charAt(Math.floor(Math.random() * characters.length));
                binary.style.position = 'fixed';
                binary.style.color = `rgba(${Math.random() * 255}, ${Math.random() * 255}, ${Math.random() * 255}, ${Math.random() * 0.3 + 0.1})`;
                binary.style.fontSize = `${Math.random() * 12 + 8}px`;
                binary.style.fontFamily = 'monospace';
                binary.style.left = `${Math.random() * 100}%`;
                binary.style.top = `${Math.random() * 100}%`;
                binary.style.pointerEvents = 'none';
                binary.style.zIndex = '-1';
                binary.style.animation = `binaryFall ${Math.random() * 10 + 5}s linear infinite`;
                binary.style.animationDelay = `${Math.random() * 5}s`;
                
                binaryRain.appendChild(binary);
            }
            
            // Add CSS for binary fall animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes binaryFall {
                    0% {
                        transform: translateY(-100px) rotate(0deg);
                        opacity: 0;
                    }
                    10% {
                        opacity: 1;
                    }
                    90% {
                        opacity: 1;
                    }
                    100% {
                        transform: translateY(100vh) rotate(360deg);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);

            // Interactive 3D card effects
            const cards = document.querySelectorAll('.anime-card');
            
            cards.forEach(card => {
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    
                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;
                    
                    const angleY = (x - centerX) / 25;
                    const angleX = (centerY - y) / 25;
                    
                    card.style.transform = `perspective(1000px) rotateX(${angleX}deg) rotateY(${angleY}deg) translateZ(10px)`;
                });
                
                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) translateZ(0)';
                });
            });

            // Image error handling
            const images = document.querySelectorAll('img');
            images.forEach(img => {
                img.addEventListener('error', function() {
                    this.style.display = 'none';
                    const placeholder = this.nextElementSibling;
                    if (placeholder && (placeholder.classList.contains('image-placeholder') || placeholder.classList.contains('poster-placeholder'))) {
                        placeholder.style.display = 'flex';
                    }
                });
            });

            // Add click confirmation to logout button
            const logoutBtn = document.getElementById('creativeLogout');
            
            logoutBtn.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to logout?')) {
                    e.preventDefault();
                }
            });
        });

        // Auto logout warning
        let warningShown = false;
        function checkSession() {
            // This would typically call an auth check endpoint
            // For now, we'll just check if user is still logged in
            if (!warningShown) {
                setTimeout(() => {
                    if (!warningShown) {
                        warningShown = true;
                        const warning = document.createElement('div');
                        warning.style.cssText = `
                            position: fixed;
                            top: 20px;
                            right: 20px;
                            background: linear-gradient(135deg, #ff6b6b, #ff3838);
                            color: white;
                            padding: 15px 20px;
                            border-radius: 10px;
                            box-shadow: 0 0 20px rgba(255, 107, 107, 0.5);
                            z-index: 10000;
                            font-weight: 600;
                            backdrop-filter: blur(10px);
                            border: 1px solid rgba(255, 255, 255, 0.2);
                        `;
                        warning.textContent = '⚠️ Session expiring soon...';
                        document.body.appendChild(warning);
                        
                        setTimeout(() => {
                            warning.remove();
                        }, 5000);
                    }
                }, 300000); // 5 minutes
            }
        }

        // Check session periodically
        setInterval(checkSession, 60000); // Check every minute
    </script>
</body>
</html>