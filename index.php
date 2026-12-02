<?php
/**
 * index.php — Storefront homepage (CreativeKit3A design system)
 * Hero (the range on the stage, from hero_banners), best sellers (featured products),
 * how an order works (pinned chapters), about, then the shared close and footer.
 *
 * Dedicated Assets:
 *   - CSS: /assets/css/home.css
 */

require_once __DIR__ . '/config/db.php';

function homepage_image_url(string $path): string
{
    if (str_starts_with($path, '/assets/images/') && str_ends_with($path, '.png')) {
        $webp_path = substr($path, 0, -4) . '.webp';
        if (is_file(__DIR__ . $webp_path)) {
            return url($webp_path);
        }
    }

    return url($path);
}

$title      = 'CreativeKit3A: corporate giveaways with your logo, Manila';
$meta_desc  = 'Jackets, tumblers, bags, gadgets and gift sets printed, engraved or embroidered with your company logo. A quote within 24 hours, from Tondo, Manila.';
$extra_css  = ['/assets/css/home.css'];
$use_moment = 'pinned-chapters';
$footer_hide_payments = true;   // the About section shows the payment marks on this page

$featured_products = [];
$hero_banners      = [];
if ($pdo) {
    try {
        // OUR PRODUCTS: featured active products
        // (INNER JOIN subcategory, LEFT JOIN parent category + variants, AS aliases)
        $featured_products = $pdo->query(
            "SELECT p.id, p.name, p.slug, p.price_min, p.image, p.description,
                    c.slug AS subcat_slug,
                    COALESCE(mc.slug, c.slug) AS cat_slug,
                    COUNT(v.id) AS variant_count
             FROM products AS p
             INNER JOIN categories AS c  ON p.category_id = c.id
             LEFT JOIN categories  AS mc ON c.parent_id   = mc.id
             LEFT JOIN product_variants AS v ON v.product_id = p.id
             WHERE p.is_featured = 1 AND p.status = 'active'
             GROUP BY p.id, p.name, p.slug, p.price_min, p.image, p.description, c.slug, mc.slug
             ORDER BY p.id ASC
             LIMIT 8"
        )->fetchAll();

        // Hero carousel slides (hero_banners LEFT JOIN the promoted product for the link)
        $hero_banners = $pdo->query(
            "SELECT b.id, b.eyebrow, b.title, b.subtitle, b.body, b.image,
                    p.slug AS product_slug, sc.slug AS subcat_slug,
                    COALESCE(mc.slug, sc.slug) AS cat_slug,
                    COUNT(v.id) AS variant_count
             FROM hero_banners AS b
             LEFT JOIN products   AS p  ON b.product_id = p.id AND p.status = 'active'
             LEFT JOIN categories AS sc ON p.category_id = sc.id
             LEFT JOIN categories AS mc ON sc.parent_id  = mc.id
             LEFT JOIN product_variants AS v ON v.product_id = p.id
             WHERE b.is_active = 1
             GROUP BY b.id, b.eyebrow, b.title, b.subtitle, b.body, b.image, p.slug, sc.slug, mc.slug, b.sort_order
             ORDER BY b.sort_order ASC, b.id ASC"
        )->fetchAll();
    } catch (PDOException $e) {
        $featured_products = [];
        $hero_banners      = [];
    }
}

include __DIR__ . '/includes/head.php';
?>
<body>
<!-- type: product (corporate giveaways, sold by quote)
     deal: hero product (the range: the three hero_banners cut-outs on the stage), nav nav-mega, close close-photo
     dealt, built as the close-word head row (no photograph without baked-in text), footer footer-columns,
     rhythm dark-band (#about), buttons solid, mark: the client's own logo; palette: the client's orange on its
     warm white (start.mjs brand), type bricolage (Fraunces dealt first clashes with the heavy geometric wordmark)
     moments: pinned-chapters in #how (the three steps of an order)
     restyle (2026-11-23): palette white-navy-tab dealt for a shop, built from the client's own orange through
     start.mjs brand (bg #ffffff, ink navy #1f2b4d, accent #ff6b00, surface #fff1e6): navy is the orange's complement,
     so the page runs orange, white and navy; type mona (Mona Sans; Instrument Serif dealt first: its calm editorial
     voice works against the lively brief and the heavy wordmark); rhythm brand-band: white, white, white (#how, its frame peach), orange (#about),
     then the navy footer (footer-dark, dealt from the product list); the header carries the old home menu again (categories, subcategories, products on hover) -->
<?php
include __DIR__ . '/includes/topbar.php';
include __DIR__ . '/includes/navbar.php';

?>

  <!-- HERO: the range on the stage (hero_banners), the head row above it -->
  <section class="hero hero--product" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text hero__in">
      <div class="hero__head">
        <div>
          <h1 id="hero-h">Corporate giveaways</h1>
          <p class="hero__lead">Jackets, tumblers, bags, gadgets and gift sets with your logo printed, engraved or embroidered. We send a quote within 24 hours of your request.</p>
        </div>
        <div class="btn-row">
          <a class="btn btn--primary" href="<?= BASE_URL ?>/#contact-heading" onclick="openModal('quote-modal'); return false;">Request a quote</a>
          <a class="btn btn--secondary" href="<?= BASE_URL ?>/category-page.php">See the catalogue</a>
        </div>
      </div>
      <div class="hero__stage ck-range">
        <?php foreach ($hero_banners as $i => $hb):
          $hb_url = $hb['product_slug']
              ? product_url($hb['cat_slug'], $hb['subcat_slug'], $hb['product_slug'], (int)$hb['variant_count'])
              : '/category-page.php'; ?>
          <a class="ck-range__item" href="<?= e(url($hb_url)) ?>">
            <img class="is-cutout" src="<?= e(homepage_image_url($hb['image'])) ?>" alt="<?= e(ucwords(strtolower($hb['title']))) ?>" width="900" height="800"<?= $i === 0 ? ' fetchpriority="high"' : '' ?>>
          </a>
        <?php endforeach; ?>
      </div>
    </div></div>
  </section>

  <!-- BEST SELLERS: featured products (products.is_featured); the categories are in the navy bar above -->
  <section class="section" id="products" aria-labelledby="products-heading">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div>
          <h2 id="products-heading">Best sellers, priced per piece</h2>
        </div>
        <a class="link" href="<?= BASE_URL ?>/category-page.php">See all products</a>
      </div>
      <div class="grid ck-cards">
        <?php foreach ($featured_products as $prod):
          $prod_url = product_url($prod['cat_slug'], $prod['subcat_slug'], $prod['slug'], (int)$prod['variant_count']); ?>
          <?php $prod_img = homepage_image_url($prod['image'] ?: '/assets/images/placeholder.png');   // the smaller WebP copy when there is one
                $prod_price = ((float)$prod['price_min'] > 0) ? 'From ₱' . number_format((float)$prod['price_min'], 2) . ' each' : 'Price on request'; ?>
          <div class="card ck-card product-card span-3" data-product-id="<?= (int)$prod['id'] ?>">
            <a class="ck-card__link" href="<?= e(url($prod_url)) ?>">
              <span class="ck-card__img"><img src="<?= e($prod_img) ?>" alt="<?= e($prod['name']) ?>" width="600" height="600" loading="lazy"></span>
              <span class="product-card-title"><?= e($prod['name']) ?></span>
              <span class="product-card-desc" title="<?= e($prod['description']) ?>"><span class="ck-desc-long"><?= e(ck_preview($prod['description'], 68)) ?></span><span class="ck-desc-short"><?= e(ck_preview($prod['description'], 34)) ?></span></span>
              <span class="product-card-price"><?= e($prod_price) ?></span>
            </a>
            <button class="ck-add" type="button" data-quote-add data-product-id="<?= (int)$prod['id'] ?>" data-name="<?= e($prod['name']) ?>" data-img="<?= e($prod_img) ?>" data-price="<?= e($prod_price) ?>"><span class="ck-add__label">Add to quote list</span></button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- HOW AN ORDER WORKS: pinned-chapters, three steps, one picture each -->
  <section class="section" id="how" style="--h: 2" data-moment="pinned-chapters" aria-labelledby="how-h">
    <div class="wrap mo-pc__grid">
      <div class="mo-pc__text">
        <h2 id="how-h">How an order works</h2>
        <ol class="mo-pc__steps">
          <li class="mo-pc__step">
            <h3>Products on your quote list</h3>
            <p>Add the items you want from the catalogue to your quote list and set how many pieces of each. Orders start at 10 pieces.</p>
            <figure class="mo-pc__visual mo-pc__visual--lit"><img src="<?= BASE_URL ?>/assets/images/mobile-stand.png" alt="Two phone stands, one printed with a logo" width="510" height="510" loading="lazy"></figure>
          </li>
          <li class="mo-pc__step">
            <h3>Printing, engraving or embroidery for your logo</h3>
            <p>Logo printing, laser engraving, embroidery or sublimation, depending on the item. We can pack each piece in a custom box.</p>
            <figure class="mo-pc__visual mo-pc__visual--lit"><img src="<?= BASE_URL ?>/assets/images/items/desk-organizers.png" alt="A bamboo desk organiser engraved with a logo" width="730" height="636" loading="lazy"></figure>
          </li>
          <li class="mo-pc__step">
            <h3>A quote within 24 hours, then production</h3>
            <p>We send the price for your quantities. Approve it and we produce; for a rush order, tell us the date you need it by.</p>
            <figure class="mo-pc__visual mo-pc__visual--lit"><img src="<?= BASE_URL ?>/assets/images/car-organizers.jpeg" alt="A car boot organiser with its compartments filled, in an open boot" width="690" height="644" loading="lazy"></figure>
          </li>
        </ol>
      </div>
      <div class="mo-pc__visuals frame"></div>
    </div>
  </section>

  <!-- ABOUT: the page's one brand band (flat orange). A split on the page's shared line: the story and two
       white cards left (columns 1-5), the range photograph right (7-12); the pair centred in the screen. -->
  <section class="section ground-brand ck-about" id="about" aria-labelledby="corporate-heading">
    <div class="wrap grid">
      <div class="span-5 split-col ck-about__text">
        <h2 id="corporate-heading">Corporate gifts, party favours and personalised items</h2>
        <p class="t-lead">We put your logo on jackets, tumblers, bags, gadgets and gift sets for your clients, your staff and your events, from our office in Gagalangin, Tondo, Manila.</p>
        <div class="ck-about__cards">
          <div class="ck-tile ck-pay">
            <h3>Ways to pay</h3>
            <ul class="ck-pay__marks" aria-label="Accepted payment methods">
              <li><img src="<?= BASE_URL ?>/assets/images/payments/mastercard.png" alt="Mastercard" width="40" height="24" loading="lazy"></li>
              <li><img src="<?= BASE_URL ?>/assets/images/payments/visa.png" alt="Visa" width="40" height="24" loading="lazy"></li>
              <li><img src="<?= BASE_URL ?>/assets/images/payments/paypal.png" alt="PayPal" width="40" height="24" loading="lazy"></li>
              <li><img src="<?= BASE_URL ?>/assets/images/payments/bpi.png" alt="BPI" width="40" height="24" loading="lazy"></li>
              <li><img src="<?= BASE_URL ?>/assets/images/payments/gcash.png" alt="GCash" width="40" height="24" loading="lazy"></li>
              <li><img src="<?= BASE_URL ?>/assets/images/payments/maya.png" alt="Maya" width="40" height="24" loading="lazy"></li>
            </ul>
          </div>
          <a class="ck-tile ck-fb" href="https://www.facebook.com/profile.php?id=100063787431490" target="_blank" rel="noopener">
            <i class="fab fa-facebook ck-fb__icon" aria-hidden="true"></i>
            <h3>See our past orders on Facebook</h3>
            <svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg>
          </a>
        </div>
      </div>
      <figure class="span-6 start-7 ck-about__media frame frame--photo" style="--ratio: 66.1%">
        <img class="frame__img" src="<?= BASE_URL ?>/assets/images/about.jpg"
             srcset="<?= BASE_URL ?>/assets/images/about-640.jpg 640w, <?= BASE_URL ?>/assets/images/about-960.jpg 960w, <?= BASE_URL ?>/assets/images/about.jpg 1290w"
             sizes="(min-width: 1024px) 50vw, 100vw" width="1290" height="853" loading="lazy"
             alt="CreativeKit 3A's range of corporate gifts, party favors and personalised items: tumblers, bags, shirts, notebooks and gift sets">
      </figure>
    </div>
  </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
