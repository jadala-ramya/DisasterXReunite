<?php
require_once 'includes/config.php';

$search_results = [];
$search_performed = false;

if (isset($_GET['search']) || isset($_GET['ajax']) || isset($_GET['name'])) {
    $search_performed = true;
    
    $name = isset($_GET['name']) ? sanitize($_GET['name']) : '';
    $state = isset($_GET['state']) ? sanitize($_GET['state']) : '';
    $disaster = isset($_GET['disaster']) ? sanitize($_GET['disaster']) : '';
    $status = isset($_GET['status']) ? sanitize($_GET['status']) : 'missing';
    
    // Build query
    $query = "SELECT * FROM missing_persons WHERE 1=1";
    $params = [];
    $types = "";
    
    if (!empty($name)) {
        $query .= " AND full_name LIKE ?";
        $params[] = "%$name%";
        $types .= "s";
    }
    
    if (!empty($state)) {
        $query .= " AND state = ?";
        $params[] = $state;
        $types .= "s";
    }
    
    if (!empty($disaster)) {
        $query .= " AND disaster_type = ?";
        $params[] = $disaster;
        $types .= "s";
    }
    
    if (!empty($status)) {
        $query .= " AND status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    $query .= " ORDER BY 
                CASE WHEN status = 'missing' THEN 0 ELSE 1 END,
                reported_at DESC";
    
    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $search_results = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($conn, $query);
        if (!$result) {
            die("Error: " . mysqli_error($conn));
        }
        $search_results = $result;
    }
    
    // If AJAX request, return JSON
    if (isset($_GET['ajax'])) {
        $results_array = [];
        if ($search_results) {
            while ($row = mysqli_fetch_assoc($search_results)) {
                $results_array[] = $row;
            }
        }
        header('Content-Type: application/json');
        echo json_encode($results_array);
        exit;
    }
}

// Fetch states and disasters for filters
$states_query = "SELECT name FROM indian_states ORDER BY name";
$states_result = mysqli_query($conn, $states_query);

$disasters_query = "SELECT name FROM disaster_types ORDER BY name";
$disasters_result = mysqli_query($conn, $disasters_query);

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Missing Persons - DisasterXReunite</title>
    <style>
        :root {
            --navy: #0d1b2a;
            --soft-blue: #415a77;
            --emergency-red: #e63946;
            --hope-green: #2a9d8f;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --dark-gray: #6c757d;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --shadow-hover: 0 20px 40px rgba(0,0,0,0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
        }

        /* Premium Header */
        .premium-header {
            background: rgba(13, 27, 42, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 5%;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            font-size: 2.5rem;
            animation: pulse 2s infinite;
        }

        .logo-text h1 {
            color: white;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .logo-text span {
            color: var(--emergency-red);
        }

        .nav-menu {
            display: flex;
            gap: 30px;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-link:hover {
            color: var(--emergency-red);
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            padding: 3rem 5%;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section h1 {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
            animation: slideInDown 0.8s ease;
        }

        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
        }

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Back Navigation */
        .back-nav {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--navy);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s;
            margin-right: 10px;
        }

        .back-btn:hover {
            background: var(--emergency-red);
            transform: translateX(-5px);
        }

        .home-btn {
            background: var(--emergency-red);
        }

        /* Search Section */
        .search-section {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: var(--white);
            border-radius: 30px;
            box-shadow: var(--shadow);
        }

        .search-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .search-header h2 {
            color: var(--navy);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .search-header p {
            color: var(--dark-gray);
        }

        /* Voice Search Container */
        .voice-search-container {
            margin-bottom: 2rem;
            position: relative;
        }

        .search-box {
            position: relative;
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .search-box input {
            flex: 1;
            padding: 1rem 1.5rem;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            font-size: 1.1rem;
            transition: all 0.3s;
            background: var(--light-gray);
            font-family: 'Poppins', sans-serif;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--emergency-red);
            box-shadow: 0 0 0 4px rgba(230, 57, 70, 0.1);
            background: white;
        }

        .search-box button {
            padding: 1rem 2rem;
            background: var(--emergency-red);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-box button:hover {
            background: #c5303a;
            transform: translateY(-2px);
        }

        /* Voice Button */
        .voice-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            animation: pulse 2s infinite;
        }

        .voice-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }

        .voice-btn.listening {
            background: linear-gradient(135deg, #f44336, #ff9800);
            animation: listening 1s infinite;
        }

        @keyframes listening {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(244, 67, 54, 0.7); }
            50% { transform: scale(1.1); box-shadow: 0 0 0 15px rgba(244, 67, 54, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(244, 67, 54, 0); }
        }

        /* Language Selector */
        .language-selector {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .lang-btn {
            padding: 8px 15px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .lang-btn:hover {
            border-color: var(--hope-green);
            background: var(--hope-green);
            color: white;
        }

        .lang-btn.active {
            background: var(--navy);
            color: white;
            border-color: var(--navy);
        }

        /* Voice Status */
        .voice-status {
            margin-top: 15px;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            display: none;
            animation: slideUp 0.3s ease;
        }

        .voice-status.active {
            display: block;
        }

        .voice-listening {
            background: #fff3cd;
            color: #856404;
            border: 2px solid #ffc107;
        }

        .voice-success {
            background: #d4edda;
            color: #155724;
            border: 2px solid #28a745;
        }

        .voice-error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #dc3545;
        }

        /* Filter Grid */
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }

        .filter-select {
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            background: var(--light-gray);
            cursor: pointer;
            transition: all 0.3s;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 15px;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--emergency-red);
            box-shadow: 0 0 0 4px rgba(230, 57, 70, 0.1);
        }

        .search-btn {
            padding: 1rem;
            background: linear-gradient(135deg, var(--hope-green), #21867a);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(42, 157, 143, 0.3);
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(42, 157, 143, 0.4);
        }

        /* Results Count */
        .results-count {
            text-align: center;
            color: var(--dark-gray);
            font-size: 1rem;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 2px dashed #e0e0e0;
        }

        /* Card Grid */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            max-width: 1400px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        .person-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.4s;
            position: relative;
            cursor: pointer;
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .person-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-hover);
        }

        .person-card.found-card {
            border: 2px solid var(--hope-green);
            background: linear-gradient(to bottom, white, #f0fff0);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-image-wrapper {
            position: relative;
            height: 250px;
            overflow: hidden;
        }

        .card-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s;
        }

        .person-card:hover .card-image-wrapper img {
            transform: scale(1.1);
        }

        .card-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .badge-missing {
            background: linear-gradient(135deg, var(--emergency-red), #ff6b6b);
            color: white;
            animation: pulse 2s infinite;
        }

        .badge-found {
            background: linear-gradient(135deg, var(--hope-green), #21867a);
            color: white;
        }

        .card-date {
            position: absolute;
            bottom: 1rem;
            left: 1rem;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            backdrop-filter: blur(5px);
            z-index: 2;
        }

        .card-content {
            padding: 1.8rem;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 0.5rem;
        }

        .card-details {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            color: var(--dark-gray);
            font-size: 0.95rem;
        }

        .card-details span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .card-location {
            background: var(--light-gray);
            padding: 1rem;
            border-radius: 12px;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            border-left: 4px solid var(--emergency-red);
        }

        .card-location.found-location {
            border-left-color: var(--hope-green);
        }

        .card-location i {
            color: var(--emergency-red);
            font-size: 1.2rem;
        }

        .card-location.found-location i {
            color: var(--hope-green);
        }

        .card-disaster {
            display: inline-block;
            padding: 0.4rem 1rem;
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0.5rem 0;
        }

        .found-details {
            background: #e8f5e8;
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            font-size: 0.9rem;
            border-left: 4px solid var(--hope-green);
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 2px solid #e0e0e0;
        }

        .contact-chip {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--navy);
            font-size: 0.9rem;
        }

        .view-btn {
            padding: 0.6rem 1.2rem;
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .view-btn:hover {
            background: linear-gradient(135deg, var(--emergency-red), #ff6b6b);
            transform: translateX(3px);
        }

        /* No Results */
        .no-results {
            grid-column: 1/-1;
            text-align: center;
            padding: 4rem;
            background: white;
            border-radius: 30px;
            box-shadow: var(--shadow);
        }

        .no-results i {
            font-size: 5rem;
            color: var(--dark-gray);
            margin-bottom: 1rem;
        }

        .no-results h3 {
            font-size: 2rem;
            color: var(--navy);
            margin-bottom: 1rem;
        }

        .no-results p {
            color: var(--dark-gray);
            margin-bottom: 2rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* Live Search Suggestions */
        .suggestions-box {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid #e0e0e0;
            border-top: none;
            border-radius: 0 0 15px 15px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .suggestions-box.active {
            display: block;
        }

        .suggestion-item {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
            cursor: pointer;
            transition: all 0.2s;
        }

        .suggestion-item:hover {
            background: var(--light-gray);
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        .suggestion-name {
            font-weight: 600;
            color: var(--navy);
        }

        .suggestion-location {
            font-size: 0.85rem;
            color: var(--dark-gray);
        }

        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .search-box button {
                width: 100%;
                justify-content: center;
            }
            
            .voice-btn {
                width: 100%;
                border-radius: 15px;
            }
            
            .card-grid {
                grid-template-columns: 1fr;
                padding: 0 1rem;
            }
        }
    </style>
</head>
<body>

<!-- Premium Header -->
<header class="premium-header">
    <div class="header-container">
        <div class="logo-container">
            <div class="logo-icon">🤝</div>
            <div class="logo-text">
                <h1>DisasterX <span>Reunite</span></h1>
            </div>
        </div>
        <nav class="nav-menu">
            <a href="index.php" class="nav-link">Home</a>
            <a href="report-missing.php" class="nav-link">Report Missing</a>
            <a href="missing-list.php" class="nav-link">Missing List</a>
            <a href="found-report.php" class="nav-link">Found Report</a>
        </nav>
    </div>
</header>

<!-- Hero Section -->
<section class="hero-section">
    <h1><i class="fas fa-search"></i> Search Missing Persons</h1>
    <p>Search by name, location, or use voice search in your language</p>
</section>

<!-- Back Navigation -->
<div class="back-nav">
    <a href="javascript:history.back()" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back
    </a>
    <a href="index.php" class="back-btn home-btn">
        <i class="fas fa-home"></i> Home
    </a>
</div>

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <h2>🔍 Find Someone</h2>
        <p>Click the microphone and speak in your language</p>
    </div>
    
    <form method="GET" id="searchForm">
        <!-- Voice Search Section -->
        <div class="voice-search-container">
            <div class="search-box">
                <input type="text" name="name" id="searchInput" 
                       placeholder="Enter name or location... (or click mic to speak)" 
                       value="<?php echo isset($_GET['name']) ? htmlspecialchars($_GET['name']) : ''; ?>"
                       autocomplete="off">
                <button type="submit">
                    <i class="fas fa-search"></i> Search
                </button>
                <button type="button" id="voiceSearchBtn" class="voice-btn" title="Click and speak to search (Ctrl+M)">
                    <i class="fas fa-microphone"></i>
                </button>
            </div>
            
            <!-- Live Suggestions -->
            <div id="suggestionsBox" class="suggestions-box"></div>
            
            <!-- Language Selector -->
            <div class="language-selector">
                <button type="button" class="lang-btn active" data-lang="en-IN">
                    <i class="fas fa-language"></i> English
                </button>
                <button type="button" class="lang-btn" data-lang="hi-IN">
                    <i class="fas fa-language"></i> हिन्दी
                </button>
                <button type="button" class="lang-btn" data-lang="te-IN">
                    <i class="fas fa-language"></i> తెలుగు
                </button>
                <button type="button" class="lang-btn" data-lang="ta-IN">
                    <i class="fas fa-language"></i> தமிழ்
                </button>
                <button type="button" class="lang-btn" data-lang="ml-IN">
                    <i class="fas fa-language"></i> മലയാളം
                </button>
                <button type="button" class="lang-btn" data-lang="kn-IN">
                    <i class="fas fa-language"></i> ಕನ್ನಡ
                </button>
            </div>
            
            <!-- Voice Status -->
            <div id="voiceStatus" class="voice-status"></div>
        </div>
        
        <!-- Filter Grid -->
        <div class="filter-grid">
            <select name="state" class="filter-select">
                <option value="">📍 All States</option>
                <?php while($state = mysqli_fetch_assoc($states_result)): ?>
                <option value="<?php echo $state['name']; ?>" 
                    <?php echo (isset($_GET['state']) && $_GET['state'] == $state['name']) ? 'selected' : ''; ?>>
                    <?php echo $state['name']; ?>
                </option>
                <?php endwhile; ?>
            </select>
            
            <select name="disaster" class="filter-select">
                <option value="">🌪️ All Disasters</option>
                <?php while($disaster = mysqli_fetch_assoc($disasters_result)): ?>
                <option value="<?php echo $disaster['name']; ?>"
                    <?php echo (isset($_GET['disaster']) && $_GET['disaster'] == $disaster['name']) ? 'selected' : ''; ?>>
                    <?php echo $disaster['name']; ?>
                </option>
                <?php endwhile; ?>
            </select>
            
            <select name="status" class="filter-select">
                <option value="missing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'missing') ? 'selected' : ''; ?>>🔴 Missing</option>
                <option value="found" <?php echo (isset($_GET['status']) && $_GET['status'] == 'found') ? 'selected' : ''; ?>>✅ Found</option>
                <option value="" <?php echo (isset($_GET['status']) && $_GET['status'] == '') ? 'selected' : ''; ?>>👥 All</option>
            </select>
            
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> Apply Filters
            </button>
        </div>
    </form>
    
    <?php if($search_performed): ?>
    <div class="results-count">
        <?php 
        $count = $search_results ? mysqli_num_rows($search_results) : 0;
        echo "<i class='fas fa-users'></i> Found <strong>$count</strong> matching records";
        ?>
    </div>
    <?php endif; ?>
</div>

<!-- Results Container -->
<div class="card-grid" id="resultsContainer">
    <?php if($search_performed): ?>
        <?php if($search_results && mysqli_num_rows($search_results) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($search_results)): 
                $is_found = ($row['status'] == 'found');
            ?>
            <div class="person-card <?php echo $is_found ? 'found-card' : ''; ?>" 
                 onclick="window.location.href='view-person.php?id=<?php echo $row['id']; ?>'">
                <div class="card-image-wrapper">
                    <?php if($row['photo'] && file_exists('assets/uploads/' . $row['photo'])): ?>
                    <img src="assets/uploads/<?php echo $row['photo']; ?>" alt="<?php echo $row['full_name']; ?>">
                    <?php else: ?>
                    <div style="width:100%; height:100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display:flex; align-items:center; justify-content:center;">
                        <span style="font-size: 4rem; color: white;">👤</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-badge <?php echo $is_found ? 'badge-found' : 'badge-missing'; ?>">
                        <i class="fas <?php echo $is_found ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                        <?php echo strtoupper($row['status']); ?>
                    </div>
                    
                    <div class="card-date">
                        <i class="far fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($row['reported_at'])); ?>
                    </div>
                </div>
                
                <div class="card-content">
                    <div class="card-title"><?php echo htmlspecialchars($row['full_name']); ?></div>
                    
                    <div class="card-details">
                        <span><i class="fas fa-birthday-cake"></i> <?php echo $row['age']; ?> yrs</span>
                        <span><i class="fas fa-venus-mars"></i> <?php echo $row['gender']; ?></span>
                    </div>
                    
                    <div class="card-location <?php echo $is_found ? 'found-location' : ''; ?>">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong><?php echo $is_found ? 'Found at:' : 'Last Seen:'; ?></strong><br>
                            <?php echo htmlspecialchars($row['last_seen_location']); ?>, <?php echo $row['state']; ?>
                        </div>
                    </div>
                    
                    <span class="card-disaster">
                        <i class="fas fa-cloud"></i> <?php echo $row['disaster_type']; ?>
                    </span>
                    
                    <?php if($is_found && !empty($row['found_details'])): ?>
                    <div class="found-details">
                        <i class="fas fa-check-circle"></i> 
                        <?php echo htmlspecialchars(substr($row['found_details'], 0, 80)) . '...'; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-footer">
                        <div class="contact-chip">
                            <i class="fas fa-phone-alt"></i>
                            <?php echo $row['contact_number']; ?>
                        </div>
                        
                        <a href="view-person.php?id=<?php echo $row['id']; ?>" class="view-btn" onclick="event.stopPropagation();">
                            View Details <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>No Results Found</h3>
                <p>Try different search terms or filters</p>
                <div class="action-buttons">
                    <a href="search.php" class="view-btn" style="padding: 1rem 2rem;">
                        <i class="fas fa-redo-alt"></i> Clear Search
                    </a>
                    <a href="report-missing.php" class="view-btn" style="padding: 1rem 2rem; background: var(--hope-green);">
                        <i class="fas fa-plus-circle"></i> Report Missing
                    </a>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
// ============================================
// VOICE SEARCH FUNCTIONALITY
// ============================================
let recognition = null;
let currentLang = 'en-IN';
let isListening = false;
let searchTimeout = null;

// Initialize speech recognition
function initSpeechRecognition() {
    if ('webkitSpeechRecognition' in window) {
        recognition = new webkitSpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;
        
        recognition.lang = currentLang;
        
        recognition.onresult = function(event) {
            const transcript = event.results[0][0].transcript;
            const confidence = event.results[0][0].confidence * 100;
            
            document.getElementById('searchInput').value = transcript;
            
            showVoiceStatus(`✅ Heard: "${transcript}" (${Math.round(confidence)}% confidence)`, 'success');
            
            setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 1000);
        };
        
        recognition.onstart = function() {
            isListening = true;
            document.getElementById('voiceSearchBtn').classList.add('listening');
            showVoiceStatus('🎤 Listening... Speak now', 'listening');
        };
        
        recognition.onend = function() {
            isListening = false;
            document.getElementById('voiceSearchBtn').classList.remove('listening');
            if (!document.getElementById('voiceStatus').classList.contains('voice-success')) {
                setTimeout(() => {
                    document.getElementById('voiceStatus').classList.remove('active');
                }, 3000);
            }
        };
        
        recognition.onerror = function(event) {
            console.error('Speech recognition error', event.error);
            isListening = false;
            document.getElementById('voiceSearchBtn').classList.remove('listening');
            
            let errorMessage = '❌ Error: ';
            switch(event.error) {
                case 'no-speech':
                    errorMessage += 'No speech detected. Please try again.';
                    break;
                case 'audio-capture':
                    errorMessage += 'No microphone found. Please check your device.';
                    break;
                case 'not-allowed':
                    errorMessage += 'Microphone access denied. Please allow microphone access.';
                    break;
                case 'network':
                    errorMessage += 'Network error. Please check your connection.';
                    break;
                default:
                    errorMessage += event.error;
            }
            
            showVoiceStatus(errorMessage, 'error');
        };
    } else {
        console.warn('Speech recognition not supported');
        document.getElementById('voiceSearchBtn').style.display = 'none';
        showVoiceStatus('❌ Voice search not supported in this browser', 'error');
    }
}

// Show voice status
function showVoiceStatus(message, type) {
    const statusDiv = document.getElementById('voiceStatus');
    statusDiv.innerHTML = message;
    statusDiv.className = 'voice-status active';
    
    switch(type) {
        case 'listening':
            statusDiv.classList.add('voice-listening');
            break;
        case 'success':
            statusDiv.classList.add('voice-success');
            break;
        case 'error':
            statusDiv.classList.add('voice-error');
            break;
    }
}

// Start voice search
function startVoiceSearch() {
    if (!recognition) {
        initSpeechRecognition();
    }
    
    if (recognition) {
        if (isListening) {
            recognition.stop();
        } else {
            recognition.lang = currentLang;
            recognition.start();
        }
    }
}

// Change language
function changeLanguage(lang, btn) {
    currentLang = lang;
    
    document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    btn.classList.add('active');
    
    const langNames = {
        'en-IN': 'English',
        'hi-IN': 'हिन्दी',
        'te-IN': 'తెలుగు',
        'ta-IN': 'தமிழ்',
        'ml-IN': 'മലയാളം',
        'kn-IN': 'ಕನ್ನಡ'
    };
    
    showVoiceStatus(`🌐 Language changed to ${langNames[lang]}`, 'success');
    setTimeout(() => {
        document.getElementById('voiceStatus').classList.remove('active');
    }, 2000);
}

// ============================================
// LIVE SEARCH SUGGESTIONS
// ============================================
function liveSearch() {
    const input = document.getElementById('searchInput');
    const query = input.value.trim();
    const suggestionsBox = document.getElementById('suggestionsBox');
    
    if (query.length < 2) {
        suggestionsBox.classList.remove('active');
        return;
    }
    
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetch(`search.php?ajax=1&name=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    suggestionsBox.innerHTML = '';
                    data.slice(0, 5).forEach(person => {
                        const div = document.createElement('div');
                        div.className = 'suggestion-item';
                        div.innerHTML = `
                            <div class="suggestion-name">${person.full_name}</div>
                            <div class="suggestion-location">${person.last_seen_location}, ${person.state}</div>
                        `;
                        div.onclick = () => {
                            input.value = person.full_name;
                            suggestionsBox.classList.remove('active');
                            document.getElementById('searchForm').submit();
                        };
                        suggestionsBox.appendChild(div);
                    });
                    suggestionsBox.classList.add('active');
                } else {
                    suggestionsBox.classList.remove('active');
                }
            })
            .catch(error => console.error('Search error:', error));
    }, 300);
}

// ============================================
// INITIALIZATION
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // Initialize voice search
    initSpeechRecognition();
    
    // Voice search button
    document.getElementById('voiceSearchBtn').addEventListener('click', startVoiceSearch);
    
    // Language buttons
    document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            changeLanguage(this.dataset.lang, this);
        });
    });
    
    // Live search
    document.getElementById('searchInput').addEventListener('input', liveSearch);
    
    // Close suggestions on click outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-box')) {
            document.getElementById('suggestionsBox').classList.remove('active');
        }
    });
    
    // Keyboard shortcut: Ctrl+M
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'm') {
            e.preventDefault();
            startVoiceSearch();
        }
    });
    
    // Hover effects
    document.querySelectorAll('.person-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    console.log('✅ Search page loaded with Voice Search');
    console.log('🎤 Supported languages: English, Hindi, Telugu, Tamil, Malayalam, Kannada');
    console.log('⌨️ Press Ctrl+M to start voice search');
});
</script>

<?php include 'includes/footer.php'; ?>
?>