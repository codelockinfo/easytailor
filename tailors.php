<?php
if (file_exists(__DIR__ . '/config/config.php')) {
    require_once __DIR__ . '/config/config.php';
}
require_once 'config/database.php';
require_once 'models/Company.php';
$database = new Database();
$db = $database->getConnection();
$company = new Company();
$tableExists = false;
try {
    $tableCheck = $db->query("SHOW TABLES LIKE 'companies'");
    $tableExists = ($tableCheck->rowCount() > 0);
} catch (Exception $e) {
    $tableExists = false;
}
if (!$tableExists) {
    echo '<!DOCTYPE html>
    <html><head><title>Setup Required</title></head>
    <body style="font-family: Arial; text-align: center; padding: 50px;">
        <h1>Setup Required</h1>
        <p>The companies table needs to be created.</p>
        <p>Please run the SQL migration: <code>database/setup_companies_for_listing.sql</code></p>
        <p><a href="IMPORT_DATABASE_NOW.html">Click here for setup instructions</a></p>
    </body></html>';
    exit;
}
$cities = array_values(array_filter($company->getUniqueCities() ?? [], function($value) {
    return !empty(trim((string)$value));
}));
$states = array_values(array_filter($company->getUniqueStates() ?? [], function($value) {
    return !empty(trim((string)$value));
}));
$stats = $company->getListingStats();
?>
<?php
require_once 'helpers/SEOHelper.php';

$baseUrl = defined('APP_URL') ? rtrim(APP_URL, '/') : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$canonicalUrl = $baseUrl . '/tailors.php';

$seoOptions = [
    'title' => 'Find Tailor Shops Near You | Browse Professional Tailors | ' . (defined('APP_NAME') ? APP_NAME : 'Tailoring Management System'),
    'description' => 'Find experienced tailor shops near your location. Browse profiles, read reviews, check ratings, and connect with skilled tailors for all your stitching needs. Search by city, state, or specialty.',
    'keywords' => 'find tailor shops, tailor directory, tailor near me, professional tailors, tailoring services, tailor reviews, tailor ratings, custom tailoring',
    'canonical' => $canonicalUrl,
    'og_type' => 'website',
    'structured_data' => [
        "@context" => "https://schema.org",
        "@type" => "ItemList",
        "name" => "Tailor Shops Directory",
        "description" => "Browse professional tailor shops and find the perfect tailor for your needs",
        "url" => $canonicalUrl
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo SEOHelper::generateMetaTags($seoOptions); ?>
    
    <?php
    require_once 'helpers/GA4Helper.php';
    echo GA4Helper::generateBaseCode();
    ?>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="assets/css/style18.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            overflow-x: clip;
            scroll-padding-top: 85px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        body.modal-open {
            overflow: hidden !important;
            height: 100vh !important;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 90px 0 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 767px) {
            .page-header {
                padding: 15px 0 25px;
            }
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .stats-bar {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 14px 16px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 2px 6px;
        }

        .stats-bar .col-3:not(:last-child) .stat-item {
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-number {
            font-size: 1.65rem;
            font-weight: 700;
            line-height: 1.15;
            margin-bottom: 2px;
            display: block;
        }

        .stat-label {
            font-size: 0.85rem;
            line-height: 1.25;
            opacity: 0.9;
            display: block;
        }
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .filter-header h5 {
            margin: 0;
            font-weight: 600;
        }

        .clear-filters {
            color: #667eea;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .clear-filters:hover {
            text-decoration: underline;
            color: #764ba2;
        }

        .filter-active {
            position: relative;
        }

        .filter-active::after {
            content: '';
            position: absolute;
            top: -2px;
            right: -2px;
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            border: 2px solid white;
        }
        .search {
            margin-bottom: 16px;
        }
        .alert-info {
            margin-top: 16px;
        }
        .tailor-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            min-width: 0;
            max-width: 100%;
            width: 100%;
            box-sizing: border-box;
        }

        .tailor-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
            border: 1px solid rgba(102, 126, 234, 0.3);
        }

        .tailor-image {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .tailor-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .verified-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #28a745;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .featured-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: #ffc107;
            color: #333;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .tailor-card-body {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
            box-sizing: border-box;
        }

        .tailor-name {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: #333;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 100%;
        }

        .tailor-owner {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 100%;
        }

        .rating {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 15px;
            min-width: 0;
        }

        .rating-stars {
            color: #ffc107;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .rating-number {
            font-weight: 600;
            color: #333;
            white-space: nowrap;
        }

        .rating-count {
            color: #666;
            font-size: 0.85rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tailor-location {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: flex;
            align-items: flex-start;
            gap: 5px;
            word-break: break-word;
            overflow-wrap: break-word;
            max-width: 100%;
        }

        .tailor-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .specialties {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 15px;
        }

        .specialty-badge {
            background: #f0f0f0;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            color: #666;
        }

        .tailor-info {
            border-top: 1px solid #f0f0f0;
            padding-top: 15px;
            margin-top: auto;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 0.85rem;
            color: #666;
        }

        .info-item i {
            color: #667eea;
            width: 16px;
        }

        .contact-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .contact-buttons .btn {
            flex: 0 0 auto;
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            padding: 0;
        }
        .loading-spinner {
            text-align: center;
            padding: 50px;
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
            border-width: 0.3em;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-state h4 {
            color: #666;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #999;
        }
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 40px;
        }
        .back-to-home {
            margin-bottom: 15px;
        }

        .back-to-home a {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .back-to-home a:hover {
            opacity: 0.8;
        }
        @media (min-width: 769px) {
            #tailors-container .col-lg-4 {
                flex: 0 0 25%;
                max-width: 25%;
            }
            .tailor-card-img {
                height: 170px;
            }
            .tailor-card {
                border-radius: 18px;
                overflow: hidden;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
                border: 1px solid #f1f5f9;
                transition: all 0.25s ease;
            }
            .tailor-card:hover {
                border-color: #818cf8;
                box-shadow: 0 10px 28px rgba(91, 58, 238, 0.12);
            }
            .tailor-card:hover .tailor-name {
                color: #5b3aee;
            }
            .tailor-card-body {
                padding: 16px 18px;
                display: grid;
                grid-template-columns: 1fr auto;
                align-items: center;
                column-gap: 10px;
            }
            .tailor-name {
                grid-column: 1 / -1;
                grid-row: 1;
                font-size: 16px;
                font-weight: 700;
                margin-bottom: 6px;
            }
            .tailor-owner {
                grid-column: 1;
                grid-row: 2;
                font-size: 13px;
                margin-bottom: 4px;
            }
            .tailor-owner i {
                color: #4f46e5;
            }
            .tailor-location i {
                color: #ef4444;
            }
            .rating {
                grid-column: 2;
                grid-row: 2;
                justify-self: end;
                background: #fef9c3;
                color: #b45309;
                padding: 3px 9px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
                margin-bottom: 4px;
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
            .rating-stars i:not(:first-child),
            .rating-stars .far {
                display: none;
            }
            .tailor-location {
                grid-column: 1 / -1;
                grid-row: 3;
                font-size: 13px;
                margin-bottom: 8px;
                display: flex;
                align-items: center;
                gap: 5px;
            }
            .tailor-description,
            .specialties {
                grid-column: 1 / -1;
            }
            .tailor-info {
                display: contents;
            }
            .contact-buttons {
                grid-column: 1 / -1;
                display: flex;
                align-items: center;
                gap: 8px;
                margin-top: 8px;
                padding-top: 12px;
                border-top: 1px solid #f1f5f9;
            }
            .contact-buttons .btn-view-profile {
                margin-right: auto;
                background: #5b3aee;
                color: #fff !important;
                border: none;
                border-radius: 8px;
                padding: 6px 14px;
                font-size: 12.5px;
                font-weight: 600;
                width: auto;
                height: auto;
                display: inline-flex;
                align-items: center;
                transition: all 0.2s ease;
            }
            .contact-buttons .btn-view-profile:hover {
                background: #4c2de0 !important;
                transform: translateY(-1px);
            }
            .contact-buttons .btn-icon:not(.btn-view-profile) {
                width: 32px;
                height: 32px;
                border-radius: 50%;
                padding: 0;
                border: none !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
            }
            .contact-buttons a[href^="tel:"] {
                background: #eef2ff !important;
                color: #4f46e5 !important;
                transition: all 0.2s ease;
            }
            .contact-buttons a[href^="tel:"]:hover {
                background: #4f46e5 !important;
                color: #ffffff !important;
                transform: translateY(-2px);
            }
            .contact-buttons a[href*="wa.me"],
            .contact-buttons a[href*="whatsapp"] {
                background: #ecfdf5 !important;
                color: #16a34a !important;
                transition: all 0.2s ease;
            }
            .contact-buttons a[href*="wa.me"]:hover,
            .contact-buttons a[href*="whatsapp"]:hover {
                background: #16a34a !important;
                color: #ffffff !important;
                transform: translateY(-2px);
            }
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 22px;
                margin-bottom: 6px;
            }

            .page-header p {
                font-size: 14px;
                line-height: 1.4;
                margin-bottom: 0;
            }

            .filter-section {
                padding: 12px;
                margin-bottom: 14px;
            }

            .filter-header {
                margin-bottom: 10px;
            }

            .filter-header h5 {
                font-size: 16px;
            }

            .clear-filters {
                font-size: 12px;
                display: inline-flex;
                align-items: center;
                padding: 5px 10px;
                border-radius: 8px;
                background: #eef2ff;
                border: 1px solid #c7d2fe;
                color: #4f46e5;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none !important;
            }

            .filter-section .search {
                margin-bottom: 8px;
            }

            .filter-section .form-label {
                font-size: 12px;
                margin-bottom: 3px;
            }

            .filter-section .form-control,
            .filter-section .form-select {
                font-size: 12.5px;
                padding: 6px 10px;
            }

            .filter-section .row {
                --bs-gutter-y: 8px;
                --bs-gutter-x: 8px;
            }

            .filter-section .alert {
                font-size: 11.5px;
                padding: 8px 10px;
                margin-top: 10px !important;
                margin-bottom: 0;
            }

            .tailor-card-img {
                height: 120px !important;
            }
            .tailor-card-body {
                padding: 8px 10px !important;
                text-align: left !important;
                display: grid !important;
                grid-template-columns: 1fr auto !important;
                align-items: center !important;
                column-gap: 8px !important;
            }
            .tailor-card-body > :not(.contact-buttons) {
                grid-column: 1 !important;
            }
            .rating, .tailor-location, .specialties, .info-item {
                justify-content: flex-start !important;
            }
            .tailor-name {
                grid-column: 1 / -1 !important;
                grid-row: 1 !important;
                margin-bottom: 4px !important;
                font-size: 14px !important;
            }
            .tailor-owner {
                grid-column: 1 / -1 !important;
                grid-row: 2 !important;
                margin-bottom: 4px !important;
                font-size: 12px !important;
            }
            .tailor-location {
                grid-column: 1 / -1 !important;
                grid-row: 3 !important;
                display: flex !important;
                align-items: center !important;
                gap: 5px !important;
                margin-bottom: 4px !important;
                font-size: 12px !important;
            }
            .tailor-owner i {
                color: #4f46e5;
            }
            .tailor-location i {
                color: #ef4444;
            }
            .rating {
                grid-column: 1 !important;
                grid-row: 4 !important;
                align-self: center !important;
                margin-bottom: 0 !important;
                font-size: 12px !important;
            }
            .tailor-info {
                display: contents !important;
            }
            .contact-buttons {
                grid-column: 2 !important;
                grid-row: 4 !important;
                display: flex !important;
                flex-direction: row !important;
                justify-content: flex-end !important;
                align-items: center !important;
                align-self: center !important;
                gap: 4px !important;
                margin-top: 0 !important;
                padding-top: 0 !important;
                border-top: none !important;
            }
            .contact-buttons a,
            .contact-buttons button {
                width: 26px !important;
                height: 26px !important;
                min-width: 26px !important;
                padding: 0 !important;
                font-size: 14px !important;
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
            }
            .contact-buttons .btn-whatsapp,
            .contact-buttons a[href*="wa.me"],
            .contact-buttons a[href*="whatsapp"] {
                color: #16a34a !important;
            }
            .contact-buttons a[href^="tel:"]:hover,
            .contact-buttons a[href^="tel:"]:active {
                background: #4f46e5 !important;
                color: #ffffff !important;
                border-radius: 50% !important;
            }
            .contact-buttons a[href*="wa.me"]:hover,
            .contact-buttons a[href*="wa.me"]:active,
            .contact-buttons a[href*="whatsapp"]:hover,
            .contact-buttons a[href*="whatsapp"]:active {
                background: #16a34a !important;
                color: #ffffff !important;
                border-radius: 50% !important;
            }
            .page-header {
                padding: 14px 0 18px;
                margin-bottom: 18px;
            }
            .back-to-home {
                margin-bottom: 10px;
                font-size: 0.88rem;
            }
            .stats-bar {
                margin-top: 12px;
                padding: 10px 4px;
                border-radius: 10px;
            }
            .stat-item {
                padding: 2px 3px;
            }
            .stat-number {
                font-size: 1.15rem;
                margin-bottom: 2px;
            }
            .stat-label {
                font-size: 0.68rem;
                line-height: 1.2;
            }
        }
        @media (max-width: 576px) {
            .modal-title {
                font-size: 24px;
            }
            .tailorModalName {
                font-size: 24px;
            }
            .mb-3 {
                font-size: 18px;
            }  
        }
        @media (max-width: 320px) {
            .filter-header {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
                margin-bottom: 10px;
            }
        }
        #tailorDetailModal .modal-body {
            padding: 18px 25px;
        }
        .pagination .page-link {
            color: var(--primary-color);
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .pagination .page-link:hover {
            background-color: #f8f9fa;
            color: var(--primary-color);
        }

        .pagination .page-item.disabled .page-link {
            color: #6c757d;
        }

        #tailorModalContact .btn {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        #tailorModalContact .btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        @media (min-width: 768px) {
            .modal-dialog {
                width: 100% !important;
                max-width: 700px !important;
            }
        }

        /* Exact card styles matching index.php */
        .tailor-slider-card {
            position: relative;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.12), 0 4px 12px -2px rgba(15, 23, 42, 0.06);
            transition: transform 0.42s cubic-bezier(0.2, 0.8, 0.2, 1),
                        box-shadow 0.4s ease,
                        border-color 0.4s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            cursor: pointer;
            outline: none !important;
            -webkit-tap-highlight-color: transparent;
        }
        .tailor-slider-card:hover,
        .tailor-slider-card:focus-within {
            transform: translateY(-6px);
            border-color: #818cf8 !important;
            box-shadow: 0 25px 50px -12px rgba(79, 70, 229, 0.28), 0 12px 24px -6px rgba(15, 23, 42, 0.12) !important;
        }
        .tailor-slider-image {
            position: relative;
            height: 165px;
            background: #f1f5f9;
            overflow: hidden;
            flex-shrink: 0;
        }
        .tailor-slider-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1);
        }
        .tailor-slider-card:hover .tailor-slider-image img {
            transform: scale(1.06);
        }
        .tailor-slider-image::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.45) 0%, rgba(15, 23, 42, 0.08) 40%, transparent 70%);
            pointer-events: none;
            z-index: 2;
        }
        .tailor-card-badges {
            position: absolute;
            top: 12px;
            left: 12px;
            right: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 3;
        }
        .tailor-slider-body {
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .tailor-card-name-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
            min-height: 26px;
        }
        .tailor-slider-name {
            font-size: 15.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1;
            min-width: 0;
        }
        .tailor-slider-name a {
            color: #0f172a;
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .tailor-slider-card:hover .tailor-slider-name a {
            color: #4f46e5;
        }
        .badge-verified-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff;
            padding: 2.5px 8px;
            border-radius: 20px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25);
            flex-shrink: 0;
            white-space: nowrap;
        }
        .tailor-card-owner-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
            min-height: 24px;
        }
        .tailor-slider-owner {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1;
            min-width: 0;
        }
        .tailor-slider-owner i {
            color: #818cf8;
        }
        .tailor-rating-pill {
            display: inline-flex;
            align-items: center;
            gap: 3.5px;
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
            padding: 2px 7px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .tailor-rating-pill i {
            color: #f59e0b;
            font-size: 10px;
        }
        .tailor-rating-pill small {
            color: #92400e;
            font-size: 10.5px;
            font-weight: 500;
        }
        .tailor-slider-location {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .tailor-slider-location i {
            color: #ef4444;
            flex-shrink: 0;
        }
        .tailor-slider-specialties {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: auto;
            margin-bottom: 12px;
            min-height: 24px;
        }
        .specialty-tag {
            background: #f1f5f9;
            color: #4338ca;
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .tailor-slider-footer {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .btn-card-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #ffffff !important;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
            padding: 7px 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 2px 6px rgba(79, 70, 229, 0.2);
        }
        .btn-card-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(79, 70, 229, 0.35);
            color: #ffffff !important;
        }
        .btn-card-primary i {
            font-size: 10px;
            transition: transform 0.2s ease;
        }
        .btn-card-primary:hover .fa-arrow-right {
            transform: translateX(3px);
        }
        .tailor-quick-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-action-icon {
            width: 33px;
            height: 33px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12.5px;
            padding: 0;
            text-decoration: none;
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 1px solid transparent;
        }
        .btn-action-icon.btn-call {
            background: #eff6ff;
            color: #2563eb;
            border-color: #dbeafe;
        }
        .btn-action-icon.btn-call:hover {
            background: #2563eb;
            color: #ffffff !important;
            border-color: #2563eb;
            transform: translateY(-2px) scale(1.08);
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        }
        .btn-action-icon.btn-whatsapp {
            background: #f0fdf4;
            color: #16a34a;
            border-color: #bbf7d0;
        }
        .btn-action-icon.btn-whatsapp:hover {
            background: #16a34a;
            color: #ffffff !important;
            border-color: #16a34a;
            transform: translateY(-2px) scale(1.08);
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.3);
        }
    </style>
</head>
<body>
    <?php require_once 'includes/nav.php'; ?>
    
    <div>
    <div class="page-header">
        <div class="container">
            <div class="back-to-home">
                <a href="./">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
            
            <h1>Find Tailor Shops Near You</h1>
            <p>Connect with professional tailor shops in your area for all your stitching needs</p>
            
            <div class="stats-bar">
                <div class="row g-0">
                    <div class="col-3">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['active']; ?></span>
                            <span class="stat-label">Active Shops</span>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats['verified']; ?></span>
                            <span class="stat-label">Verified</span>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($stats['avg_rating'], 1); ?></span>
                            <span class="stat-label">Avg Rating</span>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo count($cities); ?></span>
                            <span class="stat-label">Cities</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="filter-section">
            <div class="filter-header">
                <h5><i class="fas fa-filter me-2"></i>Filter Tailor Shops</h5>
                <span class="clear-filters" onclick="clearFilters()">
                    <i class="fas fa-times-circle me-1"></i>Clear Filters
                </span>
            </div>
            <div class="search">
                <label class="form-label">Search <small class="text-muted">(auto-filters as you type)</small></label>
                <input type="text" class="form-control" id="keyword" placeholder="Shop name, city, specialty...">
            </div>

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">City</label>
                    <select class="form-select" id="city">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?php echo htmlspecialchars($city); ?>"><?php echo htmlspecialchars($city); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">State</label>
                    <select class="form-select" id="state">
                        <option value="">All States</option>
                        <?php foreach ($states as $state): ?>
                            <option value="<?php echo htmlspecialchars($state); ?>"><?php echo htmlspecialchars($state); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Min Rating</label>
                    <select class="form-select" id="min_rating">
                        <option value="">Any</option>
                        <option value="4.5">4.5+</option>
                        <option value="4.0">4.0+</option>
                        <option value="3.5">3.5+</option>
                        <option value="3.0">3.0+</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sort By <small class="text-muted">(auto-sorts)</small></label>
                    <select class="form-select" id="sort">
                        <option value="newest" selected>Newest</option>
                        <option value="rating">Highest Rating</option>
                        <option value="reviews">Most Reviews</option>
                        <option value="experience">Most Experienced</option>
                        <option value="name">Name (A-Z)</option>
                    </select>
                </div>
            </div>
                    <div class="alert alert-info mb-0 py-2 px-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>Filters apply automatically as you change selections</small>
                    </div>
        </div>
        <div id="resultsSection">
            <div class="loading-spinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
        <div class="pagination-wrapper 000" id="paginationWrapper"></div>
    </div>
    <div class="modal fade" id="tailorDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tailorModalTitle">Tailor Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="tailorModalLoading" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-3 text-muted">Loading details...</p>
                    </div>
                    <div id="tailorModalError" class="alert alert-danger d-none"></div>
                    <div id="tailorModalContent" class="d-none">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <img src="uploads/logos/default-shop.jpg" alt="Tailor" id="tailorModalImage" class="img-fluid rounded shadow-sm">
                                <div class="mt-3">
                                    <div id="tailorModalRating"></div>
                                    <div id="tailorModalStats" class="mt-2 small text-muted"></div>
                                    <div id="tailorRatingBreakdown" class="mt-3"></div>
                                    <div id="tailorModalLocation" class="mt-3 small"></div>
                                    <div id="tailorModalContact" class="mt-3 d-flex gap-2 "></div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <h3 id="tailorModalName"></h3>
                                <p id="tailorModalOwner" class="text-muted"></p>
                                <p id="tailorModalDescription"></p>
                                <div id="tailorModalSpecialties"></div>
                                <div id="tailorModalWorkingHours"></div>
                                <hr>
                                <h5 class="mb-3">Recent Reviews</h5>
                                <div id="tailorReviewsContainer" class="mb-4"></div>
                                <hr>
                                <h5 class="mb-3">Share Your Experience</h5>
                                <form id="tailorReviewForm" enctype="multipart/form-data" novalidate>
                                    <input type="hidden" name="company_id" value="">
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label">Your Name *</label>
                                            <input type="text" name="reviewer_name" class="form-control" required>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label">Email (optional)</label>
                                            <input type="email" name="reviewer_email" class="form-control">
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                    <label class="form-label">Rating *</label>
                                    <div class="star-rating-input" id="tailorRatingInput">
                                        <input type="radio" id="tailorRating5" name="rating" value="5" checked>
                                        <label for="tailorRating5" title="Excellent"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="tailorRating4" name="rating" value="4">
                                        <label for="tailorRating4" title="Very good"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="tailorRating3" name="rating" value="3">
                                        <label for="tailorRating3" title="Good"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="tailorRating2" name="rating" value="2">
                                        <label for="tailorRating2" title="Fair"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="tailorRating1" name="rating" value="1">
                                        <label for="tailorRating1" title="Poor"><i class="fas fa-star"></i></label>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Review</label>
                                    <textarea name="review_text" class="form-control" rows="3" placeholder="Share details about your experience (optional)"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Upload Image (optional)</label>
                                    <input type="file" name="review_image" class="form-control" accept="image/*">
                                    <div class="form-text">Maximum size 3MB.</div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div id="tailorReviewMessage" class="small text-muted"></div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-1"></i>Submit Review
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/tailor-modal.js"></script>
    
    <script>
        let currentPage = 1;
        const perPage = 12;
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const initialKeyword = urlParams.get('keyword') || urlParams.get('search') || urlParams.get('q') || urlParams.get('cat') || '';
            const initialCity = urlParams.get('city') || '';
            const initialState = urlParams.get('state') || '';
            const initialSort = urlParams.get('sort') || 'newest';
            const initialRating = urlParams.get('min_rating') || '';

            if (initialKeyword && document.getElementById('keyword')) {
                document.getElementById('keyword').value = initialKeyword;
            }
            if (initialCity && document.getElementById('city')) {
                document.getElementById('city').value = initialCity;
            }
            if (initialState && document.getElementById('state')) {
                document.getElementById('state').value = initialState;
            }
            if (initialSort && document.getElementById('sort')) {
                document.getElementById('sort').value = initialSort;
            }
            if (initialRating && document.getElementById('min_rating')) {
                document.getElementById('min_rating').value = initialRating;
            }

            loadTailors();
            let searchTimeout;
            document.getElementById('keyword').addEventListener('input', function(e) {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    applyFilters();
                }, 500);
            });
            document.getElementById('keyword').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    clearTimeout(searchTimeout);
                    applyFilters();
                }
            });
            
            document.getElementById('city').addEventListener('change', function() {
                applyFilters();
            });
            
            document.getElementById('state').addEventListener('change', function() {
                applyFilters();
            });
            document.getElementById('min_rating').addEventListener('change', function() {
                applyFilters();
            });
            document.getElementById('sort').addEventListener('change', function() {
                applyFilters();
            });
        });

        function applyFilters() {
            currentPage = 1;
            loadTailors();
        }

        function clearFilters() {
            document.getElementById('keyword').value = '';
            document.getElementById('city').value = '';
            document.getElementById('state').value = '';
            document.getElementById('min_rating').value = '';
            document.getElementById('sort').value = 'newest';
            currentPage = 1;
            loadTailors();
        }

        function loadTailors(page = 1) {
            currentPage = page;
            const offset = (page - 1) * perPage;
            
            const params = new URLSearchParams({
                keyword: document.getElementById('keyword').value,
                city: document.getElementById('city').value,
                state: document.getElementById('state').value,
                min_rating: document.getElementById('min_rating').value,
                sort: document.getElementById('sort').value,
                limit: perPage,
                offset: offset
            });
            document.getElementById('resultsSection').innerHTML = `
                <div class="loading-spinner">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading shops...</p>
                </div>
            `;
            fetch('ajax/filter_tailors.php?' + params)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Server error');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        displayTailors(data.data);
                        displayPagination(data.pagination);
                    } else {
                        let errorMsg = data.message || 'Failed to load shops';
                        if (data.error_details) {
                            errorMsg += '<br><small>' + data.error_details + '</small>';
                        }
                        showError(errorMsg);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Unable to load shops. Please check if the database is set up correctly.');
                });
        }

        function formatTailorLocation(tailor) {
            if (!tailor) return '';
            let rawAddr = (tailor.address || '').replace(/[\r\n]+/g, ', ').trim();
            let parts = [];
            if (rawAddr) parts.push(rawAddr);
            if (tailor.city && !rawAddr.toLowerCase().includes(tailor.city.toLowerCase())) {
                parts.push(tailor.city);
            }
            if (tailor.state && !rawAddr.toLowerCase().includes(tailor.state.toLowerCase())) {
                parts.push(tailor.state);
            }
            if (tailor.postal_code && !rawAddr.includes(tailor.postal_code)) {
                parts.push(tailor.postal_code);
            }
            return parts.join(', ').replace(/\s*,\s*,+/g, ', ').replace(/\s+/g, ' ').trim();
        }

        function displayTailors(tailors) {
            const resultsSection = document.getElementById('resultsSection');
            
            if (tailors.length === 0) {
                resultsSection.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h4>No Tailors Found</h4>
                        <p>Try adjusting your filters to find more results</p>
                    </div>
                `;
                return;
            }

            let html = '<div class="row g-4">';
            
            tailors.forEach(tailor => {
                const specialties = (tailor.specialties || []).slice(0, 2);
                const rating = tailor.rating ? parseFloat(tailor.rating).toFixed(1) : '5.0';
                const reviewCount = tailor.total_reviews || 0;
                const displayLocation = [tailor.city, tailor.state].filter(Boolean).join(', ') || formatTailorLocation(tailor);
                const fullAddress = formatTailorLocation(tailor);
                const shopName = tailor.shop_name || 'Tailor Shop';
                const ownerName = tailor.owner_name || '';

                html += `
                    <div class="col-md-6 col-lg-4">
                        <div class="tailor-slider-card" data-tailor-id="${tailor.id}" role="button" tabindex="0" onclick="if (!event.target.closest('a, button')) window.location.href='tailor.php?id=${tailor.id}';">
                            <div class="tailor-slider-image">
                                <img src="${tailor.shop_image}" alt="${shopName}" onerror="this.onerror=null; this.src='uploads/logos/default-shop.jpg';">
                                <div class="tailor-card-badges">
                                    ${tailor.is_featured ? '<span class="featured-badge"><i class="fas fa-crown me-1"></i>Featured</span>' : ''}
                                </div>
                            </div>
                            <div class="tailor-slider-body">
                                <div class="tailor-card-name-row">
                                    <h4 class="tailor-slider-name" title="${shopName}">
                                        <a href="tailor.php?id=${tailor.id}">${shopName}</a>
                                    </h4>
                                    ${tailor.is_verified ? '<span class="badge-verified-pill"><i class="fas fa-check-circle"></i> Verified</span>' : ''}
                                </div>
                                <div class="tailor-card-owner-row">
                                    <p class="tailor-slider-owner" title="${ownerName}">
                                        <i class="fas fa-user-tie me-1"></i>${ownerName}
                                    </p>
                                    <div class="tailor-rating-pill" title="${rating} out of 5 (${reviewCount} reviews)">
                                        <i class="fas fa-star"></i>
                                        <span>${rating}</span>
                                        <small>(${reviewCount})</small>
                                    </div>
                                </div>
                                <p class="tailor-slider-location" title="${fullAddress}">
                                    <i class="fas fa-map-marker-alt me-1 text-danger"></i>${displayLocation}
                                </p>
                                ${specialties.length > 0 ? `
                                <div class="tailor-slider-specialties">
                                    ${specialties.map(s => `<span class="specialty-tag">${s}</span>`).join('')}
                                </div>
                                ` : ''}
                                <div class="tailor-slider-footer">
                                    <a href="tailor.php?id=${tailor.id}" class="btn-card-primary no-tailor-modal">
                                        <i class="fas fa-eye"></i>
                                        <span>View Profile</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <div class="tailor-quick-actions">
                                        ${tailor.phone ? `
                                        <a href="tel:${tailor.phone}" class="btn-action-icon btn-call no-tailor-modal" title="Call ${shopName}" aria-label="Call">
                                            <i class="fas fa-phone"></i>
                                        </a>
                                        ` : ''}
                                        ${tailor.whatsapp ? `
                                        <a href="https://wa.me/${tailor.whatsapp.replace(/[^0-9]/g, '')}" target="_blank" class="btn-action-icon btn-whatsapp no-tailor-modal" title="WhatsApp" aria-label="WhatsApp">
                                            <i class="fab fa-whatsapp"></i>
                                        </a>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            resultsSection.innerHTML = html;
        }

        function generateStars(rating) {
            const fullStars = Math.floor(rating);
            const halfStar = rating % 1 >= 0.5;
            const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
            
            let stars = '';
            for (let i = 0; i < fullStars; i++) {
                stars += '<i class="fas fa-star"></i>';
            }
            if (halfStar) {
                stars += '<i class="fas fa-star-half-alt"></i>';
            }
            for (let i = 0; i < emptyStars; i++) {
                stars += '<i class="far fa-star"></i>';
            }
            
            return stars;
        }

        function displayPagination(pagination) {
            const wrapper = document.getElementById('paginationWrapper');
            
            if (pagination.total_pages <= 1) {
                wrapper.innerHTML = '';
                return;
            }

            let html = '<nav><ul class="pagination">';
            
            html += `
                <li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="loadTailors(${pagination.current_page - 1}); return false;">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
            `;
            const maxPages = 5;
            let startPage = Math.max(1, pagination.current_page - Math.floor(maxPages / 2));
            let endPage = Math.min(pagination.total_pages, startPage + maxPages - 1);
            
            if (endPage - startPage < maxPages - 1) {
                startPage = Math.max(1, endPage - maxPages + 1);
            }
            
            for (let i = startPage; i <= endPage; i++) {
                html += `
                    <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="loadTailors(${i}); return false;">${i}</a>
                    </li>
                `;
            }
            html += `
                <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="loadTailors(${pagination.current_page + 1}); return false;">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            `;
            
            html += '</ul></nav>';
            wrapper.innerHTML = html;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function showError(message) {
            document.getElementById('resultsSection').innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle text-danger"></i>
                    <h4>Setup Required</h4>
                    <div style="margin: 20px 0; padding: 20px; background: #fff3cd; border-radius: 10px; text-align: left;">
                        ${message}
                    </div>
                    <p><strong>You need to import the SQL file:</strong></p>
                    <p><code>database/setup_companies_for_listing.sql</code></p>
                    <a href="IMPORT_COMPANIES_NOW.html" class="btn btn-success mt-3">
                        <i class="fas fa-download me-2"></i>Setup Instructions
                    </a>
                    <button class="btn btn-primary mt-3" onclick="loadTailors()">
                        <i class="fas fa-sync me-2"></i>Try Again
                    </button>
                </div>
            `;
        }
        <?php
        require_once 'helpers/GA4Helper.php';
        $pageTitle = 'Find Tailor Shops Near You | Browse Professional Tailors';
        $pageLocation = $baseUrl . '/tailors.php';
        $pageViewCode = GA4Helper::trackPageView($pageTitle, $pageLocation);
        ?>
        (function() {
            var attempts = 0;
            var maxAttempts = 50;
            
            function firePageView() {
                if (typeof gtag !== 'undefined' && typeof window.dataLayer !== 'undefined') {
                    try {
                        <?php echo $pageViewCode; ?>
                    } catch (e) {
                        console.error('GA4 page_view tracking error:', e);
                    }
                } else {
                    attempts++;
                    if (attempts < maxAttempts) {
                        setTimeout(firePageView, 100);
                    } else {
                        console.warn('GA4 not loaded after 5 seconds, page_view event may be lost');
                    }
                }
            }
            firePageView();
        })();
    </script>
    <?php require_once 'includes/footer.php'; ?>
    <?php require_once 'includes/whatsapp-button.php'; ?>
<script src="assets/js/script2.js"></script>
<?php require_once 'includes/go-to-top-button.php'; ?>
</body>
</html>