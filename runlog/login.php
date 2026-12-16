<?php

$isPostback = (isset($_POST['isPostBack']) && $_POST['isPostBack'] == 1);

$memberEmail = null;
if (isset($_POST['memberEmail']))
{
    $memberEmail = $_POST['memberEmail'];
}

$memberPassword = null;
if (isset($_POST['memberPassword']))
{
    $memberPassword = $_POST['memberPassword'];
}

$rememberMe = true;
if ($isPostback && !isset($_POST['rememberMe']))
{
    $rememberMe = false;
}

$loginError = false;
if ($isPostback)
{
    require_once 'php/member_authentication.php';
    $memberAuthentication = new memberAuthentication();
    if ($memberAuthentication->login($memberEmail, $memberPassword, $rememberMe))
    {
        header("Location: runlog.php");
        exit();
    }
    else
    {
        $loginError = true;
    }
}

require_once 'php/html_page_init.php';
?>
<!DOCTYPE HTML>
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<html dir="RTL">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>רצי הבירה - כניסה ליומן הריצה</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href='./css/runlog.css?v=<?php echo CSS_VERSION;?>' rel='stylesheet' type='text/css'/>
<script src="./js/jquery.min.js" type="text/javascript"></script>
<script>
    $(document).ready(function() {
        $('#memberEmail').bind('invalid', function(){
            this.setCustomValidity("");
            if (!this.validity.valid) {
                if ($(this).val() == '')
                {
                    this.setCustomValidity("נא להזין אימייל");
                }
                else
                {
                    this.setCustomValidity("נא להזין אימייל חוקי");
                }
            }
        });
        $('#memberPassword').bind('invalid', function(){
            this.setCustomValidity("");
            if (!this.validity.valid) {
                this.setCustomValidity("נא להזין סיסמא");
            }
        });
    });
</script>
<style>
    #loginContainer {
        width: 100%;
        max-width: 390px;
        margin: 56px auto 48px;
        padding: 28px 26px;
        box-sizing: border-box;
        background: #ffffff;
        border: 1px solid #e9d5ff;
        border-radius: 18px;
        box-shadow: 0 14px 36px rgba(76, 29, 149, 0.10);
    }

    .loginBrandHeader {
        text-align: center;
        margin-bottom: 22px;
    }

    .loginBrandHeader img {
        width: 74px;
        height: 74px;
        object-fit: contain;
        border-radius: 16px;
        background: #faf8ff;
        border: 1px solid #e9d5ff;
        padding: 6px;
        margin-bottom: 10px;
    }

    .loginBrandHeader h1 {
        font-family: "Rubik", "Heebo", sans-serif;
        font-size: 22px;
        font-weight: 800;
        color: #1e1035;
        margin-bottom: 4px;
    }

    .loginBrandHeader p {
        font-size: 13px;
        color: #6b587b;
    }

    #login .formRow {
        margin-top: 14px;
        display: flex;
        flex-direction: column;
    }

    #login .formRowCaption {
        display: block;
        font-weight: 700;
        font-size: 13px;
        color: #4c1d95;
        margin-bottom: 6px;
    }

    #memberEmail,
    #memberPassword {
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
        font-size: 15px;
        border: 1px solid #d8b4fe;
        border-radius: 10px;
        background: #faf8ff;
        box-sizing: border-box;
    }

    #memberEmail:focus,
    #memberPassword:focus {
        background: #ffffff;
        border-color: #6d28d9;
        box-shadow: 0 0 0 3px rgba(192, 132, 252, 0.28);
    }

    #errorMsg {
        display: block;
        padding: 9px 12px;
        border-radius: 10px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        font-weight: 700;
        font-size: 13px;
        text-align: center;
    }

    #rememberMeRow {
        flex-direction: row !important;
        align-items: center;
        gap: 8px;
        margin-top: 14px;
        color: #49365c;
        font-size: 13px;
    }

    #login input[type="submit"] {
        width: 100%;
        min-height: 44px;
        margin-top: 6px;
        font-size: 16px;
        font-weight: 800;
        border-radius: 999px;
        background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82);
        box-shadow: 0 6px 18px rgba(109, 40, 217, 0.25);
    }

    #login input[type="submit"]:hover {
        background: linear-gradient(135deg, #5b21b6, #7c3aed 45%, #ec4899);
    }

    @media screen and (max-width: 767px) {
        #loginContainer {
            width: calc(100% - 24px);
            margin-top: 26px;
            padding: 22px 18px;
        }
    }
</style>
</head>
<body>
    <?php require 'widgets/header.php'; ?>
    <div id="loginContainer">
        <div class="loginBrandHeader">
            <img src="../logo.jpeg" alt="מועדון רצי הבירה" onerror="this.style.display='none'">
            <h1>כניסה ליומן הריצה</h1>
            <p>מועדון רצי הבירה • Capital Runners</p>
        </div>
        <form id="login" method="post">
            <div class="formRow">
                <label class="formRowCaption" for="memberEmail">אימייל</label>
                <input type="email" id="memberEmail" name="memberEmail" value="<?php echo htmlspecialchars((string)$memberEmail, ENT_QUOTES, 'UTF-8'); ?>" required dir="ltr" placeholder="name@example.com">
            </div>
            <div class="formRow">
                <label class="formRowCaption" for="memberPassword">סיסמא</label>
                <input type="password" id="memberPassword" name="memberPassword" value="" required dir="ltr">
            </div>
            <div class="formRow" <?php if (!$loginError) {?>style="display:none;"<?php } ?>>
                <span id="errorMsg">אימייל או סיסמא שגויים</span>
            </div>
            <div class="formRow" id="rememberMeRow">
                <input type="checkbox" id="rememberMe" name="rememberMe" <?php if ($rememberMe){ ?>checked<?php } ?>>
                <label for="rememberMe">זכור אותי במחשב זה</label>
            </div>
            <div class="formRow">
                <input type="submit" value="כניסה ליומן">
            </div>
            <input type="hidden" id="isPostBack" name="isPostBack" value="1">
        </form>
    </div>
</body>
</html>
