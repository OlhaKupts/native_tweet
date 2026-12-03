
<?php if ($page === "forgot-password") { ?>

    <h2><?php echo t('forgot_password'); ?></h2>

    <div class="w3-section" id="forgot-password-form">

        <form action="processes/login.php" method="POST">

            <input type="hidden" name="action" value="forgot-password">

            <label><?php echo t('etown_email'); ?>:
                <input type="email" name="email"
                       placeholder="you@etown.edu" required>
            </label>
            <BR><BR>

            <label><?php echo t('new_password'); ?>:
                <input type="password" name="new_password"
                       minlength="8" required>
            </label>
            <BR><BR>

            <label><?php echo t('confirm_password'); ?>:
                <input type="password" name="confirm_password"
                       minlength="8" required>
            </label>
            <BR><BR>

            <input type="submit" value="<?php echo t('reset_password'); ?>">

        </form>

        <a href="login.php?page=login"><?php echo t('back_to_login'); ?></a>

    </div>

<?php } else { ?>

    <h2><?php echo t('login'); ?></h2>

    <div class="w3-section" id="login-form">

        <form action="processes/login.php" method="POST">

            <label><?php echo t('etown_email'); ?>:
                <input type="email" name="user" placeholder="you@etown.edu" autocomplete="username" required>
            </label>
            <BR><BR>

            <label><?php echo t('password'); ?>:
                <input type="password" name="pass" autocomplete="current-password" required>
            </label>
            <BR><BR>

            <input type="submit" value="<?php echo t('login'); ?>"><BR>

        </form>

        <a href="login.php?page=register"><?php echo t('register'); ?></a>
        &nbsp; | &nbsp;
        <a href="login.php?page=forgot-password"><?php echo t('forgot_password'); ?></a>

    </div>

<?php } ?>
