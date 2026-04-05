<?php
// STEP 1: Always start the session
session_start();

// If the user is already logged in, redirect them to the dashboard/feed
if (isset($_SESSION['user_id'])) {
    header('Location: ../feeds/index.php'); // Changed to match the successful login redirect
    exit();
}

// Include the database connection.
// Note: Relative paths like '../inc/connection.php' are usually more reliable.
include('../inc/connection.php');

$error = ''; // Variable to hold the login error message

// STEP 2: Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login_submit'])) {

    $email = $_POST['email'];
    $password = $_POST['password'];

    // STEP 3: Basic validation
    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        // STEP 4: Prepare to query the database to find the user
        $stmt = $conn->prepare("SELECT id, firstname, lastname, password FROM users WHERE email = ? LIMIT 1");
        
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            // STEP 5: Verify the user and password
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                // Use password_verify() to check the hashed password
                if (password_verify($password, $user['password'])) {
                    // SUCCESS! Password is correct.
                    
                    // Regenerate session ID for security (prevents session fixation)
                    session_regenerate_id(true);

                    // Store user data in the session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_firstname'] = $user['firstname'];

                    // Redirect to the main dashboard or feed page
                    header('Location: ../feeds/index.php');
                    $stmt->close();
                    $conn->close();
                    exit();
                } else {
                    // Password is incorrect
                    $error = "Invalid email or password.";
                }
            } else {
                // No user found with that email address
                $error = "Invalid email or password.";
            }
            $stmt->close();
        } else {
            $error = "Database error. Please try again later.";
        }
    }
    $conn->close();
}



?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign In | LinkedIn</title>
    <link rel="icon" href="https://static.licdn.com/sc/h/al2o9zrvru7aqj8e1x2rzsrca">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="login.css" />
    <style>
        /* Simple style for the error message */
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
  </head>

  <body>
    <main>
      <header>
        <div class="logo">
          <a href="/home/index.html">
            <img src="linkedin.svg" alt="LinkedIn Logo" width="150" />
          </a>
        </div>
      </header>
      <section>
        <div class="sign-in-container">
          <h1>Sign in</h1>
          <p>Stay updated on your professional world</p>

            <!-- Display Login Error Message Here -->
            <?php if (!empty($error)): ?>
                <div class="error-message"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

          <!-- HTML FIX: Wrap inputs in a form tag -->
          <form method="POST" action="">
              <div class="form-group">
                <label for="email">Email or Phone</label>
                <!-- HTML FIX: Add name="email" -->
                <input type="text" id="email" name="email" class="input-field" required />
              </div>

              <div class="form-group password-container">
                <label for="password">Password</label>
                <!-- HTML FIX: Add name="password" -->
                <input type="password" id="password" name="password" class="input-field" required />
              </div>

              <a href="#" class="forgot-password">Forgot password?</a>

              <!-- HTML FIX: Make the button type="submit" and give it a name -->
              <button type="submit" name="login_submit" class="submit-btn">Sign in</button>
          </form>

          <div class="divider">
            <span>or</span>
          </div>

          <button class="btn google-btn">
            <img src="google.svg" alt="Google logo" />
            Continue with Google
          </button>
        
          <p class="no-account">
            New to LinkedIn? <a href="signup.php">Join now</a>
          </p>
        </div>

      </section>
    </main>
    <footer>
      <!-- Your footer remains the same -->
       <div class="footer-links">
        <ul>
          <li>
            LinkedIn © 2025
          </li>
          <li><a href="">User Agreement</a></li>
          <li><a href="">Privacy Policy</a></li>
          <li><a href="">Community Guidelines</a></li>
          <li><a href="">Cookie Policy</a></li>
          <li><a href="">Copyright Policy</a></li>
          <li><a href="">Send Feedback</a></li>
          <li><a href="">Language</a></li>
        </ul>
      </div>
    </footer>
  </body>
</html>