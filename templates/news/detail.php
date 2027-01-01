<div class="page-body news detail">
  <header>
    <h1><a href="/news">News</a></h1>
  </header>
  <main>
    <article class="post detail">
      <div class="head">
        <h2 class="title h-title"><?php echo $post['title']; ?></h2>
        <div class="details">
          Posted: <?php $newDate = date("M-d-Y", strtotime($post['published_date'])); echo $newDate; ?>
          | City: <?php echo $post['city'] ?>
        </div>
      </div>
      <?php if ($post['image'] != null): ?>
        <?php
          $headlineImage = $post['image'];
          if (is_string($headlineImage) && preg_match('~^/images/(.*?/)medium/([^/?]+)$~', $headlineImage, $match)) {
            $largeImage = '/images/' . $match[1] . 'large/' . $match[2];
            if (!in_array('..', explode('/', $largeImage), true) && is_file(dirname(__DIR__, 2) . '/www' . $largeImage)) {
              $headlineImage = $largeImage;
            }
          }
        ?>
        <div class="image">
          <img src="<?php echo $headlineImage; ?>" alt="<?php echo $post['image_alt']; ?>">
          <?php if (!empty($post['image_desc'])): ?>
            <small class="desc"><?php echo $post['image_desc']; ?></small>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <div class="body"><?php echo $post['content']; ?></div>
    </article>
    <section class="sub">
      <a href="/news" class="btn back">Back to news list...</a>
    </section>
  </main>
</div>
