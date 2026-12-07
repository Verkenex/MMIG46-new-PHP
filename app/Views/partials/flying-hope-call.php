<aside class="content-card flying-hope-call" aria-labelledby="flying-hope-heading">
    <h2 id="flying-hope-heading"><?= $isEn ? 'Flying Hope is looking for pilots' : 'Flying Hope sucht Piloten' ?></h2>
    <?php if ($isEn): ?>
        <p>Fellow pilots, would you like to fly with Flying Hope to help seriously ill children? Get in touch with fellow MMIG46 member Michael Offermann. He’ll explain on a Zoom call how the flights work and which costs Flying Hope reimburses.</p>
    <?php else: ?>
        <p>Hallo Fliegerkollegen, habt Ihr Lust, mit Flying Hope für schwerstkranke Kinder zu fliegen? Dann meldet Euch bei unserem Vereinskollegen Michael Offermann. In einem Zoom-Gespräch erzählt er Euch, wie die Flüge ablaufen und welche Kosten Flying Hope erstattet.</p>
    <?php endif; ?>
    <ul>
        <li><a href="mailto:Michael.Offermann@flyinghope.de"><?= $isEn ? 'Email Michael Offermann' : 'Michael Offermann schreiben' ?></a></li>
        <li><a href="https://www.youtube.com/watch?v=Zuz7ifzWW0Y"><?= $isEn ? 'Watch on YouTube' : 'Video auf YouTube ansehen' ?></a></li>
        <li><a href="https://www.zoom.com/de/customer-stories/flying-hope/"><?= $isEn ? 'Flying Hope’s story on Zoom' : 'Flying Hope bei Zoom' ?></a></li>
        <li><a href="https://www.flyinghope.de/fluge/medien/videos/"><?= $isEn ? 'More videos from Flying Hope' : 'Weitere Videos von Flying Hope' ?></a></li>
    </ul>
</aside>
