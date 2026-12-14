<?php
/**
 * Lopende timer in de kopbalk (Figma 7:2 rechtsboven): kaart, verstreken tijd, stopknop. Anders "Geen timer actief".
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="teamacties">
<div class="toptimer" x-data :class="{ 'toptimer--loopt': $store.timer.actief }">
	<template x-if="$store.timer.actief">
		<div class="toptimer__binnen">
			<span class="toptimer__stip" aria-hidden="true"></span>
			<a class="toptimer__kaart" :href="$store.timer.actief.url">
				<small x-text="$store.timer.actief.nummer + ' · ' + $store.timer.actief.klant"></small>
				<strong x-text="$store.timer.actief.titel"></strong>
			</a>
			<span class="toptimer__klok" role="timer" x-text="$store.timer.klok"></span>
			<button type="button" class="speelknop speelknop--stop" @click="$store.timer.vraagStop()" aria-label="Timer stoppen"><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?></button>
		</div>
	</template>
	<template x-if="!$store.timer.actief">
		<span class="toptimer__leeg"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> Geen timer actief</span>
	</template>
</div>
<button type="button" class="knop knop--primair teamacties__nieuw" x-data @click.stop="$store.nieuw.wisselMenu()" :aria-expanded="$store.nieuw.menu ? 'true' : 'false'" aria-haspopup="menu" aria-keyshortcuts="N"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Nieuw</button>
</div>
