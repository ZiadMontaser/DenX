<?php
require __DIR__ . '/app/views/page.php';
require __DIR__ . '/app/staff.php';

$user = current_user();
if ($user) {
    redirect(home_page($user['type']));
}

$error = '';
$name = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = in_text($_POST, 'uname', 200, 'Username');
    $password = isset($_POST['psw']) && is_string($_POST['psw']) ? $_POST['psw'] : '';
    if (!csrf_valid()) {
        $error = 'This page was open for too long. Please try again.';
    } elseif ($name === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $staff = sign_in($name, $password);
        if (!$staff) {
            sleep(1); // slows down password guessing
            $error = 'The username or password is not correct.';
        } elseif ($staff['hidden']) {
            $error = 'This account has been blocked by the admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION = array('id' => (int) $staff['id']);
            csrf_token();
            redirect(home_page((int) $staff['type']));
        }
    }
}
$token = csrf_token();
page_headers();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in - DenX</title>
    <link rel="icon" href="assets/img/ClinicLog.png">
    <link rel="stylesheet" href="<?php echo h(asset('assets/vendor/app/bootstrap.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo h(asset('assets/css/app.css')); ?>">
</head>

<body class="login-page">
    <main class="login-card">
        <img src="assets/img/ClinicLog.png" alt="">
        <h1>Welcome back</h1>
        <?php if ($error !== '') { ?>
        <div class="alert alert-danger" role="alert"><?php echo h($error); ?></div>
        <?php } ?>
        <form action="login.php" method="post">
            <input type="hidden" name="csrf" value="<?php echo h($token); ?>">
            <div class="form-group">
                <label for="uname">Username</label>
                <input type="text" name="uname" id="uname" class="form-control" value="<?php echo h($name); ?>" autocomplete="username" required <?php echo $name === '' ? 'autofocus' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="psw">Password</label>
                <input type="password" name="psw" id="psw" class="form-control" autocomplete="current-password" required <?php echo $name === '' ? '' : 'autofocus'; ?>>
            </div>
            <div class="checkbox"><label><input type="checkbox" onclick="document.getElementById('psw').type = this.checked ? 'text' : 'password'"> Show password</label></div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
    </main>
</body>

</html>
