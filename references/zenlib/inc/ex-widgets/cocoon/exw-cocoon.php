<div class="cc-box">
	<section data-cc-prepare>
		<h3 class="exw-title">Сначала убавь лишнее</h3>
		<div class="cc-checks">
			<?php foreach ( array( 'Приглуши свет или задёрни шторы', 'Выключи звук уведомлений', 'Укутайся или сделай телу тепло и удобно', 'Надень наушники, если они есть' ) as $label ) : ?>
				<label><input type="checkbox"><span><?php echo esc_html( $label ); ?></span></label>
			<?php endforeach; ?>
		</div>
		<button type="button" class="exw-btn exw-btn--block" data-cc-ready>Дальше — к шуму</button>
	</section>
	<section data-cc-player hidden>
		<div class="cc-waves" aria-hidden="true">
			<svg viewBox="0 0 400 180" preserveAspectRatio="none">
				<?php foreach ( array( 42, 66, 90, 114, 138 ) as $index => $y ) : ?>
					<path style="--cc-index:<?php echo (int) $index; ?>" d="M-400 <?php echo (int) $y; ?> q50 -22 100 0 t100 0 t100 0 t100 0 t100 0 t100 0 t100 0 t100 0 t100 0 t100 0 t100 0 t100 0"/>
				<?php endforeach; ?>
			</svg>
		</div>
		<h3 class="exw-title">Ровный шум</h3>
		<p>Какой</p>
		<div class="cc-options" role="group" aria-label="Вид шума">
			<?php foreach ( array( 'white' => 'Белый', 'pink' => 'Розовый', 'brown' => 'Коричневый', 'rain' => 'Дождь' ) as $key => $label ) : ?>
				<button type="button" class="exw-btn exw-btn--ghost" data-cc-noise="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo 'pink' === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<p>Сколько</p>
		<div class="cc-options" role="group" aria-label="Длительность">
			<?php foreach ( array( 10, 20, 30 ) as $minutes ) : ?>
				<button type="button" class="exw-btn exw-btn--ghost" data-cc-minutes="<?php echo (int) $minutes; ?>" aria-pressed="<?php echo 20 === $minutes ? 'true' : 'false'; ?>"><?php echo (int) $minutes; ?> минут</button>
			<?php endforeach; ?>
		</div>
		<p class="cc-left" data-cc-left>20:00</p>
		<label class="cc-volume">Громкость<input type="range" min="0" max="100" value="50" data-cc-volume></label>
		<div class="exw-actions cc-controls"><button type="button" class="exw-btn" data-cc-play>Включить</button><button type="button" class="exw-btn exw-btn--link" data-cc-end>Завершить</button></div>
		<p data-cc-status role="status"></p>
	</section>
	<?php exw_sensory_result(); ?>
	<noscript><p>Для звука и таймера нужен JavaScript. Можно убавить свет и звуки, отключить уведомления и удобно устроиться самостоятельно.</p></noscript>
</div>
