<?php
session_start();
include "config.php";

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, trim($_GET['search'])) : '';
$status = isset($_GET['status']) ? mysqli_real_escape_string($conn, trim($_GET['status'])) : 'all';
$max_rent = isset($_GET['max_rent']) ? intval($_GET['max_rent']) : 0;
$near_places = isset($_GET['near_places']) ? mysqli_real_escape_string($conn, trim($_GET['near_places'])) : '';

$user_lat = isset($_GET['user_lat']) && $_GET['user_lat'] !== '' ? floatval($_GET['user_lat']) : null;
$user_lng = isset($_GET['user_lng']) && $_GET['user_lng'] !== '' ? floatval($_GET['user_lng']) : null;

// Haversine formula to calculate distance in kilometers
function getDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Kilometers
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earth_radius * $c;
}

$conditions = [];

if ($search !== '') {
    $conditions[] = "(p.title LIKE '%$search%' OR p.location LIKE '%$search%' OR p.description LIKE '%$search%')";
}

if ($status !== 'all') {
    $conditions[] = "p.status = '$status'";
}

if ($max_rent > 0) {
    $conditions[] = "CAST(p.rent AS DECIMAL) <= $max_rent";
}

if ($near_places !== '') {
    $conditions[] = "p.near_places LIKE '%$near_places%'";
}

$role = strtolower(trim($_SESSION['role'] ?? 'guest'));
$email = $_SESSION['email'] ?? '';

if ($role === 'owner') {
    $conditions[] = "p.owner_email = '$email'";
}

$where_clause = "";
if (count($conditions) > 0) {
    $where_clause = "WHERE " . implode(" AND ", $conditions);
}

$sql = "SELECT p.*, u.username AS owner_name FROM properties p LEFT JOIN users u ON p.owner_email = u.email $where_clause ORDER BY p.id DESC";
$query = mysqli_query($conn, $sql);

if (!$query) {
    echo '<div class="no-results-container">
            <div class="no-results-emoji">⚠️</div>
            <h3>Error Executing Search Query</h3>
            <p>Please check your filter parameters and try again.</p>
          </div>';
    exit();
}

if (mysqli_num_rows($query) === 0) {
    echo '<div class="no-results-container">
            <div class="no-results-emoji">🔍</div>
            <h3>No premium stays found</h3>
            <p>Try adjusting your filters, budget, or keywords to discover matching homes.</p>
          </div>';
    exit();
}

// Fetch all rows into an array to compute distance and sort
$properties_list = [];
while ($row = mysqli_fetch_assoc($query)) {
    $row['distance'] = null;
    if ($user_lat !== null && $user_lng !== null && !empty($row['latitude']) && !empty($row['longitude'])) {
        $row['distance'] = getDistance($user_lat, $user_lng, floatval($row['latitude']), floatval($row['longitude']));
    }
    $properties_list[] = $row;
}

// Sort by distance (closest first) if location search is active
if ($user_lat !== null && $user_lng !== null) {
    usort($properties_list, function($a, $b) {
        if ($a['distance'] === null && $b['distance'] === null) return 0;
        if ($a['distance'] === null) return 1; // Put nulls at the end
        if ($b['distance'] === null) return -1;
        return ($a['distance'] < $b['distance']) ? -1 : 1;
    });
}

foreach ($properties_list as $property): 
?>
    <div class="card fade-in">
        <!-- UNIFIED SLIDER (VIDEO + IMAGES) -->
        <div class="slider-container" id="slider-<?php echo $property['id']; ?>">
            <!-- COMPARE CHECKBOX -->
            <?php 
            $comp_img = 'uploads/default.jpg';
            if(isset($property['image']) && trim($property['image']) != "") {
                $comp_img = "uploads/" . trim($property['image']);
                if(!file_exists($comp_img) && file_exists("uploads/images/" . trim($property['image']))) {
                    $comp_img = "uploads/images/" . trim($property['image']);
                }
            } elseif(isset($property['images']) && trim($property['images']) != "") {
                $imgs_arr = explode(",", $property['images']);
                if(count($imgs_arr) > 0 && trim($imgs_arr[0]) != "") {
                    $comp_img = "uploads/" . trim($imgs_arr[0]);
                    if(!file_exists($comp_img) && file_exists("uploads/images/" . trim($imgs_arr[0]))) {
                        $comp_img = "uploads/images/" . trim($imgs_arr[0]);
                    }
                }
            }
            ?>
            <?php if ($role !== 'owner'): ?>
                <div class="compare-checkbox-container" style="position: absolute; top: 12px; left: 12px; z-index: 100;">
                    <label class="compare-label" style="display: flex; align-items: center; gap: 6px; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; color: white; cursor: pointer; border: 1px solid rgba(255,255,255,0.15); transition: all 0.3s ease; user-select: none;">
                        <input type="checkbox" class="compare-checkbox" value="<?php echo $property['id']; ?>" data-title="<?php echo htmlspecialchars($property['title']); ?>" data-image="<?php echo htmlspecialchars($comp_img); ?>" onclick="toggleCompareProperty(this)" style="accent-color: var(--primary); cursor: pointer; width: 14px; height: 14px; margin: 0;">
                        ⚖️ Compare
                    </label>
                </div>
            <?php endif; ?>
            <div class="slider-wrapper">
                <!-- 1. VIDEO SLIDE (First slide if exists) -->
                <?php 
                $has_video = false;
                if(isset($property['video']) && trim($property['video']) != ""): 
                    $has_video = true;
                ?>
                    <div class="slider-slide video-slide">
                        <video controls preload="metadata">
                            <source src="uploads/videos/<?php echo trim($property['video']); ?>" type="video/mp4">
                            <source src="videos/<?php echo trim($property['video']); ?>" type="video/mp4">
                            <source src="uploads/<?php echo trim($property['video']); ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                <?php endif; ?>

                <!-- 2. IMAGE SLIDES -->
                <?php
                $has_images = false;
                if(isset($property['images']) && trim($property['images']) != ""){
                    $images = explode(",", $property['images']);
                    if(count($images) > 0 && trim($images[0]) != "") {
                        $has_images = true;
                        foreach($images as $img){
                            $img_trimmed = trim($img);
                            if($img_trimmed != "") {
                                $src = "uploads/" . $img_trimmed;
                                // Dynamic directory resolution
                                if(!file_exists($src) && file_exists("uploads/images/" . $img_trimmed)) {
                                    $src = "uploads/images/" . $img_trimmed;
                                }
                                echo '<div class="slider-slide"><img src="'.$src.'" class="slider-img" alt="Property Image"></div>';
                            }
                        }
                    }
                }
                
                if(!$has_images) {
                    $main_img = trim($property['image'] ?? '');
                    $src = "uploads/" . $main_img;
                    if($main_img != "") {
                        // Dynamic directory resolution
                        if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
                            $src = "uploads/images/" . $main_img;
                        }
                    } else {
                        $src = "uploads/default.jpg";
                    }
                    echo '<div class="slider-slide"><img src="'.$src.'" class="slider-img" alt="Property Image"></div>';
                }
                ?>
            </div>
            
            <!-- Navigation Arrows if total items > 1 -->
            <?php 
            $total_slides = ($has_images ? count($images) : 1) + ($has_video ? 1 : 0);
            if($total_slides > 1): 
            ?>
                <button class="slider-btn prev-btn" onclick="event.stopPropagation(); scrollSlider('slider-<?php echo $property['id']; ?>', -1)">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </button>
                <button class="slider-btn next-btn" onclick="event.stopPropagation(); scrollSlider('slider-<?php echo $property['id']; ?>', 1)">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
            <?php endif; ?>
        </div>

        <!-- CARD BODY -->
        <div class="card-header">
            <h2><?php echo htmlspecialchars($property['title']); ?></h2>
            <?php if(strtolower($property['status'] ?? '') == 'available'): ?>
                <span class="status-badge available">Available ✅</span>
            <?php else: ?>
                <span class="status-badge booked">Booked 📅</span>
            <?php endif; ?>
        </div>

        <div class="card-location" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 4px;">
            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 70%;">
                📍 <?php echo htmlspecialchars($property['location']); ?>
            </span>
            <?php if (isset($property['distance']) && $property['distance'] !== null): ?>
                <span class="distance-badge" style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #10b981; padding: 4px 8px; border-radius: 8px; font-size: 11px; font-weight: 800; white-space: nowrap; box-shadow: 0 2px 10px rgba(16, 185, 129, 0.2);">
                    ⚡ <?php echo number_format($property['distance'], 1); ?> km away
                </span>
            <?php endif; ?>
        </div>
        <div style="font-size: 12.5px; color: var(--accent-gold); font-weight: 700; margin-bottom: 12px; display: flex; align-items: center; gap: 4px;">
            👤 Owner: <?php echo htmlspecialchars($property['owner_name'] ?? 'StayConnect Owner'); ?>
        </div>

        <div class="card-desc">
            <?php echo htmlspecialchars($property['description']); ?>
        </div>

        <div class="landmark-badge">
            🏢 Nearby: <?php echo htmlspecialchars($property['near_places']); ?>
        </div>

        <!-- CARD BOTTOM -->
        <div class="card-bottom">
            <div>
                <span class="rent-amount">₹ <?php echo htmlspecialchars($property['rent']); ?></span>
                <span class="rent-label">per month</span>
            </div>
        </div>

        <!-- BUTTON ACTIONS -->
        <div class="card-actions">
            <a href="property_details.php?id=<?php echo $property['id']; ?>" class="btn-action details">
                📄 Details
            </a>
            <?php if(empty($email) || $email !== $property['owner_email']): ?>
                <a href="report_property.php?id=<?php echo $property['id']; ?>" class="btn-action report">
                    🚩 Report
                </a>
            <?php endif; ?>
            <a href="https://wa.me/916360297583?text=Hi!%20I'm%20interested%20in%20your%20property%20'<?php echo urlencode($property['title']); ?>'%20listed%20on%20StayConnect." target="_blank" class="btn-action chat">
                💬 Chat
            </a>
        </div>
    </div>
<?php endforeach; ?>
