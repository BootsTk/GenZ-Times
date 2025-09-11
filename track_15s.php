<?php
require __DIR__.'\inc\dp.php';
require __DIR__ . '/vendor/autoload.php';
$data=json_decode(file_get_contents('php://input'),true);
$aid=intval($data['article_id']??0);
if($aid){ $mysqli->query("UPDATE metrics SET views15=views15+1 WHERE article_id=$aid"); }
json_out(['ok'=>true]);
