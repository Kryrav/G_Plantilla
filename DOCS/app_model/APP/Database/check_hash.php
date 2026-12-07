<?php
try {
  $pdo = new PDO('mysql:host=localhost;dbname=db_proyecto;charset=utf8mb4','root','', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $stmt = $pdo->query("SELECT usuario,usuario_clave,rolid FROM usuario WHERE usuario='naraservices'");
  $u = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$u) { echo 'no'; exit; }
  echo $u['usuario_clave'];
} catch (Exception $e) {
  echo $e->getMessage();
}
