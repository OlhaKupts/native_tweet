<?PHP

ini_set('display_errors', 1);
error_reporting(E_ALL & ~E_NOTICE);
session_start();
require_once __DIR__ . "/../../includes/config.php";
/*
------------------------------------------------------------
Make sure the page was accessed using POST.
------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php?page=profile");
    exit;
}
/*
------------------------------------------------------------
Read form values.
------------------------------------------------------------
*/
$languageId = $_POST["language_id"] ?? "";
$proficiencyLevel = $_POST["proficiency_level"] ?? "";

if ($languageId === "" || $proficiencyLevel === "") {
    $_SESSION["error"] = "Please fill in all fields.";
    header("Location: ../login.php?page=profile");
    exit;
}

$data = [
    "language_id" => (int)$languageId,
    "proficiency_level" => (int)$proficiencyLevel
];

$jsonData = json_encode($data);

$url = $mainURL . "/api/users/" . $_SESSION["user"]["userid"] . "/languages";

echo "URL: " . $url . "<br>";

$options = [
    "http" => [
    "method" => "POST",
        "header" =>
            "Content-Type: application/json\r\n" .
            "Accept: application/json\r\n",
            "Authorization: Bearer " . $_SESSION["api_token"] . "\r\n",
            "content" => $jsonData,
            "ignore_errors" => true
    ]
];

print_r($_SESSION['api_token']);

$context = stream_context_create($options);

$response = file_get_contents(
    $url,
    false,
    $context
);

if ($response === false) {
    $_SESSION["error"] = "Unable to communicate with the registration service.";
    header("Location: ../login.php?page=profile");
    exit;
}

print_r($response);

//header("Location: ../login.php?page=profile");
exit;