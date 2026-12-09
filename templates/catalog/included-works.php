<?php if (!empty($included_portfolio_works)): ?>
  <section class="included-works" aria-labelledby="included-works-heading">
    <h2 id="included-works-heading">Included Works</h2>
    <ul>
      <?php foreach ($included_portfolio_works as $work): ?>
        <?php
          $image_name = $work['id'] . (!empty($work['image']) ? '-' . $work['image'] : '');
          $thumbnail = '/images/art/portfolio/' . $work['id'] . '/medium/' . $image_name . '.jpg';
          $work_title = !empty($work['title']) ? seo_text($work['title']) : 'Untitled work ' . $work['id'];
        ?>
        <li>
          <a href="<?= seo_escape(seo_work_path($work)); ?>">
            <img src="<?= seo_escape($thumbnail); ?>" alt="<?= seo_escape($work_title); ?>" loading="lazy" decoding="async">
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
