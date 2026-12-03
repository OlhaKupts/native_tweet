<div class="register-page">
    <h1>Register</h1>
    <p class="tagline">Meet new people. Share your culture. Different backgrounds, one world.</p>
    <form action="processes/register.php" method="POST">
        <label>First Name
            <input type="text" name="first">
        </label>
        <label>Last Name
            <input type="text" name="last">
        </label>
        <label>Email
            <input type="email" name="email" placeholder="you@etown.edu">
        </label>
        <label>Country of Origin
            <select name="country_origin">
            <option value="" selected disabled>Choose Country</option>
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
        <label>Spoken Language
            <select name="language_origin">
            <option value="" selected disabled>Choose Language</option>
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
        <label>Password
            <input type="password" name="pass">
        </label>
        <input type="submit" value="Register">
    </form>
