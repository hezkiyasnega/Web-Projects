<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once 'db_connect.php'; 

header('Content-Type: application/json');


$data = file_get_contents("php://input");
$filters = json_decode($data, true);

// 1. Build WHERE clauses
$where_clauses = [];

// Price Filter (Always present)
$minPrice = $filters['minPrice'] ?? 0;
$maxPrice = $filters['maxPrice'] ?? 350;
$where_clauses[] = "price BETWEEN $minPrice AND $maxPrice";


function build_in_clause($conn, $key, $values, &$clauses) {
    if (!empty($values)) {
        // Sanitize and quote each value using the passed $conn object
        $safe_values = array_map(function($v) use ($conn) {
            // Check if $conn is valid before calling a method on it
            if (!$conn || $conn->connect_error) {
                 // Log or handle the error, but for debugging, let it crash visibly
                 return "''"; // Fallback to avoid fatal error, though a crash is better for debugging
            }
            return "'" . $conn->real_escape_string($v) . "'";
        }, $values);
        $clauses[] = "$key IN (" . implode(',', $safe_values) . ")";
    }
}

// Ensure the filters array has the necessary keys, even if empty
$filters['brands'] = $filters['brands'] ?? [];
$filters['connections'] = $filters['connections'] ?? [];
$filters['platforms'] = $filters['platforms'] ?? [];
$filters['mic_types'] = $filters['mic_types'] ?? [];


build_in_clause($conn, 'brand', $filters['brands'], $where_clauses);
build_in_clause($conn, 'connection', $filters['connections'], $where_clauses);
build_in_clause($conn, 'platform', $filters['platforms'], $where_clauses);
build_in_clause($conn, 'mic_type', $filters['mic_types'], $where_clauses);

// 2. Finalize SQL
$sql = "SELECT id, name, brand, price, connection, platform, mic_type, image_url, rating, review_count, special_tag FROM products";

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}


$result = $conn->query($sql);


if (!$result) {
    http_response_code(500);
    die("SQL Error: " . $conn->error . " | Query: " . $sql);
}

$html_output = '';
$product_count = 0;


if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $product_count++;
        

        $stars = '';
        $full_stars = floor($row['rating']);
        $half_star = ($row['rating'] - $full_stars >= 0.5) ? true : false;
        
        for($i = 0; $i < 5; $i++) {
            if ($i < $full_stars) {
                $stars .= '<i class="fas fa-star"></i>';
            } elseif ($half_star && $i == $full_stars) {
                $stars .= '<i class="fas fa-star-half-alt"></i>';
            } else {
                $stars .= '<i class="far fa-star"></i>';
            }
        }
        

        $card_html = '<div class="product-card" 
            data-connection="'.$row['connection'].'" 
            data-platform="'.$row['platform'].'" 
            data-mic="'.$row['mic_type'].'" 
            data-price="'.$row['price'].'" 
            data-brand="'.$row['brand'].'">';
        
        if ($row['special_tag']) {
            $card_html .= '<span class="best-seller">'.$row['special_tag'].'</span>';
        }
        
        $card_html .= '<button class="wishlist-btn"><i class="far fa-heart"></i></button>';
        $image_url = $row['image_url'] ?: 'https://placehold.co/200x200/506078/ffffff?text=Product';
        $card_html .= '<img src="'.$image_url.'" alt="'.$row['name'].'">';
        $card_html .= '<div class="product-details">';
        $card_html .= '<div class="specs"><span class="spec-tag">SPEC 1</span><span class="spec-tag">SPEC 2</span></div>';
        $card_html .= '<p class="brand">'.ucfirst($row['brand']).'</p>';
        $card_html .= '<h3 class="product-name">'.$row['name'].'</h3>';
        $card_html .= '<div class="rating">'.$stars.' ('.$row['review_count'].')</div>';
        
        $price_parts = explode('.', number_format($row['price'], 2));
        $card_html .= '<p class="price">$'.$price_parts[0].'<sup>'.$price_parts[1].'</sup></p>';
        
        $card_html .= '<p class="shipping">Shipping details here</p>'; 
        $card_html .= '</div></div>';

        $html_output .= $card_html;
    }
} else {
    $html_output = '<p class="no-results-message">No products match your current filters.</p>';
}

$conn->close();


echo json_encode([
    'html' => $html_output,
    'count' => $product_count
]);
?>