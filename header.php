<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DisasterX - ReUnite Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- GOOGLE TRANSLATE API -->
    <style>
        /* Google Translate Widget Styling */
        #google_translate_element {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 9999;
            background: white;
            padding: 5px 10px;
            border-radius: 50px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            border: 2px solid #e63946;
        }
        
        .goog-te-gadget {
            font-family: 'Poppins', sans-serif !important;
            font-size: 14px !important;
            color: #0d1b2a !important;
        }
        
        .goog-te-gadget-simple {
            background: white !important;
            border: none !important;
            padding: 5px !important;
        }
        
        .goog-te-menu-value {
            color: #0d1b2a !important;
        }
        
        /* Hide Google Translate Attribution */
        .goog-logo-link {
            display: none !important;
        }
        
        .goog-te-gadget span {
            display: none !important;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            #google_translate_element {
                top: 60px;
                right: 5px;
            }
        }
    </style>
    <!-- PWA Meta Tags -->
<meta name="theme-color" content="#e63946">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="DisasterX">

<!-- PWA Manifest -->
<link rel="manifest" href="manifest.json">

<!-- Apple Touch Icons -->
<link rel="apple-touch-icon" href="assets/icons/icon-152x152.png">
<link rel="apple-touch-icon" sizes="152x152" href="assets/icons/icon-152x152.png">
<link rel="apple-touch-icon" sizes="180x180" href="assets/icons/icon-192x192.png">
<link rel="apple-touch-icon" sizes="167x167" href="assets/icons/icon-192x192.png">

<!-- Mask icon for Safari -->
<link rel="mask-icon" href="assets/icons/icon-192x192.png" color="#e63946">

<!-- Microsoft Tiles -->
<meta name="msapplication-TileColor" content="#0d1b2a">
<meta name="msapplication-TileImage" content="assets/icons/icon-144x144.png">
</head>
<body>

<!-- Google Translate Widget -->
<div id="google_translate_element"></div>

<script type="text/javascript">
    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: 'te,hi,mr,ta,ml,kn,en', // Telugu, Hindi, Marathi, Tamil, Malayalam, Kannada, English
            layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
            autoDisplay: false
        }, 'google_translate_element');
    }
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>