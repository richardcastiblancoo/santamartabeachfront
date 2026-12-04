<section class="py-24 px-6 md:px-20 bg-[#101c22]" id="nosotros" aria-labelledby="about-title">
    <div class="max-w-7xl mx-auto">
        <header class="text-center mb-16">
            <span class="text-blue-500 font-bold uppercase tracking-[0.3em] text-xs block mb-3" data-i18n="am_tag"><?= t('am_tag') ?></span>
            <h2 id="about-title" class="text-3xl md:text-5xl font-bold text-white mb-6" data-i18n="am_title"><?= t('am_title') ?></h2>
            <p class="text-gray-400 max-w-2xl mx-auto text-lg leading-relaxed" data-i18n="am_subtitle"><?= t('am_subtitle') ?></p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <article class="bg-[#1e2930]/30 p-6 rounded-2xl border border-white/5 hover:border-blue-500/30 hover:bg-[#1e2930]/50 transition-all duration-300 group">
                <div class="size-12 bg-blue-500/10 rounded-xl flex items-center justify-center text-blue-400 mb-5 group-hover:scale-110 transition-transform">
                    <span aria-hidden="true" class="material-symbols-outlined text-3xl">beach_access</span>
                </div>
                <h3 class="text-lg font-bold mb-2 text-white" data-i18n="am_card1_t"><?= t('am_card1_t') ?></h3>
                <p class="text-gray-400 text-sm leading-relaxed" data-i18n="am_card1_d"><?= t('am_card1_d') ?></p>
            </article>

            <article class="bg-[#1e2930]/30 p-6 rounded-2xl border border-white/5 hover:border-blue-500/30 hover:bg-[#1e2930]/50 transition-all duration-300 group">
                <div class="flex gap-3 mb-5">
                    <div class="size-12 bg-blue-500/10 rounded-xl flex items-center justify-center text-blue-400 group-hover:scale-110 transition-transform">
                        <span aria-hidden="true" class="material-symbols-outlined text-3xl">pool</span>
                    </div>
                    <div class="size-12 bg-yellow-500/10 rounded-xl flex items-center justify-center text-yellow-500 group-hover:scale-110 transition-transform">
                        <span aria-hidden="true" class="material-symbols-outlined text-3xl">child_care</span>
                    </div>
                </div>
                <h3 class="text-lg font-bold mb-2 text-white" data-i18n="am_card2_t"><?= t('am_card2_t') ?></h3>
                <p class="text-gray-400 text-sm leading-relaxed" data-i18n="am_card2_d"><?= t('am_card2_d') ?></p>
            </article>

            <article class="bg-[#1e2930]/30 p-6 rounded-2xl border border-white/5 hover:border-blue-500/30 hover:bg-[#1e2930]/50 transition-all duration-300 group">
                <div class="flex gap-3 mb-5">
                    <div class="size-12 bg-indigo-500/10 rounded-xl flex items-center justify-center text-indigo-400 group-hover:scale-110 transition-transform">
                        <span aria-hidden="true" class="material-symbols-outlined text-3xl">hot_tub</span>
                    </div>
                    <div class="size-12 bg-red-500/10 rounded-xl flex items-center justify-center text-red-400 group-hover:scale-110 transition-transform">
                        <span aria-hidden="true" class="material-symbols-outlined text-3xl">spa</span>
                    </div>
                </div>
                <h3 class="text-lg font-bold mb-2 text-white" data-i18n="am_card3_t"><?= t('am_card3_t') ?></h3>
                <p class="text-gray-400 text-sm leading-relaxed" data-i18n="am_card3_d"><?= t('am_card3_d') ?></p>
            </article>

            <article class="bg-[#1e2930]/30 p-6 rounded-2xl border border-white/5 hover:border-blue-500/30 hover:bg-[#1e2930]/50 transition-all duration-300 group">
                <div class="size-12 bg-orange-500/10 rounded-xl flex items-center justify-center text-orange-400 mb-5 group-hover:scale-110 transition-transform">
                    <span aria-hidden="true" class="material-symbols-outlined text-3xl">fitness_center</span>
                </div>
                <h3 class="text-lg font-bold mb-2 text-white" data-i18n="am_card6_t"><?= t('am_card6_t') ?></h3>
                <p class="text-gray-400 text-sm leading-relaxed" data-i18n="am_card6_d"><?= t('am_card6_d') ?></p>
            </article>

            <article class="bg-[#1e2930]/30 p-6 rounded-2xl border border-white/5 hover:border-blue-500/30 hover:bg-[#1e2930]/50 transition-all duration-300 group">
                <div class="size-12 bg-purple-500/10 rounded-xl flex items-center justify-center text-purple-400 mb-5 group-hover:scale-110 transition-transform">
                    <span aria-hidden="true" class="material-symbols-outlined text-3xl">local_bar</span>
                </div>
                <h3 class="text-lg font-bold mb-2 text-white" data-i18n="am_card7_t"><?= t('am_card7_t') ?></h3>
                <p class="text-gray-400 text-sm leading-relaxed" data-i18n="am_card7_d"><?= t('am_card7_d') ?></p>
            </article>

            <article class="bg-[#1e2930]/30 p-6 rounded-2xl border border-white/5 hover:border-blue-500/30 hover:bg-[#1e2930]/50 transition-all duration-300 group">
                <div class="size-12 bg-green-500/10 rounded-xl flex items-center justify-center text-green-400 mb-5 group-hover:scale-110 transition-transform">
                    <span aria-hidden="true" class="material-symbols-outlined text-3xl">verified_user</span>
                </div>
                <h3 class="text-lg font-bold mb-2 text-white" data-i18n="am_card8_t"><?= t('am_card8_t') ?></h3>
                <p class="text-gray-400 text-sm leading-relaxed" data-i18n="am_card8_d"><?= t('am_card8_d') ?></p>
            </article>
        </div>

        <div class="mt-12 grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="flex items-center gap-3 p-4 bg-[#1e2930]/20 rounded-xl border border-dashed border-white/10">
                <span aria-hidden="true" class="material-symbols-outlined text-blue-400">wifi</span>
                <span class="text-sm font-medium text-gray-300" data-i18n="am_wifi"><?= t('am_wifi') ?></span>
            </div>
            <div class="flex items-center gap-3 p-4 bg-[#1e2930]/20 rounded-xl border border-dashed border-white/10">
                <span aria-hidden="true" class="material-symbols-outlined text-blue-400">directions_car</span>
                <span class="text-sm font-medium text-gray-300" data-i18n="am_parking"><?= t('am_parking') ?></span>
            </div>
            <div class="flex items-center gap-3 p-4 bg-[#1e2930]/20 rounded-xl border border-dashed border-white/10">
                <span aria-hidden="true" class="material-symbols-outlined text-blue-400">outdoor_grill</span>
                <span class="text-sm font-medium text-gray-300" data-i18n="am_bbq"><?= t('am_bbq') ?></span>
            </div>
            <div class="flex items-center gap-3 p-4 bg-[#1e2930]/20 rounded-xl border border-dashed border-white/10">
                <span aria-hidden="true" class="material-symbols-outlined text-blue-400">sports_esports</span>
                <span class="text-sm font-medium text-gray-300" data-i18n="am_games"><?= t('am_games') ?></span>
            </div>
        </div>
    </div>
    
</section>