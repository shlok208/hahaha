<?php
// includes/header.php
// Header template file containing branding, navigation, language selectors, and embedded CSS styles.

require_once __DIR__ . '/functions.php';
$current_lang = $_SESSION['lang'] ?? 'en';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - " . t('portal_title') : t('portal_title'); ?></title>
    
    <!-- Embedded Stylesheet (No external style.css linking) -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Noto+Sans:wght@300;400;600;700&display=swap');

        :root {
            --navy: #1A3C6E;
            --navy-light: #25528e;
            --saffron: #F47920;
            --saffron-light: #ff974a;
            --green: #138808;
            --green-light: #e8f5e9;
            --red: #D0021B;
            --red-light: #ffebee;
            --orange-light: #fff3e0;
            --white: #FFFFFF;
            --bg-light: #f4f6f9;
            --border-color: #dee2e6;
            --text-dark: #212529;
            --text-muted: #6c757d;
            --font-sans: 'Inter', 'Noto Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 12px rgba(26, 60, 110, 0.08);
            --shadow-lg: 0 8px 24px rgba(26, 60, 110, 0.12);
            --radius: 6px;
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Typography */
        h1, h2, h3, h4, h5, h6 {
            color: var(--navy);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        a {
            color: var(--navy);
            text-decoration: none;
            transition: var(--transition);
        }

        a:hover {
            color: var(--saffron);
        }

        /* Skip Link */
        .skip-link {
            position: absolute;
            top: -40px;
            left: 0;
            background: var(--saffron);
            color: var(--white);
            padding: 8px;
            z-index: 100;
            transition: top 0.2s;
        }
        .skip-link:focus {
            top: 0;
        }

        /* Header & Navbar */
        .gov-topbar {
            background-color: #0b1521;
            color: var(--white);
            padding: 6px 1.5rem;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--saffron);
        }
        .gov-topbar-left span {
            margin-right: 15px;
        }
        .gov-topbar-right a {
            color: var(--white);
            margin-left: 10px;
            font-size: 11px;
        }
        .gov-topbar-right a:hover {
            color: var(--saffron);
        }

        header {
            background: var(--navy);
            color: var(--white);
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo {
            width: 60px;
            height: 60px;
            background-color: var(--white);
            border-radius: 50%;
            padding: 2px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .brand-text h1 {
            color: var(--white);
            font-size: 1.4rem;
            margin: 0;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .brand-text p {
            color: var(--saffron);
            font-size: 0.75rem;
            margin: 2px 0 0 0;
            font-weight: 600;
            text-transform: none;
            letter-spacing: 0.5px;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 15px;
            align-items: center;
        }

        .nav-links a {
            color: var(--white);
            font-size: 0.95rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: var(--radius);
        }

        .nav-links a:hover, 
        .nav-links li.active a {
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--saffron);
        }

        /* Language Switcher */
        .lang-switcher select {
            background-color: var(--navy-light);
            color: var(--white);
            border: 1px solid var(--saffron);
            padding: 5px 10px;
            font-size: 0.85rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }
        .lang-switcher select:focus {
            outline: none;
            border-color: var(--white);
        }

        /* Breadcrumbs */
        .breadcrumb-nav {
            background: var(--white);
            border-bottom: 1px solid var(--border-color);
            padding: 8px 1.5rem;
        }
        .breadcrumb-container {
            max-width: 1200px;
            margin: 0 auto;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .breadcrumb-container a {
            color: var(--navy);
            font-weight: 600;
        }
        .breadcrumb-container span.separator {
            margin: 0 8px;
        }

        /* Main Layout */
        main {
            flex: 1;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            padding: 1.5rem;
        }

        /* News Ticker */
        .ticker-wrap {
            background: #fff3e0;
            border-bottom: 1px solid #ffe0b2;
            overflow: hidden;
            height: 35px;
            display: flex;
            align-items: center;
            font-size: 0.85rem;
        }
        .ticker-title {
            background: var(--saffron);
            color: var(--white);
            font-weight: 700;
            padding: 8px 15px;
            z-index: 2;
            height: 100%;
            display: flex;
            align-items: center;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        .ticker {
            display: flex;
            white-space: nowrap;
            padding-left: 100%;
            animation: ticker 25s linear infinite;
        }
        .ticker-item {
            display: inline-block;
            padding: 0 2rem;
            color: var(--navy);
            font-weight: 600;
        }
        @keyframes ticker {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-100%, 0, 0); }
        }

        /* Hero Section */
        .hero {
            background: radial-gradient(circle at center, var(--navy-light) 0%, var(--navy) 100%);
            color: var(--white);
            padding: 3.5rem 2rem;
            border-radius: var(--radius);
            text-align: center;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
        }

        /* Ashoka Chakra Background watermark */
        .hero::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 350px;
            height: 350px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' opacity='0.04'%3E%3Ccircle cx='50' cy='50' r='45' fill='none' stroke='%23ffffff' stroke-width='2'/%3E%3Ccircle cx='50' cy='50' r='8' fill='none' stroke='%23ffffff' stroke-width='1.5'/%3E%3Cpath d='M50,5 L50,95 M5,50 L95,50 M18.2,18.2 L81.8,81.8 M18.2,81.8 L81.8,18.2 M27.8,7.8 L72.2,92.2 M72.2,7.8 L27.8,92.2 M7.8,27.8 L92.2,72.2 M92.2,27.8 L7.8,72.2' stroke='%23ffffff' stroke-width='0.8'/%3E%3C/svg%3E") no-repeat center;
            background-size: contain;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h2 {
            color: var(--white);
            font-size: 2.2rem;
            margin-bottom: 1rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }

        .hero p {
            font-size: 1.15rem;
            color: #f1f5f9;
            margin-bottom: 2rem;
            font-weight: 400;
        }

        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            text-align: center;
            border-top: 4px solid var(--navy);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-card.resolved-border { border-top-color: var(--green); }
        .stat-card.pending-border { border-top-color: var(--red); }
        .stat-card.saffron-border { border-top-color: var(--saffron); }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--navy);
            margin: 0.5rem 0;
        }
        .stat-card.resolved-border .stat-number { color: var(--green); }
        .stat-card.pending-border .stat-number { color: var(--red); }
        .stat-card.saffron-border .stat-number { color: var(--saffron); }

        .stat-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--text-muted);
        }

        /* Grid layout for categories - Card-based modern style */
        .section-title {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 1.7rem;
            position: relative;
            padding-bottom: 10px;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--saffron);
        }

        .grid-categories {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .category-card {
            background: var(--white);
            padding: 2.2rem 1.5rem;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--saffron);
            transition: var(--transition);
            cursor: pointer;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            background-color: #fafbfc;
        }

        .category-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: inline-block;
        }

        .category-card h3 {
            font-size: 1.15rem;
            margin-bottom: 0.5rem;
            color: var(--navy);
        }

        .category-card p {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* How It Works Steps */
        .steps-section {
            background: var(--white);
            padding: 2.5rem 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
        }

        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            position: relative;
        }

        .step-card {
            text-align: center;
            padding: 1rem;
        }

        .step-number {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: var(--navy);
            color: var(--white);
            font-size: 1.25rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            border: 3px solid var(--saffron);
            transition: var(--transition);
        }

        .step-card:hover .step-number {
            background-color: var(--saffron);
            color: var(--white);
        }

        .step-card h4 {
            font-size: 1rem;
            margin-bottom: 0.5rem;
            color: var(--navy);
        }

        .step-card p {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        /* Buttons */
        .btn {
            display: inline-block;
            background-color: var(--navy);
            color: var(--white);
            padding: 10px 20px;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .btn:hover {
            background-color: var(--saffron);
            color: var(--white);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background-color: var(--white);
            color: var(--navy);
            border: 2px solid var(--navy);
        }

        .btn-secondary:hover {
            background-color: var(--navy);
            color: var(--white);
        }

        .btn-accent {
            background-color: var(--saffron);
            color: var(--white);
        }
        .btn-accent:hover {
            background-color: var(--navy);
            color: var(--white);
        }

        .btn-danger {
            background-color: var(--red);
            color: var(--white);
        }
        .btn-danger:hover {
            background-color: #a00114;
            color: var(--white);
        }

        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Forms styling with left saffron accent border */
        .form-container {
            background: var(--white);
            padding: 2.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            max-width: 650px;
            margin: 2rem auto;
            border-left: 5px solid var(--saffron);
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--navy);
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: var(--font-sans);
            font-size: 0.95rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(26, 60, 110, 0.15);
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 1rem;
        }
        .form-row > .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        /* Password Strength Meter */
        .strength-meter {
            height: 5px;
            background-color: var(--border-color);
            margin-top: 5px;
            border-radius: 2px;
            overflow: hidden;
        }
        .strength-bar {
            height: 100%;
            width: 0;
            transition: var(--transition);
        }
        .strength-weak { background-color: var(--red); width: 33%; }
        .strength-medium { background-color: var(--saffron); width: 66%; }
        .strength-strong { background-color: var(--green); width: 100%; }

        .strength-text {
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 4px;
            text-align: right;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
        }

        .badge-pending {
            background-color: var(--red-light);
            color: var(--red);
            border: 1px solid rgba(208, 2, 27, 0.3);
        }

        .badge-progress {
            background-color: var(--orange-light);
            color: var(--saffron);
            border: 1px solid rgba(244, 121, 32, 0.3);
        }

        .badge-resolved {
            background-color: var(--green-light);
            color: var(--green);
            border: 1px solid rgba(19, 136, 8, 0.3);
        }

        .badge-closed {
            background-color: #e9ecef;
            color: var(--text-muted);
            border: 1px solid #dee2e6;
        }

        .badge-priority-urgent {
            background-color: var(--red);
            color: var(--white);
        }

        .badge-priority-normal {
            background-color: var(--navy);
            color: var(--white);
        }

        /* Alert Banners */
        .alert {
            padding: 12px 18px;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success {
            background-color: var(--green-light);
            color: var(--green);
            border-left: 4px solid var(--green);
        }
        .alert-danger {
            background-color: var(--red-light);
            color: var(--red);
            border-left: 4px solid var(--red);
        }

        /* Tables */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 1.5rem;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.9rem;
        }

        th, td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background-color: rgba(26, 60, 110, 0.04);
            color: var(--navy);
            font-weight: 700;
        }

        tr:hover td {
            background-color: rgba(26, 60, 110, 0.01);
        }

        /* Timelines / Stepper */
        .stepper-vertical {
            position: relative;
            padding-left: 35px;
            list-style: none;
        }

        .stepper-vertical::before {
            content: '';
            position: absolute;
            top: 5px;
            left: 14px;
            bottom: 5px;
            width: 2px;
            background-color: var(--border-color);
        }

        .stepper-step {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .stepper-step::before {
            content: '';
            position: absolute;
            left: -30px;
            top: 4px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-color: var(--white);
            border: 2px solid var(--border-color);
            z-index: 1;
        }

        .stepper-step.completed::before {
            background-color: var(--green);
            border-color: var(--green);
        }

        .stepper-step.active::before {
            background-color: var(--saffron);
            border-color: var(--saffron);
        }

        .stepper-step.completed::after {
            content: '✓';
            position: absolute;
            left: -24px;
            top: 3px;
            color: var(--white);
            font-size: 10px;
            font-weight: 700;
            z-index: 2;
        }

        .stepper-step.active::after {
            content: '⏳';
            position: absolute;
            left: -27px;
            top: 4px;
            font-size: 10px;
            z-index: 2;
        }

        .step-title {
            font-weight: 700;
            color: var(--navy);
            font-size: 0.95rem;
        }

        .step-desc {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        /* Modals */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(26, 60, 110, 0.5);
            z-index: 1000;
            display: none;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: var(--white);
            padding: 2rem;
            border-radius: var(--radius);
            max-width: 500px;
            width: 90%;
            box-shadow: var(--shadow-lg);
            border-left: 5px solid var(--saffron);
            position: relative;
            animation: modalOpen 0.3s ease;
        }

        @keyframes modalOpen {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            font-weight: 700;
            cursor: pointer;
            color: var(--text-muted);
        }
        .modal-close:hover {
            color: var(--red);
        }

        /* Citizen Dashboard Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 3fr 1fr;
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        @media (max-width: 900px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        .welcome-banner {
            background: var(--white);
            padding: 1.25rem 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid var(--navy);
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 10px;
        }

        .dashboard-tiles {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .tile {
            background: var(--navy);
            color: var(--white);
            padding: 1.25rem 1rem;
            text-align: center;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            cursor: pointer;
        }
        .tile:hover {
            background: var(--saffron);
            color: var(--white);
            transform: translateY(-3px);
        }
        .tile-icon {
            font-size: 1.8rem;
            margin-bottom: 8px;
            display: block;
        }
        .tile span {
            font-size: 0.85rem;
            font-weight: 700;
            display: block;
        }

        .side-panel {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border-top: 3px solid var(--saffron);
        }

        .notification-list {
            list-style: none;
            margin-top: 1rem;
        }

        .notification-item {
            border-bottom: 1px solid var(--border-color);
            padding: 10px 0;
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .notification-item h5 {
            font-size: 0.85rem;
            margin-bottom: 3px;
        }
        .notification-item p {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .notification-date {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-align: right;
            margin-top: 2px;
        }

        /* File Upload Thumbnail Preview */
        .upload-preview {
            margin-top: 10px;
            display: none;
        }
        .upload-preview img {
            max-width: 150px;
            max-height: 150px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 4px;
            background-color: white;
        }

        /* Dynamic subcategory loader */
        .sub-cat-select {
            display: none;
        }

        /* Charts Wrapper admin */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        @media (max-width: 800px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
        .chart-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            text-align: center;
            border-top: 3px solid var(--navy);
        }
        .chart-card h4 {
            margin-bottom: 1rem;
        }
        .canvas-container {
            width: 100%;
            height: 250px;
            display: flex;
            justify-content: center;
        }

        /* Admin lists filters */
        .filter-card {
            background: var(--white);
            padding: 1.25rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--navy);
        }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
        }
        .filter-form .form-group {
            margin-bottom: 0;
            flex: 1;
            min-width: 140px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin: 1.5rem 0;
        }
        .page-link {
            padding: 6px 12px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background-color: var(--white);
            color: var(--navy);
            font-weight: 600;
        }
        .page-link.active {
            background-color: var(--navy);
            color: var(--white);
            border-color: var(--navy);
        }
        .page-link:hover:not(.active) {
            background-color: var(--saffron);
            color: var(--white);
        }

        /* Footer Section */
        footer {
            background-color: #0b1521;
            color: var(--white);
            padding: 2rem 1.5rem;
            border-top: 4px solid var(--saffron);
            margin-top: auto;
            font-size: 0.85rem;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .footer-top {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 1.5rem;
        }

        .footer-logo-text {
            max-width: 500px;
        }
        .footer-logo-text h3 {
            color: var(--white);
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        .footer-logo-text p {
            color: var(--text-muted);
            font-size: 0.8rem;
            line-height: 1.4;
        }

        .footer-contact {
            text-align: right;
        }
        @media (max-width: 768px) {
            .footer-contact {
                text-align: left;
            }
        }
        .footer-phone {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--saffron);
            margin-bottom: 5px;
        }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            color: var(--text-muted);
            font-size: 0.75rem;
        }

        /* Print Overrides */
        @media print {
            body {
                background-color: white !important;
                color: black !important;
            }
            header, footer, .gov-topbar, .ticker-wrap, .breadcrumb-nav, .btn, .nav-actions, .filter-card, .pagination, .side-panel, .form-group:has(.btn), .no-print {
                display: none !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .form-container, .table-responsive, .stat-card {
                box-shadow: none !important;
                border: 1px solid #000 !important;
                padding: 15px !important;
                margin: 0 0 20px 0 !important;
                max-width: 100% !important;
                background: transparent !important;
                border-left: 3px solid #000 !important;
            }
            table {
                border: 1px solid #000 !important;
            }
            th, td {
                border-bottom: 1px solid #000 !important;
                padding: 8px !important;
            }
            th {
                background-color: #f2f2f2 !important;
                color: black !important;
            }
            .print-only {
                display: block !important;
            }
            .print-header {
                display: flex !important;
                align-items: center;
                gap: 15px;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
                margin-bottom: 20px;
            }
            .print-logo {
                width: 60px;
                height: 60px;
            }
            .print-title {
                font-size: 1.5rem;
                font-weight: bold;
                color: black;
            }
        }

        .print-only {
            display: none;
        }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- Top Gov Bar -->
    <div class="gov-topbar">
        <div class="gov-topbar-left">
            <span>🇮🇳 GOVERNMENT OF INDIA | भारत सरकार</span>
            <span>CITYCARE CIVIC SERVICE PORTAL</span>
        </div>
        <div class="gov-topbar-right">
            
            <a href="#contact">Contact Us</a> |
            <span class="helpline-top">📞 Helpline: 1800-11-2026</span>
        </div>
    </div>

    <!-- Main Branding Header -->
    <header>
        <div class="header-container">
            <div class="brand-section">
                <!-- SVG Seal Placeholder with CityCare Branding -->
                <svg class="brand-logo" viewBox="0 0 100 100" aria-hidden="true">
                    <circle cx="50" cy="50" r="46" fill="#1A3C6E" stroke="#F47920" stroke-width="3"/>
                    <circle cx="50" cy="50" r="38" fill="white"/>
                    <circle cx="50" cy="50" r="14" fill="none" stroke="#1A3C6E" stroke-width="1.5"/>
                    <!-- Inner Chakra spokes -->
                    <path d="M50,36 L50,64 M36,50 L64,50 M40.1,40.1 L59.9,59.9 M40.1,59.9 L59.9,40.1" stroke="#1A3C6E" stroke-width="1"/>
                    <text x="50" y="22" font-family="'Inter', sans-serif" font-size="7" font-weight="bold" fill="#1A3C6E" text-anchor="middle">CITYCARE</text>
                    <text x="50" y="84" font-family="'Noto Sans', sans-serif" font-size="7" font-weight="bold" fill="#1A3C6E" text-anchor="middle">सिटीकेयर</text>
                </svg>
                <div class="brand-text">
                    <h1>CityCare</h1>
                    <p>Your City. Your Voice. Our Responsibility.</p>
                </div>
            </div>

            <div class="nav-actions">
                <nav aria-label="Main Navigation">
                    <ul class="nav-links">
                        <li><a href="/index.php"><?php echo t('nav_home'); ?></a></li>
                        
                        <?php if (isset($_SESSION['user_type'])): ?>
                            <?php if ($_SESSION['user_type'] === 'citizen'): ?>
                                <li><a href="/citizen_dashboard.php"><?php echo t('nav_dashboard'); ?></a></li>
                                <li><a href="/submit_complaint.php"><?php echo t('nav_lodge'); ?></a></li>
                                <li><a href="/track_complaint.php"><?php echo t('nav_track'); ?></a></li>
                                <li><a href="/replies.php"><?php echo t('nav_replies'); ?></a></li>
                            <?php elseif ($_SESSION['user_type'] === 'admin'): ?>
                                <li><a href="/admin/dashboard.php"><?php echo t('nav_dashboard'); ?></a></li>
                                <li><a href="/admin/complaints.php">Complaints</a></li>
                                <li><a href="/admin/departments.php">Departments</a></li>
                                <li><a href="/admin/users.php">Users</a></li>
                            <?php elseif ($_SESSION['user_type'] === 'staff'): ?>
                                <li><a href="/staff/dashboard.php">Staff Dashboard</a></li>
                            <?php endif; ?>
                            <li><a href="/logout.php" class="btn btn-danger btn-sm" style="color:white; padding:5px 10px;"><?php echo t('nav_logout'); ?></a></li>
                        <?php else: ?>
                            <li><a href="/track_complaint.php"><?php echo t('nav_track'); ?></a></li>
                            <li><a href="/login.php"><?php echo t('nav_login'); ?></a></li>
                            <li><a href="/register.php"><?php echo t('nav_register'); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </nav>

                <!-- Multilingual Switcher -->
                <div class="lang-switcher">
                    <label for="langSelect" class="no-print" style="display:none;">Language</label>
                    <select id="langSelect" class="no-print">
                        <option value="en" <?php echo $current_lang === 'en' ? 'selected' : ''; ?>>English</option>
                        <option value="gu" <?php echo $current_lang === 'gu' ? 'selected' : ''; ?>>ગુજરાતી</option>
                        <option value="hi" <?php echo $current_lang === 'hi' ? 'selected' : ''; ?>>हिन्दी</option>
                    </select>
                </div>
            </div>
        </div>
    </header>

    <!-- Breadcrumb Trail -->
    <div class="breadcrumb-nav">
        <div class="breadcrumb-container">
            <nav aria-label="Breadcrumb">
                <a href="/index.php"><?php echo t('nav_home'); ?></a>
                <?php
                if (isset($breadcrumbs) && is_array($breadcrumbs)) {
                    foreach ($breadcrumbs as $label => $link) {
                        echo '<span class="separator">/</span>';
                        if (!empty($link)) {
                            echo '<a href="' . htmlspecialchars($link) . '">' . htmlspecialchars($label) . '</a>';
                        } else {
                            echo '<span>' . htmlspecialchars($label) . '</span>';
                        }
                    }
                }
                ?>
            </nav>
        </div>
    </div>

    <!-- Announcement News Ticker -->
    <?php
    // Fetch announcements if we can
    require_once __DIR__ . '/../db/connect.php';
    try {
        $stmt_announce = $pdo->prepare("SELECT content FROM announcements WHERE is_active = 1 ORDER BY id DESC");
        $stmt_announce->execute();
        $announcements = $stmt_announce->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $announcements = ["Welcome to the CityCare Complaint Portal."];
    }
    if (!empty($announcements)):
    ?>
    <div class="ticker-wrap no-print">
        <div class="ticker-title">ANNOUNCEMENTS</div>
        <div class="ticker">
            <?php foreach ($announcements as $announce): ?>
                <span class="ticker-item"><?php echo htmlspecialchars($announce); ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <main id="main-content">
        <!-- Print Header (Hidden on screen) -->
        <div class="print-only">
            <div class="print-header">
                <svg class="print-logo" viewBox="0 0 100 100" width="60" height="60">
                    <circle cx="50" cy="50" r="46" fill="none" stroke="black" stroke-width="3"/>
                    <circle cx="50" cy="50" r="14" fill="none" stroke="black" stroke-width="1.5"/>
                    <path d="M50,36 L50,64 M36,50 L64,50 M40.1,40.1 L59.9,59.9 M40.1,59.9 L59.9,40.1" stroke="black" stroke-width="1"/>
                    <text x="50" y="26" font-family="sans-serif" font-size="8" font-weight="bold" fill="black" text-anchor="middle">CITYCARE</text>
                </svg>
                <div class="print-title">
                    CityCare Digital Grievance Portal - Receipt Document
                </div>
            </div>
            <p style="margin-top:10px; font-size:11px;">Document generated on: <?php echo date('Y-m-d H:i:s'); ?> | System Verification: OFFICIAL RECORD</p>
        </div>
