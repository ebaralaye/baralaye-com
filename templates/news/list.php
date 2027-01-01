<div class="page-body news list">
  <header>
    <?php if ($type == "index"): ?>
      <h1>News</h1>
    <?php else: ?>
      <h1>News - Archive</h1>
    <?php endif ?>
  </header>
  <main>
    <ul class="post-list list-unstyled">
      <?php foreach ($posts as $post): ?>
        <?php
          $thumb = isset($post['image']) ? (string) $post['image'] : '';
          if ($thumb !== '') {
            $thumbRoot = dirname(__DIR__, 2) . '/www';
            $thumbExists = function ($path) use ($thumbRoot) {
              return $path !== '' && $path[0] === '/' && strpos($path, '//') !== 0
                && strpos($path, "\0") === false
                && !in_array('..', explode('/', $path), true)
                && is_file($thumbRoot . $path);
            };
            if (strpos($thumb, '/large/') !== false || strpos($thumb, '/medium/') !== false) {
              $smallThumb = str_replace(array('/large/', '/medium/'), '/small/', $thumb);
              if ($thumbExists($smallThumb)) {
                $thumb = $smallThumb;
              }
            }
            if (!$thumbExists($thumb)) {
              $fallbackThumb = '/images/post/banners/' . basename($thumb);
              $thumb = $thumbExists($fallbackThumb) ? $fallbackThumb : '';
            }
          }
          $thumbUrl = htmlspecialchars('/news/' . (string) $post['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        ?>
        <li class="post<?php echo $thumb === '' ? ' no-thumb' : ''; ?>">
          <?php if ($thumb !== ''): ?>
            <a class="post-list-thumb" href="<?php echo $thumbUrl; ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo htmlspecialchars($thumb, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt=""></a>
          <?php endif; ?>
          <div class="post-list-text">
            <h3 class="title h-title sub"><a href="/news/<?php echo $post['url'] ?>"><?php echo $post['title']; ?></a></h3>
            <div class="details">
              Posted: <?php $newDate = date("M-d-Y", strtotime($post['published_date'])); echo $newDate; ?>
              | City: <?php echo $post['city'] ?>
            </div>
            <div class="body">
              <p><?php echo $post['content_blurb']; ?> <a href="/news/<?php echo $post['url'] ?>" class="more">more +</a></p>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
      <section class="sub">
        <?php if ($type == "index"): ?>
          <a href="/news/archive" class="btn archive">...More -> Archive</a>
        <?php else: ?>
          <a href="/news" class="btn back">Back to news list...</a>
      </section>
    <?php endif ?>
  </main>
</div>
