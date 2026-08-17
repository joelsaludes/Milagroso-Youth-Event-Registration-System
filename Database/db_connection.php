<?php

    $host='localhost';
    $username='root';
    $password='';
    $database= 'milagroso_youth_event_db';

    $conn= new mysqli($host,$username,$password,$database, 3306);

    if($conn->connect_error){
        die("Connection Failed: ". $conn->connect_error);
    }

?>