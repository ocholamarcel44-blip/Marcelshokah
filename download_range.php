<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "nts_database";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

if (!empty($_GET['start_date']) && !empty($_GET['end_date'])) {
  $start = $_GET['start_date'];
  $end = $_GET['end_date'];

  $result = $conn->query("SELECT * FROM vehicle_data WHERE DATE(submitted_at) BETWEEN '$start' AND '$end' ORDER BY submitted_at ASC");

  if ($result->num_rows > 0) {
    echo "<!DOCTYPE html><html><head>
          <title>NTSA Range Download</title>
          <style>
            body { font-family: Arial; }
            h2 { text-align:center; color:darkblue; }
            table { width:100%; border-collapse:collapse; margin-top:20px; }
            th, td { border:1px solid #ccc; padding:8px; text-align:center; }
            th { background:#007bff; color:white; }
            img { width:120px; }
          </style>
          </head><body onload='window.print()'>";

    echo "<h2>Vehicle Uploads from $start to $end</h2>";
    echo "<table>
            <tr><th>Plate</th><th>Signal</th><th>Vehicle Photo</th><th>VT Photo</th><th>Uploaded</th></tr>";

    while ($row = $result->fetch_assoc()) {
      echo "<tr>
              <td>{$row['plate_number']}</td>
              <td>{$row['sig']}</td>
              <td><img src='{$row['vehicle_photo']}'></td>
              <td><img src='{$row['vt_photo']}'></td>
              <td>{$row['submitted_at']}</td>
            </tr>";
    }

    echo "</table></body></html>";
  } else {
    echo "<script>alert('No records found in that range.');window.location='view_uploads.php';</script>";
  }
} else {
  echo "<script>alert('Please select a valid date range.');window.location='view_uploads.php';</script>";
}

$conn->close();
?>
