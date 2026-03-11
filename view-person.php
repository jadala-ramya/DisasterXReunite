<?php
require_once 'includes/config.php';

// Get ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id == 0) {
    header('Location: missing-list.php');
    exit;
}

// Fetch person details
$query = "SELECT * FROM missing_persons WHERE id = $id";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

if (mysqli_num_rows($result) == 0) {
    $error = "Person not found!";
    $person = null;
} else {
    $person = mysqli_fetch_assoc($result);
    
    // Geocode location to get coordinates (simplified - you can use Google Geocoding API)
    // For demo, using random coordinates near major cities
    $coordinates = [
        'Hyderabad' => ['lat' => 17.3850, 'lng' => 78.4867],
        'Mumbai' => ['lat' => 19.0760, 'lng' => 72.8777],
        'Delhi' => ['lat' => 28.6139, 'lng' => 77.2090],
        'Chennai' => ['lat' => 13.0827, 'lng' => 80.2707],
        'Kolkata' => ['lat' => 22.5726, 'lng' => 88.3639],
        'Bengaluru' => ['lat' => 12.9716, 'lng' => 77.5946],
        'Pune' => ['lat' => 18.5204, 'lng' => 73.8567],
        'Ahmedabad' => ['lat' => 23.0225, 'lng' => 72.5714],
        'Jaipur' => ['lat' => 26.9124, 'lng' => 75.7873],
        'Lucknow' => ['lat' => 26.8467, 'lng' => 80.9462]
    ];
    
    // Default coordinates
    $lat = 17.3850;
    $lng = 78.4867;
    
    // Try to find coordinates based on state
    foreach ($coordinates as $city => $coord) {
        if (stripos($person['last_seen_location'], $city) !== false || stripos($person['state'], $city) !== false) {
            $lat = $coord['lat'];
            $lng = $coord['lng'];
            break;
        }
    }
}

// Face++ API Configuration
define('FACE_API_KEY', 'U4kPwcyylHNU7IhJDEVsIKk5AyjSnAwi');
define('FACE_API_SECRET', 's4eHyWpSlvKJaOpeifpqTh5YbZG7VNqt');

function compareFaces($image1_path, $image2_path) {
    $url = "https://api-us.faceplusplus.com/facepp/v3/compare";
    
    $postData = [
        'api_key' => FACE_API_KEY,
        'api_secret' => FACE_API_SECRET,
        'image_file1' => new CURLFile(realpath($image1_path)),
        'image_file2' => new CURLFile(realpath($image2_path))
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if (isset($result['confidence'])) {
        return [
            'success' => true,
            'confidence' => $result['confidence'],
            'is_match' => $result['confidence'] > 75
        ];
    }
    
    return ['success' => false, 'confidence' => 0];
}

$match_result = null;
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['camera_face_match'])) {
    $photo = '';
    
    if (isset($_POST['camera_photo']) && !empty($_POST['camera_photo'])) {
        $photo_data = $_POST['camera_photo'];
        $photo_data = str_replace('data:image/jpeg;base64,', '', $photo_data);
        $photo_data = str_replace('data:image/png;base64,', '', $photo_data);
        $photo_data = base64_decode($photo_data);
        
        $photo = 'temp_match_' . time() . '_' . rand(1000, 9999) . '.jpg';
        $upload_path = 'assets/uploads/' . $photo;
        
        if (!file_exists('assets/uploads/')) {
            mkdir('assets/uploads/', 0777, true);
        }
        
        if (file_put_contents($upload_path, $photo_data)) {
            if (!empty($person['photo']) && file_exists('assets/uploads/' . $person['photo'])) {
                $compare = compareFaces('assets/uploads/' . $person['photo'], $upload_path);
                
                if ($compare['success']) {
                    $match_result = [
                        'confidence' => $compare['confidence'],
                        'is_match' => $compare['is_match'],
                        'message' => $compare['is_match'] ? '✅ MATCH!' : '⚠️ Low confidence match'
                    ];
                } else {
                    $match_result = ['error' => true, 'message' => 'Comparison failed'];
                }
            } else {
                $match_result = ['error' => true, 'message' => 'No reference photo'];
            }
            unlink($upload_path);
        }
    }
}

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $person ? htmlspecialchars($person['full_name']) : 'Person Not Found'; ?> - DisasterXReunite</title>
    <!-- Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAGO0ooo7RwoIXuQdjbErahgXIkwB10gis&libraries=places"></script>
    <style>
        :root {
            --navy: #0d1b2a;
            --soft-blue: #415a77;
            --emergency-red: #e63946;
            --hope-green: #2a9d8f;
            --whatsapp-green: #25D366;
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

        /* Back Navigation */
        .back-nav {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            background: white;
            color: var(--navy);
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            margin-right: 1rem;
        }

        .back-btn:hover {
            background: var(--navy);
            color: white;
            transform: translateX(-5px);
        }

        .back-btn-list {
            background: var(--soft-blue);
            color: white;
        }

        .back-btn-home {
            background: var(--emergency-red);
            color: white;
        }

        .back-btn-camera {
            background: var(--hope-green);
            color: white;
        }

        .person-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }

        .person-card {
            background: white;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 30px;
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .person-image {
            width: 100%;
            height: 500px;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: transform 0.3s;
        }

        .person-image:hover {
            transform: scale(1.02);
        }

        .person-info h2 {
            color: var(--navy);
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .status-badge {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .status-missing {
            background: #ffebee;
            color: #f44336;
            border: 2px solid #f44336;
            animation: pulse 2s infinite;
        }

        .status-found {
            background: #e8f5e8;
            color: #4CAF50;
            border: 2px solid #4CAF50;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }

        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 15px;
            border-left: 4px solid var(--emergency-red);
            transition: all 0.3s;
        }

        .info-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .info-label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--navy);
        }

        .location-box {
            background: #f0f7ff;
            padding: 20px;
            border-radius: 15px;
            margin: 20px 0;
            border-left: 4px solid var(--soft-blue);
        }

        /* MAP SECTION - NEW */
        .map-section {
            margin-top: 30px;
            padding: 20px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .map-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .map-header h3 {
            color: var(--navy);
            font-size: 1.5rem;
        }

        .map-header i {
            color: var(--emergency-red);
            font-size: 1.8rem;
        }

        #map {
            width: 100%;
            height: 400px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            border: 3px solid var(--soft-blue);
        }

        .map-info {
            margin-top: 15px;
            padding: 15px;
            background: var(--light-gray);
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .map-info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--navy);
        }

        .map-info-item i {
            color: var(--hope-green);
        }

        .directions-btn {
            background: var(--hope-green);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
            text-decoration: none;
        }

        .directions-btn:hover {
            background: #21867a;
            transform: translateY(-2px);
        }

        .reporter-box {
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-top: 20px;
            box-shadow: 0 10px 30px rgba(13,27,42,0.3);
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .btn-found {
            background: var(--hope-green);
            color: white;
        }

        .btn-back {
            background: var(--navy);
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-camera {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .face-badge {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 10px;
        }

        .found-details-box {
            background: #e8f5e8;
            padding: 25px;
            border-radius: 15px;
            margin: 20px 0;
            border: 2px solid var(--hope-green);
            animation: glow 2s infinite;
        }

        @keyframes glow {
            0% { box-shadow: 0 0 5px rgba(42, 157, 143, 0.3); }
            50% { box-shadow: 0 0 20px rgba(42, 157, 143, 0.6); }
            100% { box-shadow: 0 0 5px rgba(42, 157, 143, 0.3); }
        }

        .found-photo {
            max-width: 300px;
            border-radius: 15px;
            margin-top: 15px;
            border: 3px solid var(--hope-green);
        }

        .share-section {
            margin-top: 40px;
            padding: 30px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .share-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .share-btn {
            padding: 12px 25px;
            border-radius: 50px;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .share-btn:hover {
            transform: translateY(-3px);
        }

        .fb-btn { background: #1877f2; }
        .twitter-btn { background: #1da1f2; }
        .wa-btn { background: #25D366; }
        .telegram-btn { background: #0088cc; }

        /* Camera Section */
        .camera-match-section {
            margin-top: 40px;
            padding: 30px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .camera-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            margin: 0 auto 20px;
            background: #000;
            border-radius: 15px;
            overflow: hidden;
        }

        #video {
            width: 100%;
            height: auto;
            display: block;
            transform: scaleX(-1);
        }

        #canvas { display: none; }

        #capturedImage {
            width: 100%;
            height: auto;
            display: none;
            border-radius: 15px;
        }

        .face-guide {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 250px;
            height: 250px;
            border: 3px dashed #667eea;
            border-radius: 50%;
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);
        }

        .camera-controls {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .cam-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-start { background: var(--hope-green); color: white; }
        .btn-capture { background: #667eea; color: white; animation: pulse 1.5s infinite; }
        .btn-retake { background: #ff9800; color: white; }
        .btn-use { background: #4CAF50; color: white; }

        .camera-status {
            margin-top: 15px;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
        }

        .status-info { background: rgba(33,150,243,0.1); color: #2196F3; }
        .status-success { background: rgba(76,175,80,0.1); color: #4CAF50; }

        .match-result {
            margin: 20px 0;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
        }

        .match-success { background: #d4edda; color: #155724; border: 2px solid #28a745; }
        .match-warning { background: #fff3cd; color: #856404; border: 2px solid #ffc107; }
        .match-error { background: #f8d7da; color: #721c24; border: 2px solid #dc3545; }

        .found-report-section {
            margin-top: 40px;
            padding: 40px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .found-form {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
            color: var(--navy);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--hope-green);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--hope-green), #21867a);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
        }

        /* Delete Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 400px;
            text-align: center;
        }

        .modal-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 20px;
        }

        .modal-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .btn-confirm { background: #dc3545; color: white; padding: 12px 25px; border: none; border-radius: 50px; cursor: pointer; }
        .btn-cancel { background: #6c757d; color: white; padding: 12px 25px; border: none; border-radius: 50px; cursor: pointer; }

        @media (max-width: 768px) {
            .person-card {
                grid-template-columns: 1fr;
            }
            
            .person-image {
                height: 350px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .back-nav {
                padding: 0 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .camera-controls {
                flex-direction: column;
            }
            
            .map-info {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .directions-btn {
                margin-left: 0;
                width: 100%;
                justify-content: center;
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

<!-- Back Navigation -->
<div class="back-nav">
    <a href="javascript:history.back()" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back
    </a>
    <a href="missing-list.php" class="back-btn back-btn-list">
        <i class="fas fa-list"></i> Missing List
    </a>
    <a href="index.php" class="back-btn back-btn-home">
        <i class="fas fa-home"></i> Home
    </a>
    <?php if($person && $person['status'] == 'missing' && !empty($person['photo'])): ?>
    <a href="#cameraMatch" class="back-btn back-btn-camera" onclick="document.getElementById('cameraMatch').scrollIntoView({behavior: 'smooth'});">
        <i class="fas fa-camera"></i> Camera Match
    </a>
    <?php endif; ?>
</div>

<div class="person-container">
    <?php if(isset($error) || $person == null): ?>
        <div class="error-box">
            <i class="fas fa-frown" style="font-size: 4rem; color: #f44336; margin-bottom: 1rem;"></i>
            <h2>Person Not Found</h2>
            <p style="margin: 20px 0; color: #666;">The person you're looking for doesn't exist or has been removed.</p>
            <p style="margin-bottom: 20px; color: #999;">ID: <?php echo $id; ?></p>
            <a href="missing-list.php" class="btn-action btn-back">
                <i class="fas fa-arrow-left"></i> Back to Missing List
            </a>
        </div>
    <?php else: ?>
        
        <div class="person-card">
            <!-- Image Section -->
            <div>
                <?php 
                $image_path = 'assets/uploads/' . ($person['photo'] ?? '');
                if(!empty($person['photo']) && file_exists($image_path)): 
                ?>
                    <img src="<?php echo $image_path; ?>" 
                         alt="<?php echo htmlspecialchars($person['full_name']); ?>" 
                         class="person-image">
                <?php else: ?>
                    <div style="width:100%; height:500px; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); display:flex; align-items:center; justify-content:center; border-radius:20px; flex-direction:column; color:white;">
                        <span style="font-size: 120px; margin-bottom:20px;">👤</span>
                        <span style="font-size: 1.5rem;">No Photo Available</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Info Section -->
            <div class="person-info">
                <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <h2><?php echo htmlspecialchars($person['full_name']); ?></h2>
                    <?php if(!empty($person['photo'])): ?>
                    <span class="face-badge">
                        <i class="fas fa-face-smile"></i> AI Ready
                    </span>
                    <?php endif; ?>
                </div>
                
                <!-- Status Badge -->
                <?php 
                $status = isset($person['status']) ? $person['status'] : 'missing';
                $status_class = ($status == 'found') ? 'status-found' : 'status-missing';
                $status_icon = ($status == 'found') ? '✅' : '🔍';
                $status_text = ($status == 'found') ? 'FOUND' : 'MISSING';
                ?>
                <div class="status-badge <?php echo $status_class; ?>">
                    <?php echo $status_icon . ' ' . $status_text; ?>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-birthday-cake"></i> Age</div>
                        <div class="info-value"><?php echo $person['age'] ?? 'N/A'; ?> years</div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-venus-mars"></i> Gender</div>
                        <div class="info-value"><?php echo $person['gender'] ?? 'N/A'; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-map"></i> State</div>
                        <div class="info-value"><?php echo $person['state'] ?? 'N/A'; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-cloud"></i> Disaster</div>
                        <div class="info-value"><?php echo $person['disaster_type'] ?? 'N/A'; ?></div>
                    </div>
                </div>
                
                <div class="location-box">
                    <div class="info-label"><i class="fas fa-map-marker-alt"></i> Last Seen Location</div>
                    <div style="font-size: 1.3rem; margin-top: 10px; color: var(--navy); font-weight: 500;">
                        <?php echo htmlspecialchars($person['last_seen_location'] ?? 'Not specified'); ?>
                    </div>
                </div>
                
                <!-- MAP SECTION -->
                <div class="map-section">
                    <div class="map-header">
                        <i class="fas fa-map-marked-alt"></i>
                        <h3>Last Seen Location Map</h3>
                    </div>
                    
                    <!-- Map Container -->
                    <div id="map"></div>
                    
                    <!-- Map Info -->
                    <div class="map-info">
                        <div class="map-info-item">
                            <i class="fas fa-map-pin"></i>
                            <span><strong>Location:</strong> <?php echo htmlspecialchars($person['last_seen_location']); ?>, <?php echo $person['state']; ?></span>
                        </div>
                        <div class="map-info-item">
                            <i class="fas fa-calendar"></i>
                            <span><strong>Reported:</strong> <?php echo date('d M Y', strtotime($person['reported_at'])); ?></span>
                        </div>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($person['last_seen_location'] . ', ' . $person['state']); ?>" 
                           target="_blank" class="directions-btn">
                            <i class="fas fa-directions"></i> Get Directions
                        </a>
                    </div>
                </div>
                
                <?php if($status == 'found' && !empty($person['found_details'])): ?>
                <div class="found-details-box">
                    <h3><i class="fas fa-check-circle"></i> Found Details</h3>
                    <p style="font-size: 1.1rem; margin-bottom: 15px;"><?php echo htmlspecialchars($person['found_details']); ?></p>
                    <?php if(!empty($person['found_photo']) && file_exists('assets/uploads/' . $person['found_photo'])): ?>
                    <img src="assets/uploads/<?php echo $person['found_photo']; ?>" alt="Found Photo" class="found-photo">
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="reporter-box">
                    <h3><i class="fas fa-phone-alt"></i> Contact Information</h3>
                    <p><strong>📝 Reported by:</strong> <?php echo htmlspecialchars($person['reporter_name'] ?? 'Anonymous'); ?></p>
                    <p><strong>📞 Contact:</strong> 
                        <?php if(!empty($person['contact_number'])): ?>
<div style="margin-top: 10px;">
    <a href="tel:<?php echo $person['contact_number']; ?>" class="call-btn">
        <i class="fas fa-phone-alt"></i> Call Reporter (<?php echo $person['contact_number']; ?>)
    </a>
</div>
<?php endif; ?>
                    </p>
                    <p><strong>✉️ Email:</strong> <?php echo $person['reporter_email'] ?? 'Not provided'; ?></p>
                    <p><strong>📅 Reported on:</strong> <?php echo isset($person['reported_at']) ? date('d M Y, h:i A', strtotime($person['reported_at'])) : 'N/A'; ?></p>
                </div>
                
                <div class="action-buttons">
                    <?php if($status != 'found'): ?>
                        <a href="#foundForm" class="btn-action btn-found" onclick="document.getElementById('foundForm').scrollIntoView({behavior: 'smooth'});">
                            <i class="fas fa-check-circle"></i> Report Found
                        </a>
                        <?php if(!empty($person['photo'])): ?>
                        <a href="#cameraMatch" class="btn-action btn-camera" onclick="document.getElementById('cameraMatch').scrollIntoView({behavior: 'smooth'});">
                            <i class="fas fa-camera"></i> Camera Match
                        </a>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <a href="missing-list.php" class="btn-action btn-back">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                    
                    <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $person['id']; ?>, '<?php echo addslashes($person['full_name']); ?>')" 
                       class="btn-action btn-delete">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
            </div>
        </div>

        <!-- Camera Match Section -->
        <?php if($status != 'found' && !empty($person['photo'])): ?>
        <div id="cameraMatch" class="camera-match-section">
            <h3><i class="fas fa-camera"></i> Camera Face Match</h3>
            <p style="color: #666; margin-bottom: 20px;">Take a live photo to verify if this is <?php echo htmlspecialchars($person['full_name']); ?></p>
            
            <?php if(isset($match_result)): ?>
                <div class="match-result <?php echo $match_result['is_match'] ? 'match-success' : ($match_result['error'] ? 'match-error' : 'match-warning'); ?>">
                    <i class="fas <?php echo $match_result['is_match'] ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>" style="font-size: 3rem;"></i>
                    <h3><?php echo $match_result['message']; ?></h3>
                    <?php if(!$match_result['error']): ?>
                    <div style="font-size: 2.5rem; font-weight: 700;"><?php echo round($match_result['confidence']); ?>%</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="cameraMatchForm">
                <input type="hidden" name="camera_face_match" value="1">
                
                <div class="camera-container">
                    <video id="video" autoplay playsinline></video>
                    <canvas id="canvas"></canvas>
                    <img id="capturedImage" src="" alt="Captured">
                    <div class="face-guide" id="faceGuide"></div>
                </div>
                
                <div class="camera-controls">
                    <button type="button" id="startCameraBtn" class="cam-btn btn-start" onclick="startCamera()">
                        <i class="fas fa-play"></i> Start Camera
                    </button>
                    <button type="button" id="captureBtn" class="cam-btn btn-capture" style="display:none;" onclick="capturePhoto()">
                        <i class="fas fa-camera"></i> Capture
                    </button>
                    <button type="button" id="retakeBtn" class="cam-btn btn-retake" style="display:none;" onclick="retakePhoto()">
                        <i class="fas fa-redo"></i> Retake
                    </button>
                    <button type="button" id="usePhotoBtn" class="cam-btn btn-use" style="display:none;" onclick="usePhoto()">
                        <i class="fas fa-check"></i> Compare
                    </button>
                </div>
                
                <div id="cameraStatus" class="camera-status status-info">
                    <i class="fas fa-info-circle"></i> Click "Start Camera" to begin
                </div>
                
                <input type="hidden" name="camera_photo" id="cameraPhoto">
            </form>
        </div>
        <?php endif; ?>

        <!-- Found Report Form -->
        <?php if($status != 'found'): ?>
        <div id="foundForm" class="found-report-section">
            <h3><i class="fas fa-check-circle"></i> Report Found - <?php echo htmlspecialchars($person['full_name']); ?></h3>
            <p>Fill this form to report that you've found this person.</p>
            
            <form method="POST" action="found-report.php" class="found-form" enctype="multipart/form-data">
                <input type="hidden" name="missing_id" value="<?php echo $person['id']; ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Where did you find this person?</label>
                    <input type="text" name="found_location" required placeholder="e.g., Railway Station, Hospital">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-pen"></i> Additional Details</label>
                    <textarea name="found_details" required placeholder="Describe clothing, condition..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Your Name</label>
                        <input type="text" name="finder_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Your Phone</label>
                        <input type="tel" name="finder_contact" required placeholder="10-digit mobile">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-camera"></i> Photo (optional)</label>
                    <input type="file" name="found_photo" accept="image/*">
                </div>
                
                <button type="submit" name="report_found" class="btn-submit">
                    <i class="fas fa-check-circle"></i> Submit Found Report
                </button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Share Section -->
        <div class="share-section">
            <h3><i class="fas fa-share-alt"></i> Share this information</h3>
            
            <?php 
            $share_url = urlencode('http://' . $_SERVER['HTTP_HOST'] . '/DisasterXReunite/view-person.php?id=' . $person['id']);
            $share_text = urlencode('URGENT: Please help find missing person ' . $person['full_name']);
            ?>
            
            <div class="share-buttons">
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" 
                   target="_blank" class="share-btn fb-btn">
                    <i class="fab fa-facebook-f"></i> Facebook
                </a>
                <a href="https://twitter.com/intent/tweet?text=<?php echo $share_text; ?>&url=<?php echo $share_url; ?>" 
                   target="_blank" class="share-btn twitter-btn">
                    <i class="fab fa-twitter"></i> Twitter
                </a>
                <a href="https://wa.me/?text=<?php echo $share_text . '%20' . $share_url; ?>" 
                   target="_blank" class="share-btn wa-btn">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </a>
            </div>
        </div>

        <!-- Delete Modal -->
        <div id="deleteModal" class="modal">
            <div class="modal-content">
                <div class="modal-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3>Delete Record?</h3>
                <p id="deletePersonName"></p>
                <div class="modal-buttons">
                    <button onclick="confirmDelete()" class="btn-confirm">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                    <button onclick="closeDeleteModal()" class="btn-cancel">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </div>
        </div>
        
    <?php endif; ?>
</div>

<script>
// ============================================
// GOOGLE MAPS INITIALIZATION
// ============================================
function initMap() {
    // Coordinates from PHP
    const lat = <?php echo $lat; ?>;
    const lng = <?php echo $lng; ?>;
    const location = { lat, lng };
    
    // Create map
    const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 14,
        center: location,
        mapTypeId: 'roadmap',
        styles: [
            {
                featureType: 'poi',
                elementType: 'labels',
                stylers: [{ visibility: 'off' }]
            }
        ],
        mapTypeControl: true,
        fullscreenControl: true,
        streetViewControl: true
    });
    
    // Add marker
    const marker = new google.maps.Marker({
        position: location,
        map: map,
        title: '<?php echo addslashes($person['last_seen_location']); ?>',
        animation: google.maps.Animation.DROP,
        icon: {
            url: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png',
            scaledSize: new google.maps.Size(40, 40)
        }
    });
    
    // Add info window
    const infoWindow = new google.maps.InfoWindow({
        content: `
            <div style="padding: 10px; max-width: 200px;">
                <h4 style="margin: 0 0 5px; color: #e63946;">${<?php echo json_encode($person['full_name']); ?>}</h4>
                <p style="margin: 0; color: #333;">
                    <strong>Last Seen:</strong><br>
                    ${<?php echo json_encode($person['last_seen_location']); ?>}
                </p>
                <p style="margin: 5px 0 0; color: #666;">
                    <small>${<?php echo json_encode(date('d M Y', strtotime($person['reported_at']))); ?>}</small>
                </p>
            </div>
        `
    });
    
    marker.addListener('click', () => {
        infoWindow.open(map, marker);
    });
    
    // Open info window by default
    infoWindow.open(map, marker);
    
    // Add search box for nearby places
    const input = document.createElement('input');
    input.placeholder = 'Search nearby...';
    input.style.cssText = `
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        width: 300px;
        padding: 12px;
        border: 2px solid #e63946;
        border-radius: 50px;
        font-family: 'Poppins', sans-serif;
        z-index: 5;
        box-shadow: 0 2px 6px rgba(0,0,0,0.3);
    `;
    map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);
    
    const searchBox = new google.maps.places.SearchBox(input);
    map.addListener('bounds_changed', () => {
        searchBox.setBounds(map.getBounds());
    });
    
    searchBox.addListener('places_changed', () => {
        const places = searchBox.getPlaces();
        if (places.length === 0) return;
        
        const bounds = new google.maps.LatLngBounds();
        places.forEach(place => {
            if (!place.geometry || !place.geometry.location) return;
            
            new google.maps.Marker({
                map: map,
                title: place.name,
                position: place.geometry.location,
                icon: {
                    url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png',
                    scaledSize: new google.maps.Size(30, 30)
                }
            });
            
            if (place.geometry.viewport) {
                bounds.union(place.geometry.viewport);
            } else {
                bounds.extend(place.geometry.location);
            }
        });
        map.fitBounds(bounds);
    });
}

// ============================================
// CAMERA FUNCTIONALITY
// ============================================
let video = document.getElementById('video');
let canvas = document.getElementById('canvas');
let capturedImage = document.getElementById('capturedImage');
let cameraStream = null;
let isCameraActive = false;

const startBtn = document.getElementById('startCameraBtn');
const captureBtn = document.getElementById('captureBtn');
const retakeBtn = document.getElementById('retakeBtn');
const useBtn = document.getElementById('usePhotoBtn');
const cameraStatus = document.getElementById('cameraStatus');
const faceGuide = document.getElementById('faceGuide');

function startCamera() {
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: 'user',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        })
        .then(function(stream) {
            cameraStream = stream;
            video.srcObject = stream;
            video.play();
            
            isCameraActive = true;
            
            startBtn.style.display = 'none';
            captureBtn.style.display = 'inline-flex';
            faceGuide.style.display = 'block';
            
            cameraStatus.innerHTML = '<i class="fas fa-check-circle"></i> Camera ready! Position face in the circle';
            cameraStatus.className = 'camera-status status-success';
        })
        .catch(function(err) {
            cameraStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera error: ' + err.message;
            cameraStatus.className = 'camera-status status-error';
        });
    }
}

function capturePhoto() {
    if (!isCameraActive) return;
    
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    
    let context = canvas.getContext('2d');
    context.translate(canvas.width, 0);
    context.scale(-1, 1);
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    let imageData = canvas.toDataURL('image/jpeg', 0.95);
    
    capturedImage.src = imageData;
    capturedImage.style.display = 'block';
    video.style.display = 'none';
    
    captureBtn.style.display = 'none';
    retakeBtn.style.display = 'inline-flex';
    useBtn.style.display = 'inline-flex';
    faceGuide.style.display = 'none';
    
    cameraStatus.innerHTML = '<i class="fas fa-check-circle"></i> Photo captured! Click "Compare" to match';
    cameraStatus.className = 'camera-status status-success';
    
    window.capturedImageData = imageData;
}

function retakePhoto() {
    capturedImage.style.display = 'none';
    video.style.display = 'block';
    
    captureBtn.style.display = 'inline-flex';
    retakeBtn.style.display = 'none';
    useBtn.style.display = 'none';
    faceGuide.style.display = 'block';
    
    cameraStatus.innerHTML = '<i class="fas fa-info-circle"></i> Position face in the circle and click CAPTURE';
    cameraStatus.className = 'camera-status status-info';
}

function usePhoto() {
    if (window.capturedImageData) {
        document.getElementById('cameraPhoto').value = window.capturedImageData;
        cameraStatus.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Comparing faces...';
        document.getElementById('cameraMatchForm').submit();
    }
}

// ============================================
// DELETE MODAL
// ============================================
let deleteId = null;

function showDeleteModal(id, name) {
    deleteId = id;
    document.getElementById('deletePersonName').innerHTML = 'Delete <strong>' + name + '</strong>?';
    document.getElementById('deleteModal').style.display = 'block';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    deleteId = null;
}

function confirmDelete() {
    if (deleteId) {
        window.location.href = 'missing-list.php?delete=' + deleteId;
    }
}

window.onclick = function(event) {
    const modal = document.getElementById('deleteModal');
    if (event.target == modal) {
        closeDeleteModal();
    }
}

// Initialize on load
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ View Person page loaded');
    
    if(window.location.hash === '#cameraMatch') {
        document.getElementById('cameraMatch').scrollIntoView({behavior: 'smooth'});
    }
    if(window.location.hash === '#foundForm') {
        document.getElementById('foundForm').scrollIntoView({behavior: 'smooth'});
    }
});

// Cleanup camera
window.addEventListener('beforeunload', function() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
    }
});
</script>

<!-- Load Google Maps API with your key -->
<script async defer
    src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAGO0ooo7RwoIXuQdjbErahgXIkwB10gis&libraries=places&callback=initMap">
</script>

<?php include 'includes/footer.php'; ?>
?>