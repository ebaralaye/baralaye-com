<?php

require_once __DIR__ . '/seo.php';

// Open a database connection - pointer to my database
$conf = conf();

//Global Variables
// Keep MySQL results in the same UTF-8 encoding as the website.
$dsn = $conf['database']['dsn'];
if (strpos($dsn, 'mysql:') === 0) {
    $dsn = preg_replace('/;charset=[^;]*/i', '', $dsn);
    $dsn = rtrim($dsn, ';') . ';charset=utf8mb4';
}
$dbh = new PDO($dsn, $conf['database']['user'], $conf['database']['password']);

/**
 * Render Method
 */
function render($template, $variables = array()) {
    extract($variables);
    ob_start();
    include 'templates/'.$template.'.php';
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}

/**
 * Route Method
 */
function route($path) {
  $catalogs = array('exhibitions','portfolio','work','textiles','art','archive','available','design','ceramics','pottery','sculpture','vessels','drawings');
  $path_arr = explode('/',$path);
  $path_rootDir = $path_arr[1];
  if(substr($path, 0,5) == '/tech' || $_SERVER['HTTP_HOST'] == "tech.baralaye.com") {
    return "resume";
  }
  else if ($path == '/') {
    return "home";
  }
  else if(substr($path, 0,7) == '/resume') {
    return "resume";
  }
  // /progress deactivated 2026-11-27 (images missing; not in use)
  // else if(substr($path, 0,12) == '/progress') {
  //   return "progress";
  // }
  else if(in_array($path_rootDir, $catalogs)) {
    return "catalog";
  }
  else if(substr($path, 0,5) == '/news') {
    return "news";
  }
  else if ($path == '/contact') {
    return "contact";
  }
  else if ($path == '/social') {
    return "social";
  }
  else if ($path == '/cv') {
    return "cv";
  }
  else if($path_rootDir == 'statement' || $path_rootDir == 'biography' || $path_rootDir == 'commissions') {
    return "pages";
  }
  else {
    $file = preg_replace('/[^a-z]/', '', $path);
    if(file_exists("pages/{$file}.htm")){
      return "page";
    }
    else if(file_exists("pages/{$file}/index.htm")){
      return "index";
    }

    return "404";
  }
}
