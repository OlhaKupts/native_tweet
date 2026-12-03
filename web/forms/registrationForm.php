<div class="register-page">
    <h1><?php echo t('register'); ?></h1>
    <p class="tagline"><?php echo t('register_intro'); ?></p>
    <form action="processes/register.php" method="POST">
        <label><?php echo t('first_name'); ?>
            <input type="text" name="first">
        </label>
        <label><?php echo t('last_name'); ?>
            <input type="text" name="last">
        </label>
        <label><?php echo t('etown_email'); ?>
            <input type="email" name="email" placeholder="you@etown.edu">
        </label>
        <label><?php echo t('country_origin'); ?>
            <select name="country_origin">
            <option value="" selected disabled><?php echo t('select_country'); ?></option>
            <?php
                //Need a dynamic drop down list of countries
                // Define the API URL
                $countryDataURL = $mainURL."/api/countries";
                $countryResponse = getJSONFromURL($countryDataURL);
                $countries = $countryResponse["data"];

                foreach($countries as $country){
                    echo "<option value='".$country["COUNTRY_ID"]."'>";
                    echo $country["COUNTRY_NAME"];
                    echo "</option>";
                }
            ?>
            </select>
        </label>
        <label><?php echo t('native_language'); ?>
            <select name="language_origin">
            <option value="" selected disabled><?php echo t('select_language'); ?></option>
            <?php
                // Language API
                $languageDataURL = $mainURL."/api/languages";
                $languageResponse = getJSONFromURL($languageDataURL);
                $languages = $languageResponse["data"];

                foreach($languages as $language){
                    echo "<option value='".$language["LANGUAGE_ID"]."'>";
                    echo $language["LANGUAGE_NAME"];
                    echo "</option>";
                }
            ?>
            </select>
        </label>
        <label><?php echo t('password'); ?>
            <input type="password" name="pass">
        </label>
        <input type="submit" value="<?php echo t('register'); ?>">
    </form>
    <a href="login.php?page=login"><?php echo t('back_to_login'); ?></a>
