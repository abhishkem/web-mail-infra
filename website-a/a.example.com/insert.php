<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db.php";

if (isset($_POST['submit'])) {

    $name  = $_POST['name'];
    $email = $_POST['email'];
    $pass  = $_POST['password'];

    $sql = "INSERT INTO users (name, email, password)
            VALUES ('$name', '$email', '$pass')";

    if ($conn->query($sql) === TRUE) {

        mail(
            $email,
            "Registration Successful",
            "Hello $name,\nYour data has been saved successfully."
        );

        echo "Data inserted & mail sent successfully";
    } else {
        echo "Database Error";
    }
}
?>
