<?php
require_once 'includes/config.php';

$message = '';
$error = '';
$match_result = null;
$pre_selected_id = isset($_GET['missing_id']) ? (int)$_GET['missing_id'] : 0;
$pre_selected_person = null;

// Face++ API Configuration
define('FACE_API_KEY', 'U4kPwcyylHNU7IhJDEVsIKk5AyjSnAwi');
define('FACE_API_SECRET', 's4eHyWpSlvKJaOpeifpqTh5YbZG7VNqt');

// If missing_id is provided, fetch that person's details
if ($pre_selected_id > 0) {
    $query = "SELECT * FROM missing_persons WHERE id = $pre_selected_id AND status = 'missing'";
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $pre_selected_person = mysqli_fetch_assoc($result);
    }
}

// Function to detect face using Face++ API
function detectFace($image_path) {
    $url = "https://api-us.faceplusplus.com/facepp/v3/detect";
    
    $postData = [
        'api_key' => FACE_API_KEY,
        'api_secret' => FACE_API_SECRET,
        'image_file' => new CURLFile(realpath($image_path)),
        'return_attributes' => 'facequality,blur'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return [
            'success' => false,
            'message' => 'API Error: ' . $error
        ];
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['faces']) && count($result['faces']) > 0) {
        $face = $result['faces'][0];
        $quality = $face['attributes']['facequality']['value'] ?? 80;
        
        return [
            'success' => true,
            'face_token' => $face['face_token'],
            'quality' => $quality,
            'message' => 'Face detected successfully'
        ];
    } else {
        return [
            'success' => false,
            'message' => $result['error_message'] ?? 'No face detected in image'
        ];
    }
}

// Function to compare two faces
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
            'is_match' => $result['confidence'] > 75,
            'message' => $result['confidence'] > 75 ? '✅ MATCH!' : '⚠️ Low confidence match'
        ];
    }
    
    return [
        'success' => false,
        'confidence' => 0,
        'message' => $result['error_message'] ?? 'Comparison failed'
    ];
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
                'uid' => preg_replace('/[^0-9]/', '', $data['uid'] ?? '')
            ];
        }
        
        // Try to extract from text (if QR contains plain text)
        if (preg_match('/\d{12}/', $qr_data, $matches)) {
            return [
                'success' => true,
                'name' => '',
                'dob' => '',
                'gender' => '',
                'uid' => $matches[0]
            ];
        }
        
        return ['success' => false];
    } catch (Exception $e) {
        return ['success' => false];
    }
}

// Handle Parent Verification
if (isset($_POST['verify_parent'])) {
    $missing_id = (int)$_POST['missing_id'];
    $parent_aadhaar = preg_replace('/[^0-9]/', '', $_POST['parent_aadhaar']);
    
    // Get the missing person record
    $query = "SELECT * FROM missing_persons WHERE id = $missing_id";
    $result = mysqli_query($conn, $query);
    $person = mysqli_fetch_assoc($result);
    
    if ($person && $person['parent_aadhaar'] === $parent_aadhaar) {
        // Update verification status
        $update = "UPDATE missing_persons SET 
                   verification_status = 'parent_verified' 
                   WHERE id = $missing_id";
        mysqli_query($conn, $update);
        
        // Log the successful attempt
        $log = "INSERT INTO verification_attempts 
                (missing_person_id, verifier_name, verifier_aadhaar, status) 
                VALUES ($missing_id, 'Parent', '$parent_aadhaar', 'success')";
        mysqli_query($conn, $log);
        
        $message = "✅ Parent Verified Successfully! You can now complete the reunion.";
    } else {
        $error = "❌ Aadhaar Verification Failed! This person is not the registered parent.";
        
        // Log the failed attempt
        $log = "INSERT INTO verification_attempts 
                (missing_person_id, verifier_name, verifier_aadhaar, status) 
                VALUES ($missing_id, 'Unknown', '$parent_aadhaar', 'failed')";
        mysqli_query($conn, $log);
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['report_found'])) {
    $photo = '';
    $use_camera = isset($_POST['use_camera']) ? true : false;
    $missing_id = isset($_POST['missing_id']) ? (int)$_POST['missing_id'] : 0;
    
    // Capture POST data for later use
    $found_location = isset($_POST['found_location']) ? $_POST['found_location'] : '';
    $found_details = isset($_POST['found_details']) ? $_POST['found_details'] : '';
    $finder_name = isset($_POST['finder_name']) ? $_POST['finder_name'] : '';
    $finder_contact = isset($_POST['finder_contact']) ? $_POST['finder_contact'] : '';
    
    // Handle photo from camera or file upload
    if ($use_camera && isset($_POST['camera_photo']) && !empty($_POST['camera_photo'])) {
        $photo_data = $_POST['camera_photo'];
        $photo_data = str_replace('data:image/jpeg;base64,', '', $photo_data);
        $photo_data = str_replace('data:image/png;base64,', '', $photo_data);
        $photo_data = base64_decode($photo_data);
        
        $photo = 'found_' . time() . '_' . rand(1000, 9999) . '.jpg';
        file_put_contents('assets/uploads/' . $photo, $photo_data);
        
    } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $target_dir = 'assets/uploads/';
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = 'found_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $target_file = $target_dir . $photo;
        
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
            $error = 'Failed to upload photo';
        }
    } else {
        $error = 'Please take or upload a photo';
    }
    
    if (empty($error) && $photo && $missing_id > 0) {
        $found_photo_path = 'assets/uploads/' . $photo;
        
        // First check if face is detected in found person's photo
        $face_result = detectFace($found_photo_path);
        
        if (!$face_result['success']) {
            $error = 'No face detected in the photo. Please take a clearer photo.';
            if (file_exists($found_photo_path)) {
                unlink($found_photo_path);
            }
        } else {
            // Get the missing person's photo
            $query = "SELECT * FROM missing_persons WHERE id = $missing_id AND status = 'missing'";
            $result = mysqli_query($conn, $query);
            
            if ($result && mysqli_num_rows($result) > 0) {
                $missing = mysqli_fetch_assoc($result);
                $missing_photo_path = 'assets/uploads/' . $missing['photo'];
                
                if (file_exists($missing_photo_path)) {
                    // Compare faces
                    $compare = compareFaces($missing_photo_path, $found_photo_path);
                    
                    if ($compare['success']) {
                        $match_result = [
                            'person' => $missing,
                            'confidence' => $compare['confidence'],
                            'is_match' => $compare['is_match']
                        ];
                        
                        // If confidence > 75%, auto-mark as found (but require parent verification)
                        if ($compare['confidence'] > 75) {
                            $_SESSION['pending_reunion'] = [
                                'missing_id' => $missing_id,
                                'photo' => $photo,
                                'found_location' => $found_location,
                                'found_details' => $found_details,
                                'finder_name' => $finder_name,
                                'finder_contact' => $finder_contact
                            ];
                            
                            $message = '🎉 FACE MATCH FOUND! Please complete parent verification to reunite.';
                        } else {
                            $message = '⚠️ Face match confidence is ' . round($compare['confidence']) . 
                                      '%. Please verify manually before confirming.';
                        }
                    } else {
                        $error = 'Face comparison failed: ' . $compare['message'];
                    }
                } else {
                    $error = 'Missing person photo not found';
                }
            } else {
                $error = 'Missing person not found or already marked as found';
            }
        }
    } elseif (empty($error) && $missing_id == 0) {
        $error = 'Please select a missing person';
    }
}

// Get all missing persons for dropdown
$missing_query = "SELECT * FROM missing_persons WHERE status = 'missing' ORDER BY full_name ASC";
$missing_result = mysqli_query($conn, $missing_query);

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Found Person - DisasterXReunite</title>
    <!-- QR Scanner Library -->
    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        :root {
            --navy: #0d1b2a;
            --soft-blue: #415a77;
            --emergency-red: #e63946;
            --hope-green: #2a9d8f;
            --whatsapp-green: #25D366;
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
            background: linear-gradient(135deg, var(--hope-green), #21867a);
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
        }

        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Back Navigation */
        .back-nav {
            max-width: 900px;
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

        /* Main Container */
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

        /* Selected Person Banner */
        .selected-person {
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .selected-person img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--emergency-red);
        }

        .selected-person .info {
            flex: 1;
        }

        .selected-person h3 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }

        .selected-person .badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 10px;
            border-radius: 50px;
            display: inline-block;
            font-size: 0.8rem;
        }

        /* Match Result */
        .match-box {
            background: linear-gradient(135deg, var(--hope-green), #21867a);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
            animation: celebration 1s ease;
        }

        .match-warning {
            background: linear-gradient(135deg, #ff9800, #f57c00);
        }

        @keyframes celebration {
            0% { transform: scale(0.9); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        .match-box h3 {
            font-size: 28px;
            margin-bottom: 15px;
        }

        .match-box .confidence {
            font-size: 48px;
            font-weight: bold;
            margin: 15px 0;
        }

        .match-box .btn-view {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 25px;
            background: white;
            color: var(--navy);
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .match-box .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Parent Verification Section */
        .verification-section {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            padding: 25px;
            margin: 30px 0;
            color: white;
        }

        .verification-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .verification-header i {
            font-size: 2rem;
            color: #ffd700;
        }

        .verification-header h3 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .verification-steps {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .step {
            flex: 1;
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .step.completed {
            background: rgba(76, 175, 80, 0.3);
            border-color: #4CAF50;
        }

        .step .step-number {
            width: 40px;
            height: 40px;
            background: white;
            color: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin: 0 auto 15px;
        }

        .step.completed .step-number {
            background: #4CAF50;
            color: white;
        }

        .parent-qr-btn {
            background: white;
            color: #667eea;
            border: none;
            border-radius: 50px;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
        }

        .parent-qr-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .aadhaar-preview {
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            font-size: 1rem;
        }

        /* QR Popup */
        .qr-popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .qr-popup.active {
            display: flex;
        }

        .popup-content {
            width: 90%;
            max-width: 500px;
            background: white;
            border-radius: 20px;
            padding: 20px;
            position: relative;
        }

        .popup-close {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--emergency-red);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
            cursor: pointer;
            z-index: 10000;
        }

        .popup-video {
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }

        #popupQRVideo {
            width: 100%;
            height: auto;
            display: block;
        }

        .popup-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .popup-frame {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border: 4px solid #4CAF50;
            border-radius: 20px;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.7);
        }

        .popup-status {
            margin-top: 15px;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
        }

        /* Camera Section */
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

        #video {
            width: 100%;
            height: auto;
            display: block;
            transform: scaleX(-1);
        }

        #qrVideo {
            width: 100%;
            height: auto;
            display: block;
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
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.6);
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

        /* Toggle Buttons */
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

        /* Upload Section */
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

        /* Person Selector */
        .person-selector {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 2px solid var(--soft-blue);
        }

        .person-selector h3 {
            color: var(--navy);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .person-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background: white;
        }

        .person-item {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
            cursor: pointer;
            transition: all 0.2s;
        }

        .person-item:last-child {
            border-bottom: none;
        }

        .person-item:hover {
            background: #e3f2fd;
        }

        .person-item.selected {
            background: var(--hope-green);
            color: white;
        }

        .person-item.selected:hover {
            background: var(--hope-green);
        }

        .person-item .name {
            font-weight: 600;
        }

        .person-item .details {
            font-size: 0.85rem;
            color: #666;
        }

        .person-item.selected .details {
            color: rgba(255,255,255,0.9);
        }

        /* Form Styles */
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

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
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
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(42, 157, 143, 0.3);
        }

        .btn-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-submit i {
            font-size: 1.3rem;
        }

        /* Message Styles */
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

        /* Click-to-Call Button Styles */
        .call-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #28a745;
            color: white;
            padding: 8px 16px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            margin: 5px 5px 0 0;
        }
        .call-btn:hover {
            background: #218838;
            transform: scale(1.05);
        }
        .call-btn i {
            font-size: 1rem;
        }
        .reporter-contact {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }

        /* Aadhaar Badge */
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

        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                margin: 1rem;
                padding: 1.5rem;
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
            
            .selected-person {
                flex-direction: column;
                text-align: center;
            }
            
            .verification-steps {
                flex-direction: column;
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
        </nav>
    </div>
</header>

<!-- Hero Section -->
<section class="hero-section">
    <h1><i class="fas fa-check-circle"></i> Report Found Person</h1>
    <p>Help reunite families by reporting someone you've found</p>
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

<!-- Main Container -->
<div class="main-container">
    <div class="page-title">
        <h2>✅ Report Found Person</h2>
        <p>Our AI will compare faces to help identify the person</p>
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
    
    <?php if($match_result): ?>
    <div class="match-box <?php echo $match_result['is_match'] ? '' : 'match-warning'; ?>">
        <h3>
            <?php if($match_result['is_match']): ?>
                🎉 FACE MATCH FOUND!
            <?php else: ?>
                ⚠️ Possible Match
            <?php endif; ?>
        </h3>
        <div class="confidence"><?php echo round($match_result['confidence']); ?>%</div>
        <p>Person: <strong><?php echo $match_result['person']['full_name']; ?></strong></p>
        <p>Age: <?php echo $match_result['person']['age']; ?> | Last seen: <?php echo $match_result['person']['last_seen_location']; ?></p>
        
        <!-- Verification Steps -->
        <?php if($match_result['is_match'] && isset($_SESSION['pending_reunion'])): ?>
        <div class="verification-section">
            <div class="verification-header">
                <i class="fas fa-shield-alt"></i>
                <h3>Parent Verification Required</h3>
            </div>
            
            <div class="verification-steps">
                <div class="step completed">
                    <div class="step-number">1</div>
                    <h4>Face Match</h4>
                    <p>✅ Complete (<?php echo round($match_result['confidence']); ?>%)</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h4>Parent Aadhaar</h4>
                    <p>Pending Verification</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h4>Reunion</h4>
                    <p>Pending</p>
                </div>
            </div>
            
            <p style="margin-bottom: 20px;">The person claiming to be the parent must scan their Aadhaar card QR code.</p>
            
            <button type="button" id="verifyParentBtn" class="parent-qr-btn" onclick="openParentQRScanner()">
                <i class="fas fa-qrcode"></i> Scan Parent Aadhaar QR
            </button>
            
            <div id="parentAadhaarPreview" class="aadhaar-preview" style="display: none;">
                <strong>Scanned Aadhaar:</strong> <span id="scannedAadhaar"></span><br>
                <strong>Name:</strong> <span id="scannedName"></span>
            </div>
            
            <form method="POST" id="parentVerifyForm" style="margin-top: 20px;">
                <input type="hidden" name="missing_id" value="<?php echo $match_result['person']['id']; ?>">
                <input type="hidden" name="parent_aadhaar" id="parentAadhaarInput">
                <button type="submit" name="verify_parent" class="btn-submit" style="background: #4CAF50;" id="verifySubmitBtn" disabled>
                    <i class="fas fa-check-circle"></i> Verify Parent & Complete Reunion
                </button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Click-to-Call Buttons for Finder and Reporter -->
        <?php if(isset($_POST['finder_contact']) && !empty($_POST['finder_contact'])): ?>
        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="tel:<?php echo htmlspecialchars($_POST['finder_contact']); ?>" class="call-btn">
                <i class="fas fa-phone-alt"></i> Call Finder (<?php echo htmlspecialchars($_POST['finder_name']); ?>)
            </a>
            <?php if(isset($match_result['person']['contact_number']) && !empty($match_result['person']['contact_number'])): ?>
            <a href="tel:<?php echo htmlspecialchars($match_result['person']['contact_number']); ?>" class="call-btn">
                <i class="fas fa-phone-alt"></i> Call Reporter
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <a href="view-person.php?id=<?php echo $match_result['person']['id']; ?>" class="btn-view">
            <i class="fas fa-eye"></i> View Details
        </a>
    </div>
    <?php endif; ?>
    
    <!-- Show selected person if missing_id is provided -->
    <?php if($pre_selected_person): ?>
    <div class="selected-person">
        <?php if($pre_selected_person['photo'] && file_exists('assets/uploads/' . $pre_selected_person['photo'])): ?>
        <img src="assets/uploads/<?php echo $pre_selected_person['photo']; ?>" alt="<?php echo $pre_selected_person['full_name']; ?>">
        <?php else: ?>
        <div style="width:80px;height:80px;background:#667eea;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:40px;">👤</div>
        <?php endif; ?>
        <div class="info">
            <h3><i class="fas fa-check-circle"></i> Reporting for: <?php echo htmlspecialchars($pre_selected_person['full_name']); ?></h3>
            <p>Age: <?php echo $pre_selected_person['age']; ?> | Gender: <?php echo $pre_selected_person['gender']; ?></p>
            <span class="badge">Last seen: <?php echo htmlspecialchars($pre_selected_person['last_seen_location']); ?></span>
            
            <!-- Show parent info if available -->
            <?php if(!empty($pre_selected_person['parent_name'])): ?>
            <div style="margin-top: 10px; background: rgba(255,255,255,0.1); padding: 10px; border-radius: 10px;">
                <strong>Parent:</strong> <?php echo $pre_selected_person['parent_name']; ?> |
                <strong>Phone:</strong> <?php echo $pre_selected_person['parent_phone']; ?>
            </div>
            <?php endif; ?>
            
            <!-- Click-to-Call Button for Reporter (if phone available) -->
            <?php if(!empty($pre_selected_person['contact_number'])): ?>
            <div class="reporter-contact">
                <strong>📞 Reporter:</strong> <?php echo $pre_selected_person['contact_number']; ?>
                <a href="tel:<?php echo $pre_selected_person['contact_number']; ?>" class="call-btn">
                    <i class="fas fa-phone-alt"></i> Call Reporter
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" id="foundForm">
        
        <!-- Person Selection (if no pre_selected_id) -->
        <?php if(!$pre_selected_person): ?>
        <div class="person-selector">
            <h3><i class="fas fa-users"></i> Select Missing Person</h3>
            <div class="person-list" id="personList">
                <?php if($missing_result && mysqli_num_rows($missing_result) > 0): ?>
                    <?php while($person = mysqli_fetch_assoc($missing_result)): ?>
                    <div class="person-item" onclick="selectPerson(<?php echo $person['id']; ?>, '<?php echo addslashes($person['full_name']); ?>')">
                        <div class="name"><?php echo htmlspecialchars($person['full_name']); ?></div>
                        <div class="details">
                            Age: <?php echo $person['age']; ?> | 
                            <?php echo $person['gender']; ?> | 
                            <?php echo $person['state']; ?>
                            <?php if(!empty($person['parent_name'])): ?>
                            <br><small>Parent: <?php echo $person['parent_name']; ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="padding: 20px; text-align: center; color: #666;">
                        No missing persons found
                    </div>
                <?php endif; ?>
            </div>
            <input type="hidden" name="missing_id" id="missing_id" required>
            <p id="selected_name" style="margin-top: 10px; color: var(--hope-green); font-weight: 600;"></p>
        </div>
        <?php else: ?>
        <input type="hidden" name="missing_id" value="<?php echo $pre_selected_id; ?>">
        <?php endif; ?>
        
        <!-- Toggle Buttons -->
        <div class="toggle-buttons">
            <button type="button" id="toggleCamera" class="toggle-btn active" onclick="showCamera()">
                <i class="fas fa-camera"></i> Face Photo
            </button>
            <button type="button" id="toggleUpload" class="toggle-btn" onclick="showUpload()">
                <i class="fas fa-cloud-upload-alt"></i> Upload Photo
            </button>
        </div>
        
        <!-- Camera Section (Face Detection) -->
        <div id="cameraSection" class="camera-section">
            <div class="camera-header">
                <i class="fas fa-video"></i>
                <h3>Take Photo of Found Person</h3>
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
        
        <!-- Upload Section -->
        <div id="uploadSection" class="upload-section">
            <div class="file-upload" onclick="document.getElementById('photoUpload').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>Click to upload a photo</p>
                <small>JPG, PNG up to 5MB - Clear face required</small>
            </div>
            <input type="file" name="photo" id="photoUpload" accept="image/*" style="display:none;" onchange="previewUpload(this)">
            <img id="uploadPreview" style="max-width: 200px; margin-top: 20px; border-radius: 10px; display: none;">
        </div>
        
        <!-- Form Fields -->
        <div class="form-group">
            <label><i class="fas fa-map-marker-alt"></i> Where was the person found? *</label>
            <input type="text" name="found_location" class="form-control" required placeholder="e.g., Railway Station, Hospital, Market">
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-pen"></i> Additional Details *</label>
            <textarea name="found_details" class="form-control" required placeholder="Describe the person's condition, clothing, any identifying marks..."></textarea>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-user"></i> Your Name *</label>
            <input type="text" name="finder_name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-phone"></i> Your Phone Number *</label>
            <input type="tel" name="finder_contact" class="form-control" required placeholder="10-digit mobile number" pattern="[0-9]{10}">
        </div>
        
        <button type="submit" name="report_found" class="btn-submit" onclick="return validateForm()">
            <i class="fas fa-face-smile"></i> Compare Faces & Submit
        </button>
    </form>
    
    <div style="text-align: center; margin-top: 20px; color: #666; font-size: 0.9rem;">
        <i class="fas fa-shield-alt"></i> 
        Our AI will compare the face with the missing person's photo. If confidence > 75%, you'll need parent verification.
    </div>
</div>

<!-- Parent QR Scanner Popup -->
<div id="parentQRPopup" class="qr-popup">
    <div class="popup-content">
        <button class="popup-close" onclick="closeParentQRPopup()">✕</button>
        <h3 style="margin-bottom: 20px; color: var(--navy);">Scan Parent Aadhaar QR Code</h3>
        
        <div class="popup-video">
            <video id="popupQRVideo" autoplay playsinline></video>
            <canvas id="popupQRCanvas" style="display:none;"></canvas>
            <div class="popup-overlay">
                <div class="popup-frame"></div>
            </div>
        </div>
        
        <div id="popupQRStatus" class="popup-status status-info">
            <i class="fas fa-info-circle"></i> Position QR code inside the frame
        </div>
        
        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button type="button" class="cam-btn btn-start" onclick="startParentQRScanner()" id="startParentQRBtn">
                <i class="fas fa-play"></i> Start Scanner
            </button>
            <button type="button" class="cam-btn btn-retake" onclick="stopParentQRScanner()" id="stopParentQRBtn" style="display:none;">
                <i class="fas fa-stop"></i> Stop
            </button>
        </div>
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
// PARENT QR SCANNER VARIABLES
// ============================================
let parentQRStream = null;
let parentQRScanning = false;
let parentQRVideo = document.getElementById('popupQRVideo');
let parentQRCanvas = document.getElementById('popupQRCanvas');
let parentQRContext = parentQRCanvas ? parentQRCanvas.getContext('2d') : null;
const parentQRPopup = document.getElementById('parentQRPopup');
const parentQRStatus = document.getElementById('popupQRStatus');
const startParentQRBtn = document.getElementById('startParentQRBtn');
const stopParentQRBtn = document.getElementById('stopParentQRBtn');

// ============================================
// TOGGLE FUNCTIONS
// ============================================
function showCamera() {
    document.getElementById('cameraSection').style.display = 'block';
    document.getElementById('uploadSection').classList.remove('active');
    
    document.getElementById('toggleCamera').classList.add('active');
    document.getElementById('toggleUpload').classList.remove('active');
    
    document.getElementById('useCamera').value = '1';
    
    if (parentQRStream) {
        stopParentQRScanner();
    }
}

function showUpload() {
    document.getElementById('cameraSection').style.display = 'none';
    document.getElementById('uploadSection').classList.add('active');
    
    document.getElementById('toggleCamera').classList.remove('active');
    document.getElementById('toggleUpload').classList.add('active');
    
    document.getElementById('useCamera').value = '0';
    
    if (cameraStream) {
        stopCamera();
    }
    if (parentQRStream) {
        stopParentQRScanner();
    }
}

// ============================================
// FACE CAMERA FUNCTIONS
// ============================================
function startCamera() {
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: 'environment',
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
// PARENT QR SCANNER FUNCTIONS
// ============================================
function openParentQRScanner() {
    parentQRPopup.classList.add('active');
    startParentQRScanner();
}

function closeParentQRPopup() {
    parentQRPopup.classList.remove('active');
    stopParentQRScanner();
}

function startParentQRScanner() {
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: 'environment',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        })
        .then(function(stream) {
            parentQRStream = stream;
            parentQRVideo.srcObject = stream;
            parentQRVideo.play();
            parentQRScanning = true;
            
            startParentQRBtn.style.display = 'none';
            stopParentQRBtn.style.display = 'inline-flex';
            
            parentQRStatus.innerHTML = '<i class="fas fa-check-circle"></i> Scanner active! Position QR code in frame';
            parentQRStatus.className = 'popup-status status-success';
            
            requestAnimationFrame(scanParentQR);
        })
        .catch(function(err) {
            parentQRStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera error: ' + err.message;
            parentQRStatus.className = 'popup-status status-error';
        });
    } else {
        parentQRStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera not supported';
        parentQRStatus.className = 'popup-status status-error';
    }
}

function stopParentQRScanner() {
    if (parentQRStream) {
        parentQRStream.getTracks().forEach(track => track.stop());
        parentQRStream = null;
        parentQRVideo.srcObject = null;
    }
    
    parentQRScanning = false;
    
    startParentQRBtn.style.display = 'inline-flex';
    stopParentQRBtn.style.display = 'none';
    
    parentQRStatus.innerHTML = '<i class="fas fa-info-circle"></i> Scanner stopped';
    parentQRStatus.className = 'popup-status status-info';
}

function scanParentQR() {
    if (!parentQRScanning || !parentQRVideo || parentQRVideo.readyState !== parentQRVideo.HAVE_ENOUGH_DATA) {
        requestAnimationFrame(scanParentQR);
        return;
    }
    
    if (parentQRCanvas && parentQRContext) {
        parentQRCanvas.width = parentQRVideo.videoWidth;
        parentQRCanvas.height = parentQRVideo.videoHeight;
        parentQRContext.drawImage(parentQRVideo, 0, 0, parentQRCanvas.width, parentQRCanvas.height);
        
        const imageData = parentQRContext.getImageData(0, 0, parentQRCanvas.width, parentQRCanvas.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: "dontInvert"
        });
        
        if (code) {
            parentQRScanning = false;
            stopParentQRScanner();
            
            parentQRStatus.innerHTML = '<i class="fas fa-check-circle"></i> ✅ QR Code detected! Processing...';
            parentQRStatus.className = 'popup-status status-success';
            
            // Parse QR data
            try {
                const qrInfo = JSON.parse(code.data);
                const aadhaarNumber = qrInfo.uid || code.data.replace(/[^0-9]/g, '');
                
                // Display preview
                document.getElementById('parentAadhaarPreview').style.display = 'block';
                document.getElementById('scannedAadhaar').textContent = aadhaarNumber;
                document.getElementById('scannedName').textContent = qrInfo.name || 'Unknown';
                
                // Set form values
                document.getElementById('parentAadhaarInput').value = aadhaarNumber;
                document.getElementById('verifySubmitBtn').disabled = false;
                
                parentQRStatus.innerHTML = '<i class="fas fa-check-circle"></i> ✅ Aadhaar scanned! You can now verify.';
                
                // Close popup after 2 seconds
                setTimeout(closeParentQRPopup, 2000);
                
            } catch (e) {
                // If not JSON, try to extract numbers
                const aadhaarNumber = code.data.replace(/[^0-9]/g, '');
                if (aadhaarNumber.length === 12) {
                    document.getElementById('parentAadhaarPreview').style.display = 'block';
                    document.getElementById('scannedAadhaar').textContent = aadhaarNumber;
                    document.getElementById('scannedName').textContent = 'Unknown (manual entry)';
                    
                    document.getElementById('parentAadhaarInput').value = aadhaarNumber;
                    document.getElementById('verifySubmitBtn').disabled = false;
                    
                    parentQRStatus.innerHTML = '<i class="fas fa-check-circle"></i> ✅ Aadhaar number extracted!';
                    
                    setTimeout(closeParentQRPopup, 2000);
                } else {
                    parentQRStatus.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Invalid Aadhaar QR code';
                    parentQRStatus.className = 'popup-status status-error';
                }
            }
        }
    }
    
    requestAnimationFrame(scanParentQR);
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
// PERSON SELECTION
// ============================================
function selectPerson(id, name) {
    document.querySelectorAll('.person-item').forEach(item => {
        item.classList.remove('selected');
    });
    
    event.currentTarget.classList.add('selected');
    
    document.getElementById('missing_id').value = id;
    document.getElementById('selected_name').innerHTML = 'Selected: ' + name;
}

// ============================================
// FORM VALIDATION
// ============================================
function validateForm() {
    const missingId = document.getElementById('missing_id')?.value;
    const useCamera = document.getElementById('useCamera').value;
    const cameraPhoto = document.getElementById('cameraPhoto').value;
    const uploadPhoto = document.getElementById('photoUpload')?.files.length;
    
    <?php if(!$pre_selected_person): ?>
    if (!missingId) {
        alert('❌ Please select a missing person from the list!');
        return false;
    }
    <?php endif; ?>
    
    if (useCamera === '1' && !cameraPhoto) {
        alert('❌ Please capture a photo using the camera first!');
        return false;
    }
    
    if (useCamera === '0' && (!uploadPhoto || uploadPhoto === 0)) {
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
    if (parentQRStream) {
        parentQRStream.getTracks().forEach(track => track.stop());
    }
});

// ============================================
// INITIALIZE
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Found Report page loaded with Parent Verification');
    
    <?php if($pre_selected_person): ?>
    console.log('📌 Pre-selected person: <?php echo $pre_selected_person['full_name']; ?>');
    <?php endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?>
?>