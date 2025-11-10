<?php
require_once 'config.php';

function fetchAnimeData($animeId) {
    $cacheFile = CACHE_DIR . 'anime_' . $animeId . '.json';
    
    // Check cache first
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    // Build API URL
    $apiUrl = ANN_API_BASE_URL . '?anime=' . $animeId;
    
    // Fetch data from API
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Anime Website/1.0',
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || !$response) {
        return ['error' => 'Failed to fetch anime data. HTTP Code: ' . $httpCode];
    }
    
    // Parse XML response
    $xml = simplexml_load_string($response);
    if (!$xml) {
        return ['error' => 'Failed to parse XML response'];
    }
    
    // Check if anime exists
    if (!isset($xml->anime)) {
        return ['error' => 'Anime not found with ID: ' . $animeId];
    }
    
    // Convert to array and process data
    $animeData = processAnimeData($xml);
    
    // Get image using the correct title
    $animeTitle = $animeData['main_title'] ?? $animeData['name'] ?? '';
    if (!empty($animeTitle)) {
        $imageData = getAnimeImage($animeTitle, $animeId);
        $animeData['image_url'] = $imageData['url'];
        $animeData['image_verified'] = $imageData['verified'];
    }
    
    // Cache the result
    file_put_contents($cacheFile, json_encode($animeData));
    
    return $animeData;
}

function fetchMangaData($mangaId) {
    $cacheFile = CACHE_DIR . 'manga_' . $mangaId . '.json';
    
    // Check cache first
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    // Build API URL
    $apiUrl = ANN_API_BASE_URL . '?manga=' . $mangaId;
    
    // Fetch data from API
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Anime Website/1.0',
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || !$response) {
        return ['error' => 'Failed to fetch manga data. HTTP Code: ' . $httpCode];
    }
    
    // Parse XML response
    $xml = simplexml_load_string($response);
    if (!$xml) {
        return ['error' => 'Failed to parse XML response'];
    }
    
    // Check if manga exists
    if (!isset($xml->manga)) {
        return ['error' => 'Manga not found with ID: ' . $mangaId];
    }
    
    // Convert to array and process data
    $mangaData = processMangaData($xml);
    
    // Get image using the correct title
    $mangaTitle = $mangaData['main_title'] ?? $mangaData['name'] ?? '';
    if (!empty($mangaTitle)) {
        $imageData = getMangaImage($mangaTitle, $mangaId);
        $mangaData['image_url'] = $imageData['url'];
        $mangaData['image_verified'] = $imageData['verified'];
    }
    
    // Cache the result
    file_put_contents($cacheFile, json_encode($mangaData));
    
    return $mangaData;
}

function getAnimeImage($animeTitle, $annId = null) {
    $cacheFile = CACHE_DIR . 'image_anime_' . md5($animeTitle . $annId) . '.json';
    
    // Check cache first
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        return $cached;
    }
    
    // Clean the title for better search results
    $cleanTitle = cleanAnimeTitle($animeTitle);
    
    // Use MAL ID mapping for accurate results
    $malId = getMALIdFromANN($annId, $cleanTitle, 'anime');
    
    if ($malId) {
        // Use MAL ID for more accurate results
        $apiUrl = JIKAN_API_BASE . 'anime/' . $malId;
    } else {
        // Search by cleaned title
        $apiUrl = JIKAN_API_BASE . 'anime?q=' . urlencode($cleanTitle) . '&limit=5';
    }
    
    // Add delay to respect rate limits
    usleep(JIKAN_RATE_LIMIT_DELAY);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Anime Website/1.0'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        
        if ($malId && isset($data['data']['images']['jpg']['image_url'])) {
            // Direct lookup by MAL ID - verified match
            $imageUrl = $data['data']['images']['jpg']['image_url'];
            $result = ['url' => $imageUrl, 'verified' => true];
            file_put_contents($cacheFile, json_encode($result));
            return $result;
        } elseif (isset($data['data'][0]['images']['jpg']['image_url'])) {
            // Search results - find the best match
            $bestMatch = findBestImageMatch($cleanTitle, $data['data'], 'anime');
            if ($bestMatch && isTitleMatch($cleanTitle, $bestMatch['title'] ?? '')) {
                $imageUrl = $bestMatch['images']['jpg']['image_url'];
                $result = ['url' => $imageUrl, 'verified' => true];
                file_put_contents($cacheFile, json_encode($result));
                return $result;
            }
        }
    }
    
    // Return placeholder if no verified image found
    return ['url' => getAnimePlaceholder($animeTitle), 'verified' => false];
}

function getMangaImage($mangaTitle, $annId = null) {
    $cacheFile = CACHE_DIR . 'image_manga_' . md5($mangaTitle . $annId) . '.json';
    
    // Check cache first
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        return $cached;
    }
    
    // Clean the title for better search results
    $cleanTitle = cleanMangaTitle($mangaTitle);
    
    // Use MAL ID mapping for accurate results
    $malId = getMALIdFromANN($annId, $cleanTitle, 'manga');
    
    if ($malId) {
        // Use MAL ID for more accurate results
        $apiUrl = JIKAN_API_BASE . 'manga/' . $malId;
    } else {
        // Search by cleaned title
        $apiUrl = JIKAN_API_BASE . 'manga?q=' . urlencode($cleanTitle) . '&limit=5';
    }
    
    // Add delay to respect rate limits
    usleep(JIKAN_RATE_LIMIT_DELAY);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Anime Website/1.0'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        
        if ($malId && isset($data['data']['images']['jpg']['image_url'])) {
            // Direct lookup by MAL ID - verified match
            $imageUrl = $data['data']['images']['jpg']['image_url'];
            $result = ['url' => $imageUrl, 'verified' => true];
            file_put_contents($cacheFile, json_encode($result));
            return $result;
        } elseif (isset($data['data'][0]['images']['jpg']['image_url'])) {
            // Search results - find the best match
            $bestMatch = findBestImageMatch($cleanTitle, $data['data'], 'manga');
            if ($bestMatch && isTitleMatch($cleanTitle, $bestMatch['title'] ?? '')) {
                $imageUrl = $bestMatch['images']['jpg']['image_url'];
                $result = ['url' => $imageUrl, 'verified' => true];
                file_put_contents($cacheFile, json_encode($result));
                return $result;
            }
        }
    }
    
    // Return placeholder if no verified image found
    return ['url' => getMangaPlaceholder($mangaTitle), 'verified' => false];
}

function cleanAnimeTitle($title) {
    // Remove common suffixes and clean up title for better search
    $clean = $title;
    $clean = preg_replace('/\s*\(TV\)/i', '', $clean);
    $clean = preg_replace('/\s*TV Series/i', '', $clean);
    $clean = preg_replace('/\s*-\s*.*$/', '', $clean);
    $clean = trim($clean);
    return $clean;
}

function cleanMangaTitle($title) {
    // Remove common suffixes and clean up title for better search
    $clean = $title;
    $clean = preg_replace('/\s*\(manga\)/i', '', $clean);
    $clean = preg_replace('/\s*-\s*.*$/', '', $clean);
    $clean = trim($clean);
    return $clean;
}

function getMALIdFromANN($annId, $title, $type = 'anime') {
    // Known ANN to MAL ID mappings
    $animeMappings = [
        '144' => 1,      // Cowboy Bebop
        '105' => 30,     // Neon Genesis Evangelion
        '329' => 121,    // Fullmetal Alchemist
        '700' => 1535,   // Death Note
        '14764' => 16498, // Attack on Titan
        '15825' => 30276, // One Punch Man
        '17471' => 31964, // My Hero Academia
        '17648' => 38000, // Demon Slayer
        '16457' => 22319, // Tokyo Ghoul
        '11157' => 11757, // Sword Art Online
        '13' => 223,     // Dragon Ball
        '56' => 530,     // Sailor Moon
        '28' => 47,      // Akira
        '43' => 43,      // Ghost in the Shell
        '62' => 527,     // Pokemon
        '888' => 20,     // Naruto
        '197' => 21,     // One Piece
        '6837' => 269,   // Bleach
        '11123' => 10087, // Fate/Zero
        '10216' => 11061  // Hunter x Hunter (2011)
    ];
    
    $mangaMappings = [
        '105' => 336,    // Neon Genesis Evangelion
        '329' => 656,    // Fullmetal Alchemist
        '700' => 21,     // Death Note
        '14764' => 23390, // Attack on Titan
        '15825' => 65935, // One Punch Man
        '17471' => 75989, // My Hero Academia
        '17648' => 96792, // Demon Slayer
        '16457' => 33327, // Tokyo Ghoul
        '11157' => 11757, // Sword Art Online
        '13' => 42,      // Dragon Ball
        '56' => 92,      // Sailor Moon
        '28' => 487,     // Akira
        '43' => 10395,   // Ghost in the Shell
        '62' => 528,     // Pokemon
        '888' => 11,     // Naruto
        '197' => 13,     // One Piece
        '6837' => 12,    // Bleach
        '11123' => 10087, // Fate/Zero
        '10216' => 26     // Hunter x Hunter
    ];
    
    return $type === 'manga' ? ($mangaMappings[$annId] ?? null) : ($animeMappings[$annId] ?? null);
}

function findBestImageMatch($title, $searchResults, $type = 'anime') {
    $cleanTitle = strtolower(cleanAnimeTitle($title));
    
    foreach ($searchResults as $result) {
        $resultTitle = strtolower($result['title'] ?? '');
        $resultEnglish = strtolower($result['title_english'] ?? '');
        $resultJapanese = strtolower($result['title_japanese'] ?? '');
        
        // Check for exact match or contains
        if (isTitleMatch($cleanTitle, $resultTitle) || 
            isTitleMatch($cleanTitle, $resultEnglish) ||
            isTitleMatch($cleanTitle, $resultJapanese)) {
            return $result;
        }
    }
    
    return null;
}

function isTitleMatch($searchTitle, $resultTitle) {
    if (empty($resultTitle)) return false;
    
    $searchTitle = strtolower(trim($searchTitle));
    $resultTitle = strtolower(trim($resultTitle));
    
    // Exact match
    if ($searchTitle === $resultTitle) return true;
    
    // Contains match
    if (str_contains($resultTitle, $searchTitle) || str_contains($searchTitle, $resultTitle)) {
        return true;
    }
    
    // Remove common words and check
    $searchWords = array_filter(explode(' ', $searchTitle), function($word) {
        return !in_array($word, ['the', 'a', 'an', 'and', 'or', 'but']);
    });
    
    $resultWords = array_filter(explode(' ', $resultTitle), function($word) {
        return !in_array($word, ['the', 'a', 'an', 'and', 'or', 'but']);
    });
    
    $matchingWords = array_intersect($searchWords, $resultWords);
    return count($matchingWords) >= min(count($searchWords), count($resultWords)) * 0.7;
}

function getAnimePlaceholder($title) {
    $colors = ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b', '#fa709a'];
    $color = $colors[rand(0, count($colors) - 1)];
    
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300" viewBox="0 0 200 300">
        <rect width="200" height="300" fill="'.$color.'"/>
        <text x="100" y="120" text-anchor="middle" fill="white" font-family="Arial" font-size="16" font-weight="bold">ANIME</text>
        <text x="100" y="150" text-anchor="middle" fill="white" font-family="Arial" font-size="14">'.htmlspecialchars(substr($title, 0, 20)).'</text>
        <text x="100" y="280" text-anchor="middle" fill="white" font-family="Arial" font-size="12" opacity="0.8">🎬 No Image</text>
    </svg>';
    
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function getMangaPlaceholder($title) {
    $colors = ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b', '#fa709a'];
    $color = $colors[rand(0, count($colors) - 1)];
    
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300" viewBox="0 0 200 300">
        <rect width="200" height="300" fill="'.$color.'"/>
        <text x="100" y="120" text-anchor="middle" fill="white" font-family="Arial" font-size="16" font-weight="bold">MANGA</text>
        <text x="100" y="150" text-anchor="middle" fill="white" font-family="Arial" font-size="14">'.htmlspecialchars(substr($title, 0, 20)).'</text>
        <text x="100" y="280" text-anchor="middle" fill="white" font-family="Arial" font-size="12" opacity="0.8">📚 No Image</text>
    </svg>';
    
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function processAnimeData($xml) {
    $anime = [];
    
    // Basic info
    $anime['id'] = (string)$xml->anime['id'];
    $anime['name'] = (string)$xml->anime->info[0];
    $anime['type'] = 'anime';
    
    // Extract all info
    foreach ($xml->anime->info as $info) {
        $type = (string)$info['type'];
        $value = (string)$info;
        
        switch ($type) {
            case 'Plot Summary':
                $anime['plot_summary'] = $value;
                break;
            case 'Main title':
                $anime['main_title'] = $value;
                break;
            case 'Vintage':
                $anime['vintage'] = $value;
                break;
            case 'Genres':
                $anime['genres'] = $value;
                break;
            case 'Themes':
                $anime['themes'] = $value;
                break;
            case 'Number of episodes':
                $anime['episodes'] = $value;
                break;
            case 'Running time':
                $anime['runtime'] = $value;
                break;
            case 'Production companies':
                $anime['studios'] = $value;
                break;
            case 'Objective':
                $anime['objective'] = $value;
                break;
            default:
                $anime['other_info'][$type] = $value;
        }
    }
    
    // Extract credits
    if (isset($xml->anime->cast)) {
        foreach ($xml->anime->cast as $cast) {
            $role = (string)$cast->role;
            $person = (string)$cast->person;
            $anime['cast'][$role][] = $person;
        }
    }
    
    return $anime;
}

function processMangaData($xml) {
    $manga = [];
    
    // Basic info
    $manga['id'] = (string)$xml->manga['id'];
    $manga['name'] = (string)$xml->manga->info[0];
    $manga['type'] = 'manga';
    
    // Extract all info
    foreach ($xml->manga->info as $info) {
        $type = (string)$info['type'];
        $value = (string)$info;
        
        switch ($type) {
            case 'Plot Summary':
                $manga['plot_summary'] = $value;
                break;
            case 'Main title':
                $manga['main_title'] = $value;
                break;
            case 'Vintage':
                $manga['vintage'] = $value;
                break;
            case 'Genres':
                $manga['genres'] = $value;
                break;
            case 'Themes':
                $manga['themes'] = $value;
                break;
            case 'Number of volumes':
                $manga['volumes'] = $value;
                break;
            case 'Number of pages':
                $manga['pages'] = $value;
                break;
            case 'Publisher':
                $manga['publisher'] = $value;
                break;
            case 'Demographic':
                $manga['demographic'] = $value;
                break;
            default:
                $manga['other_info'][$type] = $value;
        }
    }
    
    // Extract credits
    if (isset($xml->manga->staff)) {
        foreach ($xml->manga->staff as $staff) {
            $role = (string)$staff->role;
            $person = (string)$staff->person;
            $manga['staff'][$role][] = $person;
        }
    }
    
    return $manga;
}

function searchAnimeByTitle($title) {
    $cacheFile = CACHE_DIR . 'search_anime_' . md5($title) . '.json';
    
    // Check cache first
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    // Build search URL - ANN API uses ~ for search
    $searchUrl = ANN_SEARCH_URL . urlencode($title);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $searchUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Anime Website/1.0',
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || !$response) {
        return ['error' => 'Unable to connect to Anime News Network. Please try again later.'];
    }
    
    $xml = simplexml_load_string($response);
    if (!$xml) {
        return ['error' => 'Failed to process search results.'];
    }
    
    $results = [];
    if (isset($xml->anime)) {
        foreach ($xml->anime as $anime) {
            $animeId = (string)$anime['id'];
            $animeName = (string)$anime->info[0];
            $mainTitle = extractMainTitle($anime);
            
            // Only include results that have valid IDs
            if (!empty($animeId) && $animeId !== '0') {
                // Use the main title for image search to ensure accuracy
                $searchTitle = $mainTitle ?: $animeName;
                $imageData = getAnimeImage($searchTitle, $animeId);
                
                $results[] = [
                    'id' => $animeId,
                    'name' => $animeName,
                    'title' => $mainTitle,
                    'display_title' => $mainTitle ?: $animeName,
                    'image_url' => $imageData['url'],
                    'image_verified' => $imageData['verified'],
                    'type' => 'anime'
                ];
            }
        }
    }
    
    // Cache even empty results
    file_put_contents($cacheFile, json_encode($results));
    
    return $results;
}

function searchMangaByTitle($title) {
    $cacheFile = CACHE_DIR . 'search_manga_' . md5($title) . '.json';
    
    // Check cache first
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    // Build search URL - ANN API uses ~ for search
    $searchUrl = ANN_SEARCH_URL . urlencode($title);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $searchUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Anime Website/1.0',
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || !$response) {
        return ['error' => 'Unable to connect to Anime News Network. Please try again later.'];
    }
    
    $xml = simplexml_load_string($response);
    if (!$xml) {
        return ['error' => 'Failed to process search results.'];
    }
    
    $results = [];
    if (isset($xml->manga)) {
        foreach ($xml->manga as $manga) {
            $mangaId = (string)$manga['id'];
            $mangaName = (string)$manga->info[0];
            $mainTitle = extractMainTitle($manga);
            
            // Only include results that have valid IDs
            if (!empty($mangaId) && $mangaId !== '0') {
                // Use the main title for image search to ensure accuracy
                $searchTitle = $mainTitle ?: $mangaName;
                $imageData = getMangaImage($searchTitle, $mangaId);
                
                $results[] = [
                    'id' => $mangaId,
                    'name' => $mangaName,
                    'title' => $mainTitle,
                    'display_title' => $mainTitle ?: $mangaName,
                    'image_url' => $imageData['url'],
                    'image_verified' => $imageData['verified'],
                    'type' => 'manga'
                ];
            }
        }
    }
    
    // Cache even empty results
    file_put_contents($cacheFile, json_encode($results));
    
    return $results;
}

function extractMainTitle($itemXml) {
    foreach ($itemXml->info as $info) {
        if ((string)$info['type'] === 'Main title') {
            return (string)$info;
        }
    }
    return (string)$itemXml->info[0];
}

function discoverPopularAnime() {
    $popularAnime = [];
    
    // Fetch data for each verified anime
    $verifiedAnime = [
        '144' => 'Cowboy Bebop',
        '105' => 'Neon Genesis Evangelion', 
        '329' => 'Fullmetal Alchemist',
        '700' => 'Death Note',
        '14764' => 'Attack on Titan',
        '15825' => 'One Punch Man',
        '17471' => 'My Hero Academia',
        '17648' => 'Demon Slayer: Kimetsu no Yaiba',
        '16457' => 'Tokyo Ghoul',
        '11157' => 'Sword Art Online',
        '13' => 'Dragon Ball',
        '56' => 'Sailor Moon',
        '28' => 'Akira',
        '43' => 'Ghost in the Shell',
        '62' => 'Pokemon',
        '888' => 'Naruto',
        '197' => 'One Piece',
        '6837' => 'Bleach',
        '11123' => 'Fate/Zero',
        '10216' => 'Hunter x Hunter (2011)'
    ];
    
    foreach ($verifiedAnime as $id => $name) {
        $data = fetchAnimeData($id);
        if (!isset($data['error'])) {
            $popularAnime[] = $data;
        } else {
            // If the API call fails, create a basic entry with proper image
            $imageData = getAnimeImage($name, $id);
            $popularAnime[] = [
                'id' => $id,
                'name' => $name,
                'main_title' => $name,
                'verified' => true,
                'image_url' => $imageData['url'],
                'image_verified' => $imageData['verified'],
                'type' => 'anime'
            ];
        }
    }
    
    return $popularAnime;
}

function discoverPopularManga() {
    $popularManga = [];
    
    // Fetch data for each verified manga
    $verifiedManga = [
        '105' => 'Neon Genesis Evangelion',
        '329' => 'Fullmetal Alchemist',
        '700' => 'Death Note',
        '14764' => 'Attack on Titan',
        '15825' => 'One Punch Man',
        '17471' => 'My Hero Academia',
        '17648' => 'Demon Slayer: Kimetsu no Yaiba',
        '16457' => 'Tokyo Ghoul',
        '11157' => 'Sword Art Online',
        '13' => 'Dragon Ball',
        '56' => 'Sailor Moon',
        '28' => 'Akira',
        '43' => 'Ghost in the Shell',
        '62' => 'Pokemon',
        '888' => 'Naruto',
        '197' => 'One Piece',
        '6837' => 'Bleach',
        '11123' => 'Fate/Zero',
        '10216' => 'Hunter x Hunter'
    ];
    
    foreach ($verifiedManga as $id => $name) {
        $data = fetchMangaData($id);
        if (!isset($data['error'])) {
            $popularManga[] = $data;
        } else {
            // If the API call fails, create a basic entry with proper image
            $imageData = getMangaImage($name, $id);
            $popularManga[] = [
                'id' => $id,
                'name' => $name,
                'main_title' => $name,
                'verified' => true,
                'image_url' => $imageData['url'],
                'image_verified' => $imageData['verified'],
                'type' => 'manga'
            ];
        }
    }
    
    return $popularManga;
}

function getPopularAnime() {
    return discoverPopularAnime();
}

function getPopularManga() {
    return discoverPopularManga();
}
?>