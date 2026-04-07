<?php
session_start();
require_once '../core/helpers.php';
session_destroy();
redirect(base_url('auth/login.php'));