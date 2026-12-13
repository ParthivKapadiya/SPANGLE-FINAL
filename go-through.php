<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once SPANGLE_ROOT . '/includes/cmsMigrate.php';

$publicPageTitle = 'Go Through | 360° Virtual Tours | Archevo Infra Edge Pvt. Ltd.';
$publicMetaDescription = 'Explore Archevoinfra residential and commercial spaces through immersive 360° virtual tours.';
$publicBodyClass = 'page-go-through';

$tours = [];
$dbError = false;

try {
    $pdo = Database::connection($configDb);
    cms_run_migrations($pdo);
    $stmt = $pdo->query(
        'SELECT id, title, slug, category, location, description, cover_image, tour_url
         FROM go_through_projects
         WHERE is_active = 1
         ORDER BY sort_order ASC, created_at DESC, id DESC'
    );
    $tours = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $dbError = true;
    $tours = [];
}

require SPANGLE_ROOT . '/includes/public-header.php';
?>
<link rel="stylesheet" href="css/work-projects.css?v=10" />
<style>
  .gt-hero {
    padding: 8.5rem 0 3.5rem;
    border-bottom: 1px solid var(--border, rgba(255, 255, 255, 0.08));
  }
  .gt-hero__lead {
    max-width: 64ch;
    margin-top: 1rem;
    color: var(--muted, #a7a39b);
    font-size: 1.05rem;
    line-height: 1.65;
  }
  .gt-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 2rem;
    margin-top: 2.5rem;
  }
  .gt-card {
    display: flex;
    flex-direction: column;
    background: var(--surface, #141414);
    border: 1px solid var(--border, rgba(255, 255, 255, 0.08));
    border-radius: 14px;
    overflow: hidden;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
  }
  .gt-card:hover {
    transform: translateY(-4px);
    border-color: rgba(201, 168, 106, 0.45);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
  }
  .gt-card__media {
    position: relative;
    aspect-ratio: 16 / 10;
    background: linear-gradient(135deg, rgba(201, 168, 106, 0.14), rgba(255, 255, 255, 0.03));
    overflow: hidden;
  }
  .gt-card__media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.45s ease;
  }
  .gt-card:hover .gt-card__media img {
    transform: scale(1.03);
  }
  .gt-card__placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    color: var(--muted, #a7a39b);
    font-size: 0.9rem;
    letter-spacing: 0.06em;
    text-transform: uppercase;
  }
  .gt-card__placeholder i {
    font-size: 2rem;
    color: var(--accent, #c9a86a);
  }
  .gt-card__body {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    padding: 1.5rem;
    gap: 0.65rem;
  }
  .gt-card__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem 1rem;
    font-size: 0.8rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--accent, #c9a86a);
  }
  .gt-card__title {
    margin: 0;
    font-size: 1.3rem;
    line-height: 1.3;
  }
  .gt-card__desc {
    margin: 0;
    color: var(--muted, #a7a39b);
    font-size: 0.95rem;
    line-height: 1.6;
    flex: 1 1 auto;
  }
  .gt-card__actions {
    margin-top: 0.75rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border, rgba(255, 255, 255, 0.08));
  }
  .gt-card__btn {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.7rem 1.2rem;
    border-radius: 999px;
    background: var(--accent, #c9a86a);
    color: #111111;
    font-weight: 600;
    font-size: 0.9rem;
    text-decoration: none;
    transition: opacity 0.2s ease, transform 0.2s ease;
  }
  .gt-card__btn:hover {
    opacity: 0.92;
    transform: translateY(-1px);
  }
  .gt-empty {
    margin-top: 2.5rem;
    padding: 3rem 2rem;
    text-align: center;
    border: 1px dashed var(--border, rgba(255, 255, 255, 0.16));
    border-radius: 14px;
    color: var(--muted, #a7a39b);
  }
</style>

<main id="main">
  <section class="gt-hero">
    <div class="container">
      <p class="page-kicker">360° Virtual Experiences</p>
      <h1 class="section-title">Go Through</h1>
      <p class="gt-hero__lead">
        Step inside our completed and ongoing spaces from anywhere. Browse our interactive 360° virtual tours to experience spatial proportions, natural light, and material finishes in detail.
      </p>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <?php if ($dbError): ?>
        <div class="gt-empty" role="status">
          <p>Virtual tours are temporarily unavailable. Please check back shortly.</p>
        </div>
      <?php elseif ($tours === []): ?>
        <div class="gt-empty" role="status">
          <p>No 360° virtual tours are published yet. Please check back soon for upcoming walkthroughs.</p>
        </div>
      <?php else: ?>
        <div class="gt-grid">
          <?php foreach ($tours as $tour): ?>
            <article class="gt-card">
              <div class="gt-card__media">
                <?php if (!empty($tour['cover_image'])): ?>
                  <img src="<?= e((string) $tour['cover_image']) ?>" alt="<?= e((string) $tour['title']) ?> 360° virtual tour" loading="lazy" decoding="async" />
                <?php else: ?>
                  <div class="gt-card__placeholder" aria-hidden="true">
                    <i class="fa-solid fa-vr-cardboard"></i>
                    <span>360° Virtual Tour</span>
                  </div>
                <?php endif; ?>
              </div>
              <div class="gt-card__body">
                <?php if (!empty($tour['category']) || !empty($tour['location'])): ?>
                  <div class="gt-card__meta">
                    <?php if (!empty($tour['category'])): ?>
                      <span><?= e((string) $tour['category']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($tour['location'])): ?>
                      <span><?= e((string) $tour['location']) ?></span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <h2 class="gt-card__title"><?= e((string) $tour['title']) ?></h2>
                <?php if (!empty($tour['description'])): ?>
                  <p class="gt-card__desc"><?= e((string) $tour['description']) ?></p>
                <?php endif; ?>
                <div class="gt-card__actions">
                  <a href="<?= e((string) $tour['tour_url']) ?>" target="_blank" rel="noopener noreferrer" class="gt-card__btn">
                    <i class="fa-solid fa-vr-cardboard" aria-hidden="true"></i>
                    <span>Explore 360° Tour</span>
                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require SPANGLE_ROOT . '/includes/public-footer.php'; ?>
