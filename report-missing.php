<?php
require_once 'includes/config.php';

$message = '';
$error = '';
$face_detected = false;

// Face++ API Configuration
define('FACE_API_KEY', 'U4kPwcyylHNU7IhJDEVsIKk5AyjSnAwi');
define('FACE_API_SECRET', 's4eHyWpSlvKJaOpeifpqTh5YbZG7VNqt');

// Function to detect face using Face++ API
function detectFace($image_path) {
    if (!file_exists($image_path)) {
        return [
            'success' => false,
            'message' => 'Image file not found at: ' . $image_path
        ];
    }
    
    if (!is_readable($image_path)) {
        return [
            'success' => false,
            'message' => 'Image file is not readable'
        ];
    }
    
    $url = "https://api-us.faceplusplus.com/facepp/v3/detect";
    
    $real_path = realpath($image_path);
    if (!$real_path) {
        return [
            'success' => false,
            'message' => 'Could not resolve real path for: ' . $image_path
        ];
    }
    
    $file = new CURLFile($real_path);
    
    $postData = [
        'api_key' => FACE_API_KEY,
        'api_secret' => FACE_API_SECRET,
        'image_file' => $file,
        'return_attributes' => 'gender,age,facequality,blur'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_VERBOSE, false);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    
    if ($error) {
        return [
            'success' => false,
            'message' => 'Curl Error: ' . $error
        ];
    }
    
    if ($info['http_code'] != 200) {
        return [
            'success' => false,
            'message' => 'HTTP Error: ' . $info['http_code']
        ];
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['faces']) && count($result['faces']) > 0) {
        $face = $result['faces'][0];
        $quality = isset($face['attributes']['facequality']['value']) ? $face['attributes']['facequality']['value'] : 80;
        $blur = isset($face['attributes']['blur']['value']) ? $face['attributes']['blur']['value'] : 20;
        
        return [
            'success' => true,
            'face_token' => $face['face_token'],
            'quality' => $quality,
            'blur' => $blur,
            'message' => 'Face detected successfully'
        ];
    } else {
        $error_msg = isset($result['error_message']) ? $result['error_message'] : 'No face detected in image';
        return [
            'success' => false,
            'message' => $error_msg
        ];
    }
}

// Function to parse Aadhaar QR code data
function parseAadhaarQR($qr_data) {
    try {
        $data = json_decode($qr_data, true);
        if ($data) {
            return [
                'success' => true,
                'name' => $data['name'] ?? '',
                'dob' => $data['dob'] ?? '',
                'gender' => $data['gender'] ?? '',
                'uid' => $data['uid'] ?? '',
                'photo' => $data['photo'] ?? ''
            ];
        }
        
        if (strpos($qr_data, '<?xml') !== false) {
            preg_match('/<Name>(.*?)<\/Name>/', $qr_data, $name_match);
            preg_match('/<DOB>(.*?)<\/DOB>/', $qr_data, $dob_match);
            preg_match('/<Gender>(.*?)<\/Gender>/', $qr_data, $gender_match);
            preg_match('/<UID>(.*?)<\/UID>/', $qr_data, $uid_match);
            
            return [
                'success' => true,
                'name' => $name_match[1] ?? '',
                'dob' => $dob_match[1] ?? '',
                'gender' => $gender_match[1] ?? '',
                'uid' => $uid_match[1] ?? ''
            ];
        }
        
        return ['success' => false];
    } catch (Exception $e) {
        return ['success' => false];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $photo = '';
    $use_camera = isset($_POST['use_camera']) ? true : false;
    $use_qr = isset($_POST['use_qr']) ? true : false;
    
    if ($use_qr && isset($_POST['qr_data']) && !empty($_POST['qr_data'])) {
        $qr_data = $_POST['qr_data'];
        $aadhaar_info = parseAadhaarQR($qr_data);
        
        if ($aadhaar_info['success']) {
            $_SESSION['aadhaar_data'] = $aadhaar_info;
            $message = '✅ Aadhaar QR scanned successfully! Please verify details.';
        } else {
            $error = '❌ Invalid Aadhaar QR code. Please try again.';
        }
    }
    
    if (!$use_qr && ($use_camera || isset($_FILES['photo']))) {
        if ($use_camera && isset($_POST['camera_photo']) && !empty($_POST['camera_photo'])) {
            $photo_data = $_POST['camera_photo'];
            $photo_data = str_replace('data:image/jpeg;base64,', '', $photo_data);
            $photo_data = str_replace('data:image/png;base64,', '', $photo_data);
            $photo_data = base64_decode($photo_data);
            
            if ($photo_data === false) {
                $error = 'Invalid photo data';
            } else {
                $photo = 'missing_' . time() . '_' . rand(1000, 9999) . '.jpg';
                $upload_path = 'assets/uploads/' . $photo;
                
                if (!file_exists('assets/uploads/')) {
                    mkdir('assets/uploads/', 0777, true);
                }
                
                if (file_put_contents($upload_path, $photo_data) === false) {
                    $error = 'Failed to save photo';
                    $photo = '';
                }
            }
            
        } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $target_dir = 'assets/uploads/';
            
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $photo = 'missing_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target_file = $target_dir . $photo;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
                $error = 'Failed to upload photo';
                $photo = '';
            }
        } else {
            $error = 'Please take or upload a photo';
        }
        
        if (empty($error) && !empty($photo)) {
            $image_full_path = 'assets/uploads/' . $photo;
            
            if (!file_exists($image_full_path)) {
                $error = 'Photo file not found after upload';
            } else {
                $face_result = detectFace($image_full_path);
                
                if ($face_result['success']) {
                    $face_detected = true;
                    
                    $full_name = sanitize($_POST['full_name']);
                    $age = (int)$_POST['age'];
                    $gender = sanitize($_POST['gender']);
                    $state = sanitize($_POST['state']);
                    $disaster_type = sanitize($_POST['disaster_type']);
                    $last_seen_location = sanitize($_POST['last_seen_location']);
                    $contact_number = sanitize($_POST['contact_number']);
                    $reporter_name = sanitize($_POST['reporter_name']);
                    $reporter_email = sanitize($_POST['reporter_email'] ?? '');
                    
                    $aadhaar_ref = isset($_POST['aadhaar_ref']) ? sanitize($_POST['aadhaar_ref']) : '';
                    
                    $query = "INSERT INTO missing_persons 
                              (full_name, age, gender, state, disaster_type, last_seen_location, 
                               photo, contact_number, reporter_name, reporter_email, status, aadhaar_reference) 
                              VALUES 
                              ('$full_name', $age, '$gender', '$state', '$disaster_type', '$last_seen_location', 
                               '$photo', '$contact_number', '$reporter_name', '$reporter_email', 'missing', 
                               " . ($aadhaar_ref ? "'$aadhaar_ref'" : "NULL") . ")";
                    
                    if (mysqli_query($conn, $query)) {
                        $message = '✅ Report submitted successfully! Face detected with ' . round($face_result['quality']) . '% quality.';
                        if ($aadhaar_ref) {
                            $message .= ' Aadhaar reference stored.';
                        }
                    } else {
                        $error = 'Database error: ' . mysqli_error($conn);
                        if (file_exists($image_full_path)) {
                            unlink($image_full_path);
                        }
                    }
                } else {
                    $error = $face_result['message'] ?? 'No face detected. Please take a clearer photo.';
                    if (file_exists($image_full_path)) {
                        unlink($image_full_path);
                    }
                }
            }
        }
    }
}

$states_result = mysqli_query($conn, "SELECT name FROM indian_states ORDER BY name");
if (!$states_result) {
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS indian_states (id INT PRIMARY KEY AUTO_INCREMENT, name VARCHAR(50) UNIQUE)");
    mysqli_query($conn, "INSERT IGNORE INTO indian_states (name) VALUES 
        ('Uttarakhand'), ('Himachal Pradesh'), ('Kerala'), ('Assam'), 
        ('Bihar'), ('Odisha'), ('West Bengal'), ('Tamil Nadu'), 
        ('Maharashtra'), ('Gujarat'), ('Andhra Pradesh'), ('Telangana'), ('Other')");
    $states_result = mysqli_query($conn, "SELECT name FROM indian_states ORDER BY name");
}

$disasters_result = mysqli_query($conn, "SELECT name FROM disaster_types ORDER BY name");
if (!$disasters_result) {
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS disaster_types (id INT PRIMARY KEY AUTO_INCREMENT, name VARCHAR(50) UNIQUE)");
    mysqli_query($conn, "INSERT IGNORE INTO disaster_types (name) VALUES 
        ('Flood'), ('Earthquake'), ('Landslide'), ('Cyclone'), ('Tsunami'), ('Other')");
    $disasters_result = mysqli_query($conn, "SELECT name FROM disaster_types ORDER BY name");
}

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Missing - DisasterXReunite</title>
    <!-- QR Scanner Library -->
    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        :root {
            --navy: #0d1b2a;
            --soft-blue: #415a77;
            --emergency-red: #e63946;
            --hope-green: #2a9d8f;
            --white: #ffffff;
            --light-bg: #f8f9fa;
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

        .main-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: white;
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-title h2 {
            color: var(--navy);
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-title p {
            color: #666;
            font-size: 1.1rem;
        }

        .camera-section, .qr-section {
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            color: white;
        }

        .camera-header, .qr-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .camera-header i, .qr-header i {
            font-size: 2rem;
            color: var(--emergency-red);
        }

        .camera-header h3, .qr-header h3 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .camera-container, .qr-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            background: #000;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        #video, #qrVideo {
            width: 100%;
            height: auto;
            display: block;
        }

        #video {
            transform: scaleX(-1);
        }

        #qrVideo {
            transform: none;
            object-fit: cover;
        }

        #canvas, #qrCanvas {
            display: none;
        }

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
            border: 3px dashed var(--emergency-red);
            border-radius: 50%;
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);
        }

        .qr-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 10;
        }

        .qr-frame {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 250px;
            height: 250px;
            border: 4px solid #4CAF50;
            border-radius: 20px;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.6);
            z-index: 15;
        }

        .qr-frame-corner {
            position: absolute;
            width: 30px;
            height: 30px;
            border: 4px solid #4CAF50;
            z-index: 16;
        }

        .corner-tl {
            top: -4px;
            left: -4px;
            border-right: none;
            border-bottom: none;
        }

        .corner-tr {
            top: -4px;
            right: -4px;
            border-left: none;
            border-bottom: none;
        }

        .corner-bl {
            bottom: -4px;
            left: -4px;
            border-right: none;
            border-top: none;
        }

        .corner-br {
            bottom: -4px;
            right: -4px;
            border-left: none;
            border-top: none;
        }

        .qr-instruction {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            color: white;
            font-weight: bold;
            text-shadow: 0 0 10px black;
            z-index: 20;
            background: rgba(0,0,0,0.5);
            padding: 8px;
            margin: 0 20px;
            border-radius: 50px;
        }

        .camera-controls, .qr-controls {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .cam-btn, .qr-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-start, .btn-qr-start {
            background: var(--hope-green);
            color: white;
        }

        .btn-capture {
            background: var(--emergency-red);
            color: white;
            animation: pulse 1.5s infinite;
        }

        .btn-retake, .btn-qr-stop {
            background: #ff9800;
            color: white;
        }

        .btn-use {
            background: #4CAF50;
            color: white;
        }

        .btn-qr-stop {
            background: var(--emergency-red);
        }

        .camera-status, .qr-status {
            margin-top: 15px;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
        }

        .status-info {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }

        .status-success {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }

        .status-error {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
        }

        .toggle-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }

        .toggle-btn {
            flex: 1;
            padding: 15px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .toggle-btn.active {
            background: var(--navy);
            color: white;
            border-color: var(--navy);
        }

        .toggle-btn i {
            font-size: 1.2rem;
        }

        .upload-section {
            display: none;
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            border: 2px dashed var(--soft-blue);
            text-align: center;
        }

        .upload-section.active {
            display: block;
        }

        .file-upload {
            cursor: pointer;
        }

        .file-upload i {
            font-size: 4rem;
            color: var(--soft-blue);
            margin-bottom: 15px;
        }

        .file-upload p {
            color: #666;
            margin-bottom: 10px;
        }

        #uploadPreview {
            max-width: 200px;
            margin-top: 20px;
            border-radius: 10px;
            display: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--navy);
        }

        .form-group label i {
            color: var(--emergency-red);
            margin-right: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--hope-green);
            box-shadow: 0 0 0 4px rgba(42, 157, 143, 0.1);
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 15px;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(13, 27, 42, 0.3);
        }

        .btn-submit i {
            font-size: 1.3rem;
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        .message i {
            font-size: 1.3rem;
        }

        .aadhaar-badge {
            background: linear-gradient(135deg, #FF9933, #138808);
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .back-nav {
            max-width: 900px;
            margin: 1rem auto 0;
            padding: 0 20px;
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
        }

        .back-btn:hover {
            background: var(--emergency-red);
            transform: translateX(-5px);
        }

        @media (max-width: 768px) {
            .main-container {
                margin: 1rem;
                padding: 1.5rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .toggle-buttons {
                flex-direction: column;
            }
            
            .camera-controls, .qr-controls {
                flex-direction: column;
            }
            
            .cam-btn, .qr-btn {
                width: 100%;
                justify-content: center;
            }
            
            .qr-frame {
                width: 200px;
                height: 200px;
            }
        }
    </style>
</head>
<body>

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
            <a href="missing-list.php" class="nav-link">Missing List</a>
            <a href="found-report.php" class="nav-link">Found Report</a>
        </nav>
    </div>
</header>

<div class="back-nav">
    <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>
</div>

<div class="main-container">
    <div class="page-title">
        <h2>📢 Report Missing Person</h2>
        <p>Take a photo or scan Aadhaar QR code for quick registration</p>
    </div>
    
    <?php if($message): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div class="toggle-buttons">
        <button type="button" id="toggleCamera" class="toggle-btn active" onclick="showCamera()">
            <i class="fas fa-camera"></i> Face Photo
        </button>
        <button type="button" id="toggleQR" class="toggle-btn" onclick="showQR()">
            <i class="fas fa-qrcode"></i> Scan Aadhaar QR
        </button>
        <button type="button" id="toggleUpload" class="toggle-btn" onclick="showUpload()">
            <i class="fas fa-cloud-upload-alt"></i> Upload Photo
        </button>
    </div>
    
    <form method="POST" enctype="multipart/form-data" id="reportForm">
        <div id="cameraSection" class="camera-section">
            <div class="camera-header">
                <i class="fas fa-video"></i>
                <h3>Take Live Photo - Face Will Be Auto-Detected</h3>
            </div>
            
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
                    <i class="fas fa-camera"></i> Capture Photo
                </button>
                <button type="button" id="retakeBtn" class="cam-btn btn-retake" style="display:none;" onclick="retakePhoto()">
                    <i class="fas fa-redo"></i> Retake
                </button>
                <button type="button" id="usePhotoBtn" class="cam-btn btn-use" style="display:none;" onclick="usePhoto()">
                    <i class="fas fa-check"></i> Use Photo
                </button>
            </div>
            
            <div id="cameraStatus" class="camera-status status-info">
                <i class="fas fa-info-circle"></i> Click "Start Camera" to begin
            </div>
            
            <input type="hidden" name="camera_photo" id="cameraPhoto">
            <input type="hidden" name="use_camera" id="useCamera" value="1">
        </div>
        
        <div id="qrSection" class="qr-section" style="display:none;">
            <div class="qr-header">
                <i class="fas fa-qrcode"></i>
                <h3>Scan Aadhaar Card QR Code</h3>
            </div>
            
            <div class="qr-container">
                <video id="qrVideo" autoplay playsinline></video>
                <canvas id="qrCanvas" style="display:none;"></canvas>
                
                <div class="qr-overlay">
                    <div class="qr-frame">
                        <div class="qr-frame-corner corner-tl"></div>
                        <div class="qr-frame-corner corner-tr"></div>
                        <div class="qr-frame-corner corner-bl"></div>
                        <div class="qr-frame-corner corner-br"></div>
                    </div>
                    <div class="qr-instruction">
                        Position QR code inside the green frame
                    </div>
                </div>
            </div>
            
            <div class="qr-controls">
                <button type="button" id="startQRBtn" class="qr-btn btn-qr-start" onclick="startQRScanner()">
                    <i class="fas fa-play"></i> Start Scanner
                </button>
                <button type="button" id="stopQRBtn" class="qr-btn btn-qr-stop" style="display:none;" onclick="stopQRScanner()">
                    <i class="fas fa-stop"></i> Stop
                </button>
            </div>
            
            <div id="qrStatus" class="qr-status status-info">
                <i class="fas fa-info-circle"></i> Click "Start Scanner" to begin
            </div>
            
            <input type="hidden" name="qr_data" id="qrData">
            <input type="hidden" name="use_qr" id="useQR" value="0">
        </div>
        
        <div id="uploadSection" class="upload-section">
            <div class="file-upload" onclick="document.getElementById('photoUpload').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>Click to upload a photo</p>
                <small>JPG, PNG up to 5MB - Clear face required</small>
            </div>
            <input type="file" name="photo" id="photoUpload" accept="image/*" style="display:none;" onchange="previewUpload(this)">
            <img id="uploadPreview" style="max-width: 200px; margin-top: 20px; border-radius: 10px; display: none;">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Full Name *</label>
                <input type="text" name="full_name" id="full_name" class="form-control" required placeholder="Enter full name">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-calendar"></i> Age *</label>
                <input type="number" name="age" id="age" class="form-control" required min="1" max="120" placeholder="Age">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-venus-mars"></i> Gender *</label>
                <select name="gender" id="gender" class="form-control" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> State *</label>
                <select name="state" class="form-control" required>
                    <option value="">Select State</option>
                    <?php 
                    if ($states_result && mysqli_num_rows($states_result) > 0) {
                        while($state = mysqli_fetch_assoc($states_result)): 
                    ?>
                    <option value="<?php echo $state['name']; ?>"><?php echo $state['name']; ?></option>
                    <?php 
                        endwhile;
                    } else {
                    ?>
                    <option value="Other">Other</option>
                    <?php } ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-cloud"></i> Disaster Type *</label>
                <select name="disaster_type" class="form-control" required>
                    <option value="">Select Disaster</option>
                    <?php 
                    if ($disasters_result && mysqli_num_rows($disasters_result) > 0) {
                        while($disaster = mysqli_fetch_assoc($disasters_result)): 
                    ?>
                    <option value="<?php echo $disaster['name']; ?>"><?php echo $disaster['name']; ?></option>
                    <?php 
                        endwhile;
                    } else {
                    ?>
                    <option value="Other">Other</option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-phone"></i> Contact Number *</label>
                <input type="tel" name="contact_number" class="form-control" required placeholder="10-digit mobile" pattern="[0-9]{10}">
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-map-pin"></i> Last Seen Location *</label>
            <textarea name="last_seen_location" class="form-control" required placeholder="Describe where the person was last seen..."></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-user-tie"></i> Your Name *</label>
                <input type="text" name="reporter_name" class="form-control" required placeholder="Your full name">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Your Email</label>
                <input type="email" name="reporter_email" class="form-control" placeholder="Optional">
            </div>
        </div>

        <input type="hidden" name="aadhaar_ref" id="aadhaarRef">
        
        <button type="submit" class="btn-submit" onclick="return validateForm()">
            <i class="fas fa-face-smile"></i> Submit Report
        </button>
    </form>
    
    <div style="text-align: center; margin-top: 20px; color: #666; font-size: 0.9rem;">
        <i class="fas fa-shield-alt"></i> 
        <?php if(isset($_SESSION['aadhaar_data'])): ?>
        <span class="aadhaar-badge">
            <i class="fas fa-check-circle"></i> Aadhaar verified: <?php echo $_SESSION['aadhaar_data']['name']; ?>
        </span>
        <?php endif; ?>
    </div>
</div>

<script>
// ============================================
// FACE CAMERA VARIABLES & FUNCTIONS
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

// ============================================
// QR SCANNER VARIABLES & FUNCTIONS
// ============================================
let qrVideo = document.getElementById('qrVideo');
let qrCanvas = document.getElementById('qrCanvas');
let qrStream = null;
let qrScanning = false;
let qrContext = qrCanvas ? qrCanvas.getContext('2d') : null;

const startQRBtn = document.getElementById('startQRBtn');
const stopQRBtn = document.getElementById('stopQRBtn');
const qrStatus = document.getElementById('qrStatus');

// ============================================
// TOGGLE FUNCTIONS
// ============================================
function showCamera() {
    document.getElementById('cameraSection').style.display = 'block';
    document.getElementById('qrSection').style.display = 'none';
    document.getElementById('uploadSection').classList.remove('active');
    
    document.getElementById('toggleCamera').classList.add('active');
    document.getElementById('toggleQR').classList.remove('active');
    document.getElementById('toggleUpload').classList.remove('active');
    
    document.getElementById('useCamera').value = '1';
    document.getElementById('useQR').value = '0';
    
    stopQRScanner();
}

function showQR() {
    document.getElementById('cameraSection').style.display = 'none';
    document.getElementById('qrSection').style.display = 'block';
    document.getElementById('uploadSection').classList.remove('active');
    
    document.getElementById('toggleCamera').classList.remove('active');
    document.getElementById('toggleQR').classList.add('active');
    document.getElementById('toggleUpload').classList.remove('active');
    
    document.getElementById('useCamera').value = '0';
    document.getElementById('useQR').value = '1';
    
    if (cameraStream) {
        stopCamera();
    }
}

function showUpload() {
    document.getElementById('cameraSection').style.display = 'none';
    document.getElementById('qrSection').style.display = 'none';
    document.getElementById('uploadSection').classList.add('active');
    
    document.getElementById('toggleCamera').classList.remove('active');
    document.getElementById('toggleQR').classList.remove('active');
    document.getElementById('toggleUpload').classList.add('active');
    
    document.getElementById('useCamera').value = '0';
    document.getElementById('useQR').value = '0';
    
    if (cameraStream) {
        stopCamera();
    }
    stopQRScanner();
}

// ============================================
// FACE CAMERA FUNCTIONS
// ============================================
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
    } else {
        cameraStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera not supported';
        cameraStatus.className = 'camera-status status-error';
    }
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
        video.srcObject = null;
    }
    
    isCameraActive = false;
    
    startBtn.style.display = 'inline-flex';
    captureBtn.style.display = 'none';
    retakeBtn.style.display = 'none';
    useBtn.style.display = 'none';
    faceGuide.style.display = 'none';
    
    video.style.display = 'block';
    capturedImage.style.display = 'none';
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
    
    cameraStatus.innerHTML = '<i class="fas fa-check-circle"></i> Photo captured! Click "Use Photo" to continue';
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
        
        cameraStatus.innerHTML = '<i class="fas fa-check-circle"></i> ✅ Photo selected! Now fill the details and submit.';
        cameraStatus.className = 'camera-status status-success';
        
        captureBtn.style.display = 'none';
        retakeBtn.style.display = 'none';
        useBtn.style.display = 'none';
    }
}

// ============================================
// QR SCANNER FUNCTIONS - FIXED AUTO-FILL
// ============================================
function startQRScanner() {
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: 'environment',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        })
        .then(function(stream) {
            qrStream = stream;
            qrVideo.srcObject = stream;
            qrVideo.play();
            qrScanning = true;
            
            startQRBtn.style.display = 'none';
            stopQRBtn.style.display = 'inline-flex';
            
            qrStatus.innerHTML = '<i class="fas fa-check-circle"></i> Scanner active! Position QR code in frame';
            qrStatus.className = 'qr-status status-success';
            
            requestAnimationFrame(scanQR);
        })
        .catch(function(err) {
            qrStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera error: ' + err.message;
            qrStatus.className = 'qr-status status-error';
        });
    } else {
        qrStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera not supported';
        qrStatus.className = 'qr-status status-error';
    }
}

function stopQRScanner() {
    if (qrStream) {
        qrStream.getTracks().forEach(track => track.stop());
        qrStream = null;
        qrVideo.srcObject = null;
    }
    
    qrScanning = false;
    
    startQRBtn.style.display = 'inline-flex';
    stopQRBtn.style.display = 'none';
    
    qrStatus.innerHTML = '<i class="fas fa-info-circle"></i> Scanner stopped. Click "Start Scanner" to begin';
    qrStatus.className = 'qr-status status-info';
}

function scanQR() {
    if (!qrScanning || !qrVideo || qrVideo.readyState !== qrVideo.HAVE_ENOUGH_DATA) {
        requestAnimationFrame(scanQR);
        return;
    }
    
    if (qrCanvas && qrContext) {
        qrCanvas.width = qrVideo.videoWidth;
        qrCanvas.height = qrVideo.videoHeight;
        qrContext.drawImage(qrVideo, 0, 0, qrCanvas.width, qrCanvas.height);
        
        const imageData = qrContext.getImageData(0, 0, qrCanvas.width, qrCanvas.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: "dontInvert"
        });
        
        if (code) {
            qrScanning = false;
            stopQRScanner();
            
            qrStatus.innerHTML = '<i class="fas fa-check-circle"></i> ✅ QR Code detected! Processing...';
            qrStatus.className = 'qr-status status-success';
            
            document.getElementById('qrData').value = code.data;
            
            // ----- FIX: Direct form filling with simple mapping -----
            try {
                // Try to parse as JSON
                const qrInfo = JSON.parse(code.data);
                console.log('QR Data:', qrInfo); // Debug log
                
                // Auto-fill name
                if (qrInfo.name) {
                    document.getElementById('full_name').value = qrInfo.name;
                }
                
                // Auto-fill age from DOB
                if (qrInfo.dob) {
                    // Handle DD-MM-YYYY format
                    let age = 0;
                    if (qrInfo.dob.includes('-')) {
                        const parts = qrInfo.dob.split('-');
                        if (parts.length === 3) {
                            // Assume DD-MM-YYYY
                            const birthYear = parseInt(parts[2]);
                            const currentYear = new Date().getFullYear();
                            age = currentYear - birthYear;
                        }
                    }
                    if (age > 0 && age < 120) {
                        document.getElementById('age').value = age;
                    }
                }
                
                // Auto-fill gender
                if (qrInfo.gender) {
                    const gender = qrInfo.gender.toUpperCase();
                    if (gender === 'M' || gender === 'MALE') {
                        document.getElementById('gender').value = 'Male';
                    } else if (gender === 'F' || gender === 'FEMALE') {
                        document.getElementById('gender').value = 'Female';
                    } else if (gender === 'O' || gender === 'OTHER') {
                        document.getElementById('gender').value = 'Other';
                    }
                }
                
                // Store Aadhaar reference
                if (qrInfo.uid) {
                    document.getElementById('aadhaarRef').value = qrInfo.uid;
                }
                
                qrStatus.innerHTML = '<i class="fas fa-check-circle"></i> ✅ Aadhaar data loaded! Please verify.';
                
                // Optional: Highlight filled fields
                document.getElementById('full_name').style.borderColor = '#4CAF50';
                document.getElementById('age').style.borderColor = '#4CAF50';
                document.getElementById('gender').style.borderColor = '#4CAF50';
                
            } catch (e) {
                console.error('Error parsing QR:', e);
                qrStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Could not auto-fill. Please enter manually.';
            }
            
            // Send to server in background
            fetch('report-missing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'qr_data=' + encodeURIComponent(code.data) + '&use_qr=1'
            }).catch(error => console.log('Background sync error:', error));
        }
    }
    
    requestAnimationFrame(scanQR);
}

// ============================================
// UPLOAD PREVIEW FUNCTION
// ============================================
function previewUpload(input) {
    const preview = document.getElementById('uploadPreview');
    const file = input.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    }
}

// ============================================
// FORM VALIDATION
// ============================================
function validateForm() {
    const useCamera = document.getElementById('useCamera').value;
    const useQR = document.getElementById('useQR').value;
    const cameraPhoto = document.getElementById('cameraPhoto').value;
    const uploadPhoto = document.getElementById('photoUpload')?.files.length;
    
    if (useCamera === '1' && !cameraPhoto) {
        alert('❌ Please capture a photo using the camera first!');
        return false;
    }
    
    if (useCamera === '0' && useQR === '0' && (!uploadPhoto || uploadPhoto === 0)) {
        alert('❌ Please upload a photo!');
        return false;
    }
    
    return true;
}

// ============================================
// CLEANUP
// ============================================
window.addEventListener('beforeunload', function() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
    }
    if (qrStream) {
        qrStream.getTracks().forEach(track => track.stop());
    }
});

// ============================================
// INITIALIZE
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Report Missing page loaded with QR Auto-Fill');
});
</script>

<?php include 'includes/footer.php'; ?>
?>