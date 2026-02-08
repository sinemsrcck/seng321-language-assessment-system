<?php
if (!isset($path_prefix)) { $path_prefix = ''; }

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$base = "/Seng321_Final";

// role normalize
$role = strtolower(trim($_SESSION["user"]["role"] ?? "learner"));
if ($role === "student") $role = "learner";

// dashboard url
if ($role === "admin") {
  $dashboardUrl = $base . "/admin/dashboard.php";
} elseif ($role === "instructor") {
  $dashboardUrl = $base . "/dashboard/instructor.php";
} else {
  $dashboardUrl = $base . "/dashboard/learner.php";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <div class="logo-wrapper">
  

</div>


  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Chart.js for Graphs -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <link rel="stylesheet" href="<?php echo $path_prefix; ?>assets/style.css">
</head>

<body>
  <div class="container">
    <header class="main-header">
      <a href="<?php echo $path_prefix; ?>pages/home.php">
        <img 
            src="/Seng321_Final/assets/logo2.png" 
            alt="LevelUP English"
            style="height: 120px; width: 130px;">
    </a>

      <nav>
        <ul class="nav-links">

          <!-- Dashboard (her rolde var) -->
          <li>
            <a href="<?php echo $dashboardUrl; ?>" class="<?php echo (isset($page) && $page === 'dashboard') ? 'active' : ''; ?>">
              Dashboard
            </a>
          </li>

          <?php if ($role === "learner"): ?>

            <li><a href="<?php echo $path_prefix; ?>pages/cefr.php" style=" color: #e692beff;" class="<?php echo (isset($page) && $page === 'cefr') ? 'active' : ''; ?>">CEFR & Predictions</a></li>
            <li><a href="<?php echo $path_prefix; ?>pages/reports.php" style=" color: #e692beff;" class="<?php echo (isset($page) && $page === 'reports') ? 'active' : ''; ?>">Reports & Analytics</a></li>
            <li><a href="<?php echo $path_prefix; ?>pages/todo.php" style=" color: #e692beff;" class="<?php echo (isset($page) && $page === 'todo') ? 'active' : ''; ?>">To-Do List</a></li>
            <li><a href="<?= $base ?>/learner/ai_coach.php" style=" color: #e692beff;" class="<?php echo (isset($page) && $page === 'ai') ? 'active' : ''; ?>">AI Coach</a></li>
            


  <li class="dropdown" >
    <button class="dropdown-toggle">
     Classes <span class="arrow">▾</span> </button>
  <ul class="dropdown-menu">
    <li><a href="<?php echo $path_prefix; ?>pages/join_class.php" >Join Class</a></li>
    <li><a href="<?php echo $path_prefix; ?>pages/my_classes.php" >My Classes & Assignments</a></li>
  </ul>
</li>

          

            <li class="dropdown">
  <button class="dropdown-toggle">
    Tests <span class="arrow">▾</span>
  </button>

  <ul class="dropdown-menu">
    
    <li><a href="<?php echo $path_prefix; ?>pages/speaking.php">Speaking</a></li>
    <li><a href="<?php echo $path_prefix; ?>pages/writing.php">Writing</a></li>
    <li><a href="<?php echo $path_prefix; ?>pages/vocabulary.php">Vocabulary</a></li>
    <li><a href="<?php echo $path_prefix; ?>pages/grammar.php">Grammar</a></li>
    <li><a href="<?php echo $path_prefix; ?>pages/reading.php">Reading</a></li>
    <li><a href="<?php echo $path_prefix; ?>pages/listening.php">Listening</a></li>
  </ul>
</li>

            <li><a href="<?php echo $path_prefix; ?>pages/profile.php" class="<?php echo (isset($page) && $page === 'profile') ? 'active' : ''; ?>">Profile</a></li>
            <li><a href="<?php echo $base; ?>/login_part/logout.php">Logout</a></li>


          <?php elseif ($role === "instructor"): ?>

            <li><a href="<?php echo $path_prefix; ?>pages/reports.php" style=" color: #e692beff;" class="<?php echo (isset($page) && $page === 'reports') ? 'active' : ''; ?>">Class Reports</a></li>
            <li><a href="<?php echo $base; ?>/instructor/class_codes.php" style=" color: #e692beff;">Class Codes</a></li>
            <li><a href="<?php echo $base; ?>/instructor/requests.php" style=" color: #e692beff;" >Join Requests</a></li>
            <li><a href="<?php echo $path_prefix; ?>/instructor/assignments.php" style="color: #e692beff;" class="<?php echo (isset($page) && $page === 'assignments') ? 'active' : ''; ?>">Assignments</a></li>
            <li><a href="<?php echo $path_prefix; ?>pages/profile.php" style=" color: #e692beff;" class="<?php echo (isset($page) && $page === 'profile') ? 'active' : ''; ?>">Profile</a></li>
            <li><a href="<?php echo $base; ?>/login_part/logout.php" style=" color: #e692beff;">Logout</a></li>

          <?php else: ?>

            <li><a href="<?php echo $base; ?>/admin/users.php" style=" color: #e692beff;">Manage Users</a></li>
            <li><a href="<?php echo $base; ?>/admin/bulk_upload.php" style=" color: #e692beff;">Bulk Upload</a></li>
            <li><a href="<?php echo $base; ?>/admin/monitor.php" style=" color: #e692beff;">System Monitoring</a></li>

            <li><a href="<?php echo $base; ?>/login_part/logout.php" style=" color: #e692beff;">Logout</a></li>
          <?php endif; ?>

        </ul>
      </nav>
    </header>

    <main>