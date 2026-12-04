<?php
// LOGIN: form + database check
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (($_SESSION['locked_until'] ?? 0) > time()) {

        $message = 'Too many failed attempts. Try again in 5 minutes.';

    } else {

        try {
            // Find the account that was created in Sign Up
            $stmt = db()->prepare(
                'SELECT id, username, password_hash FROM users WHERE username = :username'
            );
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {

                session_regenerate_id(true);
                unset($_SESSION['attempts'], $_SESSION['locked_until']);

                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];

                header('Location: landing.php');
                exit;
            }

            $_SESSION['attempts'] = ($_SESSION['attempts'] ?? 0) + 1;
            $message = 'Incorrect username or password.';

            if ($_SESSION['attempts'] >= 3) {
                $_SESSION['attempts']     = 0;
                $_SESSION['locked_until'] = time() + 300;
                $message = 'Too many failed attempts. Try again in 5 minutes.';
            }

        } catch (PDOException $e) {
            error_log('login: ' . $e->getMessage());
            $message = 'Something went wrong. Please try again.';
        }
    }
}
?>

<main class="container login-container">
    <div class="row justify-content-center">
        <div class="col-12">

            <div class="login-box">
                <form id="myForm" action="" method="post">

                    <h1 class="mb-4">LOGIN</h1>

                    <?php if (isset($_GET['registered'])): ?>
                        <div class="text-success mb-3">Account created. You can log in now.</div>
                    <?php endif; ?>

                    <div class="mb-3 input-box">
                        <input type="text" class="form-control" name="username" id="username" placeholder="Username">
                        <i class="fa-regular fa-circle-user user-icon"></i>
                    </div>

                    <div class="mb-2 input-box">
                        <input type="password" class="form-control" name="password" id="password" placeholder="Password">
                        <i class="fa-solid fa-unlock pass-icon"></i>
                    </div>

                    <div class="text-end mb-4">
                        <div id="login-error"><?= htmlspecialchars($message) ?></div>
                        <a href="#" class="forgot">Forgot Password?</a>
                    </div>

                    <!-- Icon -->
                    <div class="social-icons">
                        <a href="#" class="tt-icon"><i class="fa-brands fa-tiktok"></i></a>
                        <a href="#" class="fb-icon"><i class="fa-brands fa-facebook"></i></a>
                        <a href="#" class="yt-icon"><i class="fa-brands fa-youtube"></i></a>
                    </div>

                    <!-- Login Button -->
                    <button type="submit" class="btn login-btn w-100">Log In</button>

                    <p class="text-center mt-3 mb-0">No account yet? <a href="signup.php">Sign Up</a></p>

                </form>
            </div>

        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.js"
    integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4="
    crossorigin="anonymous"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.22.1/jquery.validate.min.js"
    integrity="sha512-qu7dMuIm2f0KcKZ3BOoP4c+Hn+r4E8PbD2Ro4rmKsOyheCxcwhzQpf6SojA76dn+owqfANzfTFUTkGA+HpHjOA=="
    crossorigin="anonymous"
    referrerpolicy="no-referrer"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

<script>
        $(document).ready(function(){

            $("#myForm").validate({

                rules:{

                    username:{
                        required: true,
                        minlength: 5,
                        maxlength: 10
                    },
                    password:{
                        required: true,
                        minlength: 5,
                        maxlength: 10
                    }
                   
                },

                messages: {


                    username: {
                        required: "Please enter your username.",
                        minlength: "Username must be at least 5 characters.",
                        maxlength: "Username must not be more than 10 characters."
                    },

                    password:{
                        required: "Please enter your password.",
                        minlength: "Password must be at least 5 characters.",
                        maxlength: "Password must not be more than 10 characters."
                    }

                }


            });

        });
</script>