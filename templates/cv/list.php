<?php

global $response;
$items = $cv_items;

echo "<ul class='section list outside ".$tag_key."'>";
  $prev_year = null;
  foreach ($items as $item) {
    $item_tag_array = explode(',',$item['tags']);
    if(in_array($tag_str, $item_tag_array)) {
      $is_first = ($prev_year === null || (string)$item['period_year'] !== $prev_year);
      $prev_year = (string)$item['period_year'];
      echo "<li class='item".($is_first ? " first" : "")."'>";
      if ($item['title_url']) echo "<a href=".$item['title_url'].">".$item['title']."</a>";
      else echo $item['title'];
      if ($item['title_sub']) {
        if($item['title_sub_url']) echo " - <a href=".$item['title_sub_url'].">".$item['title_sub']."</a>";
        else echo " - ".$item['title_sub'];
      }
      if ($item['title_desc']) echo ', '.$item['title_desc'];
      if ($item['city']) echo ' - '.$item['city'];
      if ($item['state']) echo ', '.$item['state'];
      if ($item['country'] && $item['country'] !== 'USA') echo ', '.$item['country'];
      if ($item['period_year']) echo '<time>'.$item['period_year'].'</time>';
     echo "</li>";
    }
  }
echo "</ul>";
