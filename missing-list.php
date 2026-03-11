<?php
require_once 'includes/config.php';

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    $photo_query = "SELECT photo FROM missing_persons WHERE id = $delete_id";
    $photo_result = mysqli_query($conn, $photo_query);
    
    if ($photo_row = mysqli_fetch_assoc($photo_result)) {
        if (!empty($photo_row['photo']) && file_exists('assets/uploads/' . $photo_row['photo'])) {
            unlink('assets/uploads/' . $photo_row['photo']);
        }
        if (!empty($photo_row['found_photo']) && file_exists('assets/uploads/' . $photo_row['found_photo'])) {
            unlink('assets/uploads/' . $photo_row['found_photo']);
        }
    }
    
    $delete_query = "DELETE FROM missing_persons WHERE id = $delete_id";
    if (mysqli_query($conn, $delete_query)) {
        $delete_message = "✅ Record deleted successfully.";
    } else {
        $delete_error = "❌ Error deleting record: " . mysqli_error($conn);
    }
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Filters
$state_filter = isset($_GET['state']) ? sanitize($_GET['state']) : '';
$disaster_filter = isset($_GET['disaster']) ? sanitize($_GET['disaster']) : '';
$gender_filter = isset($_GET['gender']) ? sanitize($_GET['gender']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build WHERE clause with filters
$where = ["1=1"];

if (!empty($state_filter)) {
    $where[] = "state = '$state_filter'";
}
if (!empty($disaster_filter)) {
    $where[] = "disaster_type = '$disaster_filter'";
}
if (!empty($gender_filter)) {
    $where[] = "gender = '$gender_filter'";
}
if (!empty($search)) {
    $where[] = "(full_name LIKE '%$search%' OR last_seen_location LIKE '%$search%')";
}

$where_clause = implode(' AND ', $where);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM missing_persons WHERE $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// Get all persons with filters
$query = "SELECT * FROM missing_persons 
          WHERE $where_clause 
          ORDER BY 
            CASE WHEN status = 'missing' THEN 0 ELSE 1 END,
            reported_at DESC 
          LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// Get unique states and disasters for filters
$states_query = "SELECT DISTINCT state FROM missing_persons ORDER BY state";
$states_result = mysqli_query($conn, $states_query);

$disasters_query = "SELECT DISTINCT disaster_type FROM missing_persons ORDER BY disaster_type";
$disasters_result = mysqli_query($conn, $disasters_query);

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Missing Persons List - DisasterXReunite</title>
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

        /* Message Styles */
        .message-container {
            max-width: 1400px;
            margin: 1rem auto 0;
            padding: 0 2rem;
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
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

        /* Filter Section */
        .filter-section {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 2rem;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .filter-header h2 {
            color: var(--navy);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-header h2 i {
            color: var(--emergency-red);
        }

        .reset-btn {
            padding: 10px 20px;
            background: var(--light-gray);
            color: var(--dark-gray);
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .reset-btn:hover {
            background: var(--emergency-red);
            color: white;
        }

        /* Voice Search Box - NEW */
        .voice-search-container {
            margin-bottom: 2rem;
            position: relative;
        }

        .search-box {
            position: relative;
            display: flex;
            gap: 10px;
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

        /* Voice Button - NEW */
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

        /* Language Selector - NEW */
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

        .lang-btn i {
            font-size: 1rem;
        }

        /* Voice Status - NEW */
        .voice-status {
            margin-top: 15px;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            display: none;
        }

        .voice-status.active {
            display: block;
            animation: slideUp 0.3s ease;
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

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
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

        .apply-btn {
            padding: 1rem;
            background: linear-gradient(135deg, var(--emergency-red), #ff6b6b);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(230, 57, 70, 0.3);
        }

        .apply-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(230, 57, 70, 0.4);
        }

        .results-count {
            text-align: right;
            color: var(--dark-gray);
            font-size: 0.95rem;
            margin-top: 1rem;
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

        .action-buttons {
            display: flex;
            gap: 8px;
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
            border: none;
            cursor: pointer;
        }

        .view-btn:hover {
            background: linear-gradient(135deg, var(--emergency-red), #ff6b6b);
            transform: translateX(3px);
        }

        .delete-btn {
            padding: 0.6rem 1.2rem;
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
        }

        .delete-btn:hover {
            background: #c82333;
            transform: scale(1.05);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin: 3rem 0;
            flex-wrap: wrap;
        }

        .page-link {
            padding: 0.8rem 1.2rem;
            background: white;
            color: var(--navy);
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: var(--shadow);
        }

        .page-link:hover {
            background: var(--emergency-red);
            color: white;
            transform: translateY(-2px);
        }

        .page-link.active {
            background: var(--navy);
            color: white;
            border: 2px solid var(--emergency-red);
        }

        /* Stats Section */
        .stats-section {
            max-width: 1400px;
            margin: 3rem auto;
            padding: 3rem 2rem;
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            border-radius: 30px;
            color: white;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .stats-section::before {
            content: '📊';
            position: absolute;
            top: -50px;
            right: -50px;
            font-size: 200px;
            opacity: 0.1;
            transform: rotate(15deg);
        }

        .stat-item {
            position: relative;
            z-index: 2;
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #fff, var(--emergency-red));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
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
            animation: fadeIn 0.3s;
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.3s;
            text-align: center;
        }

        .modal-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 20px;
        }

        .modal h3 {
            color: var(--navy);
            margin-bottom: 10px;
        }

        .modal-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .modal-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-confirm {
            background: #dc3545;
            color: white;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .filter-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .card-grid {
                grid-template-columns: 1fr;
                padding: 0 1rem;
            }
            
            .stats-section {
                grid-template-columns: 1fr;
                margin: 2rem 1rem;
            }
            
            .back-nav {
                padding: 0 1rem;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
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
            <a href="found-report.php" class="nav-link">Found Report</a>
        </nav>
    </div>
</header>

<!-- Hero Section -->
<section class="hero-section">
    <h1><i class="fas fa-list"></i> Missing Persons List</h1>
    <p>Browse through all reported persons. Use voice search to find someone!</p>
</section>

<!-- Delete Message -->
<?php if(isset($delete_message)): ?>
<div class="message-container">
    <div class="message success">
        <i class="fas fa-check-circle"></i>
        <?php echo $delete_message; ?>
    </div>
</div>
<?php endif; ?>

<?php if(isset($delete_error)): ?>
<div class="message-container">
    <div class="message error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo $delete_error; ?>
    </div>
</div>
<?php endif; ?>

<!-- Back Navigation -->
<div class="back-nav">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <a href="javascript:history.back()" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <a href="index.php" class="back-btn home-btn">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="report-missing.php" class="back-btn" style="background: var(--hope-green);">
                <i class="fas fa-plus-circle"></i> Report Missing
            </a>
        </div>
    </div>
</div>

<!-- Filter Section -->
<section class="filter-section">
    <div class="filter-header">
        <h2>
            <i class="fas fa-filter"></i>
            Filter Persons
        </h2>
        <?php if(!empty($state_filter) || !empty($disaster_filter) || !empty($gender_filter) || !empty($search)): ?>
            <a href="missing-list.php" class="reset-btn">
                <i class="fas fa-redo-alt"></i> Reset Filters
            </a>
        <?php endif; ?>
    </div>
    
    <form method="GET" action="missing-list.php" id="searchForm">
        <!-- VOICE SEARCH SECTION - NEW -->
        <div class="voice-search-container">
            <div class="search-box">
                <input type="text" name="search" id="searchInput" 
                       placeholder="🔍 Search by name or location... (or click mic to speak)" 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">
                    <i class="fas fa-search"></i> Search
                </button>
                <button type="button" id="voiceSearchBtn" class="voice-btn" title="Click and speak to search">
                    <i class="fas fa-microphone"></i>
                </button>
            </div>
            
            <!-- Language Selector for Voice Search -->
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
            
            <!-- Voice Status Messages -->
            <div id="voiceStatus" class="voice-status"></div>
        </div>
        
        <div class="filter-grid">
            <select name="state" class="filter-select">
                <option value="">📍 All States</option>
                <?php 
                if($states_result && mysqli_num_rows($states_result) > 0):
                    while($state = mysqli_fetch_assoc($states_result)): 
                ?>
                <option value="<?php echo $state['state']; ?>" 
                    <?php echo ($state_filter == $state['state']) ? 'selected' : ''; ?>>
                    <?php echo $state['state']; ?>
                </option>
                <?php 
                    endwhile;
                endif; 
                ?>
            </select>
            
            <select name="disaster" class="filter-select">
                <option value="">🌪️ All Disasters</option>
                <?php 
                if($disasters_result && mysqli_num_rows($disasters_result) > 0):
                    while($disaster = mysqli_fetch_assoc($disasters_result)): 
                ?>
                <option value="<?php echo $disaster['disaster_type']; ?>"
                    <?php echo ($disaster_filter == $disaster['disaster_type']) ? 'selected' : ''; ?>>
                    <?php echo $disaster['disaster_type']; ?>
                </option>
                <?php 
                    endwhile;
                endif; 
                ?>
            </select>
            
            <select name="gender" class="filter-select">
                <option value="">👤 All Genders</option>
                <option value="Male" <?php echo ($gender_filter == 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo ($gender_filter == 'Female') ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo ($gender_filter == 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
            
            <button type="submit" class="apply-btn">
                <i class="fas fa-check"></i> Apply Filters
            </button>
        </div>
    </form>
    
    <div class="results-count">
        <i class="fas fa-users"></i> Showing <strong><?php echo mysqli_num_rows($result); ?></strong> of <strong><?php echo $total_rows; ?></strong> records
    </div>
</section>

<!-- Card Grid -->
<div class="card-grid">
    <?php if($result && mysqli_num_rows($result) > 0): ?>
        <?php while($person = mysqli_fetch_assoc($result)): 
            $is_found = ($person['status'] == 'found');
        ?>
        <div class="person-card <?php echo $is_found ? 'found-card' : ''; ?>">
            <div class="card-image-wrapper">
                <?php if($person['photo'] && file_exists('assets/uploads/' . $person['photo'])): ?>
                <img src="assets/uploads/<?php echo $person['photo']; ?>" 
                     alt="<?php echo htmlspecialchars($person['full_name']); ?>">
                <?php else: ?>
                <div style="width:100%; height:100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display:flex; align-items:center; justify-content:center;">
                    <span style="font-size: 4rem; color: white;">👤</span>
                </div>
                <?php endif; ?>
                
                <div class="card-badge <?php echo $is_found ? 'badge-found' : 'badge-missing'; ?>">
                    <i class="fas <?php echo $is_found ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                    <?php echo $is_found ? 'FOUND' : 'MISSING'; ?>
                </div>
                
                <div class="card-date">
                    <i class="far fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($person['reported_at'])); ?>
                </div>
            </div>
            
            <div class="card-content">
                <div class="card-title">
                    <?php echo htmlspecialchars($person['full_name']); ?>
                </div>
                
                <div class="card-details">
                    <span><i class="fas fa-birthday-cake"></i> <?php echo $person['age']; ?> yrs</span>
                    <span><i class="fas fa-venus-mars"></i> <?php echo $person['gender']; ?></span>
                </div>
                
                <div class="card-location <?php echo $is_found ? 'found-location' : ''; ?>">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <strong><?php echo $is_found ? 'Found at:' : 'Last Seen:'; ?></strong><br>
                        <?php echo $is_found ? htmlspecialchars($person['found_details'] ?? $person['last_seen_location']) : htmlspecialchars($person['last_seen_location']); ?>, <?php echo $person['state']; ?>
                    </div>
                </div>
                
                <span class="card-disaster">
                    <i class="fas fa-cloud"></i> <?php echo $person['disaster_type']; ?>
                </span>
                
                <?php if($is_found && !empty($person['found_details'])): ?>
                <div class="found-details">
                    <i class="fas fa-check-circle"></i> 
                    <?php echo htmlspecialchars(substr($person['found_details'], 0, 100)) . '...'; ?>
                </div>
                <?php endif; ?>
                
                <div class="card-footer">
                    <div class="contact-chip">
                        <i class="fas fa-phone-alt"></i>
                        <?php echo $person['contact_number']; ?>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="view-person.php?id=<?php echo $person['id']; ?>" class="view-btn" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                        <button onclick="showDeleteModal(<?php echo $person['id']; ?>, '<?php echo addslashes($person['full_name']); ?>')" class="delete-btn" title="Delete Record">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="no-results">
            <i class="fas fa-frown"></i>
            <h3>No Records Found</h3>
            <p>Try adjusting your filters or add a new record.</p>
            <div class="action-buttons">
                <a href="report-missing.php" class="view-btn" style="padding: 1rem 2rem; font-size: 1.1rem;">
                    <i class="fas fa-plus-circle"></i> Report Missing Person
                </a>
                <a href="missing-list.php" class="view-btn" style="padding: 1rem 2rem; font-size: 1.1rem; background: var(--soft-blue);">
                    <i class="fas fa-redo-alt"></i> Reset Filters
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<div class="pagination">
    <?php if($page > 1): ?>
        <a href="?page=<?php echo ($page-1); ?>&state=<?php echo $state_filter; ?>&disaster=<?php echo $disaster_filter; ?>&gender=<?php echo $gender_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
            <i class="fas fa-chevron-left"></i> Prev
        </a>
    <?php endif; ?>
    
    <?php 
    $start = max(1, $page - 2);
    $end = min($total_pages, $page + 2);
    
    for($i = $start; $i <= $end; $i++): 
    ?>
        <?php if($i == $page): ?>
            <span class="page-link active"><?php echo $i; ?></span>
        <?php else: ?>
            <a href="?page=<?php echo $i; ?>&state=<?php echo $state_filter; ?>&disaster=<?php echo $disaster_filter; ?>&gender=<?php echo $gender_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    
    <?php if($page < $total_pages): ?>
        <a href="?page=<?php echo ($page+1); ?>&state=<?php echo $state_filter; ?>&disaster=<?php echo $disaster_filter; ?>&gender=<?php echo $gender_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
            Next <i class="fas fa-chevron-right"></i>
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Stats Section -->
<section class="stats-section">
    <div class="stat-item">
        <div class="stat-number">
            <?php
            $missing_count_query = "SELECT COUNT(*) as count FROM missing_persons WHERE status = 'missing'";
            $missing_count_result = mysqli_query($conn, $missing_count_query);
            echo mysqli_fetch_assoc($missing_count_result)['count'];
            ?>
        </div>
        <div class="stat-label">Currently Missing</div>
    </div>
    <div class="stat-item">
        <div class="stat-number">
            <?php
            $found_count_query = "SELECT COUNT(*) as count FROM missing_persons WHERE status = 'found'";
            $found_count_result = mysqli_query($conn, $found_count_query);
            echo mysqli_fetch_assoc($found_count_result)['count'];
            ?>
        </div>
        <div class="stat-label">Successfully Found</div>
    </div>
    <div class="stat-item">
        <div class="stat-number">
            <?php
            $total_count_query = "SELECT COUNT(*) as count FROM missing_persons";
            $total_count_result = mysqli_query($conn, $total_count_query);
            echo mysqli_fetch_assoc($total_count_result)['count'];
            ?>
        </div>
        <div class="stat-label">Total Records</div>
    </div>
</section>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h3>Delete Record?</h3>
        <p id="deletePersonName"></p>
        <p style="color: #dc3545; font-size: 0.9rem;">This action cannot be undone!</p>
        <div class="modal-buttons">
            <button onclick="confirmDelete()" class="modal-btn btn-confirm">
                <i class="fas fa-trash"></i> Delete
            </button>
            <button onclick="closeDeleteModal()" class="modal-btn btn-cancel">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </div>
</div>

<script>
// ============================================
// VOICE SEARCH FUNCTIONALITY - NEW
// ============================================
let recognition = null;
let currentLang = 'en-IN';
let isListening = false;

// Initialize speech recognition
function initSpeechRecognition() {
    if ('webkitSpeechRecognition' in window) {
        recognition = new webkitSpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;
        
        // Set default language
        recognition.lang = currentLang;
        
        // On result
        recognition.onresult = function(event) {
            const transcript = event.results[0][0].transcript;
            const confidence = event.results[0][0].confidence * 100;
            
            // Update search input
            document.getElementById('searchInput').value = transcript;
            
            // Show success message
            showVoiceStatus(`✅ Heard: "${transcript}" (${Math.round(confidence)}% confidence)`, 'success');
            
            // Auto-submit after 1 second
            setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 1000);
        };
        
        // On start
        recognition.onstart = function() {
            isListening = true;
            document.getElementById('voiceSearchBtn').classList.add('listening');
            showVoiceStatus('🎤 Listening... Speak now', 'listening');
        };
        
        // On end
        recognition.onend = function() {
            isListening = false;
            document.getElementById('voiceSearchBtn').classList.remove('listening');
            if (!document.getElementById('voiceStatus').classList.contains('voice-success')) {
                setTimeout(() => {
                    document.getElementById('voiceStatus').classList.remove('active');
                }, 3000);
            }
        };
        
        // On error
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

// Show voice status message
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
    
    // Update active button
    document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    btn.classList.add('active');
    
    // Show language change message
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

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize speech recognition
    initSpeechRecognition();
    
    // Voice search button click
    document.getElementById('voiceSearchBtn').addEventListener('click', startVoiceSearch);
    
    // Language buttons
    document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            changeLanguage(this.dataset.lang, this);
        });
    });
    
    // Keyboard shortcut: Ctrl+M to start voice search
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'm') {
            e.preventDefault();
            startVoiceSearch();
        }
    });
    
    console.log('✅ Voice Search initialized');
    console.log('🎤 Supported languages: English, Hindi, Telugu, Tamil, Malayalam, Kannada');
    console.log('⌨️ Press Ctrl+M to start voice search');
});

// ============================================
// DELETE MODAL FUNCTIONALITY
// ============================================
let deleteId = null;

function showDeleteModal(id, name) {
    deleteId = id;
    document.getElementById('deletePersonName').innerHTML = 'Are you sure you want to delete <strong>' + name + '</strong>?';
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

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('deleteModal');
    if (event.target == modal) {
        closeDeleteModal();
    }
}

// Smooth scroll to top on page change
document.querySelectorAll('.page-link').forEach(link => {
    link.addEventListener('click', function(e) {
        if (!this.classList.contains('active')) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            setTimeout(() => {
                window.location.href = this.href;
            }, 300);
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
?>