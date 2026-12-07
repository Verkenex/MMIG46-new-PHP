<?php

use MMIG46\Core\I18n;
use MMIG46\Core\Security;

$isEn = $lang === 'en';
$trainingUrl = Security::e(I18n::url('/trainingswochenende-2026', $lang));
$photos = [
    'klaus-gerecht' => [
        'Präsident Klaus Gerecht beim Jahresrückblick.',
        'President Klaus Gerecht reviewing the year.',
    ],
    'will-schroeer-und-klaus-gerecht' => [
        'Will Schröer (links) und Klaus Gerecht.',
        'Will Schröer (left) and Klaus Gerecht.',
    ],
    'digitale-vorstellung-buchhaltung' => [
        'Klaus Gerecht stellt per Videoschaltung die Mitarbeiterin von Helmuth F. Sontag vor, die die Buchhaltung der MMIG46 betreut.',
        'Klaus Gerecht introduces Helmuth F. Sontag’s colleague, who handles MMIG46’s bookkeeping, via video call.',
    ],
    'fly-out-cannes' => [
        'Erste Informationen zum Fly-out nach Cannes.',
        'A first look at the fly-out to Cannes.',
    ],
    'buffet' => [
        'Das Buffet zum Abschluss der Jahreshauptversammlung.',
        'The lunch buffet at the end of the Annual General Meeting.',
    ],
];
$photoPath = '/assets/img/mitgliederversammlung-2026/';
$photoDirectory = dirname(__DIR__, 3) . '/public' . $photoPath;
$photos = array_intersect_key($photos, array_flip(array_map(
    static fn (string $file): string => basename($file, '.jpg'),
    glob($photoDirectory . '*.jpg') ?: []
)));
?>

<?php if ($isEn): ?>
    <p>On Saturday, 5 December 2026, MMIG46 held its Annual General Meeting in the RAS seminar room at Mönchengladbach Airport. President Klaus Gerecht looked back on the club’s year and thanked Will Schröer for his decades as president. Will and his wife Brigitte organised this year’s fly-out to Lake Wörthersee.</p>

    <h2>From Lake Wörthersee to Mönchengladbach</h2>
    <p>The <a href="<?= $trainingUrl ?>">training weekend on 25 and 26 September</a> combined simulator sessions with hands-on instruction. Experienced instructors coached pilots on a variety of approaches to nearby airfields. Friday’s dinner at the Ramshof gave everyone a chance to catch up away from the cockpit.</p>
    <p>The club had 59 members at the time of the meeting. Since the previous Annual General Meeting, three members have joined and two have left. One member withdrew their notice of resignation. Max Gerecht-Rovkin rebuilt the club website, and members have been using a WhatsApp group since the beginning of the year to share updates and make plans at short notice.</p>

    <h2>Honorary membership for Helmuth F. Sontag</h2>
    <p>Treasurer Helmuth F. Sontag joined by video to present the 2025 accounts. The meeting also had the chance to meet his colleague, who handles MMIG46’s bookkeeping, by video. In recognition of his 27 years of service on the board, the club named Helmuth F. Sontag an honorary member.</p>

    <h2>Dates for 2027</h2>
    <ul>
        <li><strong>6–9 May 2027</strong> · Fly-out to Cannes. Chris Hannen has already helped prepare the trip. Further details will follow.</li>
        <li><strong>17–18 September 2027</strong> · Planned training weekend. The club intends to make it a regular event.</li>
    </ul>
    <p>After the meeting, members stayed for a glass of sparkling wine and lunch together. We wish all our members a peaceful Advent, a merry Christmas and plenty of good flights in the new year.</p>
<?php else: ?>
    <p>Am Samstag, dem 5. Dezember 2026, traf sich die MMIG46 zur Jahreshauptversammlung im Seminarraum der RAS am Flughafen Mönchengladbach. Präsident Dr. Klaus Gerecht blickte auf das Vereinsjahr zurück und würdigte seinen Vorgänger Will Schröer, der den Verein über Jahrzehnte geführt hat. Gemeinsam mit seiner Frau Brigitte organisierte Will Schröer in diesem Jahr das Fly-out zum Wörthersee.</p>

    <h2>Vom Wörthersee nach Mönchengladbach</h2>
    <p>Das <a href="<?= $trainingUrl ?>">Trainingswochenende am 25. und 26. September</a> verband Simulator-Sitzungen mit praktischen Übungsflügen. Erfahrene Ausbilder begleiteten die Piloten bei verschiedenen Anflügen auf benachbarte Flugplätze. Beim gemeinsamen Abendessen am Freitag im Ramshof blieb Zeit für den Austausch abseits des Cockpits.</p>
    <p>Zum Zeitpunkt der Versammlung hatte die MMIG46 59 Mitglieder. Seit der letzten Jahreshauptversammlung kamen drei Mitglieder hinzu, zwei schieden aus. Ein Mitglied nahm seine Kündigung zurück. Max Gerecht-Rovkin hat die Vereinswebsite neu aufgebaut. Seit Jahresbeginn nutzen die Mitglieder außerdem eine WhatsApp-Gruppe für den schnellen Austausch.</p>

    <h2>Ehrenmitgliedschaft für Helmuth F. Sontag</h2>
    <p>Schatzmeister Helmuth F. Sontag erläuterte per Videoschaltung den Finanzbericht für 2025. Bei der Versammlung wurde auch seine Mitarbeiterin digital vorgestellt, die die Buchhaltung der MMIG46 betreut. Für seine 27 Jahre im Vorstand ernannte ihn der Verein zum Ehrenmitglied.</p>

    <h2>Termine für 2027</h2>
    <ul>
        <li><strong>6. bis 9. Mai 2027</strong> · Fly-out nach Cannes. Chris Hannen hat bereits Vorarbeit geleistet. Weitere Informationen folgen.</li>
        <li><strong>17. und 18. September 2027</strong> · Geplantes Trainingswochenende. Das Format soll einen festen Platz im Vereinskalender bekommen.</li>
    </ul>
    <p>Nach der Versammlung blieb beim Sektempfang und beim gemeinsamen Mittagessen Zeit für persönliche Gespräche. Wir wünschen allen Mitgliedern eine besinnliche Adventszeit, frohe Weihnachten und viele gute Flüge im neuen Jahr.</p>
<?php endif; ?>

<?php if ($photos): ?>
    <h2><?= $isEn ? 'Photos from the meeting' : 'Bilder von der Versammlung' ?></h2>
    <div class="meeting-photo-grid">
        <?php foreach ($photos as $filename => $captions): ?>
            <figure>
                <img src="<?= Security::e($photoPath . $filename . '.jpg') ?>"
                     width="1536" height="2048" loading="lazy" decoding="async" alt="">
                <figcaption><?= Security::e($captions[(int) $isEn]) ?></figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
