<?php
/* Log out: destroy the session and its cookie (POST + CSRF protected). */
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('index.php');
end_session();
go('login.php?out=1');
