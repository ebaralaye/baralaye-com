<!DOCTYPE html>
<html lang="en">
  <head>
    <title><?= seo_escape(seo_text($title)); ?></title>

    <!-- Meta Data -->
    <?= $meta; ?>

    <!-- CSS: Plugins > Fancybox -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/fancyapps/fancybox@3.5.7/dist/jquery.fancybox.min.css" />

    <!-- CSS: Plugins > Swiper -->
    <link rel="stylesheet" href="/libs/vendor/swiper/css/swiper-bundle.min.css?v=<?= is_file(dirname(__DIR__) . '/www/libs/vendor/swiper/css/swiper-bundle.min.css') ? filemtime(dirname(__DIR__) . '/www/libs/vendor/swiper/css/swiper-bundle.min.css') : '1' ?>" />

    <!-- CSS: Custom Styles -->
    <link type="text/css" rel="stylesheet" media="all" href="/libs/css/index.css?v=<?= is_file(dirname(__DIR__) . '/www/libs/css/index.css') ? filemtime(dirname(__DIR__) . '/www/libs/css/index.css') : '1' ?>-headline" />

    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="57x57" href="/images/favicon/apple-icon-57x57.png">
    <link rel="apple-touch-icon" sizes="60x60" href="/images/favicon/apple-icon-60x60.png">
    <link rel="apple-touch-icon" sizes="72x72" href="/images/favicon/apple-icon-72x72.png">
    <link rel="apple-touch-icon" sizes="76x76" href="/images/favicon/apple-icon-76x76.png">
    <link rel="apple-touch-icon" sizes="114x114" href="/images/favicon/apple-icon-114x114.png">
    <link rel="apple-touch-icon" sizes="120x120" href="/images/favicon/apple-icon-120x120.png">
    <link rel="apple-touch-icon" sizes="144x144" href="/images/favicon/apple-icon-144x144.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/images/favicon/apple-icon-152x152.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/favicon/apple-icon-180x180.png">
    <link rel="icon" type="image/png" sizes="192x192"  href="/images/favicon/android-icon-192x192.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="96x96" href="/images/favicon/favicon-96x96.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon/favicon-16x16.png">
    <link rel="manifest" href="/manifest.json">
    <link rel="shortcut icon" href="/images/favicon/favicon.ico"/>
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage" content="/images/favicon/ms-icon-144x144.png">
    <meta name="theme-color" content="#ffffff">

    <!-- JS: Plugins > Underscore -->
    <script type="text/javascript" src="/libs/vendor/underscore/underscore-min.js"></script>

    <!-- JS: Plugins > Backbone -->
    <script type="text/javascript" src="/libs/vendor/backbone/backbone-min.js"></script>

    <!-- JS: Plugins > jQuery -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>

    <!-- JS: Plugins > BX Slider -->
    <script src="https://cdn.jsdelivr.net/bxslider/4.2.12/jquery.bxslider.min.js"></script>

    <!-- JS: Plugins > Fancybox -->
    <script src="https://cdn.jsdelivr.net/gh/fancyapps/fancybox@3.5.7/dist/jquery.fancybox.min.js"></script>

    <!-- JS: Plugins > Swiper -->
    <script src="/libs/vendor/swiper/js/swiper-bundle.min.js?v=<?= is_file(dirname(__DIR__) . '/www/libs/vendor/swiper/js/swiper-bundle.min.js') ? filemtime(dirname(__DIR__) . '/www/libs/vendor/swiper/js/swiper-bundle.min.js') : '1' ?>"></script>

    <!-- JS: Plugins > Bootstrap -->
    <script type="text/javascript" src="/libs/vendor/bootstrap/js/bootstrap.min.js"></script>

    <!-- JS: Custom Scripts -->
    <script type="text/javascript" src="/libs/js/baralaye.namespace.js"></script>
    <script type="text/javascript" src="/libs/js/baralaye.plugins.js?v=<?= is_file(dirname(__DIR__) . '/www/libs/js/baralaye.plugins.js') ? filemtime(dirname(__DIR__) . '/www/libs/js/baralaye.plugins.js') : '1' ?>-thumbs"></script>
    <script type="text/javascript" src="/libs/js/baralaye.template.js"></script>
    <script type="text/javascript" src="/libs/js/baralaye.catalog.js"></script>
    <script type="text/javascript" src="/libs/js/baralaye.pages.js"></script>
    <script type="text/javascript" src="/libs/js/baralaye.site.js"></script>

    <!-- JS: Plugins Typekit -->
    <script type="text/javascript" src="https://use.typekit.com/pro5kts.js"></script>
    <script type="text/javascript">try{Typekit.load();}catch(e){}</script>

    <!-- JS: Pinterest (for pin button) -->
    <script type="text/javascript" src="https://assets.pinterest.com/js/pinit.js"></script>
  </head>
  <body>
    <?= $analytics; ?>
    <?= $vendor; ?>
    <div id="tmp-window" class="tmp-window">
      <div id="tmp-wrap" class="tmp-wrap">
        <div id="tmp-top" class="tmp-top">
          <div class="tmp-logo">
            <a href="/"><?= $logo; ?></a>
          </div>
          <button type="button" class="navbar-toggle tmp-nav-toggle" aria-label="Menu" aria-controls="tmp-top-nav" aria-expanded="false">
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
          </button>
          <div class="tmp-nav" id="tmp-top-nav">
            <?= $menu; ?>
          </div>
        </div>
        <div id="tmp-sub" class="tmp-sub">
          <?= $content; ?>
        </div>
        <div id="tmp-bottom" class="tmp-bottom">
          <div class="tmp-nav">
            <?= $menu; ?>
          </div>
          <?php include 'templates/includes/social-icons.php' ?>
          <?php include 'templates/includes/mailing-list.php' ?>
          <div id="google_translate_element" class="tmp-google-translate"></div>
        </div>
      </div>
    </div>
  </body>
</html>
