<?php
// Start the session
session_start();

// Include database connection
include('db.php');

// Check if product slug or id is set
if (!isset($_GET['slug'])) {
    if (isset($_GET['id'])) {
        // Fetch product by ID to get the slug, then redirect to slug URL
        $id = (int)$_GET['id'];
        $stmt = $connection->prepare("SELECT slug FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $product = $result->fetch_assoc();
            header("Location: product.php?slug=" . urlencode($product['slug']));
            exit();
        }
    }
    header("Location: index.php");
    exit();
}

$product_slug = trim($_GET['slug']);

// Fetch product details using slug
$product_query = "SELECT * FROM products WHERE slug = ?";
$stmt = $connection->prepare($product_query);
$stmt->bind_param("s", $product_slug);
$stmt->execute();
$product_result = $stmt->get_result();

if ($product_result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$product = $product_result->fetch_assoc();
$product_id = $product['id'];

// Determine stock status
$stock_status = 'in_stock';
$stock_badge = '';

if ($product['units_available'] <= 0) {
    $stock_status = 'out_of_stock';
    $stock_badge = '<span class="stock-status stock-out-of-stock"><i class="fas fa-times-circle"></i> Out of Stock</span>';
} elseif ($product['units_available'] <= 10) {
    $stock_status = 'low_stock';
    $stock_badge = '<span class="stock-status stock-low-stock"><i class="fas fa-exclamation-triangle"></i> Low Stock: ' . $product['units_available'] . ' left</span>';
} else {
    $stock_badge = '<span class="stock-status stock-in-stock"><i class="fas fa-check-circle"></i> In Stock</span>';
}

// Process colors and sizes
$colors = array_filter(explode(',', $product['available_colors']));
$sizes = array_filter(explode(',', $product['available_sizes']));

// Process secondary images
$secondary_images = json_decode($product['secondary_image'] ?? '[]', true) ?: [];

// Fetch related products (same category)
$related_query = "SELECT * FROM products WHERE category = ? AND id != ? ORDER BY RAND() LIMIT 6";
$stmt = $connection->prepare($related_query);
$stmt->bind_param("si", $product['category'], $product_id);
$stmt->execute();
$related_result = $stmt->get_result();

// Include header
include('header.php');

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en" data-theme="system">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Royals</title>
    <meta name="description" content="<?php echo htmlspecialchars($product['description']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($product['name']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($product['description']); ?>">
    <meta property="og:image" content="https://brandx.co.ke/uploads/<?php echo htmlspecialchars($product['image']); ?>">
    <meta property="og:url" content="https://brandx.co.ke/product.php?slug=<?php echo htmlspecialchars($product['slug']); ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Exo:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <style>
        :root {
            --product-accent: #00d2ff;
            --product-danger: #ff4757;
            --product-success: #2ed573;
            --product-warning: #ffa502;
            --product-light: #f8f9fa;
            --product-dark: #212529;
            --product-shadow: 0 15px 30px rgba(0,0,0,0.1);
            --transition-speed: 0.3s;
        }
html, body {
    width: 100%;
    overflow-x: hidden;
     font-family: 'Exo', sans-serif;
    position: relative;
}

/* Add this to ensure images scale properly */
img {
    max-width: 100%;
    height: auto;
}

/* For your main containers */
.main-product-container, 
.product-layout, 
.product-grid {
    width: 100%;
    box-sizing: border-box;
}

/* Specifically for your product gallery */
.product-gallery {
    width: 100%;
    max-width: 500px; /* Adjust as needed */
    margin: 0 auto;
}

/* For your meta sections */
.meta-section {
    width: 100%;
    max-width: 415px; /* Instead of fixed width */
    margin: 0 auto;
}

        /* Base Styles */
        body {
            background-color: var(--background);
            color: var(--text);
            font-family: 'Exo', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        /* Header spacing fix for product page */
        body {
            padding-top: 70px; /* Default padding */
        }

        @media (max-width: 768px) {
            body {
                padding-top: 60px; /* Increased padding for mobile */
            }
            .meta-section {
    width: 100%;
    max-width: 380px; /* Instead of fixed width */
    margin: 0 auto;
}
        }

        /* Main Container */
        .main-product-container {
            max-width: 1600px;
            margin: 2rem auto;
            padding: 0 1rem;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Product Layout */
        .product-layout {
            display: flex;
            flex-direction: column;
            width: 100%;
        }

        .product-grid {
            display: grid;
            grid-template-columns: 500px 1fr 500px;
            gap: 2rem;
            margin-bottom: 3rem;
            align-items: start;
        }

        /* Product Gallery */
        .product-gallery {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            height: 500px;
        }

        .main-image-container {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            box-shadow: var(--product-shadow);
            aspect-ratio: 1/1;
            background-color: var(--card-bg);
        }

        .main-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-speed) ease;
        }

        /* Sliding wrapper for smooth transitions */
        .image-slide-wrapper {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform 350ms ease;
        }

        .slide-image {
            flex: 0 0 100%;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Image navigation arrows */
        .image-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background-color: transparent;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            font-size: 2.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 5;
        }

        .image-nav-btn:hover {
            background-color: rgba(0, 210, 255, 0.8);
            transform: translateY(-50%) scale(1.1);
        }


        .prev-btn {
            left: 15px;
        }

        .next-btn {
            right: 15px;
            color: #0d8ae9;

        }

        @media (max-width: 600px) {
            .image-nav-btn {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            .prev-btn {
                left: 10px;
            }
            .next-btn {
                right: 10px;
            }
        }

        .thumbnail-container {
            display: flex;
            gap: 1rem;
            overflow-x: auto;
            padding: 0.5rem 0;
        }

        .thumbnail {
            width: 100%;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            border: 2px solid transparent;
            background-color: var(--card-bg);
        }

        .thumbnail:hover, .thumbnail.active {
            border-color: var(--product-accent);
            transform: scale(1.05);
        }

        /* Product Details */
        .product-details {
            padding: 2rem;
            background-color: var(--card-bg);
            border-radius: 12px;
            box-shadow: var(--product-shadow);
            display: flex;
            flex-direction: column;
        }
        
        /* Size Guide Column (Desktop) */
        .size-guide-column {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            position: sticky;
            top: 90px;
            align-self: stretch;
            height: fit-content;
            min-height: 600px;
        }
        
        .size-guide-column h3 {
            font-size: 0.8rem;
            color: var(--product-accent);
            margin: 0;
            padding: 0.3rem 0;
            text-align: center;
        }
        
        .size-guide-column img {
            width: 500px;
            height: 460px;
            object-fit: cover;
            object-position: center;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        /* Mobile Size Guide Button */
        .size-guide-mobile-btn {
            background: none;
            color: white;
            text-decoration: underline;
            border: none;
            font-size: 1.2rem;
            display: none;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            align-self: flex-end;
            margin-bottom: 0.5rem;
        }
        
        .size-guide-mobile-btn:active {
            transform: scale(0.95);
        }
        
        .size-guide-mobile-btn i {
            margin-right: 0.5rem;
        }
        
        /* Size Guide Modal */
        .size-guide-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.85);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        
        .size-guide-modal.active {
            display: flex;
        }
        
        .size-guide-modal-content {
            position: relative;
            max-width: 90%;
            max-height: 90%;
            background: var(--card-bg);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .size-guide-modal-close {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--product-accent);
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
        }
        
        .size-guide-modal-content img {
            width: 100%;
            height: auto;
            display: block;
            border-radius: 8px;
        }

        .product-header {
            position: relative;
        }

        .product-title {
            font-size: 0.75rem;
            font-family: 'Poppins', 'Montserrat', sans-serif;
            font-weight: 300;
            margin-bottom: 0.5rem;
            color: var(--product-accent);
            display: block;
            text-align: center;
        }

        .details-toggle {
            background: none;
            border: none;
            color: #f60f0f;
            cursor: pointer;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0;
            font-weight: bold;
        }

        .details-toggle i {
            transition: transform 0.3s ease;
        }

        .details-toggle.active i {
            transform: rotate(180deg);
        }

        .shipping-toggle {
            background: none;
            border: none;
            color: var(--product-accent);
            cursor: pointer;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0;
        }

        .shipping-toggle i {
            transition: transform 0.3s ease;
        }

        .shipping-toggle.active i {
            transform: rotate(180deg);
        }

        .return-toggle {
            background: none;
            border: none;
            color: var(--product-accent);
            cursor: pointer;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0;
        }

        .return-toggle i {
            transition: transform 0.3s ease;
        }

        .return-toggle.active i {
            transform: rotate(180deg);
        }

        .banner {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }

        .banner ul {
            list-style: none;
            display: flex;
            flex-direction: row;
            gap: 10px;
        }

        .banner li {
            margin-bottom: 15px;
            padding-bottom: 10px;
        }

        .banner a {
            display: block;
            padding: 8px 0;
            color: var(--text);
            font-weight: 500;
            transition: color 0.3s;
            text-decoration: none;
            font-size: 1.0rem;
        }

        .banner a:hover {
            color: var(--accent);
        }

        .product-category {
            display: inline-block;
            background-color: rgba(0, 210, 255, 0.1);
            color: var(--product-accent);
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }

        .title-product {
            color: var(--product-accent);
            font-size: 1.8rem;
        }

        .title-product-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .title-product-header .inline-close-btn {
            background: none;
            border: none;
            color: var(--product-accent);
            font-size: 1.3rem;
            cursor: pointer;
            line-height: 1;
            padding: 0 4px;
            opacity: 0.75;
            transition: opacity 0.2s, transform 0.2s;
        }

        .title-product-header .inline-close-btn:hover {
            opacity: 1;
            transform: scale(1.2);
        }

        .product-price {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--product-accent);
            margin-bottom: 1rem;
        }

        .product-description {
            color: var(--text-secondary);
            line-height: 1.7;
            margin-bottom: 2rem;
        }

        .product-description-panel {
            max-height: 0;
            overflow: hidden;
            padding: 0;
            scroll-margin-top: 90px;
            transition: max-height 0.5s ease, padding 0.3s ease;
        }

        .product-description-panel.active {
            max-height: 1000px;
            padding: 0 0 1rem;
        }

        .details-toggle2 {
            background: none;
            color: var(--product-accent);
            cursor: pointer;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            width:100%;
            gap: 0.5rem;
            padding: 0;
        }

        .close-btn {
            background: none;
            color: var(--product-accent);
            border-color: var(--product-accent);
        }

        .price-stock {
            display: flex;
            gap: 15px;
            align-items: center;
            justify-content: center;
        }

        .details-toggle2 i {
            transition: transform 0.3s ease;
        }

        .details-toggle2.active i {
            transform: rotate(180deg);
        }

        .product-actions {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .product-actions.hidden {
            display: none;
        }

        /* Custom Selectors */
        .custom-select {
            position: relative;
            margin-bottom: 0.5rem;
        }

        .select-header {
            padding: 0.8rem 1rem;
            border-radius: 8px;
            
            border: 1px solid var(--border-color);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .select-header i {
            transition: transform 0.3s ease;
        }

        .custom-select.select-open .select-header i {
            transform: rotate(180deg);
        }

        /* Make size selector box visibly selected once a size is chosen */
        #sizeSelect.has-selection .select-header {
            border-color: var(--product-accent);
            background-color: rgba(0, 210, 255, 0.1);
            box-shadow: 0 0 0 2px rgba(0, 210, 255, 0.15);
        }
        
        /* Make color selector box visibly selected once a color is chosen */
        #colorSelect.has-selection .select-header {
            border-color: var(--product-accent);
            background-color: rgba(0, 210, 255, 0.1);
            box-shadow: 0 0 0 2px rgba(0, 210, 255, 0.15);
        }

        .select-options {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            max-height: 0;
            overflow-y: auto;
            z-index: 10;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: max-height 0.5s ease, opacity 0.3s ease, visibility 0.3s ease;
        }

        .select-option {
            padding: 0.8rem 1rem;
            cursor: pointer;
            transition: background-color var(--transition-speed);
        }

        .select-option:hover {
            background-color: rgba(0, 210, 255, 0.1);
        }

        .select-option.active {
            background-color: var(--product-accent);
            color: white;
        }

        .select-open .select-options {
            max-height: 200px;
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        /* Quantity Control */
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
        }

        .quantity-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background-color: var(--product-accent);
            color: white;
            font-size: 1.1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .quantity-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 0 10px rgba(0,210,255,0.5);
        }

        .quantity-value {
            min-width: 30px;
            text-align: center;
            font-weight: 600;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        /* home-button styling removed; use btn-secondary for home link */
        /* .home-button rules were removed to let the link use existing button styles */


        .btn {
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            flex: 1;
            min-width: 200px;
        }

        .btn-primary {
            background: linear-gradient(45deg, var(--product-accent), #3a7bd5);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,210,255,0.3);
        }

        .btn-secondary {
            background-color: transparent;
            border: 2px solid var(--product-accent);
            color: var(--product-accent);
        }

        .btn-secondary:hover {
            background-color: rgba(0, 210, 255, 0.1);
            transform: translateY(-3px);
        }

        .btn-whatsapp {
            background-color: #25D366;
            color: white;
            border: none;
        }

        .btn-whatsapp:hover {
            background-color: #128C7E;
            transform: translateY(-3px);
        }

        /* Product Meta Information */
        .product-meta-container {
            display: flex;
            flex-direction: row;
            gap: 2rem;
            font-size: 13px;
            width: 100%;
        }

        .meta-section {
            border: 2px solid var(--product-accent);border: 2px solid rgba(0, 210, 255, 0.3);
            border-radius: 12px;
            width: 415px;
            padding: 2rem;
            background-color: transparent;
            box-shadow: none;
        }

        .meta-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .meta-content {
            color: var(--text-secondary);
            line-height: 1.7;
        }

        /* Social Share */
        .social-share {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            align-items: center;
        }

        .social-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all var(--transition-speed) ease;
        }

        .social-icon:hover {
            transform: translateY(-3px);
        }

        .facebook { background-color: #3b5998; }
        .twitter { background-color: #1da1f2; }
        .instagram { background-color: #e1306c; }
        .whatsapp { background-color: #25D366; }

        /* Zoom Button */
        .zoom-btn {
            position: absolute;
            bottom: 15px;
            right: 15px;
            background-color: rgba(0, 210, 255, 0.9);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 1.0rem;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 6;
        }

        .zoom-btn:hover {
            background-color: rgba(0, 210, 255, 1);
            transform: scale(1.1);
            box-shadow: 0 0 15px rgba(0,210,255,0.5);
        }

        /* Zoom Modal */
        .zoom-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.95);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }

        .zoom-modal.active {
            display: flex;
        }

        .zoom-modal-content {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .zoom-modal-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            cursor: zoom-in;
        }

        .zoom-modal-image.zoomed {
            cursor: zoom-out;
            transform: scale(1.5);
        }

        .zoom-close-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: rgba(255, 255, 255, 0.2);
            border: 2px solid white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            font-size: 1.8rem;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 10000;
        }

        .zoom-close-btn:hover {
            background-color: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }

        /* Favorite Button */
        .favorite-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.5rem;
            color: var(--text-secondary);
            transition: all var(--transition-speed) ease;
            align-items: center;
        }

        .favorite-btn:hover {
            color: var(--product-danger);
        }

        .favorite-btn.active {
            color: var(--product-danger);
        }

        .fav-section {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 1.8rem;
            justify-content: center;
        }

        /* Custom Notification */
        .custom-notification {
            position: fixed;
            top: 100px;
            left: 50%;
            transform: translateX(-50%) translateY(-100px);
            background-color: var(--card-bg);
            color: var(--text);
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 15px;
            z-index: 10000;
            opacity: 0;
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            max-width: 90%;
            pointer-events: none;
        }

        .custom-notification.active {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
            pointer-events: auto;
        }

        .custom-notification.success {
            border-left: 4px solid var(--product-success);
        }

        .custom-notification.error {
            border-left: 4px solid var(--product-danger);
        }

        .custom-notification.warning {
            border-left: 4px solid var(--product-warning);
        }

        .custom-notification i {
            font-size: 1.5rem;
        }

        .custom-notification.success i {
            color: var(--product-success);
        }

        .custom-notification.error i {
            color: var(--product-danger);
        }

        .custom-notification.warning i {
            color: var(--product-warning);
        }

        .custom-notification .notification-content {
            display: flex;
            flex-direction: column;
        }

        .custom-notification .notification-message {
            font-weight: 500;
        }

        .custom-notification .notification-action {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-top: 3px;
        }

        /* Stock Status Styles */
        .stock-status {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .stock-in-stock {
            background-color: rgba(46, 213, 115, 0.1);
            color: var(--product-success);
            border: 1px solid var(--product-success);
        }

        .stock-low-stock {
            background-color: rgba(255, 165, 2, 0.1);
            color: var(--product-warning);
            border: 1px solid var(--product-warning);
        }

        .stock-out-of-stock {
            background-color: rgba(255, 71, 87, 0.1);
            color: var(--product-danger);
            border: 1px solid var(--product-danger);
        }

        /* Disabled button styles */
        .btn-disabled {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
        }

        .btn-disabled:hover {
            transform: none !important;
            box-shadow: none !important;
        }

        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .product-gallery {
                width: 400px;
            }
        }
        
        @media (max-width: 1024px) {
            .product-grid {
                grid-template-columns: 450px 1fr;
                gap: 1.5rem;
            }
            
            /* Hide desktop size guide column on tablet */
            .size-guide-column {
                display: none;
            }
            
            /* Show mobile size guide button on tablet */
            .size-guide-mobile-btn {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .main-product-container {
                padding: 0 1rem;
            }
            /* Product Meta Information */
        .product-meta-container {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            font-size: 13px;
            width: 100%;
        }
            .product-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .product-gallery {
                max-width: 500px;
                margin: 0 auto;
            }
            
            /* Hide desktop size guide column on mobile */
            .size-guide-column {
                display: none;
            }
            
            /* Show mobile size guide button */
            .size-guide-mobile-btn {
                display: block;
            }
            
            .product-title {
                font-size: 1.5rem;
            }
            
            .product-price {
                font-size: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: row;
                flex-wrap: wrap;
            }
            
            .btn {
                min-width: 100%;
            }
            
            .thumbnail {
                width: 100%;
                height: 60px;
            }
        }

        @media (max-width: 600px) {
            .product-details {
                padding: 1.5rem;
            }
            
            .meta-section {
                padding: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .product-title {
                font-size: 1.3rem;
            }
            
            .product-price {
                font-size: 1.3rem;
            }
            
            .btn {
                padding: 0.8rem 1rem;
            }
        }

        @media (max-width: 485px) {
            .main-product-container {
                margin: 1rem auto;
                padding: 0 0.75rem;
            }

            .product-grid {
                gap: 1rem;
                margin-bottom: 2rem;
            }

            .product-gallery,
            .product-details,
            .product-meta-container,
            .meta-section {
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }

            .product-details,
            .meta-section {
                padding: 1rem;
            }

            .thumbnail-container {
                gap: 0.5rem;
                padding: 0.35rem 0 0;
            }

            .thumbnail {
                width: 100%;
                height: 64px;
            }

            .fav-section,
            .banner,
            .price-stock,
            .quantity-control {
                flex-wrap: wrap;
            }

            .banner,
            .quantity-control {
                gap: 0.75rem;
                justify-content: center;
            }

            .price-stock {
                flex-direction: column;
                gap: 0.75rem;
            }

            .details-toggle,
            .details-toggle2,
            .size-guide-mobile-btn {
                width: 100%;
                justify-content: center;
                text-align: center;
            }

            .btn {
                min-width: 0;
                width: 100%;
            }

            .size-guide-modal {
                padding: 0.75rem;
            }

            .size-guide-modal-content {
                max-width: 100%;
                padding: 0.75rem;
            }

            .custom-notification {
                width: calc(100% - 24px);
                max-width: none;
                top: auto;
                bottom: 16px;
                padding: 12px 16px;
            }
        }

        .related-title {
            font-size: 1.5rem;
            margin: 1.5rem 0 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent);
            display: flex;
            align-items: center;
        }

        .related-title i {
            margin-right: 0.8rem;
            color: var(--accent);
        }

        .related-container {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
            margin: 0 0.25rem 1rem;
        }

        /* Responsive adjustments for related products */
        @media (max-width: 1200px) {
            .related-container {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (max-width: 900px) {
            .related-container {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 600px) {
            .related-container {
                grid-template-columns: repeat(2, 1fr);
                margin: 0 0.1rem 0.75rem;
            }
        }

        /* Product card styles to match index page */
        .related-container .product-card {
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 5px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: transform 0.3s ease;
            position: relative;
            cursor: pointer;
        }

        .related-container .product-card:hover {
            transform: translateY(-5px);
        }

        .related-container .product-image {
            position: relative;
        }

        .related-container .product-image img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .related-container .product-details {
            padding: 1rem;
            position: relative;
        }

        .related-container .product-title {
            font-size: 1rem;
            margin-bottom: 0.5rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .related-container .price-container {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }

        .related-container .current-price {
            color: var(--accent);
            font-weight: bold;
            font-size: 1rem;
        }

        .related-container .product-hover-actions {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .related-container .product-card:hover .product-hover-actions {
            opacity: 1;
        }

        .related-container .quickview-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background-color: rgba(255,255,255,0.9);
            color: var(--text);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .related-container .quickview-btn:hover {
            background-color: var(--accent);
            color: white;
            transform: scale(1.1);
        }

        .related-container .wishlist-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background-color: rgba(255,255,255,0.9);
            color: black;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .related-container .wishlist-btn:hover {
            background-color: #ff4757;
            color: white;
            transform: scale(1.1);
        }

        .related-container .cart-icon {
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            background-color: rgba(0, 210, 255, 0.1);
            color: var(--accent);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid var(--accent);
            z-index: 2;
        }

        .related-container .cart-icon:hover {
            background-color: var(--accent);
            color: white;
            transform: scale(1.1);
        }

        .related-container .product-link {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        /* Prevent quickview and cart buttons from triggering the product link */
        .related-container .product-hover-actions button {
            pointer-events: auto;
        }
    </style>
</head>
<body>
    <!-- Custom Notification Element -->
    <div class="custom-notification" id="customNotification">
        <i class="fas fa-check-circle"></i>
        <div class="notification-content">
            <span class="notification-message"></span>
            <span class="notification-action"></span>
        </div>
    </div>

    <!-- Zoom Modal -->
    <div class="zoom-modal" id="zoomModal">
        <div class="zoom-modal-content">
            <img id="zoomModalImage" class="zoom-modal-image" alt="Product zoom">
            <button class="zoom-close-btn" onclick="closeZoomModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <div class="main-product-container">
        <div class="product-layout">
            <div class="product-grid">
                <!-- Product Gallery -->
                <div class="product-gallery">
                    <div class="main-image-container" id="mainImageContainer" onclick="openZoomModal()" style="cursor: zoom-in;">
                        <img id="mainImage" src="uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="main-image">
                        <button class="image-nav-btn prev-btn" id="prevBtn" onclick="event.stopPropagation(); navigateImage(-1)">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="image-nav-btn next-btn" id="nextBtn" onclick="event.stopPropagation(); navigateImage(1)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                        <button class="zoom-btn" id="zoomBtn" onclick="event.stopPropagation(); openZoomModal()">
                            <i class="fas fa-search-plus"></i>
                        </button>
                    </div>
                    <div class="thumbnail-container">
                        <!-- Main image as first thumbnail -->
                        <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="thumbnail active" onclick="changeImage(this, 'uploads/<?php echo htmlspecialchars($product['image']); ?>')">
                        
                        <!-- Secondary images -->
                        <?php foreach ($secondary_images as $image): ?>
                            <?php if (!empty($image)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="thumbnail" onclick="changeImage(this, 'uploads/<?php echo htmlspecialchars($image); ?>')">
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Product Details -->
                <div class="product-details">
                    <div class="product-header">
                        <div style="position: relative;">
                            <div class="fav-section">
                                <div>
                                    <h1 class="product-title" id="productTitle"><?php echo htmlspecialchars($product['name']); ?></h1>
                                </div>
                                <!-- <button class="favorite-btn" id="favoriteBtn" onclick="toggleFavorite()">
                                    <i class="far fa-heart"></i>
                                </button> -->
                            </div>
                            <div class="banner">
                                <button class="details-toggle" id="detailsToggle" onclick="toggleDetails()">
                                    <span>See Product Details</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <!-- <button class="shipping-toggle" id="shippingToggle" onclick="toggleShipping()">
                                    <span>Shipping Policy</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <button class="return-toggle" id="returnToggle" onclick="toggleReturn()">
                                    <span>Return Policy</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button> -->
                            </div>
                            <!-- <button class="favorite-btn" id="favoriteBtn" onclick="toggleFavorite()">
                                <i class="far fa-heart"></i>
                            </button> -->
                        </div>
                        <!-- <span class="product-category"><?php echo htmlspecialchars($product['category'] ?: 'Premium'); ?></span> -->
                        <div class="price-stock">
                            <div class="product-price">Ksh <?php echo number_format($product['price_ksh'], 2); ?></div>
                            <div><?php echo $stock_badge; ?></div>
                        </div>
                    </div>
                    
                    <div id="productDescription" class="product-description-panel">
                        <div class="title-product-header">
                            <h3 class="title-product" style="margin:0;">Product details</h3>
                            <button class="inline-close-btn" onclick="toggleDetails()" title="Close">&times;</button>
                        </div>
                        <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        <div class="details-toggle2" id="detailsToggle2">
                            <button class="close-btn" onclick="toggleDetails()">
                                <span>Close Product Details</span>
                                <i class="fas fa-chevron-up"></i>
                            </button>
                        </div>
                    </div>

                    <!-- <div id="shippingPolicy" style="display: none;">
                        <h3 class="title-product">Shipping Policy</h3>
                        <p>
                            ◆ Shipping Days: Tuesday, Thursday, and Saturday.<br>
                            ◆ Processing Days: Monday, Wednesday, and Friday (Orders are prepared for the next shipping window).<br>
                            ◆ Sunday: Closed.
                        </p>
                        <p><strong>ORDERS PLACED</strong></p>
                        <p>
                            ◆ Before 11:00 AM (on Tue, Thu, Sat): Your order ships the same day.<br>
                            ◆ After 11:00 AM (or on processing days): Your order ships on the next available shipping day.
                        </p>
                        <div class="details-toggle2">
                            <button class="close-btn" onclick="toggleShipping()">
                                <span>Close Shipping Policy</span>
                                <i class="fas fa-chevron-up"></i>
                            </button>
                        </div>
                    </div>

                    <div id="returnPolicy" style="display: none;">
                        <h3 class="title-shipping">Return Policy</h3>
                        <p>
                            ◆ You have a 3-day window from the moment of delivery to report any issues to our team.<br>
                            ◆ Items must be entirely unworn and kept in their original box to be eligible for a return.<br>
                            ◆ Exact Replacement policy to swap your defective pair for the same product to ensure you get the shoes you wanted.<br>
                            ◆ Money-Back Guarantee: If we cannot provide a replacement of that specific item, we will issue a full refund to your original payment method.
                        </p>
                        <div class="details-toggle2">
                            <button class="close-btn" onclick="toggleReturn()">
                                <span>Close Return Policy</span>
                                <i class="fas fa-chevron-up"></i>
                            </button>
                        </div>
                    </div> -->
                    
                    <div class="product-actions" id="productActions">
                        <!-- Color Selection -->
                        <?php if (!empty($colors)): ?>
                        <div class="custom-select" id="colorSelect">
                            <div class="select-header" onclick="toggleSelect('colorSelect')">
                                <span id="colorSelectValue">Select Color</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="select-options">
                                <?php foreach ($colors as $color): ?>
                                    <div class="select-option" onclick="selectOption(this, 'colorSelect', '<?php echo htmlspecialchars(trim($color)); ?>')">
                                        <?php echo htmlspecialchars(trim($color)); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Mobile Size Guide Button (appears between color and size on mobile) -->
                        <button class="size-guide-mobile-btn" onclick="openSizeGuideModal()">
                            Size Guide
                        </button>
                        
                        <!-- Size Selection -->
                        <?php if (!empty($sizes)): ?>
                        <div class="custom-select" id="sizeSelect">
                            <div class="select-header" onclick="toggleSelect('sizeSelect')">
                                <span id="sizeSelectValue">Select Your Size</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="select-options">
                                <?php foreach ($sizes as $size): ?>
                                    <div class="select-option" onclick="selectOption(this, 'sizeSelect', '<?php echo htmlspecialchars(trim($size)); ?>')">
                                        <?php echo htmlspecialchars(trim($size)); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Quantity Selection -->
                        <div class="quantity-control">
                            <button class="quantity-btn quantity-decrease">-</button>
                            <span class="quantity-value">1</span>
                            <button class="quantity-btn quantity-increase">+</button>
                        </div>
                    
                        <div class="action-buttons">
                            <button class="btn btn-primary <?php echo $stock_status === 'out_of_stock' ? 'btn-disabled' : ''; ?>" 
                                    onclick="addToCart()" 
                                    <?php echo $stock_status === 'out_of_stock' ? 'disabled' : ''; ?>>
                                <i class="fas fa-cart-plus"></i> 
                                <?php echo $stock_status === 'out_of_stock' ? 'Out of Stock' : 'Add to Cart'; ?>
                            </button>

                            <!-- smart home link as secondary action -->
                            <!-- <a href="index.php" class="btn btn-secondary home-link">
                                <i class="fas fa-home"></i> Home
                            </a> -->
                        </div>
                    </div>
                </div>
                
                <!-- Size Guide Column (Desktop Only) -->
                <div class="size-guide-column">
                    <h3>Size Guide</h3>
                    <img src="size_Guide.jpeg" alt="Size Guide" onerror="this.onerror=null; this.src='uploads/size_Guide.jpeg';">
                </div>
            </div>
            
            <!-- Size Guide Modal (Mobile) -->
            <div class="size-guide-modal" id="sizeGuideModal" onclick="closeSizeGuideModal()">
                <div class="size-guide-modal-content" onclick="event.stopPropagation()">
                    <button class="size-guide-modal-close" onclick="closeSizeGuideModal()">
                        <i class="fas fa-times"></i>
                    </button>
                    <img src="size_Guide.jpeg" alt="Size Guide" onerror="this.onerror=null; this.src='uploads/size_Guide.jpeg';">
                </div>
            </div>

                  <!-- Related Products Section -->
<?php if ($related_result->num_rows > 0): ?>
<style>
    /* Related Products Horizontal Scroller - Mobile Only */
    @media (max-width: 768px) {
        .related-scroller {
            position: relative;
            width: 100%;
            overflow-x: hidden;
            margin: 1rem 0 0; /* Reduced top margin */
            padding: 0;
        }
        
        .related-container {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            padding: 0 5px 1rem; /* Reduced padding */
            scrollbar-width: none;
            -ms-overflow-style: none;
            gap: 12px; /* Reduced gap between items */
        }
        
        .related-container::-webkit-scrollbar {
            display: none;
        }
        
        .related-product {
            flex: 0 0 auto;
            width: calc(50% - 5px); /* Adjusted width with smaller gap */
            scroll-snap-align: start;
        }
        
        /* First and last child adjustments */
        .related-product:first-child {
            margin-left: 5px; /* Reduced margin */
        }
        
        .related-product:last-child {
            margin-right: 5px; /* Reduced margin */
        }
        
        /* Product card adjustments */
        .related-product .product-card {
            width: 100%;
            margin: 0;
            border-radius: 8px; /* Slightly rounded corners */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* Subtle shadow */
        }
        
        /* Auto-scroll animation */
        @keyframes scrollRelatedProducts {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-50%); }
            40% { transform: translateX(-100%); }
            60% { transform: translateX(-150%); }
            80% { transform: translateX(-200%); }
        }
    }
    
    /* Desktop view remains unchanged */
    @media (min-width: 769px) {
        .related-container {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
            margin: 0 0.25rem 1rem;
        }
        
        @media (max-width: 1200px) {
            .related-container {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        @media (max-width: 900px) {
            .related-container {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    }
</style>

<script>
    // Initialize horizontal scroller for mobile related products
    document.addEventListener('DOMContentLoaded', function() {
        if (window.innerWidth <= 768) {
            const container = document.getElementById('relatedContainer');
            const products = container.querySelectorAll('.related-product');
            const productWidth = products[0].offsetWidth + 5; // width + reduced gap
            
            let currentIndex = 0;
            let scrollInterval;
            
            function startAutoScroll() {
                scrollInterval = setInterval(() => {
                    currentIndex = (currentIndex + 1) % products.length;
                    container.scrollTo({
                        left: currentIndex * productWidth,
                        behavior: 'smooth'
                    });
                }, 5000);
            }
            
            // Start auto-scroll
            startAutoScroll();
            
            // Pause/resume on interaction
            container.addEventListener('mouseenter', () => clearInterval(scrollInterval));
            container.addEventListener('mouseleave', startAutoScroll);
            container.addEventListener('touchstart', () => clearInterval(scrollInterval));
            container.addEventListener('touchend', startAutoScroll);
            
            // Update index on manual scroll
            container.addEventListener('scroll', () => {
                currentIndex = Math.round(container.scrollLeft / productWidth);
            });
        }
    });
</script>
<?php endif; ?>
            
    <script>
        // Image navigation
        let allImages = [];
        let currentImageIndex = 0;
        
        document.addEventListener('DOMContentLoaded', function() {
            // Collect all image sources (main + secondary)
            const mainImage = "uploads/<?php echo htmlspecialchars($product['image']); ?>";
            allImages.push(mainImage);
            
            // Add secondary images
            <?php foreach ($secondary_images as $image): ?>
                <?php if (!empty($image)): ?>
                    allImages.push("uploads/<?php echo htmlspecialchars($image); ?>");
                <?php endif; ?>
            <?php endforeach; ?>

            // Build sliding wrapper and populate images for smooth transitions
            const mainImageContainerElem = document.getElementById('mainImageContainer');
            if (mainImageContainerElem) {
                // remove existing single main image if present
                const existingMain = mainImageContainerElem.querySelector('#mainImage');
                if (existingMain) existingMain.remove();

                const slideWrapper = document.createElement('div');
                slideWrapper.className = 'image-slide-wrapper';
                allImages.forEach((src, idx) => {
                    const imgEl = document.createElement('img');
                    imgEl.src = src;
                    imgEl.className = 'slide-image';
                    imgEl.alt = '<?php echo addslashes($product['name']); ?>';
                    slideWrapper.appendChild(imgEl);
                });

                // insert wrapper before prev button if available, otherwise append
                const prevBtnElem = document.getElementById('prevBtn');
                if (prevBtnElem) {
                    mainImageContainerElem.insertBefore(slideWrapper, prevBtnElem);
                } else {
                    mainImageContainerElem.appendChild(slideWrapper);
                }
            }
            
            // Hide navigation buttons if only one image
            if (allImages.length <= 1) {
                document.getElementById('prevBtn').style.display = 'none';
                document.getElementById('nextBtn').style.display = 'none';
            }
            // Show only next button on first image
            else {
                document.getElementById('prevBtn').style.display = 'none';
                document.getElementById('nextBtn').style.display = 'flex';
            }

            // Add touch swipe functionality for mobile
            const mainImageContainer = document.getElementById('mainImageContainer');
            let touchStartX = 0;
            let touchEndX = 0;

            mainImageContainer.addEventListener('touchstart', function(e) {
                touchStartX = e.changedTouches[0].screenX;
            }, false);

            mainImageContainer.addEventListener('touchend', function(e) {
                touchEndX = e.changedTouches[0].screenX;
                handleSwipe();
            }, false);

            function handleSwipe() {
                const swipeThreshold = 50; // Minimum distance to trigger swipe
                const diff = touchStartX - touchEndX;

                if (Math.abs(diff) > swipeThreshold) {
                    if (diff > 0) {
                        // Swiped left - show next image
                        navigateImage(1);
                    } else {
                        // Swiped right - show previous image
                        navigateImage(-1);
                    }
                }
            }
        });
        
        
        // Smooth slide navigation using wrapper
        function navigateImage(direction) {
            currentImageIndex += direction;

            // Clamp instead of wrapping around
            if (currentImageIndex < 0) {
                currentImageIndex = 0;
            } else if (currentImageIndex >= allImages.length) {
                currentImageIndex = allImages.length - 1;
            }

            // Update sliding wrapper position
            const wrapper = document.querySelector('.image-slide-wrapper');
            if (wrapper) {
                wrapper.style.transform = `translateX(-${currentImageIndex * 100}%)`;
            } else {
                // fallback: update mainImage src
                const mainImg = document.getElementById('mainImage');
                if (mainImg) mainImg.src = allImages[currentImageIndex];
            }

            // Update thumbnail active state
            document.querySelectorAll('.thumbnail').forEach((thumb, index) => {
                thumb.classList.toggle('active', index === currentImageIndex);
            });

            // Update button visibility based on current position
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');

            if (!prevBtn || !nextBtn) return;

            // First image: show only next button
            if (currentImageIndex === 0) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'flex';
            }
            // Last image: show only prev button
            else if (currentImageIndex === allImages.length - 1) {
                prevBtn.style.display = 'flex';
                nextBtn.style.display = 'none';
            }
            // Middle images: show both buttons
            else {
                prevBtn.style.display = 'flex';
                nextBtn.style.display = 'flex';
            }
        }

        // Zoom Modal Functions
        function openZoomModal() {
            const zoomModal = document.getElementById('zoomModal');
            const zoomModalImage = document.getElementById('zoomModalImage');
            // Use the currently visible image from the slider
            zoomModalImage.src = allImages[currentImageIndex] || allImages[0] || '';
            zoomModal.classList.add('active');
        }
        function closeZoomModal() {
            const zoomModal = document.getElementById('zoomModal');
            zoomModal.classList.remove('active');
            // Reset zoom level
            const zoomModalImage = document.getElementById('zoomModalImage');
            zoomModalImage.classList.remove('zoomed');
        }

        // Toggle zoom on modal image click - add to existing DOMContentLoaded
        document.addEventListener('DOMContentLoaded', function() {
            const zoomModalImage = document.getElementById('zoomModalImage');
            if (zoomModalImage) {
                zoomModalImage.addEventListener('click', function() {
                    this.classList.toggle('zoomed');
                });

                // Close modal by clicking outside the image
                const zoomModal = document.getElementById('zoomModal');
                zoomModal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeZoomModal();
                    }
                });
            }
        });

        // Close modal with ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeZoomModal();
            }
        });

        // Toggle product details view
        function toggleDetails() {
            const toggleBtn = document.getElementById('detailsToggle');
            const description = document.getElementById('productDescription');
            const actions = document.getElementById('productActions');
            const title = document.querySelector(".product-title");
            const price = document.querySelector(".price-stock");
            const toggle = document.querySelector(".details-toggle");
            const like = document.getElementById('favoriteBtn');
            const category = document.querySelector(".product-category");
            const isOpen = description.classList.contains('active');

            if (!isOpen) {
                if (title) title.style.display = 'none';
                if (price) price.style.display = 'none';
                if (toggle) toggle.style.display = 'none';
                if (like) like.style.display = 'none';
                if (category) category.style.display = 'none';
                description.classList.add('active');
                if (actions) actions.classList.add('hidden');
                toggleBtn.classList.add('active');
                setTimeout(() => {
                    description.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 150);
            } else {
                if (title) title.style.display = 'block';
                if (price) price.style.display = 'flex';
                if (toggle) toggle.style.display = 'flex';
                if (like) like.style.display = 'block';
                if (category) category.style.display = 'block';
                description.classList.remove('active');
                if (actions) actions.classList.remove('hidden');
                toggleBtn.classList.remove('active');
            }
        }

                // Toggle shipping policy view
        // function toggleShipping() {
        //     const toggleBtn = document.getElementById('shippingToggle');
        //     const description = document.getElementById('shippingPolicy');
        //     const actions = document.getElementById('productActions');
        //     const title = document.querySelector(".product-title");
        //     const price = document.querySelector(".price-stock");
        //     const detailsBtn = document.querySelector(".shipping-toggle");
        //     const detailsBtn2 = document.querySelector(".return-toggle");
        //     const toggle = document.querySelector(".details-toggle");
        //     const category = document.querySelector(".product-category");

        //     if (description.style.display === 'none') {
        //         title.style.display = 'none';
        //         price.style.display = 'none';
        //         // hide both other policy/detail toggles while shipping is shown
        //         detailsBtn.style.display = 'none';
        //         detailsBtn2.style.display = 'none';
        //         toggle.style.display = 'none';
        //         category.style.display = 'none';
        //         description.style.display = 'block';
        //         actions.classList.add('hidden');
        //         toggleBtn.classList.add('active');
        //     } else {
        //         title.style.display = 'block';
        //         price.style.display = 'block';
        //         // restore other toggles
        //         detailsBtn.style.display = 'flex';
        //         detailsBtn2.style.display = 'flex';
        //         toggle.style.display = 'block';
        //         category.style.display = 'block';
        //         description.style.display = 'none';
        //         actions.classList.remove('hidden');
        //         toggleBtn.classList.remove('active');
        //     }
        // }

        //         // Toggle return policy view
        // function toggleReturn() {
        //     const toggleBtn = document.getElementById('returnToggle');
        //     const description = document.getElementById('returnPolicy');
        //     const actions = document.getElementById('productActions');
        //     const title = document.querySelector(".product-title");
        //     const price = document.querySelector(".price-stock");
        //     const detailsBtn2 = document.querySelector(".return-toggle");
        //     const detailsBtn = document.querySelector(".shipping-toggle");
        //     const toggle = document.querySelector(".details-toggle");
        //     const category = document.querySelector(".product-category");

        //     if (description.style.display === 'none') {
        //         title.style.display = 'none';
        //         price.style.display = 'none';
        //         // hide both detail and shipping toggles while return info is shown
        //         detailsBtn2.style.display = 'none';
        //         detailsBtn.style.display = 'none';
        //         toggle.style.display = 'none';
        //         category.style.display = 'none';
        //         description.style.display = 'block';
        //         actions.classList.add('hidden');
        //         toggleBtn.classList.add('active');
        //     } else {
        //         title.style.display = 'block';
        //         price.style.display = 'block';
        //         // restore toggles
        //         detailsBtn2.style.display = 'flex';
        //         detailsBtn.style.display = 'flex';
        //         toggle.style.display = 'block';
        //         category.style.display = 'block';
        //         description.style.display = 'none';
        //         actions.classList.remove('hidden');
        //         toggleBtn.classList.remove('active');
        //     }
        // }

        // Change main image when thumbnail is clicked
        function changeImage(element, newSrc) {
            // Remove active class from all thumbnails
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            
            // Add active class to clicked thumbnail
            element.classList.add('active');
            
            // Determine index of the newSrc in allImages
            let idx = allImages.indexOf(newSrc);
            if (idx === -1) {
                // fallback: try to match by filename
                idx = allImages.findIndex(src => src.endsWith(newSrc) || newSrc.endsWith(src));
            }
            if (idx === -1) idx = 0;
            currentImageIndex = idx;

            // Move the sliding wrapper
            const wrapper = document.querySelector('.image-slide-wrapper');
            if (wrapper) {
                wrapper.style.transform = `translateX(-${currentImageIndex * 100}%)`;
            } else {
                const mainImg = document.getElementById('mainImage');
                if (mainImg) mainImg.src = allImages[currentImageIndex];
            }
        }
        
        // Toggle select dropdown
        function toggleSelect(selectId) {
            const currentSelect = document.getElementById(selectId);
            const isOpen = currentSelect.classList.contains('select-open');

            document.querySelectorAll('.custom-select').forEach(select => {
                select.classList.remove('select-open');
            });

            if (!isOpen) {
                currentSelect.classList.add('select-open');
            }
        }
        
        // Select option from dropdown
        function selectOption(element, selectId, value) {
            // Remove active class from all options in this select
            document.querySelectorAll(`#${selectId} .select-option`).forEach(option => {
                option.classList.remove('active');
            });
            
            // Add active class to clicked option
            element.classList.add('active');
            
            // Update select value
            document.getElementById(`${selectId}Value`).textContent = value;

            // Highlight selector box after choosing option
            if (selectId === 'sizeSelect') {
                document.getElementById('sizeSelect').classList.add('has-selection');
            }
            if (selectId === 'colorSelect') {
                document.getElementById('colorSelect').classList.add('has-selection');
            }
            
            // Close dropdown
            document.getElementById(selectId).classList.remove('select-open');
        }
        
        // Close select dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.custom-select')) {
                document.querySelectorAll('.custom-select').forEach(select => {
                    select.classList.remove('select-open');
                });
            }
        });
        
        // Quantity control
        document.addEventListener('DOMContentLoaded', function() {
            const decreaseBtn = document.querySelector('.quantity-decrease');
            const increaseBtn = document.querySelector('.quantity-increase');
            const quantityValue = document.querySelector('.quantity-value');
            
            decreaseBtn.addEventListener('click', function() {
                let currentValue = parseInt(quantityValue.textContent);
                if (currentValue > 1) {
                    quantityValue.textContent = currentValue - 1;
                }
            });
            
            increaseBtn.addEventListener('click', function() {
                let currentValue = parseInt(quantityValue.textContent);
                quantityValue.textContent = currentValue + 1;
            });
        });
        
        // Show custom notification
        function showCustomNotification(message, actionText = '', type = 'success') {
            const customNotification = document.getElementById('customNotification');
            const notificationMessage = customNotification.querySelector('.notification-message');
            const notificationAction = customNotification.querySelector('.notification-action');
            
            customNotification.className = `custom-notification ${type}`;
            customNotification.querySelector('i').className = type === 'success' 
                ? 'fas fa-check-circle' 
                : type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';
                
            notificationMessage.textContent = message;
            notificationAction.textContent = actionText;
            
            customNotification.classList.add('active');
            
            setTimeout(() => {
                customNotification.classList.remove('active');
            }, 1600);
        }
        
        // Add to cart function
        function addToCart() {
            // Check if product is out of stock
            <?php if ($stock_status === 'out_of_stock'): ?>
                showCustomNotification(
                    'This product is currently out of stock',
                    'Please check back later',
                    'error'
                );
                return;
            <?php endif; ?>
            
            // Check if color is selected (required if color options exist)
            const colorSelectElement = document.getElementById('colorSelect');
            if (colorSelectElement) {
                const selectedColor = document.querySelector('#colorSelect .select-option.active') ? 
                    document.querySelector('#colorSelect .select-option.active').textContent : '';
                
                if (!selectedColor) {
                    showCustomNotification(
                        'Please select a color',
                        'Color selection is required',
                        'error'
                    );
                    return;
                }
            }
            
            // Check if size is selected (required)
            const selectedSize = document.querySelector('#sizeSelect .select-option.active') ? 
                document.querySelector('#sizeSelect .select-option.active').textContent : '';
            
            if (!selectedSize) {
                showCustomNotification(
                    'Please select a size',
                    'Size selection is required',
                    'error'
                );
                return;
            }
            
            const productId = <?php echo $product_id; ?>;
            const productName = "<?php echo addslashes($product['name']); ?>";
            const price = <?php echo $product['price_ksh']; ?>;
            const image = "<?php echo $product['image']; ?>";
            const quantity = parseInt(document.querySelector('.quantity-value').textContent);
            
            // Get selected color
            const selectedColor = document.querySelector('#colorSelect .select-option.active') ? 
                document.querySelector('#colorSelect .select-option.active').textContent : '';
            
            // Create FormData object
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('product_name', productName);
            formData.append('price', price);
            formData.append('image', image);
            formData.append('quantity', quantity);
            formData.append('color', selectedColor);
            formData.append('size', selectedSize);
            
            // Send AJAX request
            fetch('ajax/add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomNotification(
                        'Product added to cart',
                        'Your cart has been updated',
                        'success'
                    );
                    // Keep header cart badge in sync when header helpers are available.
                    if (typeof updateCartCountDisplay === 'function') {
                        updateCartCountDisplay(parseInt(data.cartCount, 10) || 0);
                    } else if (document.getElementById('cartCount')) {
                        document.getElementById('cartCount').textContent = data.cartCount;
                    }

                    // Automatically open "Your Cart" panel after adding an item.
                    const cartModal = document.getElementById('cartModal');
                    if (cartModal) {
                        cartModal.classList.add('active');
                        if (typeof loadCartItems === 'function') {
                            loadCartItems();
                        }
                    }
                } else {
                    showCustomNotification(
                        data.message || 'Failed to add to cart',
                        'Please try again',
                        'error'
                    );
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomNotification(
                    'Error adding to cart',
                    'Please try again',
                    'error'
                );
            });
        }
        
        // Toggle favorite UI
        function toggleFavoriteUI(isFavorite) {
            const favoriteBtn = document.getElementById('favoriteBtn');
            if (isFavorite) {
                favoriteBtn.innerHTML = '<i class="fas fa-heart"></i>';
                favoriteBtn.classList.add('active');
            } else {
                favoriteBtn.innerHTML = '<i class="far fa-heart"></i>';
                favoriteBtn.classList.remove('active');
            }
        }
        
        // Toggle favorite
        function toggleFavorite() {
            const favoriteBtn = document.getElementById('favoriteBtn');
            const isFavorite = favoriteBtn.classList.contains('active');
            
            <?php if ($isLoggedIn): ?>
                if (isFavorite) {
                    // Remove from favorites
                    removeFromWishlist();
                } else {
                    // Add to favorites
                    addToWishlist();
                }
            <?php else: ?>
                showCustomNotification(
                    'Please login to manage your wishlist',
                    'Redirecting to login page...',
                    'warning'
                );
                setTimeout(() => {
                    window.location.href = 'login.php?redirect=product.php?slug=<?php echo $product['slug']; ?>';
                }, 2000);
            <?php endif; ?>
        }
        
        // Add to wishlist function
        function addToWishlist() {
            const productId = <?php echo $product_id; ?>;
            
            fetch('ajax/add_to_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomNotification(
                        'Added to your wishlist',
                        'You can view it in your account',
                        'success'
                    );
                    toggleFavoriteUI(true);
                } else {
                    showCustomNotification(
                        data.message || 'Failed to update wishlist',
                        'Please try again',
                        'error'
                    );
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomNotification(
                    'Error updating wishlist',
                    'Please try again',
                    'error'
                );
            });
        }
        
        // Remove from wishlist
        function removeFromWishlist() {
            const productId = <?php echo $product_id; ?>;
            
            fetch('ajax/remove_from_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomNotification(
                        'Removed from your wishlist',
                        '',
                        'success'
                    );
                    toggleFavoriteUI(false);
                } else {
                    showCustomNotification(
                        data.message || 'Failed to update wishlist',
                        'Please try again',
                        'error'
                    );
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomNotification(
                    'Error updating wishlist',
                    'Please try again',
                    'error'
                );
            });
        }
        // Updated WhatsApp order function with proper phone number
        function orderViaWhatsApp() {
            // Check if product is out of stock
            <?php if ($stock_status === 'out_of_stock'): ?>
                showCustomNotification(
                    'This product is currently out of stock',
                    'Please check back later',
                    'error'
                );
                return;
            <?php endif; ?>
            
            const productName = "<?php echo addslashes($product['name']); ?>";
            const price = <?php echo $product['price_ksh']; ?>;
            const quantity = parseInt(document.querySelector('.quantity-value').textContent);
            const selectedColor = document.querySelector('#colorSelect .select-option.active') ? 
                document.querySelector('#colorSelect .select-option.active').textContent : 'Not specified';
            const selectedSize = document.querySelector('#sizeSelect .select-option.active') ? 
                document.querySelector('#sizeSelect .select-option.active').textContent : 'Not specified';
            
            // Use the SEO-friendly URL
            const productUrl = `https://brandx.co.ke/product.php?slug=<?php echo $product['slug']; ?>`;
            
            const message = `I want to order this product from BrandX:\n\n` +
                            `*${productName}*\n` +
                            `Price: Ksh ${price.toLocaleString()}\n` +
                            `Quantity: ${quantity}\n` +
                            `Color: ${selectedColor}\n` +
                            `Size: ${selectedSize}\n\n` +
                            `Product Link: ${productUrl}`;
            
            // Replace 2547XXXXXXXX with your actual WhatsApp business number (without +, 0, or spaces)
            const whatsappUrl = `https://wa.me/254795786918?text=${encodeURIComponent(message)}`;
            window.open(whatsappUrl, '_blank');
        }
 // Share product
        function shareProduct(platform) {
            const productName = "<?php echo addslashes($product['name']); ?>";
            const productUrl = window.location.href;
            const imageUrl = "<?php echo 'uploads/' . $product['image']; ?>";
            let shareUrl = '';
            
            const message = `Check out this amazing product: ${productName} - ${productUrl}`;
            
            switch (platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(productUrl)}`;
                    break;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(message)}`;
                    break;
                case 'instagram':
                    // Instagram doesn't have a direct share URL, so we'll open in a new tab
                    alert('Please copy this link to share on Instagram: ' + productUrl);
                    return;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
                    break;
                default:
                    return;
            }
            
            window.open(shareUrl, '_blank', 'width=600,height=400');
        }
        
        // Check if product is in wishlist on page load
        <?php if ($isLoggedIn): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const productId = <?php echo $product_id; ?>;
            
            fetch('ajax/check_wishlist.php?product_id=' + productId)
            .then(response => response.json())
            .then(data => {
                if (data.isInWishlist) {
                    toggleFavoriteUI(true);
                }
            })
            .catch(error => {
                console.error('Error checking wishlist:', error);
            });
        });
        <?php endif; ?>
        
        // Size Guide Modal Functions
        function openSizeGuideModal() {
            const modal = document.getElementById('sizeGuideModal');
            if (modal) {
                modal.classList.add('active');
                // Prevent body scroll when modal is open
                document.body.style.overflow = 'hidden';
            }
        }
        
        function closeSizeGuideModal() {
            const modal = document.getElementById('sizeGuideModal');
            if (modal) {
                modal.classList.remove('active');
                // Re-enable body scroll
                document.body.style.overflow = '';
            }
        }
        
        // Close modal on ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeSizeGuideModal();
            }
        });
        
        // [Remaining JavaScript functions stay the same]
    </script>
    
    <?php include('footer.php'); ?>
</body>
</html>
<?php
$connection->close();
?>
