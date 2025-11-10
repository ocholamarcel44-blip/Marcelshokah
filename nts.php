<?php
$servername = "localhost";
$username = "root";    
$password = "";        
$dbname = "nts_database";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $plate = $_POST['plate_number'];
  $sig = $_POST['sig'];

  // Upload directory
  $uploadDir = "uploads/";
  if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
  }

  // Vehicle photo
  $vehiclePhoto = $uploadDir . basename($_FILES["vehicle_photo"]["name"]);
  move_uploaded_file($_FILES["vehicle_photo"]["tmp_name"], $vehiclePhoto);

  // VT photo
  $vtPhoto = $uploadDir . basename($_FILES["vt_photo"]["name"]);
  move_uploaded_file($_FILES["vt_photo"]["tmp_name"], $vtPhoto);

  // Insert into database
  $stmt = $conn->prepare("INSERT INTO vehicle_data (plate_number, sig, vehicle_photo, vt_photo) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("ssss", $plate, $sig, $vehiclePhoto, $vtPhoto);

  if ($stmt->execute()) {
    echo "<script>
            alert('Upload successful!');
            window.location.href='nts.html';
          </script>";
  } else {
    echo "<h3 style='color:red; text-align:center;'>Error saving data.</h3>";
  }

  $stmt->close();
}
$conn->close();
?>
