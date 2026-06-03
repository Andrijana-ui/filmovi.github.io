<?php

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "videoteka"
);

if($conn->connect_error){
    die("Greška baze");
}
?>