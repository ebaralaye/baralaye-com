<div class="page-body home">
  <ul class="bxslider home">
<?php foreach ($slides as $slide): ?>
    <li><a href="<?= seo_escape($slide['url']); ?>" style="background-image:url('<?= seo_escape($slide['image']); ?>')"><span><?= htmlspecialchars($slide['title'], ENT_NOQUOTES, 'UTF-8'); ?></span></a></li>
<?php endforeach; ?>
  </ul>
  <div class="home-intro-wrap">
<?php if (!empty($intro)): ?>
  <div class="home-intro">
    <h1><?= htmlspecialchars($intro['intro_title'], ENT_NOQUOTES, 'UTF-8'); ?></h1>
    <p><?= htmlspecialchars($intro['intro_content'], ENT_NOQUOTES, 'UTF-8'); ?></p>
  </div>
<?php endif; ?>
    <h4 class="home-see-work"><a href="/work">See my work</a></h4>
  </div>
</div>
