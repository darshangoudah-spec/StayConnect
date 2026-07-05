<?php
include "config.php";
$res = mysqli_query($conn, "SELECT * FROM messages");
while ($row = mysqli_fetch_assoc($res)) {
    print_r($row);
}
?>
