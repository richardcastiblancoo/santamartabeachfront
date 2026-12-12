<style>
    /* Estilos para el scroll infinito */
    @keyframes infinite-scroll {
        from {
            transform: translateX(0);
        }

        to {
            transform: translateX(-50%);
        }
    }

    .animate-infinite-scroll {
        display: flex;
        width: max-content;
        /* 2 copias en vez de 4: la mitad del tiempo = misma velocidad que antes */
        animation: infinite-scroll 50s linear infinite;
    }

    .animate-infinite-scroll:hover {
        animation-play-state: paused;
    }

    .mask-fade-edges {
        mask-image: linear-gradient(to right, transparent, black 15%, black 85%, transparent);
        -webkit-mask-image: linear-gradient(to right, transparent, black 15%, black 85%, transparent);
    }
</style>

<section class="py-32 bg-[#0a0a0a] overflow-hidden" aria-labelledby="testimonios-title">
    <div class="max-w-7xl mx-auto mb-16 px-6">
        <header class="text-center">
            <div class="flex justify-center mb-6">
                <a href="https://es-l.airbnb.com/rooms/803464527989675272?guests=1&adults=1&s=67&unique_share_id=81c8d8e4-08b0-4891-a0a3-4926979caf3e" target="_blank" rel="noopener" aria-label="Airbnb">
                    <svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 fill-[#FF5A5F]" aria-hidden="true">
                        <path d="M16 1c2.008 0 3.463.963 4.751 3.269l.533 1.025c1.954 3.83 6.114 12.54 7.1 14.836l.145.353c.667 1.591.91 2.472.96 3.396l.01.415.001.228c0 4.062-2.877 6.478-6.357 6.478-2.224 0-4.556-1.258-6.709-3.386l-.257-.26-.172-.179h-.011l-.176.185c-2.044 2.1-4.392 3.42-6.72 3.42-3.481 0-6.358-2.416-6.358-6.478l.002-.23c.011-.94.254-1.822.928-3.398l.145-.352c.987-2.297 5.147-11.007 7.1-14.836l.533-1.025C12.537 1.963 13.992 1 16 1zm0 2c-1.239 0-2.053.539-2.987 2.21l-.523 1.008c-1.926 3.776-6.06 12.43-7.031 14.692l-.145.352c-.527 1.255-.744 2.008-.799 2.726l-.015.393-.001.164c0 2.893 1.802 4.478 4.358 4.478 1.877 0 3.873-1.08 5.761-3.022l.247-.254.171-.174.001-.001c.027-.027.067-.027.094 0l.001.001.171.174.247.254c1.888 1.942 3.884 3.022 5.761 3.022 2.556 0 4.357-1.585 4.357-4.478l-.001-.165-.015-.392c-.055-.718-.272-1.47-.799-2.726l-.145-.352c-.971-2.262-5.105-10.916-7.031-14.692l-.523-1.008C18.053 3.539 17.24 3 16 3zm0.01 10.316c3.01 0 5.451 2.48 5.451 5.541 0 3.06-2.441 5.541-5.451 5.541s-5.451-2.481-5.451-5.541c0-3.06 2.441-5.541 5.451-5.541zm0 2c-1.907 0-3.451 1.585-3.451 3.541s1.544 3.541 3.451 3.541 3.451-1.585 3.451-3.541-1.544-3.541-3.451-3.541z"></path>
                    </svg>
                </a>
            </div>
            <span class="text-gold-400 font-bold uppercase tracking-[0.3em] text-xs block mb-3" data-i18n="rev_tag"><?= t('rev_tag') ?></span>
            <h2 id="testimonios-title" class="text-4xl md:text-5xl font-bold text-white mb-6" data-i18n="rev_title"><?= t('rev_title') ?></h2>
        </header>
    </div>

    <?php
    // Reseñas reales de Airbnb. El texto se traduce (claves rev_1 … rev_11).
    $resenas = [
        ['nombre' => 'Fabian',        'ubicacion' => 'Barrancabermeja, Colombia', 'key' => 'rev_1'],
        ['nombre' => 'Henry',         'ubicacion' => 'place_ny',                  'key' => 'rev_2'],
        ['nombre' => 'Melissa',       'ubicacion' => 'place_ny',                  'key' => 'rev_3'],
        ['nombre' => 'Jonathan',      'ubicacion' => 'Manizales, Colombia',       'key' => 'rev_4'],
        ['nombre' => 'Leyder',        'ubicacion' => 'California, USA',           'key' => 'rev_5'],
        ['nombre' => 'Maria',         'ubicacion' => 'Montana, USA',              'key' => 'rev_6'],
        ['nombre' => 'Cliff',         'ubicacion' => 'Oregon, USA',               'key' => 'rev_7'],
        ['nombre' => 'Tatiana Paola', 'ubicacion' => 'Barranquilla, Colombia',    'key' => 'rev_8'],
        ['nombre' => 'Andres',        'ubicacion' => 'Medellín, Colombia',        'key' => 'rev_9'],
        ['nombre' => 'Lizeth',        'ubicacion' => 'Bogotá, Colombia',          'key' => 'rev_10'],
        ['nombre' => 'Diego',         'ubicacion' => 'Rionegro, Colombia',        'key' => 'rev_11'],
    ];

    $renderResenas = static function (array $resenas): void {
        foreach ($resenas as $r):
            $translatedPlace = str_starts_with($r['ubicacion'], 'place_');
    ?>
            <article class="w-[350px] md:w-[450px] bg-[#131313]/30 p-8 rounded-3xl border border-white/5 backdrop-blur-md flex flex-col justify-between shrink-0">
                <div>
                    <div class="flex text-gold-400 mb-5" role="img" aria-label="5/5 ★">
                        <span class="material-symbols-outlined" aria-hidden="true">star</span>
                        <span class="material-symbols-outlined" aria-hidden="true">star</span>
                        <span class="material-symbols-outlined" aria-hidden="true">star</span>
                        <span class="material-symbols-outlined" aria-hidden="true">star</span>
                        <span class="material-symbols-outlined" aria-hidden="true">star</span>
                    </div>
                    <blockquote class="text-neutral-200 text-lg italic leading-relaxed mb-8">
                        "<span data-i18n="<?= $r['key'] ?>"><?= t($r['key']) ?></span>"
                    </blockquote>
                </div>
                <footer class="flex items-center gap-4">
                    <div class="size-12 rounded-full bg-gold-400/20 border border-gold-400/40 flex items-center justify-center text-gold-400 font-bold text-xl" aria-hidden="true">
                        <?= htmlspecialchars(mb_substr($r['nombre'], 0, 1)) ?>
                    </div>
                    <div>
                        <cite class="not-italic font-bold text-white block"><?= htmlspecialchars($r['nombre']) ?></cite>
                        <?php if ($translatedPlace): ?>
                            <span class="text-xs text-gold-400 uppercase font-semibold tracking-wider" data-i18n="<?= $r['ubicacion'] ?>"><?= t($r['ubicacion']) ?></span>
                        <?php else: ?>
                            <span class="text-xs text-gold-400 uppercase font-semibold tracking-wider"><?= htmlspecialchars($r['ubicacion']) ?></span>
                        <?php endif; ?>
                    </div>
                </footer>
            </article>
    <?php
        endforeach;
    };
    ?>

    <div class="relative w-full overflow-hidden mask-fade-edges">
        <!-- Las reseñas salen en el HTML (Google las lee). La 2.ª copia es solo para el desplazamiento infinito. -->
        <div class="animate-infinite-scroll flex gap-6" id="testimonial-track">
            <div class="flex gap-6"><?php $renderResenas($resenas); ?></div>
            <div class="flex gap-6" aria-hidden="true"><?php $renderResenas($resenas); ?></div>
        </div>
    </div>
</section>
