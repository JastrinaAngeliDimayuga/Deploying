<?php
// SIGN UP: form + save the new user to the database
require_once dirname(__DIR__, 2) . '/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    if (!preg_match('/^[A-Za-z]{5,10}$/', $username)
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 190
        || strlen($password) < 5 || strlen($password) > 10
        || $password !== $confirm) {

        $message = 'Please check your details and try again.';

    } else {

        try {
            db()->prepare(
                'INSERT INTO users (username, email, password_hash)
                 VALUES (:username, :email, :password_hash)'
            )->execute([
                ':username'      => $username,
                ':email'         => $email,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            header('Location: login.php?registered=1');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                $message = 'That username or email is already registered.';
            } else {
                error_log('signup: ' . $e->getMessage());
                $message = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>

<form id="myForm" action="" method="post">
    <main class="container login-container">

        <div class="row justify-content-center">
            <div class="col-12">

                <div class="login-box">
                    <h1>SIGN UP</h1>

                    <?php if ($message !== ''): ?>
                        <div class="text-danger mb-3"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>

                    <div class="input-box">
                        <input type="text"
                            name = "username"
                            id = "username"
                            class="form-control"
                            placeholder="Username">

                        <i class="fa-regular fa-circle-user user-icon"></i>
                    </div>

                    <div class="input-box">
                        <input type= "email"
                            name = "email"
                            id = "email"
                            class="form-control"
                            placeholder="Email">

                        <i class="fa-regular fa-envelope user-icon"></i>
                    </div>

                    <div class="input-box">
                        <input type="password"
                            name = "password"
                            id = "password"
                            class="form-control"
                            placeholder="Password">

                        <i class="fa-solid fa-unlock pass-icon"></i>
                    </div>

                    <div class="input-box">
                        <input type="password"
                            name = "confirm"
                            id = "confirm"
                            class="form-control"
                            placeholder="Confirm Password">

                        <i class="fa-solid fa-unlock pass-icon"></i>
                    </div>


                    <!-- SOCIAL ICONS -->
                    <div class="social-icons">

                        <a href="#" class="tt-icon">
                            <i class="fa-brands fa-tiktok"></i>
                        </a>

                        <a href="#" class="fb-icon">
                            <i class="fa-brands fa-facebook"></i>
                        </a>

                        <a href="#" class="yt-icon">
                            <i class="fa-brands fa-youtube"></i>
                        </a>

                    </div>


                    <!-- SIGN UP BUTTON -->
                <button type="submit" class="btn signup-btn signup-submit"> Sign Up</button>

                    <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Log In</a></p>
</div>
</div>
</div>
</main>

</form>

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

    $.validator.addMethod("lettersOnly", function (value, element) {
            return this.optional(element) || /^[A-Za-z]+$/.test(value);
                    });


            $("#myForm").validate({

                rules:{

                    username:{
                        required: true,
                        minlength: 5,
                        maxlength:10,
                        lettersOnly: true
                    },

                    email:{
                        required:true,
                        email: true,
                        minlength: 5
                    },

                    password:{
                        required: true,
                        minlength: 5,
                        maxlength:10
                    },

                    confirm: {
                        required:true,
                        equalTo: "#password"
                        
                    }

                },

                messages:{

                    username:{
                        required: "Create your username",
                        minlength: "It should be least 5 characters.",
                        maxlength: "It should not be more than 10 characters.",
                        lettersOnly: "It should be letters only"
                    },
                    email:{
                        required: "Enter your Email",
                        email: "Please enter your valid email",
                        minlength: "It should be least 5 characters."
                    },
                    password:{
                        required: "Create your own password",
                        minlength: "It should be least 5 characters.",
                        maxlength: "It should not be more than 10 characters.",
                    },
                    confirm: {
                        required:"Confirm your Password",
                        equalTo: "Password does not match"
                        
                    }

                },

    

            });

        });
</script>