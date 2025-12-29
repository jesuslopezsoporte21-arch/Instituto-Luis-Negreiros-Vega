<?php
$local="localhost";
$user="root";
$contraseña="";
$port=3306;
$namebd="escuelapropia";

$conex=new mysqli($local,$user,$contraseña,$namebd,$port);
//if($conex->connect_error){
   // die ("error" .$conex->connect_error);
//}else{
   // echo "bd echa";
//}
?>