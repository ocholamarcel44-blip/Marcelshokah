<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "nts_database";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// Handle filters
$whereClause = "1=1";
if (!empty($_GET['filter_date'])) {
  $date = $_GET['filter_date'];
  $whereClause = "DATE(submitted_at) = '$date'";
} elseif (!empty($_GET['filter_month']) && !empty($_GET['filter_year'])) {
  $month = $_GET['filter_month'];
  $year = $_GET['filter_year'];
  $whereClause = "MONTH(submitted_at) = '$month' AND YEAR(submitted_at) = '$year'";
} elseif (!empty($_GET['filter_year'])) {
  $year = $_GET['filter_year'];
  $whereClause = "YEAR(submitted_at) = '$year'";
}

// PDF download for single record
if (isset($_GET['download_id'])) {
  $downloadId = intval($_GET['download_id']);
  $pdfQuery = $conn->query("SELECT * FROM vehicle_data WHERE id = $downloadId LIMIT 1");

  if ($pdfQuery->num_rows > 0) {
    $row = $pdfQuery->fetch_assoc();

    echo "<!DOCTYPE html><html><head>
          <title>Vehicle Upload PDF</title>
          <style>
            body { font-family: Arial; }
            h2 { text-align:center; color:darkblue; }
            table { width:100%; border-collapse:collapse; margin-top:20px; }
            th, td { border:1px solid #ccc; padding:8px; text-align:center; }
            th { background:#007bff; color:white; }
            img { width:200px; }
          </style>
          </head><body onload='window.print()'>";

    echo "<h2>NTSA Vehicle Upload - Plate: {$row['plate_number']}</h2>";
    echo "<table>
            <tr><th>Plate Number</th><th>Signal</th><th>Vehicle Photo</th><th>VT Photo</th><th>Uploaded On</th></tr>
            <tr>
              <td>{$row['plate_number']}</td>
              <td>{$row['sig']}</td>
              <td><img src='{$row['vehicle_photo']}'></td>
              <td><img src='{$row['vt_photo']}'></td>
              <td>{$row['submitted_at']}</td>
            </tr>
          </table>";

    echo "</body></html>";
    exit;
  } else {
    echo "<script>alert('Record not found.');window.location='view_uploads.php';</script>";
  }
}

// ✅ Fetch records for table display (this was missing!)
$result = $conn->query("SELECT * FROM vehicle_data WHERE $whereClause ORDER BY submitted_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Uploads - NTS System</title>
<style>
  body { font-family: Poppins, sans-serif; margin:0; padding:0; }
  a.back-link {
    position: absolute; top: 15px; left: 20px;
    text-decoration: none; background: #007bff; color: white;
    padding: 10px 15px; border-radius: 8px; font-weight: bold;
  }
  a.back-link:hover { background: #0056b3; }
  h1 { text-align:center; color:red; margin-top:70px; }
  .filters { text-align:center; margin:20px 0; }
  .filters input, .filters select { padding:8px; border-radius:5px; border:1px solid #007bff; margin:5px; }
  .filters button { padding:8px 15px; background:#007bff; color:white; border:none; border-radius:5px; }
  .filters button:hover { background:#0056b3; }
  table { width:95%; margin:auto; border-collapse:collapse; }
  th, td { border:1px solid #ccc; padding:10px; text-align:center; }
  th { background:#007bff; color:white; }
  tr:nth-child(even) { background:#f9f9f9; }
  .action-btn { background:green; color:white; padding:5px 10px; border-radius:5px; text-decoration:none; }
  .action-btn:hover { background:darkgreen; }
  footer { text-align:center; padding:10px 0; background:blue; color:white; position:fixed; width:100%; bottom:0; }
</style>
</head>
<body>

<a href="index.html" class="back-link">Home</a>
<h1>Uploaded Vehicle/Motorcycle Records</h1>

<div class="filters">
  <form method="GET" action="view_uploads.php">
    <input type="date" name="filter_date" />
    <select name="filter_month">
      <option value="">Month</option>
      <?php for($m=1;$m<=12;$m++): ?>
        <option value="<?= $m ?>"><?= date("F", mktime(0,0,0,$m,1)); ?></option>
      <?php endfor; ?>
    </select>
    <select name="filter_year">
      <option value="">Year</option>
      <?php for($y=2023;$y<=date("Y");$y++): ?>
        <option value="<?= $y ?>"><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <button type="submit">Apply Filter</button>
    <!-- Download by Date Range Button -->
    <button type="button" id="downloadRangeBtn" style="background:orange;">Download by Date Range</button>

  </form>
    
    <!-- Popup Modal for Date Range Selection -->
<div id="dateRangeModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%;
  background:rgba(0,0,0,0.6); justify-content:center; align-items:center;">
  <div style="background:white; padding:20px 30px; border-radius:10px; width:320px; text-align:center;">
    <h3>Select Date Range</h3>
    <form method="GET" action="download_range.php">
      <label>Start Date:</label><br>
      <input type="date" name="start_date" required><br><br>
      <label>End Date:</label><br>
      <input type="date" name="end_date" required><br><br>
      <button type="submit" style="background:green; color:white; padding:8px 15px; border:none; border-radius:5px;">
        Download PDF
      </button>
      <button type="button" id="closeModal" style="background:red; color:white; padding:8px 15px; border:none; border-radius:5px; margin-left:10px;">
        Cancel
      </button>
    </form>
  </div>
</div>

</div>

<table>
  <tr>
    <th>ID</th>
    <th>Plate Number</th>
    <th>Signal</th>
    <th>Vehicle/Motorcycle Photo</th>
    <th>VT Photo</th>
    <th>Uploaded On</th>
    <th>Action</th>
  </tr>
  <?php if ($result && $result->num_rows > 0): ?>
    <?php while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row['id']; ?></td>
        <td><?= htmlspecialchars($row['plate_number']); ?></td>
        <td><?= htmlspecialchars($row['sig']); ?></td>
        <td><img src="<?= htmlspecialchars($row['vehicle_photo']); ?>" width="120"></td>
        <td><img src="<?= htmlspecialchars($row['vt_photo']); ?>" width="120"></td>
        <td><?= $row['submitted_at']; ?></td>
        <td><a class="action-btn" href="view_uploads.php?download_id=<?= $row['id']; ?>">Download PDF</a></td>
      </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr><td colspan="7" style="text-align:center;">No uploads found.</td></tr>
  <?php endif; ?>
</table>

<footer>© <span id="year"></span> NTS Uploads System</footer>

<script>
document.getElementById("year").textContent = new Date().getFullYear();

// Handle modal open/close
const modal = document.getElementById("dateRangeModal");
const openBtn = document.getElementById("downloadRangeBtn");
const closeBtn = document.getElementById("closeModal");

openBtn.onclick = () => modal.style.display = "flex";
closeBtn.onclick = () => modal.style.display = "none";
window.onclick = (e) => { if (e.target === modal) modal.style.display = "none"; };
</script>
    
</body>
</html>
<?php $conn->close(); ?>
