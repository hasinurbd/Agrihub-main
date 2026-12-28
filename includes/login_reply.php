<?php
/*
| Answers for auth/login.php and auth/register.php.
| home.js asks for JSON (reply=json). Other visits go to the popup on the page.
*/
function loginPopupUrl($view, $next, $extra = '')
{
    return '../' . ($next === 'cart' ? 'cart.php' : 'index.php') . '?' . $view . '=1' . $extra;
}

// $error is '' when it worked. $goTo is relative to the auth folder.
function loginReply($error, $goTo)
{
    if (($_POST['reply'] ?? '') === 'json') {
        header('Content-Type: application/json');
        echo json_encode(['error' => $error, 'go' => preg_replace('#^\.\./#', '', $goTo)]);
        exit;
    }

    if ($error !== '') {
        $_SESSION['login_error'] = $error;
    }
    header('Location: ' . $goTo);
    exit;
}
