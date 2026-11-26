<!DOCTYPE html>
<html>
<head>
  <title>Bulk Upload – Emergency Numbers</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-form">

  <a href="emergency.php" class="admin-back-btn">← Back to Emergency</a>

  <h2>Bulk Upload – Emergency Numbers</h2>

  <form method="post" enctype="multipart/form-data">

    <div class="form-group">
      <label>Select CSV File</label>
      <input type="file" name="csv_file" accept=".csv" required>
    </div>

    <div class="form-group">
      <label>Expected CSV Format</label>
      <small>
        name, phone_number, priority
      </small>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save">Upload & Preview</button>
      <a href="emergency.php" class="btn-cancel">Cancel</a>
    </div>

  </form>

</div>

</body>
</html>
