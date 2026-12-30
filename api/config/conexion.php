<?php

header("Access-Control-Allow-Origin: *"); 
header("Content-Type: application/json");

// PHP y MySQL con la misma hora, sin depender de la configuración del servidor
date_default_timezone_set('America/Lima');

function conectar(){

	$host = "localhost";
	$user = "root";
	$pass = "";

	$db = "promotion_system";
	
	$connec = mysqli_connect($host, $user, $pass);

	mysqli_select_db($connec, $db);
	mysqli_set_charset($connec, "utf8mb4");
	mysqli_query($connec, "SET time_zone = '" . date('P') . "'");


	return $connec;
}

// $con = conectar();

// $sql = "SELECT * FROM media_contacts";

// $probando = mysqli_query($con, $sql);

// $data = [];

//  while($row = mysqli_fetch_assoc($probando))
//  	$data[] = $row;
	


// header('Content-Type: application/json');
//   echo json_encode($data);


?>