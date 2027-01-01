<?php

/**
 * Portal Action
 */
function action_home($path){
    global $response;
    global $dbh;
    $response['json_ld'] = seo_person_schema();

    // Homepage content comes from the pages_home table (carousel slides + a random intro).
    // Falls back to the static pages/home.htm if the table is missing or has no slides.
    $slides = array();
    $intro = false;
    try {
        $sth = $dbh -> query("SELECT carousel_type, carousel_image FROM pages_home WHERE section = 'carousel' ORDER BY id");
        foreach ($sth -> fetchAll() as $row) {
            // carousel_image is "{work id}-{image number}" (e.g. 100-4, exg-125-1)
            $work_id = preg_replace('/-\d+$/', '', $row['carousel_image']);
            $is_exhibition = ($row['carousel_type'] === 'exhibition');
            $catalog = $is_exhibition ? 'exhibitions' : 'portfolio';
            $sth_work = $dbh -> prepare('SELECT id, name, title, url FROM '.$catalog.' WHERE id = ?');
            $sth_work -> execute(array($work_id));
            $work = $sth_work -> fetch();
            if (!$work) continue; // skip slides whose work no longer exists
            $work_slug = ($work['name']) ? $work['name'] : $work['id'];
            $slides[] = array(
                'url'   => ($is_exhibition ? '/exhibitions' : $work['url']).'/'.$work_slug,
                'image' => '/images/art/'.$catalog.'/'.$work['id'].'/large/'.$row['carousel_image'].'.jpg',
                'title' => $work['title'],
            );
        }
        $intro = $dbh -> query("SELECT intro_title, intro_content FROM pages_home WHERE section = 'body' ORDER BY RAND() LIMIT 1") -> fetch();
    } catch (PDOException $e) {
        $slides = array();
    }

    if (empty($slides)) {
        return file_get_contents('pages/home.htm');
    }
    return render('home', array('slides' => $slides, 'intro' => $intro));
}

/**
 * Page Action
 */
function action_page($path){
    global $response;
    $file = preg_replace('/[^a-z]/', '', $path);
    $response['title'] = ucwords($file);
    if ($file === 'process') {
        $response['meta_desc'] = 'A look inside the studio process, from hand building and throwing to plaster and rubber mold making.';
    }
    return file_get_contents("pages/{$file}.htm");
}

/**
 * pages action. content supplied via database pages table.
 */
function action_pages($path){
  global $response;
  global $dbh;
  $page_title = preg_replace('/[^a-z]/', '', $path);
  // Static pages use a bare browser title (no name).
  $response['title'] = ucwords($page_title);
  $sql = 'SELECT * FROM pages WHERE name = ?';
  $sth = $dbh -> prepare($sql);
  $sth -> execute(array($page_title));
  $page = $sth -> fetch();
  if (!$page) {
    return action_404();
  }
  $response['meta_desc'] = seo_description(!empty($page['content_short']) ? $page['content_short'] : $page['content_long']);
  if ($page_title === 'biography') {
    $response['json_ld'] = seo_profile_page_schema();
  }
  return render('pages', $page);
}

/**
 * Index Action
 */
function action_index($path){
    global $response;
    $file = preg_replace('/[^a-z]/', '', $path);
    $response['title'] = ucwords($file);
    return file_get_contents("pages/{$file}/index.htm");
}

/**
 * Portfolio Action
 */
function action_catalog($path){
  global $dbh;
  global $response;

  $catalog ="portfolio"; //defaults to portfolio
  if (substr($path, 1,11) == 'exhibitions') $catalog = "exhibitions";

  $pathArr = explode('/',$path);

  // Detail View //
  $pathProductNode = $pathArr[count($pathArr)-1]; // Slice of path after the last '/'
  $pathCatalogArr = array_slice($pathArr,1,count($pathArr)-2); // Slice of path before the last '/'

  $product = false;
  $catalog_diff = array();

  try {
    // SQL - Select all rows from catalogs table that have a url that matches $path
    $sql = 'SELECT * FROM '.$catalog.' WHERE name = ?';
    $sth = $dbh -> prepare($sql);
    $sth -> execute(array($pathProductNode));
    $product = $sth -> fetch();
    if (empty($product)) { // enables the use ids as identifiers in urls routes instead of names
      $sql = 'SELECT * FROM '.$catalog.' WHERE id = ?';
      $sth = $dbh -> prepare($sql);
      $sth -> execute(array($pathProductNode));
      $product = $sth -> fetch();
    }
    if ($product) {
      $product_tags = explode(',', (isset($product['tags']) ? $product['tags'] : ''));
      // Manually adding base tags
      $product_tags[] = "art";
      $product_tags[] = "portfolio";
      $product_tags[] = "work";
      $product_tags[] = "exhibitions";
      $catalog_diff = array_diff($pathCatalogArr,$product_tags);
    }
  }
  catch (PDOException $e) {
  }

  if ($product && empty($catalog_diff)) {
    // Set product title to system name if title is null (untitled)
    $product['title_type'] = null;
    $product['catalog'] = $catalog;
    $original_title = $product['title'];
    if ($product['title'] == null) {
      $product['title'] = mb_strtoupper($product['id']);
      $product['title_type'] = 'untitled';
    }
    if ($catalog === 'exhibitions') {
      $response['title'] = seo_page_title(array($product['title'], 'Exhibitions'), true);
    } else {
      // Parent categories come from the work's own catalog url (e.g. /ceramics/vessels),
      // using the catalog label so /design/table reads "Tables".
      $work_catalog_title = seo_catalog_title_from_url($product['url']);
      $sth_wc = $dbh -> prepare('SELECT title FROM portfolio_catalogs WHERE url = ?');
      $sth_wc -> execute(array($product['url']));
      $work_catalog = $sth_wc -> fetch();
      if ($work_catalog && !empty($work_catalog['title'])) {
        $work_catalog_title = $work_catalog['title'];
      }
      $crumbs = seo_work_catalog_crumbs($product['url'], $work_catalog_title);
      $work_title_label = seo_work_title_label($original_title, isset($product['date']) ? $product['date'] : null);
      $response['title'] = seo_page_title($crumbs === '' ? array($work_title_label) : array($work_title_label, $crumbs), true);
    }
    $response['canonical_path'] = seo_work_path($product);
    if ($catalog === 'portfolio') {
      $response['json_ld'] = seo_artwork_schema($product);
    }
    $response['meta_desc'] = !empty($product['description']) ? seo_description($product['description']) : seo_work_alt($product);
    if (!empty($product['image'])) {
      $response['og_image'] = '/images/art/' . $catalog . '/' . $product['id'] . '/large/' . $product['id'] . '-' . $product['image'] . '.jpg';
      $response['og_image_alt'] = seo_text($product['title']);
    }
    if ($catalog === 'exhibitions' && !empty($product['included_works'])) {
      $work_ids = array_unique(array_filter(array_map('trim', explode(',', $product['included_works'])), 'strlen'));
      if ($work_ids) {
        $placeholders = implode(', ', array_fill(0, count($work_ids), '?'));
        $sth = $dbh->prepare('SELECT id, title, name, url, image FROM portfolio WHERE id IN (' . $placeholders . ') AND status IS NOT NULL');
        $sth->execute(array_values($work_ids));
        $works_by_id = array();
        foreach ($sth->fetchAll(PDO::FETCH_ASSOC) as $work) {
          $works_by_id[$work['id']] = $work;
        }

        $product['included_portfolio_works'] = array();
        foreach ($work_ids as $work_id) {
          if (isset($works_by_id[$work_id])) {
            $product['included_portfolio_works'][] = $works_by_id[$work_id];
          }
        }
      }
    }

    return render("catalog/detail", $product);
  }

  // List View
  else {
    // SQL - Select all rows from catalogs table that have a url that matches $path
    $sql = 'SELECT * FROM portfolio_catalogs WHERE  url = ?';
    $sth = $dbh -> prepare($sql);
    $sth -> execute(array($path));
    $catalog = $sth -> fetch();
    $conditional_tag = null;

    if ($catalog) {
      $catalog_tags = explode(',', (isset($catalog['tags']) ? $catalog['tags'] : ''));
      $products = array();
      $response['title'] = seo_catalog_title($catalog['title']);
      $response['meta_desc'] = !empty($catalog['description']) ? seo_description($catalog['description']) : 'Explore ' . seo_text($catalog['title']) . ' by Ebitenyefa Baralaye, with artwork images and details.';

      try {

        // Select rows with the urls that are a zero indexed substring of the path, within the same category
        if (substr($path, 1,7) == 'archive'){
          $sql = 'SELECT * FROM portfolio WHERE status IS NOT NULL AND archive IS NOT NULL ORDER BY date DESC';
          $conditional_tag = "archive";
        }
        else if (substr($path, 1,9) == 'available'){
          $sql = 'SELECT * FROM portfolio WHERE status = 1 ORDER BY date DESC';
          $conditional_tag = "available";
        }
        else if (substr($path, 1,11) == 'exhibitions'){
          $sql = 'SELECT * FROM exhibitions WHERE status = 1 ORDER BY period_from DESC';
          $conditional_tag = "exhibitions";
        }
        else {
          $sql = 'SELECT * FROM portfolio WHERE status IS NOT NULL AND archive IS NULL ORDER BY date DESC';
        }
        $rows = $dbh -> query($sql);

        foreach ($rows as $row) {
          $product_tags = explode(',', (isset($row['tags']) ? $row['tags'] : ''));
          // Manually adding base tags
          $product_tags[] = "art";
          $product_tags[] = "work";
          $product_tags[] = $conditional_tag;
          $product_tags[] = "portfolio";
          $result = array_diff($catalog_tags, $product_tags);

          $row['title_type'] = null;
          if ($row['title'] == null) {
            $row['title'] = $row['id'];
            $row['title_type'] = 'untitled';
          }

          if (empty($result)){
            $products[] = $row;
          }
        }

        if (count($products) > 0) {
          if (!empty($catalog['image']) && strpos($catalog['image'], '://') === false) {
            $response['og_image'] = '/' . ltrim($catalog['image'], '/');
            $response['og_image_alt'] = seo_text($catalog['title']);
          }
          else if (!empty($products[0]['image'])) {
            $type = !empty($catalog['type']) ? $catalog['type'] : 'portfolio';
            $response['og_image'] = seo_work_image($products[0], $type);
            $response['og_image_alt'] = !empty($products[0]['title']) ? seo_text($products[0]['title']) : ('Untitled work ' . $products[0]['id']);
          }
          return render("catalog/list", array('products' => $products, 'catalog' => $catalog));
        }
      }
      catch (PDOException $e) {
      }
    }
    else {
      error_log("invalid catalog url");
    }
  }
  return action_404();
}

/**
 * CV
 */
function action_cv() {
  global $dbh;
  global $response;
  $response['title'] = 'CV';
  $response['meta_desc'] = 'Curriculum vitae covering education, exhibitions, teaching, residencies, collections, and professional work.';
  $sql = 'SELECT * FROM cv WHERE status >= 1 ORDER BY period_year DESC, period_from DESC, id ASC';
  $cv_items = $dbh->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  $tags = array(
    'education' => array(),
    'exhibitions' => array('solo','group'),
    'collections' => array(),
    'press' => array(),
    'awards' => array(),
    'grants' => array(),
    'residencies' => array(),
    'lectures' => array(),
    'teaching' => array(),
    'workshops' => array(),
    'assistantships' => array(),
    'curation' => array(),
    'representation' => array(),
  );
  return render('cv/index', array('tags' => $tags, 'cv_items' => $cv_items));
}

/**
 * Resume Action
 */
function action_resume($path, &$response) {
  global $dbh;

  if(substr($path, 0,5) == '/tech' || $_SERVER['HTTP_HOST'] == "tech.baralaye.com") {

    $response['meta'] = 'meta/tech';
    $response['title'] = 'Baralaye / Tech';
    $response['logo'] = 'Baralaye / Tech';
    $response['menu'] = render('menus/tech');

    if(substr($path, 0,11) == '/tech/admin' || ($_SERVER['HTTP_HOST'] == "tech.baralaye.com" && substr($path, 0,6) == '/admin')) {
      $resume_type = 'tech-admin';
    }
    else {
      $resume_type = 'tech';
    }
  }
  else if(substr($path, 0,7) == '/resume') {
    if(substr($path, 0,13) == '/resume/admin') {
      $resume_type = 'art-admin';
    }
    else {
      $resume_type = 'art';
    }
  }

  // Queries resume page data
  $sql = 'SELECT * FROM resume_pages WHERE  id = ?';
  $sth = $dbh -> prepare($sql);
  $sth -> execute(array($resume_type));
  $resume = $sth -> fetch();
  // Queries resume client list data
  $sql = 'SELECT * FROM resume_clients WHERE status IS NOT NULL ORDER BY period_from DESC';
  $rows = $dbh -> query($sql);
  $clients = array();
  $affiliations = array();
  foreach ($rows as $row) {
    // Condition to polulate type specific client list data
    $tags = explode(',', $row['tags']);
    if (in_array($resume_type, $tags)) {
      $clients[] = $row;
    }

    // Condition to populate type specific affiliation data
    if (in_array($resume_type.'-affiliations', $tags)) {
      $affiliations[] = $row;
    }
  }

  // Queries resume gallery data (if it exists)
  if ($resume['gallery_table'] != null) {
    $sql = 'SELECT * FROM '.$resume['gallery_table'];
    $gallery = $dbh -> query($sql);
    $gallery_dirs = explode(',', $resume['gallery_dirs']);
  }

  $data = array(
    'resume'       => $resume,
    'clients'      => render('resume/clients', array('clients' => $clients)),
    'affiliations' => (count($affiliations) > 0) ? render('resume/affiliations', array('affiliations' => $affiliations)) : null,
    'references'   => render('resume/references', array('clients' => $clients)),
    'gallery'      => ($resume['gallery_table'] != null) ? render('gallery', array('gallery' => $gallery, 'gallery_dirs' => $gallery_dirs)) : null,
  );

  return render('resume/index', $data);
}

/**
 * In Progress Action
 */
function action_progress(){
  global $dbh;
  global $response;
  $response['title'] .= ' - In Progress';
  $sql = 'SELECT * FROM gallery_progress';
  $gallery = $dbh -> query($sql);
  $gallery_dirs = array('/images/art/progress/small/', '/images/art/progress/large/');
  return render('progress', array('gallery' => $gallery, 'gallery_dirs' => $gallery_dirs));
}

/**
 * News Action
 */
function action_news($path){
  global $dbh;
  global $response;
  $response['title'] = 'News';
  $path = substr($path, 6); // Truncated path after "/news/" uri string
  $list_num = 7;
  $posts = array();

    try {
      if($path == "archive"){ // news/archive page logic
        $response['title'] = 'News Archive';
        $sql = 'SELECT * FROM news WHERE status>0 ORDER BY published_date DESC LIMIT '.$list_num.', 1000';
        $rows = $dbh -> query($sql);

        foreach ($rows as $row) {
            $posts[] = $row;
        }
        return render("news/list", array('posts' => $posts, 'type' => 'archive'));
      }
      else if($path){ // if there is a slug after the /news/ in the path (/news/whatever) - Detail view
        // Selects the row with a mathcing path
        $sql = 'SELECT * FROM news WHERE status>0 AND url = ?';
        $sth = $dbh -> prepare($sql);
        $sth -> execute(array($path));
        $post = $sth -> fetch();
        if (!$post) {
          return action_404();
        }
        // Selects the first five publised articles for the "Latest News" section
        $sql = 'SELECT * FROM news WHERE status>0 ORDER BY published_date DESC LIMIT 3';
        $rows = $dbh -> query($sql);
        foreach ($rows as $row) {
            $posts[] = $row;
        }
        if ($post) {
            $response['title'] = seo_text($post['title']) . ' | Ebitenyefa Baralaye';
            $response['meta_desc'] = seo_description(!empty($post['content_blurb']) ? $post['content_blurb'] : $post['content']);
            if (!empty($post['image']) && strpos($post['image'], '/') === 0 && strpos($post['image'], '//') !== 0) {
              $response['og_image'] = $post['image'];
              // The post's own share image: use its alt text, or the post title if it has none.
              $post_image_alt = !empty($post['image_alt']) ? seo_text($post['image_alt']) : '';
              $response['og_image_alt'] = $post_image_alt !== '' ? $post_image_alt : seo_text($post['title']);
            }
            return render("news/detail", array('post' => $post, 'posts' => $posts));
        }
      }
      else { //if there is no slug following the news path. News index page logic.
        $response['meta_desc'] = 'Studio and exhibition news, including announcements, updates, lectures, and events.';
        $sql = 'SELECT * FROM news WHERE status>0 ORDER BY published_date DESC LIMIT '.$list_num;
        $rows = $dbh -> query($sql);
        foreach ($rows as $row) {
            $posts[] = $row;
        }
        return render("news/list", array('posts' => $posts, 'type' => 'index'));
      }
    }

    catch (PDOException $e) {
    }

   return action_404();
}

/**
 * Contact Social
 */
function action_social(){
  global $response;
  $response['title'] = 'Social';
  $response['meta_desc'] = 'Photographs, videos, recorded lectures, and links to follow the studio on social media.';
  return render('social');
}

/**
 * Contact Action
 */
function action_contact(){
  $form_values = array(
    'email' => '',
    'first_name' => '',
    'last_name' => '',
    'message' => '',
  );
  $form_errors = array();
  global $response;
  $response['title'] = 'Contact';
  $response['meta_desc'] = 'Get in touch with the Detroit studio about works, commissions, and inquiries, or reach gallery representation.';

  if (! empty($_POST)) {
    $values = $_POST;

    if (empty($values['email'])) {
      $form_errors['email'] = "There's no email!";
    }
    else if (! preg_match('/^[a-z0-9.\-_]+@[a-z0-9.\-_]+\.[a-z]+$/i' ,$values['email'])) {
      $form_errors['email'] = "Hey, that's not an email!";
    }
    if (empty($values['message'])) {
      $form_errors['message'] = "There's no message!";
    }

    // If all validation passes
    if (count($form_errors) == 0 && $values['captcha'] == '') {
      $headers = "From: Baralaye web Server <webserver@baralaye.com>\r\n"; 
      //specify MIME version 1.0 
      $headers .= "MIME-Version: 1.0\r\n"; 
      //unique boundary 
      $boundary = uniqid(); 
      //tell e-mail client this e-mail contains//alternate versions 
      $headers .= "Content-Type: multipart/alternative; boundary=$boundary\r\n; charset=utf-8" . "\r\n";
      $values['boundary'] = $boundary;
      $message = render('email/contact', $values);
      $message = str_replace("\n", "\r\n", $message);
      $to = "info@baralaye.com";
      $subject = "New Contact from Baralaye.com";
      if (mail($to, $subject, $message, $headers)) {
        header('Location: /contact?success=1');
        exit;
      }
      else {
        $form_errors['submission'] = "We can't submit this!";
      }
    }
    foreach($values as $i => $value){
      $form_values[$i] = htmlentities($value, ENT_QUOTES);
    }
  }
  return render('contact', array(
                'form_values' => $form_values,
                'form_errors' => $form_errors,
                'form_success' => !empty($_GET['success']),
               ));
}

/**
 * 404 Action
 */
function action_404(){
    global $response;
    header('HTTP/1.1 404 Not Found');
    $response['noindex'] = true;
    $response['title'] = '404';
    return file_get_contents('pages/error.404.htm');
}
