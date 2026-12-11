<?php
/** @var array $item */
/** @var string $bodyHtml */
use MMIG46\Core\Security;
use MMIG46\Core\I18n;
$seo = [
    'title'=>(string)($item['title']??'MMIG46'),
    'description'=>(string)($item['teaser']??''),
    'structured_data'=>['@context'=>'https://schema.org','@type'=>'Event','name'=>(string)($item['title']??''),'startDate'=>$item['starts_on']??null,'endDate'=>$item['ends_on']??null,'eventStatus'=>'https://schema.org/EventScheduled','location'=>['@type'=>'Place','name'=>(string)($item['location']??'')],'organizer'=>['@id'=>\MMIG46\Core\Seo::absoluteUrl('/').'#organization'],'inLanguage'=>$lang],
];
$travelAlternates=[];
foreach(['de','en'] as $candidateLang) if(\MMIG46\Models\TravelItem::findPublishedBySlug((string)$item['slug'],$candidateLang)) $travelAlternates[$candidateLang]=\MMIG46\Core\Seo::canonicalUrl('/reisen/'.(string)$item['slug'],$candidateLang);
if(isset($travelAlternates['de'])) $travelAlternates['x-default']=$travelAlternates['de'];
$seo['alternates']=$travelAlternates;
$image = trim((string) ($item['image_path'] ?? ''));
$location = trim((string) ($item['location'] ?? ''));
$dates = array_unique(array_filter([$item['starts_on'] ?? null, $item['ends_on'] ?? null]));
$dateRange = implode(' – ', array_map(
    static function (string $date): string {
        $timestamp = strtotime($date);
        return $timestamp === false ? $date : date('d.m.Y', $timestamp);
    },
    $dates
));
$meta = implode(' · ', array_filter([$location, $dateRange]));
$pdfLabel = ($item['cta_label'] ?? '') ?: ($lang === 'en' ? 'Open PDF' : 'PDF öffnen');
?>

<section class="article-page">
    <article class="article-shell">
        <header class="article-header">
            <p class="eyebrow"><?= $lang === 'en' ? 'Fly-ins &amp; Trips' : 'Reisen' ?></p>
            <h1><?= Security::e($item['title'] ?? '') ?></h1>

            <?php if ($meta !== ''): ?>
                <p class="article-meta"><?= Security::e($meta) ?></p>
            <?php endif; ?>
        </header>

        <?php if ($image !== ''): ?>
            <figure class="article-hero">
                <img src="<?= Security::e($image) ?>" alt="<?= Security::e($item['title'] ?? '') ?>">
            </figure>
        <?php endif; ?>

        <?php if ($bodyHtml !== ''): ?>
            <div class="article-body">
                <?= $bodyHtml ?>
            </div>
        <?php endif; ?>

        <footer class="article-footer">
            <?php if (!empty($item['legacy_pdf_url'])): ?>
                <p>
                    <a class="button" href="<?= Security::e($item['legacy_pdf_url']) ?>" target="_blank" rel="noopener">
                        <?= Security::e($pdfLabel) ?>
                    </a>
                </p>
            <?php endif; ?>

            <?php if (!empty($item['legacy_pdf_path'])): ?>
                <p>
                    <a class="button" href="<?= Security::e($item['legacy_pdf_path']) ?>">
                        <?= Security::e($pdfLabel) ?>
                    </a>
                </p>
            <?php endif; ?>

            <a class="back-link" href="<?= Security::e(I18n::url('/reisen', $lang)) ?>">
                ← <?= $lang === 'en' ? 'Back to trips' : 'Zurück zu Reisen' ?>
            </a>
        </footer>
    </article>
</section>
