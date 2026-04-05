<?php
session_start();

// Include the connection file ONCE at the top.
include('../inc/connection.php');

$error = []; // Array to hold all server-side validation errors.

// Only proceed if the form was submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit'])) {

    // --- STEP 1: Basic Input Validation ---
    $email = trim($_POST['email'] ?? '');
    $raw_password = $_POST['password'] ?? '';
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $role = $_POST['role'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $regdate = date('Y-m-d H:i:s');

    //Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error[] = "A valid email is required.";
    if (empty($raw_password) || strlen($raw_password) < 6) $error[] = "Password must be at least 6 characters.";
    if (empty($firstname)) $error[] = "First name is required.";
    if (empty($lastname)) $error[] = "Last name is required.";
    if (empty($role)) $error[] = "Role is required.";
    if (empty($gender)) $error[] = "Gender is required.";
    if (empty($dob) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $dob)) $error[] = "A valid Date of Birth is required (YYYY-MM-DD).";

    $digits_only_phone = preg_replace('/\D/', '', $phone);
    if (empty($phone)) {
        $error[] = "Phone number is required.";
    } elseif (strlen($digits_only_phone) != 11) {
        $error[] = "Please enter a valid phone number with exactly 11 digits.";
    }

    // --- STEP 2: Database Checks (only if initial validation passes) ---
    if (empty($error)) {

        // Check 2a: See if email already exists
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        if ($stmt_check) {
            $stmt_check->bind_param("s", $email);
            $stmt_check->execute();
            $stmt_check->store_result();

            if ($stmt_check->num_rows > 0) {
                $error[] = "This email address is already registered. Please sign in or use a different email.";
            }
            $stmt_check->close();
        } else {
            // This happens if the prepare() itself fails, a server error.
            $error[] = "Database error. Please try again later.";
        }

        // --- STEP 3: Final Insert (only if ALL previous checks passed) ---
        if (empty($error)) {
            $password = password_hash($raw_password, PASSWORD_DEFAULT);
            
            // Start transaction to ensure data consistency
            $conn->begin_transaction();
            
            try {
                // Insert user into users table (without role column)
                $stmt_insert = $conn->prepare("INSERT INTO users (email, password, firstname, lastname, gender, dob, phone, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt_insert) {
                    $stmt_insert->bind_param("ssssssss", $email, $password, $firstname, $lastname, $gender, $dob, $phone, $regdate);

                    if ($stmt_insert->execute()) {
                        $user_id = $conn->insert_id; // Get the ID of the newly inserted user
                        $stmt_insert->close();
                        
                        // Now handle the role assignment
                        if (!empty($role)) {
                            // First, ensure the role exists in roles table
                            $stmt_role = $conn->prepare("INSERT IGNORE INTO roles (role_name) VALUES (?)");
                            $stmt_role->bind_param("s", $role);
                            $stmt_role->execute();
                            $stmt_role->close();
                            
                            // Get the role ID
                            $stmt_get_role = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
                            $stmt_get_role->bind_param("s", $role);
                            $stmt_get_role->execute();
                            $role_result = $stmt_get_role->get_result();
                            $role_data = $role_result->fetch_assoc();
                            $stmt_get_role->close();
                            
                            if ($role_data) {
                                // Insert user-role relationship
                                $stmt_user_role = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
                                $stmt_user_role->bind_param("ii", $user_id, $role_data['id']);
                                $stmt_user_role->execute();
                                $stmt_user_role->close();
                            }
                        }
                        
                        // Commit the transaction
                        $conn->commit();
                        
                        // SUCCESS! Redirect to feeds page
                        $conn->close();
                        header('Location: ../feeds/index.php?signup=success');
                        exit(); // Stop the script immediately.
                    } else {
                        // Rollback on error
                        $conn->rollback();
                        $error[] = "Could not create account. Please try again.";
                    }
                    $stmt_insert->close();
                } else {
                    $conn->rollback();
                    $error[] = "Database error. Please try again later.";
                }
            } catch (Exception $e) {
                // Rollback on any exception
                $conn->rollback();
                $error[] = "Database error. Please try again later.";
            }
        }
    }
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | LinkedIn</title>
    <link rel="icon" href="https://static.licdn.com/sc/h/al2o9zrvru7aqj8e1x2rzsrca">
    <link rel="stylesheet" href="signup.css">
    <style>
        /* Basic CSS - You can move this to an external signup.css file */

        .signup-card {
            background-color: #fff;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Error Message Styling */
        .php-error-messages {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .php-error-messages ul {
            margin: 0;
            padding-left: 20px;
        }

        .step-error {
            color: #d93025;
            font-size: 12px;
            margin-top: 5px;
            min-height: 15px;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }


        /* Multi-step Logic */
        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
            animation: fadeIn 0.5s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        p.terms-text,
        p.signin-link {
            font-size: 12px;
            text-align: center;
            color: #555;
            margin: 16px 0;
        }
    </style>
</head>

<body>
    <main>
        <header>
            <div class="logo">
                <a href="/home/index.html">
                    <img src="linkedin.svg" alt="LinkedIn Logo" width="140px">
                </a>
            </div>
        </header>
        <section>
            <div class="form-header">
                Make the most of your professional life
            </div>

            <!-- This is for displaying PHP errors if the FINAL submission fails -->
            <?php if (!empty($error)): ?>
                <div class="php-error-messages">
                    <strong>Please correct the following errors:</strong>
                    <ul>
                        <?php foreach ($error as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="signup-card">
                <!-- Use one form tag that wraps all steps -->
                <form id="signup-form" method="POST" action="signup.php" novalidate>

                    <!-- Step 1: Email and Password -->
                    <div class="form-step active" id="step-1">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                            <div class="step-error" id="email-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="password">Password (6+ characters)</label>
                            <div class="input-wrapper">
                                <input type="password" id="password" name="password" required minlength="6">
                                <button type="button" class="show-password">Show</button>
                            </div>
                            <div class="step-error" id="password-error"></div>
                        </div>
                        <p class="terms-text">
                            By clicking Agree & Join, you agree to the LinkedIn
                            <a href="#">User Agreement</a>, <a href="#">Privacy Policy</a>, and <a href="#">Cookie Policy</a>.
                        </p>
                        <button type="button" class="btn btn-primary next-btn">Agree & Join</button>
                        <div class="divider">or</div>

                        <button type="button" class="btn btn-outline">
                            <svg class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
                                <path fill="#FFC107"
                                    d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z" />
                                <path fill="#FF3D00"
                                    d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z" />
                                <path fill="#4CAF50"
                                    d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z" />
                                <path fill="#1976D2"
                                    d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z" />
                            </svg>
                            Continue with Google
                        </button>

                        <button type="button" class="btn btn-outline">
                            
                            Continue with Microsoft
                        </button>

                        <p class="signin-link">
                            Already on LinkedIn? <a href="login.php">Sign in</a>
                        </p>
                    </div>

                    <!-- Step 2: First Name and Last Name -->
                    <div class="form-step" id="step-2">
                        <div class="form-group">
                            <label for="firstname">First name</label>
                            <input type="text" id="firstname" name="firstname" required>
                            <div class="step-error" id="firstname-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="lastname">Last name</label>
                            <input type="text" id="lastname" name="lastname" required>
                            <div class="step-error" id="lastname-error"></div>
                        </div>
                        <div class="btn-group">
                            <!-- <button type="button" class="btn btn-secondary prev-btn">Previous</button> -->
                            <button type="button" class="btn btn-primary next-btn">Next</button>
                        </div>
                    </div>

                    <!-- Step 3: Additional Details -->
                    <div class="form-step" id="step-3">
                        <div class="form-group">
                            <label for="gender">Role</label>
                            <select id="role" name="role" required style="width:100%; padding:10px; border-radius: 4px; border: 1px solid #ccc;">
                                <option value="">-- Please Select --</option>
                                <option value="creator">Creator</option>
                                <option value="influencer">Business</option>
                                <option value="regular">Personal</option>
                            </select>
                            <div class="step-error" id="role-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender" required style="width:100%; padding:10px; border-radius: 4px; border: 1px solid #ccc;">
                                <option value="">-- Please Select --</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                                <option value="prefer_not_to_say">Prefer not to say</option>
                            </select>
                            <div class="step-error" id="gender-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="dob">Date of Birth</label>
                            <input type="date" id="dob" name="dob" required>
                            <div class="step-error" id="dob-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" required>
                            <div class="step-error" id="phone-error"></div>
                        </div>
                        <div class="btn-group">
                            <!-- <button type="button" class="btn btn-secondary prev-btn">Previous</button> -->
                            <!-- This is the FINAL submit button -->
                            <button type="submit" name="submit" class="btn btn-primary">Create Account</button>
                        </div>
                    </div>
                </form>
                
            </div>
        </section>
    </main>
    <footer>
        <div class="footer-links">
            <ul>
                <li>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 56 14" id="linkedin-logo-xxsmall"
                        aria-hidden="true" role="none" data-supported-dps="56x14" fill="black" width="56"
                        height="14" focusable="false" class="lazy-loaded" aria-busy="false">
                        <g>
                            <path class="background-mercado"
                                d="M22.1 8.2l3.09 3.8h-2.44L20 8.51V12h-2V2h2v5.88L22.54 5h2.55zm-8-3.4A2.71 2.71 0 0011.89 6V5H10v7h2V8.73a1.74 1.74 0 011.66-1.93C14.82 6.8 15 7.94 15 8.73V12h2V8.29c0-2.2-.73-3.49-2.86-3.49zM32 8.66a4.22 4.22 0 010 .44h-5.25v.07a1.79 1.79 0 001.83 1.43 2.51 2.51 0 001.84-.69l1.33 1a4.31 4.31 0 01-3.25 1.29 3.49 3.49 0 01-3.7-3.75 3.58 3.58 0 013.76-3.65C30.44 4.8 32 6.13 32 8.66zm-1.86-.86a1.46 1.46 0 00-1.59-1.4 1.64 1.64 0 00-1.8 1.4zM2 2H0v10h6v-2H2zm36 0h2v10h-1.89v-.7a2.44 2.44 0 01-2 .9 3.41 3.41 0 01-3.31-3.7 3.36 3.36 0 013.3-3.7 2.62 2.62 0 011.9.7zm.15 6.5a1.63 1.63 0 00-1.62-1.85A1.76 1.76 0 0034.9 8.5a1.76 1.76 0 001.63 1.85 1.63 1.63 0 001.62-1.85zM8 1.8A1.27 1.27 0 006.75 3a1.25 1.25 0 002.5 0A1.27 1.27 0 008 1.8zM7 12h2V5H7zM56 1v12a1 1 0 01-1 1H43a1 1 0 01-1-1V1a1 1 0 011-1h12a1 1 0 011 1zM46 5h-2v7h2zm.25-2a1.25 1.25 0 00-2.5 0 1.25 1.25 0 002.5 0zM54 8.29c0-2.2-.73-3.49-2.86-3.49A2.71 2.71 0 0048.89 6V5H47v7h2V8.73a1.74 1.74 0 011.66-1.93C51.82 6.8 52 7.94 52 8.73V12h2z">
                            </path>
                        </g>
                    </svg>
                    &copy; 2025
                </li>
                <li><a href="">About</a></li>
                <li><a href="">Accessibility</a></li>
                <li><a href="">User Agreement</a></li>
                <li><a href="">Privacy Policy</a></li>
                <li><a href="">Cookie Policy</a></li>
                <li><a href="">Copyright Policy</a></li>
                <li><a href="">Brand Policy</a></li>
                <li><a href="">Guest Controls</a></li>
                <li><a href="">Community Guidelines</a></li>
                <li><a href="">Language &#x25BC;</a></li>
            </ul>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // --- ELEMENTS ---
            const steps = Array.from(document.querySelectorAll('.form-step'));
            const nextButtons = document.querySelectorAll('.next-btn');
            const prevButtons = document.querySelectorAll('.prev-btn');
            const form = document.getElementById('signup-form');

            let currentStep = 0;

            // --- FUNCTIONS ---
            function showStep(stepIndex) {
                steps.forEach((step, index) => {
                    step.classList.toggle('active', index === stepIndex);
                });
            }

            function showError(elementId, message) {
                document.getElementById(elementId + '-error').textContent = message;
                document.getElementById(elementId).style.borderColor = '#d93025';
            }

            function clearError(elementId) {
                document.getElementById(elementId + '-error').textContent = '';
                document.getElementById(elementId).style.borderColor = '#ccc';
            }

            function validateStep(stepIndex) {
                let isValid = true;
                const currentStepEl = steps[stepIndex];

                currentStepEl.querySelectorAll('.step-error').forEach(el => el.textContent = '');
                currentStepEl.querySelectorAll('input, select').forEach(el => el.style.borderColor = '#ccc');

                if (stepIndex === 0) { // Step 1 validation
                    const email = document.getElementById('email');
                    const password = document.getElementById('password');

                    // --- MODIFIED: More robust email regex ---
                    if (!/^\S+@\S+\.\S+$/.test(email.value)) {
                        showError('email', 'Please enter a valid email address.');
                        isValid = false;
                    } else {
                        clearError('email');
                    }

                    if (password.value.length < 6) {
                        showError('password', 'Password must be at least 6 characters long.');
                        isValid = false;
                    } else {
                        clearError('password');
                    }
                }

                if (stepIndex === 1) { // Step 2 validation
                    const firstname = document.getElementById('firstname');
                    const lastname = document.getElementById('lastname');

                    if (firstname.value.trim() === '') {
                        showError('firstname', 'First name is required.');
                        isValid = false;
                    } else {
                        clearError('firstname');
                    }
                    if (lastname.value.trim() === '') {
                        showError('lastname', 'Last name is required.');
                        isValid = false;
                    } else {
                        clearError('lastname');
                    }
                }

                if (stepIndex === 2) {
                    const role = document.getElementById('role');
                    const gender = document.getElementById('gender');
                    const dob = document.getElementById('dob');
                    const phone = document.getElementById('phone');

                    if (role.value === '') {
                        showError('role', 'Please select your role.');
                        isValid = false;
                    } else {
                        clearError('role');
                    }
                    if (gender.value === '') {
                        showError('gender', 'Please select your gender.');
                        isValid = false;
                    } else {
                        clearError('gender');
                    }
                    if (dob.value === '') {
                        showError('dob', 'Date of birth is required.');
                        isValid = false;
                    } else {
                        clearError('dob');
                    }

                    // --- JAVASCRIPT CORRECTION FOR 11 DIGITS ---
                    const phoneDigits = phone.value.replace(/\D/g, ''); // Remove all non-digit characters
                    if (phoneDigits.length !== 11) { // Check if length is NOT 11
                        showError('phone', 'Please enter a valid phone number with exactly 11 digits.');
                        isValid = false;
                    } else {
                        clearError('phone');
                    }
                }

                return isValid;
            }

            // --- EVENT LISTENERS ---
            nextButtons.forEach(button => {
                button.addEventListener('click', () => {
                    if (validateStep(currentStep)) {
                        currentStep++;
                        if (currentStep < steps.length) {
                            showStep(currentStep);
                        }
                    }
                });
            });

            prevButtons.forEach(button => {
                button.addEventListener('click', () => {
                    currentStep--;
                    if (currentStep >= 0) {
                        showStep(currentStep);
                    }
                });
            });

            form.addEventListener('submit', (event) => {
                if (!validateStep(currentStep)) {
                    event.preventDefault();
                }
            });

            document.querySelector('.show-password').addEventListener('click', function() {
                const passwordInput = document.getElementById('password');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    this.textContent = 'Hide';
                } else {
                    passwordInput.type = 'password';
                    this.textContent = 'Show';
                }
            });

            showStep(currentStep);
        });
    </script>

</body>

</html>