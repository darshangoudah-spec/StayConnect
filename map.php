<?php
include "config.php";

$id = $_GET['id'] ?? '';

/* FETCH PROPERTY WITH PREPARED STATEMENT */
$query_stmt = mysqli_prepare($conn, "SELECT * FROM properties WHERE id = ?");
mysqli_stmt_bind_param($query_stmt, "s", $id);
mysqli_stmt_execute($query_stmt);
$query_res = mysqli_stmt_get_result($query_stmt);

$lat = 0.0;
$lng = 0.0;

if($query_res && mysqli_num_rows($query_res) > 0) {
    $data = mysqli_fetch_assoc($query_res);
    $lat = floatval($data['latitude'] ?? 0.0);
    $lng = floatval($data['longitude'] ?? 0.0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Map - StayConnect</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
    <!-- LEAFLET CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
</head>
<body>

    <h1 class="title" style="margin-top: 40px;">
        🗺️ Property Location
    </h1>

    <div id="map"></div>

<!-- LEAFLET JS -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>

/* CREATE MAP */
var map = L.map('map').setView(
[<?php echo $lat; ?>,
<?php echo $lng; ?>],
15
);

/* MAP LAYER */
L.tileLayer(
'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
{
attribution:'© OpenStreetMap'
}
).addTo(map);

/* MARKER */
L.marker(
[<?php echo $lat; ?>,
<?php echo $lng; ?>]
).addTo(map)

.bindPopup('🏡 Property Location')
.openPopup();

</script>

</body>
</html>