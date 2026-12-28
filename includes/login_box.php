<?php
/*
| Login and "Create an account" popup on the public pages.
| ?login=1 or ?register=1 opens it. home.js sends the forms in the background.
| Without JavaScript the forms still work: auth/*.php comes back here with the error.
*/
$loginNext = basename($_SERVER['SCRIPT_NAME']) === 'cart.php' ? 'cart' : '';
$loginView = isset($_GET['register']) ? 'register' : (isset($_GET['login']) ? 'login' : '');
$loginError = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
$loginEmail = $_COOKIE['agrihub_email'] ?? '';
?>
<dialog class="login-box" id="loginBox" aria-label="Login"<?= $loginView ? ' open' : '' ?>>
    <button type="button" class="login-close" data-login-close aria-label="Close">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
    <img class="login-logo" src="assets/images/agrihub-logo.png" alt="AgriHub">
    <p class="notice notice-ok" data-login-done<?= isset($_GET['registered']) ? '' : ' hidden' ?>><?= t('Your account is ready. Log in to continue.') ?></p>

    <form method="POST" action="auth/login.php" data-view="login"<?= $loginView === 'register' ? ' hidden' : '' ?>>
        <h2><?= t('Welcome back') ?></h2>
        <p class="notice notice-bad" role="alert"<?= $loginError && $loginView !== 'register' ? '' : ' hidden' ?>><?= e($loginError) ?></p>
        <input type="hidden" name="next" value="<?= $loginNext ?>">
        <label><?= t('Email address') ?><input type="email" name="email" value="<?= e($loginEmail) ?>" required autocomplete="username"></label>
        <label><?= t('Password') ?><input type="password" name="password" required autocomplete="current-password"></label>
        <div class="login-row">
            <label class="login-check"><input type="checkbox" name="remember"<?= $loginEmail !== '' ? ' checked' : '' ?>><?= t('Remember me') ?></label>
            <label class="login-check"><input type="checkbox" data-show-password><?= t('Show password') ?></label>
        </div>
        <button type="submit" class="btn btn-main btn-big"><?= t('Login') ?></button>
        <p class="login-switch"><?= t('New to AgriHub?') ?> <a href="?register=1" data-login-view="register"><?= t('Create an account') ?></a></p>
    </form>

    <form method="POST" action="auth/register.php" data-view="register"<?= $loginView === 'register' ? '' : ' hidden' ?>>
        <h2><?= t('Create your account') ?></h2>
        <p class="notice notice-bad" role="alert"<?= $loginError && $loginView === 'register' ? '' : ' hidden' ?>><?= e($loginError) ?></p>
        <input type="hidden" name="next" value="<?= $loginNext ?>">
        <label><?= t('Full name') ?><input type="text" name="full_name" maxlength="100" required autocomplete="name"></label>
        <label><?= t('Email address') ?><input type="email" name="email" maxlength="150" required autocomplete="email"></label>
        <label><?= t('Phone number') ?><input type="tel" name="phone" maxlength="30" required autocomplete="tel"></label>
        <label><?= t('Password, at least 6 characters') ?><input type="password" name="password" minlength="6" required autocomplete="new-password"></label>
        <label><?= t('Password again') ?><input type="password" name="confirm_password" minlength="6" required autocomplete="new-password"></label>
        <button type="submit" class="btn btn-main btn-big"><?= t('Create account') ?></button>
        <p class="login-switch"><?= t('Already have an account?') ?> <a href="?login=1" data-login-view="login"><?= t('Login') ?></a></p>
    </form>
</dialog>
