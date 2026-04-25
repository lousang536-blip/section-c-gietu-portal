<?php
include 'db.php';
$r = $_SESSION['reg_no'];
$conn->query("UPDATE students SET last_activity = '2000-01-01 00:00:00' WHERE reg_no = '$r'");
session_destroy();
header("Location: index.php");
exit();
?>
                $bad = ['madarchod','bhenchod','behenchod','magiha','chut','bokachoda','gendu','gandu','lund','magihen','maigihen','ghudagehi','ghudagiha','gehi','chodi','muti','mutthi','hatigiha','fuckup','bitch','fuckyou','gandmara','basturd','motherfucker','jantkabal','jhant','pussy','puit','pueet','babbe','boobs','boob','randi','rendi','randy','rendy','bhusda','bhosda','bhaosdike','bhosdi','bund','kukurgiha','kukurgehi','patimara','pattimara','kukursalla','lulli','banda','band','harami','sala','randua','giha','randuagiha','salla','bia','horny','horney','porn','bbc','sexy','sex','fucker','bdsm','hot','lesbian','gay']; // Add your words
