<?php
require_once 'includes/config.php';

// Get statistics
$stats_query = "SELECT 
    COUNT(CASE WHEN status = 'missing' THEN 1 END) as missing_count,
    COUNT(CASE WHEN status = 'found' THEN 1 END) as found_count,
    COUNT(*) as total
    FROM missing_persons";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get recent missing reports
$recent_query = "SELECT * FROM missing_persons WHERE status = 'missing' ORDER BY reported_at DESC LIMIT 6";
$recent_result = mysqli_query($conn, $recent_query);

// Get success stories
$success_query = "SELECT * FROM missing_persons WHERE status = 'found' ORDER BY updated_at DESC LIMIT 3";
$success_result = mysqli_query($conn, $success_query);

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DisasterXReunite - AI Face Recognition Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --navy: #0d1b2a;
            --soft-blue: #415a77;
            --emergency-red: #e63946;
            --hope-green: #2a9d8f;
            --white: #ffffff;
            --light-bg: #f8f9fa;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --shadow-hover: 0 20px 40px rgba(0,0,0,0.15);
        }

        body {
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            background: #fafafa;
        }

        /* ===== PREMIUM ANIMATIONS ===== */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes glow {
            0% { box-shadow: 0 0 5px rgba(230, 57, 70, 0.5); }
            50% { box-shadow: 0 0 30px rgba(230, 57, 70, 0.8); }
            100% { box-shadow: 0 0 5px rgba(230, 57, 70, 0.5); }
        }

        /* ===== CUSTOM CURSOR ===== */
        .custom-cursor {
            width: 20px;
            height: 20px;
            border: 2px solid var(--emergency-red);
            border-radius: 50%;
            position: fixed;
            pointer-events: none;
            z-index: 9999;
            transition: all 0.1s ease;
            transform: translate(-50%, -50%);
        }

        /* ===== PREMIUM HEADER ===== */
        .premium-header {
            background: rgba(13, 27, 42, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 5%;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .premium-header.scrolled {
            padding: 0.5rem 5%;
            background: rgba(13, 27, 42, 0.98);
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
            letter-spacing: 1px;
        }

        .logo-text span {
            color: var(--emergency-red);
            position: relative;
        }

        .logo-text span::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--emergency-red);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .logo-text span:hover::after {
            transform: scaleX(1);
        }

        .nav-menu {
            display: flex;
            gap: 30px;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-weight: 500;
            position: relative;
            padding: 5px 0;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--emergency-red);
            transition: width 0.3s ease;
        }

        .nav-link:hover::before {
            width: 100%;
        }

        .nav-link i {
            margin-right: 5px;
        }

        /* ===== HERO SECTION ===== */
        .hero-section {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            overflow: hidden;
            margin-top: 70px;
        }

        .hero-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
        }

        .hero-background img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            animation: scaleBackground 20s infinite alternate;
        }

        @keyframes scaleBackground {
            0% { transform: scale(1); }
            100% { transform: scale(1.1); }
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(13, 27, 42, 0.9), rgba(65, 90, 119, 0.8));
            z-index: -1;
        }

        .floating-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
        }

        .floating-element {
            position: absolute;
            opacity: 0.1;
            animation: float 6s infinite;
        }

        .floating-element:nth-child(1) {
            top: 20%;
            left: 10%;
            font-size: 4rem;
            animation-delay: 0s;
        }

        .floating-element:nth-child(2) {
            bottom: 20%;
            right: 10%;
            font-size: 5rem;
            animation-delay: 2s;
        }

        .floating-element:nth-child(3) {
            top: 50%;
            right: 20%;
            font-size: 3rem;
            animation-delay: 1s;
        }

        .hero-content {
            max-width: 1000px;
            padding: 0 20px;
            z-index: 1;
        }

        .hero-badge {
            display: inline-block;
            padding: 8px 20px;
            background: rgba(230, 57, 70, 0.2);
            border: 1px solid rgba(230, 57, 70, 0.5);
            border-radius: 50px;
            font-size: 0.9rem;
            letter-spacing: 2px;
            margin-bottom: 30px;
            animation: fadeInUp 1s ease;
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 20px;
            animation: slideInLeft 1s ease;
        }

        .hero-title span {
            color: var(--emergency-red);
            text-shadow: 0 0 20px rgba(230, 57, 70, 0.5);
            position: relative;
            display: inline-block;
        }

        .hero-title span::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 30%;
            bottom: 10px;
            left: 0;
            background: rgba(230, 57, 70, 0.3);
            z-index: -1;
            filter: blur(10px);
        }

        .hero-subtitle {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.9;
            animation: slideInRight 1s ease;
        }

        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 50px;
            margin-bottom: 50px;
            animation: fadeInUp 1.2s ease;
        }

        .hero-stat-item {
            text-align: center;
        }

        .hero-stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--emergency-red);
        }

        .hero-stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            animation: fadeInUp 1.4s ease;
        }

        .premium-btn {
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }

        .premium-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .premium-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-primary {
            background: var(--emergency-red);
            color: white;
            box-shadow: 0 10px 20px rgba(230, 57, 70, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(230, 57, 70, 0.4);
        }

        .btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .btn-secondary:hover {
            border-color: var(--emergency-red);
            background: rgba(230, 57, 70, 0.1);
        }

        .btn-face {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: 2px solid white;
        }

        .btn-face:hover {
            background: linear-gradient(135deg, #764ba2, #667eea);
        }

        /* ===== SCROLL INDICATOR ===== */
        .scroll-indicator {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            color: white;
            opacity: 0.7;
            transition: opacity 0.3s;
            cursor: pointer;
        }

        .scroll-indicator:hover {
            opacity: 1;
        }

        .mouse {
            width: 30px;
            height: 50px;
            border: 2px solid white;
            border-radius: 20px;
            position: relative;
        }

        .mouse::before {
            content: '';
            position: absolute;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 10px;
            background: white;
            border-radius: 2px;
            animation: scrollWheel 1.5s infinite;
        }

        @keyframes scrollWheel {
            0% { opacity: 1; transform: translateX(-50%) translateY(0); }
            100% { opacity: 0; transform: translateX(-50%) translateY(20px); }
        }

        /* ===== STATS SECTION ===== */
        .stats-section {
            padding: 80px 5%;
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            position: relative;
            overflow: hidden;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px 20px;
            text-align: center;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            animation: float 3s infinite;
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #fff, var(--emergency-red));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* ===== AI FEATURE CARD ===== */
        .ai-feature-section {
            padding: 60px 5%;
            background: white;
        }

        .ai-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 30px;
            padding: 50px;
            max-width: 1200px;
            margin: 0 auto;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4);
        }

        .ai-card::before {
            content: '🤖';
            position: absolute;
            bottom: -50px;
            right: -50px;
            font-size: 200px;
            opacity: 0.1;
            transform: rotate(-15deg);
        }

        .ai-card h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .ai-card p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            max-width: 600px;
            opacity: 0.9;
        }

        .ai-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 20px;
        }

        .ai-features {
            display: flex;
            gap: 30px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .ai-feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.1);
            padding: 10px 20px;
            border-radius: 50px;
        }

        .ai-feature-item i {
            color: #ffd700;
        }

        .ai-buttons {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .ai-btn {
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .ai-btn-primary {
            background: white;
            color: #667eea;
        }

        .ai-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255,255,255,0.3);
        }

        .ai-btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .ai-btn-secondary:hover {
            background: white;
            color: #667eea;
        }

        /* ===== PROCESS SECTION ===== */
        .process-section {
            padding: 80px 5%;
            background: white;
            position: relative;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-subtitle {
            color: var(--emergency-red);
            font-size: 1rem;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .section-title {
            font-size: 2.5rem;
            color: var(--navy);
            margin-bottom: 20px;
        }

        .section-title span {
            color: var(--emergency-red);
            position: relative;
        }

        .section-title span::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--emergency-red), transparent);
        }

        .process-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .process-card {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .process-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--emergency-red), var(--hope-green));
            transform: scaleX(0);
            transition: transform 0.3s;
        }

        .process-card:hover::before {
            transform: scaleX(1);
        }

        .process-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .process-number {
            width: 60px;
            height: 60px;
            background: var(--emergency-red);
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 20px;
            position: relative;
        }

        .process-number::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 80px;
            border: 2px dashed var(--emergency-red);
            border-radius: 50%;
            animation: rotate 10s linear infinite;
        }

        .process-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            color: var(--navy);
        }

        .process-card h3 {
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: var(--navy);
        }

        .process-card p {
            color: #666;
            line-height: 1.6;
        }

        /* ===== RECENT REPORTS SECTION ===== */
        .reports-section {
            padding: 80px 5%;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            position: relative;
            overflow: hidden;
        }

        .reports-slider {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .report-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
        }

        .report-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .report-image {
            height: 250px;
            position: relative;
            overflow: hidden;
        }

        .report-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .report-card:hover .report-image img {
            transform: scale(1.1);
        }

        .report-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--emergency-red);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            z-index: 1;
        }

        .report-date {
            position: absolute;
            bottom: 20px;
            left: 20px;
            color: white;
            font-size: 0.9rem;
            z-index: 1;
            background: rgba(0,0,0,0.5);
            padding: 5px 10px;
            border-radius: 20px;
        }

        .report-content {
            padding: 20px;
        }

        .report-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 10px;
        }

        .report-details {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
            color: #666;
            font-size: 0.9rem;
        }

        .report-details i {
            color: var(--emergency-red);
            margin-right: 5px;
        }

        .report-location {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .report-location i {
            color: var(--emergency-red);
            margin-right: 5px;
        }

        .view-details {
            display: inline-block;
            padding: 8px 20px;
            background: var(--navy);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .view-details:hover {
            background: var(--emergency-red);
        }

        .face-indicator {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--hope-green);
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        /* ===== SUCCESS STORIES SECTION ===== */
        .success-section {
            padding: 80px 5%;
            background: white;
        }

        .success-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .success-card {
            background: linear-gradient(135deg, var(--hope-green), #21867a);
            border-radius: 20px;
            padding: 30px;
            color: white;
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
        }

        .success-card::before {
            content: '🎉';
            position: absolute;
            top: -20px;
            right: -20px;
            font-size: 100px;
            opacity: 0.1;
            transform: rotate(15deg);
        }

        .success-card:hover {
            transform: scale(1.05);
        }

        .success-icon {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .success-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .success-story {
            font-size: 0.95rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        .success-date {
            margin-top: 20px;
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            padding: 100px 5%;
            background: linear-gradient(135deg, var(--navy), var(--soft-blue));
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta-content {
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .cta-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }

        .cta-text {
            font-size: 1.2rem;
            margin-bottom: 40px;
            opacity: 0.9;
        }

        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }

        /* ===== LOADING ANIMATION ===== */
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--navy);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.5s;
        }

        .loader {
            text-align: center;
        }

        .loader-icon {
            font-size: 4rem;
            color: var(--emergency-red);
            animation: pulse 1s infinite;
        }

        .loader-text {
            color: white;
            margin-top: 20px;
            font-size: 1.2rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-stats {
                flex-direction: column;
                gap: 20px;
            }
            
            .stats-grid,
            .process-grid,
            .success-grid {
                grid-template-columns: 1fr;
            }
            
            .cta-title {
                font-size: 2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
            }
            
            .ai-features {
                flex-direction: column;
            }
            
            .ai-buttons {
                flex-direction: column;
            }
            
            .nav-menu {
                display: none; /* For mobile, add hamburger menu */
            }
        }
    </style>
</head>
<body>

<!-- Loading Screen -->
<div class="loading-screen" id="loadingScreen">
    <div class="loader">
        <div class="loader-icon">🤝</div>
        <div class="loader-text">DisasterXReunite</div>
        <div style="width: 200px; height: 3px; background: rgba(255,255,255,0.2); margin-top: 20px;">
            <div style="width: 0%; height: 100%; background: var(--emergency-red); animation: loading 2s;"></div>
        </div>
    </div>
</div>

<!-- Custom Cursor -->
<div class="custom-cursor" id="customCursor"></div>

<!-- Premium Header -->
<header class="premium-header" id="header">
    <div class="header-container">
        <div class="logo-container">
            <div class="logo-icon">🤝</div>
            <div class="logo-text">
                <h1>DisasterX <span>Reunite</span></h1>
            </div>
        </div>
        
        <nav class="nav-menu">
            <a href="#home" class="nav-link"><i class="fas fa-home"></i> Home</a>
            <a href="report-missing.php" class="nav-link"><i class="fas fa-camera"></i> Report Missing</a>
            <a href="missing-list.php" class="nav-link"><i class="fas fa-list"></i> Missing List</a>
            <a href="found-report.php" class="nav-link"><i class="fas fa-face-smile"></i> Face Match</a>
        </nav>
    </div>
</header>

<!-- Hero Section -->
<section class="hero-section" id="home">
    <div class="hero-background">
        <img src="https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=2070&q=80" alt="Disaster Background">
        <div class="hero-overlay"></div>
    </div>
    
    <div class="floating-elements">
        <div class="floating-element">🏔️</div>
        <div class="floating-element">🌊</div>
        <div class="floating-element">🏠</div>
        <div class="floating-element">👨‍👩‍👧‍👦</div>
    </div>
    
    <div class="hero-content">
        <div class="hero-badge">
            <i class="fas fa-robot"></i> AI-POWERED FACE RECOGNITION
        </div>
        
        <h1 class="hero-title">
            Reunite Families With <span>AI Face</span> Technology
        </h1>
        
        <p class="hero-subtitle">
            Simply take a photo and our AI will automatically match missing persons<br>
            using advanced face recognition. Works in any lighting condition!
        </p>
        
        <div class="hero-stats">
            <div class="hero-stat-item">
                <div class="hero-stat-number"><?php echo $stats['missing_count']; ?>+</div>
                <div class="hero-stat-label">Currently Missing</div>
            </div>
            <div class="hero-stat-item">
                <div class="hero-stat-number"><?php echo $stats['found_count']; ?>+</div>
                <div class="hero-stat-label">Reunited</div>
            </div>
            <div class="hero-stat-item">
                <div class="hero-stat-number">98%</div>
                <div class="hero-stat-label">Match Accuracy</div>
            </div>
        </div>
        
        <div class="hero-buttons">
            <a href="report-missing.php" class="premium-btn btn-primary">
                <i class="fas fa-camera"></i> Report Missing
            </a>
            <a href="found-report.php" class="premium-btn btn-face">
                <i class="fas fa-face-smile"></i> Find with Face Match
            </a>
        </div>
    </div>
    
    <div class="scroll-indicator" onclick="scrollToNext()">
        <div class="mouse"></div>
        <span>Discover AI Features</span>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📸</div>
            <div class="stat-number"><?php echo $stats['missing_count']; ?></div>
            <div class="stat-label">Active Missing Cases</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-number"><?php echo $stats['found_count']; ?></div>
            <div class="stat-label">AI-Powered Reunions</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🤖</div>
            <div class="stat-number">24/7</div>
            <div class="stat-label">Face Recognition</div>
        </div>
    </div>
</section>

<!-- AI Feature Card -->
<section class="ai-feature-section">
    <div class="ai-card">
        <div class="ai-badge">
            <i class="fas fa-robot"></i> NEW AI TECHNOLOGY
        </div>
        <h2>
            <i class="fas fa-face-smile"></i> 
            AI Face Recognition Camera
        </h2>
        <p>Our advanced AI analyzes facial features including iris patterns for accurate matching even in low light conditions.</p>
        
        <div class="ai-features">
            <div class="ai-feature-item">
                <i class="fas fa-check-circle"></i> Live Camera Capture
            </div>
            <div class="ai-feature-item">
                <i class="fas fa-check-circle"></i> Iris Detection
            </div>
            <div class="ai-feature-item">
                <i class="fas fa-check-circle"></i> Low Light Optimized
            </div>
            <div class="ai-feature-item">
                <i class="fas fa-check-circle"></i> 98% Accuracy
            </div>
        </div>
        
        <div class="ai-buttons">
            <a href="report-missing.php" class="ai-btn ai-btn-primary">
                <i class="fas fa-camera"></i> Report with Camera
            </a>
            <a href="found-report.php" class="ai-btn ai-btn-secondary">
                <i class="fas fa-face-smile"></i> Try Face Match
            </a>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="process-section">
    <div class="section-header">
        <div class="section-subtitle">SIMPLE 3-STEP PROCESS</div>
        <h2 class="section-title">How <span>AI Face Recognition</span> Works</h2>
        <p>Three simple steps to reunite families using artificial intelligence</p>
    </div>
    
    <div class="process-grid">
        <div class="process-card">
            <div class="process-number">1</div>
            <div class="process-icon">📸</div>
            <h3>Take Photo with Camera</h3>
            <p>Use your device camera to take a clear photo of the person. Our AI guide helps position the face correctly.</p>
        </div>
        
        <div class="process-card">
            <div class="process-number">2</div>
            <div class="process-icon">🤖</div>
            <h3>AI Face Analysis</h3>
            <p>Our AI analyzes facial features including iris patterns, even in low light conditions or with low-quality cameras.</p>
        </div>
        
        <div class="process-card">
            <div class="process-number">3</div>
            <div class="process-icon">🎯</div>
            <h3>Instant Match Result</h3>
            <p>Get instant match results with confidence percentage. High confidence matches (>75%) are auto-approved.</p>
        </div>
    </div>
</section>

<!-- Recent Missing Reports -->
<section class="reports-section">
    <div class="section-header">
        <div class="section-subtitle">URGENT CASES</div>
        <h2 class="section-title">Recently <span>Reported Missing</span></h2>
        <p>These people need your help. AI face recognition ready for all profiles.</p>
    </div>
    
    <div class="reports-slider">
        <?php 
        if ($recent_result && mysqli_num_rows($recent_result) > 0):
            while($row = mysqli_fetch_assoc($recent_result)): 
        ?>
        <div class="report-card">
            <div class="report-image">
                <?php if($row['photo'] && file_exists('assets/uploads/' . $row['photo'])): ?>
                <img src="assets/uploads/<?php echo $row['photo']; ?>" alt="<?php echo htmlspecialchars($row['full_name']); ?>">
                <?php else: ?>
                <img src="https://via.placeholder.com/300x250?text=No+Image" alt="No Image">
                <?php endif; ?>
                <div class="report-badge"><i class="fas fa-exclamation-triangle"></i> MISSING</div>
                <div class="report-date"><i class="far fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($row['reported_at'])); ?></div>
                <?php if(!empty($row['photo'])): ?>
                <div class="face-indicator">
                    <i class="fas fa-face-smile"></i> AI Ready
                </div>
                <?php endif; ?>
            </div>
            <div class="report-content">
                <div class="report-name"><?php echo htmlspecialchars($row['full_name']); ?></div>
                <div class="report-details">
                    <span><i class="fas fa-birthday-cake"></i> <?php echo $row['age']; ?> yrs</span>
                    <span><i class="fas fa-venus-mars"></i> <?php echo $row['gender']; ?></span>
                </div>
                <div class="report-location">
                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['last_seen_location']); ?>
                </div>
                <a href="view-person.php?id=<?php echo $row['id']; ?>" class="view-details">
                    <i class="fas fa-eye"></i> View Details
                </a>
            </div>
        </div>
        <?php 
            endwhile; 
        else: 
        ?>
        <p style="text-align: center; grid-column: 1/-1; color: #666;">No missing reports yet.</p>
        <?php endif; ?>
    </div>
    
    <div style="text-align: center; margin-top: 50px;">
        <a href="missing-list.php" class="premium-btn btn-primary">
            <i class="fas fa-list"></i> View All Missing Persons
        </a>
    </div>
</section>

<!-- Success Stories -->
<?php if($success_result && mysqli_num_rows($success_result) > 0): ?>
<section class="success-section">
    <div class="section-header">
        <div class="section-subtitle">HAPPY REUNIONS</div>
        <h2 class="section-title">AI-Powered <span>Success Stories</span></h2>
        <p>Families reunited through our face recognition technology</p>
    </div>
    
    <div class="success-grid">
        <?php while($success = mysqli_fetch_assoc($success_result)): ?>
        <div class="success-card">
            <div class="success-icon">🤝</div>
            <div class="success-name"><?php echo htmlspecialchars($success['full_name']); ?></div>
            <div class="success-story">
                <?php echo htmlspecialchars(substr($success['found_details'] ?? 'Successfully reunited using AI face matching!', 0, 100)) . '...'; ?>
            </div>
            <div class="success-date">
                <i class="far fa-calendar-check"></i> Reunited on <?php echo date('d M Y', strtotime($success['updated_at'])); ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</section>
<?php endif; ?>

<!-- CTA Section -->
<section class="cta-section">
    <div class="cta-content">
        <h2 class="cta-title">Found Someone?</h2>
        <p class="cta-text">Use our AI face recognition to instantly check if they're in our database. Just take a photo!</p>
        <div class="cta-buttons">
            <a href="found-report.php" class="premium-btn btn-primary">
                <i class="fas fa-face-smile"></i> Start Face Match
            </a>
            <a href="report-missing.php" class="premium-btn btn-secondary">
                <i class="fas fa-question-circle"></i> Learn More
            </a>
        </div>
    </div>
</section>

<script>
// Custom Cursor
const cursor = document.getElementById('customCursor');
document.addEventListener('mousemove', (e) => {
    cursor.style.left = e.clientX + 'px';
    cursor.style.top = e.clientY + 'px';
});

// Header Scroll Effect
window.addEventListener('scroll', () => {
    const header = document.getElementById('header');
    if (window.scrollY > 100) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

// Smooth Scroll
function scrollToNext() {
    window.scrollTo({
        top: window.innerHeight,
        behavior: 'smooth'
    });
}

// Loading Screen
window.addEventListener('load', () => {
    setTimeout(() => {
        document.getElementById('loadingScreen').style.opacity = '0';
        setTimeout(() => {
            document.getElementById('loadingScreen').style.display = 'none';
        }, 500);
    }, 2000);
});

// Intersection Observer for Animations
const observerOptions = {
    threshold: 0.2,
    rootMargin: '0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.animation = 'fadeInUp 1s ease forwards';
            entry.target.style.opacity = '1';
        }
    });
}, observerOptions);

document.querySelectorAll('.stat-card, .process-card, .report-card, .success-card, .ai-card').forEach(el => {
    el.style.opacity = '0';
    observer.observe(el);
});

// Counter Animation
function animateCounter(element, target) {
    let current = 0;
    const increment = target / 50;
    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            element.textContent = target;
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current);
        }
    }, 30);
}

document.querySelectorAll('.stat-number').forEach(el => {
    const target = parseInt(el.textContent);
    if (!isNaN(target)) {
        animateCounter(el, target);
    }
});

// Parallax Effect
window.addEventListener('scroll', () => {
    const scrolled = window.pageYOffset;
    const heroBackground = document.querySelector('.hero-background img');
    if (heroBackground) {
        heroBackground.style.transform = `translateY(${scrolled * 0.5}px) scale(1.1)`;
    }
});

console.log('✅ DisasterXReunite - AI Face Recognition Ready');
</script>

<?php include 'includes/footer.php'; ?>
?>