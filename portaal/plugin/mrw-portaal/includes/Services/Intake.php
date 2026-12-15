<?php
/**
 * Slimme intake voor een nieuw ticket (K4/K6), zonder AI: vaste regels.
 *
 * Terwijl de klant typt, leest het formulier dit uit:
 * - voorstellen voor lege velden (website en pagina uit een link, sinds wanneer, apparaat, hoeveel last, titel, deadline);
 * - een ander type als de tekst daar duidelijk op wijst ("werkt niet" bij een vraag);
 * - hooguit drie vervolgvragen om wat het team anders zelf moet navragen.
 * Niets wordt overschreven wat de klant zelf invulde; alles is een voorstel.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

defined( 'ABSPATH' ) || exit;

final class Intake {

	public const MAX_VRAGEN = 3;

	private const STORING = '/\b(werkt niet|werken niet|doet het niet|deed het niet|kapot|stuk|foutmelding|error|fout\b|gaat mis|ging mis|crasht|laadt niet|laden niet|wit scherm|witte pagina|offline|plat\b|down\b|niet bereikbaar|komt niet (binnen|aan|door)|komen niet (binnen|aan|door)|kan niet inloggen|lukt niet|50[0-9]\b|404\b)/iu';
	private const WIJZIGING = '/\b(aanpassen|veranderen|wijzigen|vervangen|bijwerken|toevoegen|weghalen|verwijderen|nieuwe tekst|andere foto)\b/iu';
	private const STIL = '/\b(niemand (kan|kon)|(kan|kon|kunnen) niemand|(kan|kunnen)( \w+)? niet (meer )?(bestellen|betalen|afrekenen)|geen (enkele )?bestelling(en)?|hele (site|website)|site is (plat|offline|down|weg)|website is (plat|offline|down|weg)|wit scherm|witte pagina|niet bereikbaar|plat\b)/iu';
	private const COSMETISCH = '/\b(lelijk|verschoven|scheef|uitlijning|kleur|lettertype|spelfout|typfout|tikfout|ziet er (raar|vreemd|gek) uit|net niet goed|valt over)\b/iu';
	private const MOBIEL = '/\b(telefoon|mobiel|iphone|android|smartphone|samsung|ipad|tablet)\b/iu';
	private const COMPUTER = '/\b(laptop|computer|pc|desktop|macbook|imac|windows)\b/iu';
	private const OVERAL = '/\b(overal|alle apparaten|op elk apparaat|zowel .{0,30}als)\b/iu';

	private const DAGEN = array( 'zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag' );
	private const MAANDEN = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );

	/**
	 * De keuzes bij "Sinds wanneer?": vandaag, gisteren, de dagen ervoor bij naam, langer, weet niet.
	 *
	 * @return string[]
	 */
	public static function sinds_opties( ?\DateTimeImmutable $nu = null ): array {
		$nu    = $nu ?? new \DateTimeImmutable( 'now', wp_timezone() );
		$uit   = array( 'Vandaag', 'Gisteren' );
		for ( $i = 2; $i <= 6; $i++ ) {
			$d     = $nu->modify( "-$i day" );
			$uit[] = ucfirst( self::DAGEN[ (int) $d->format( 'w' ) ] ) . ' ' . $d->format( 'j' ) . ' ' . self::MAANDEN[ (int) $d->format( 'n' ) ];
		}
		$uit[] = 'Langer dan een week';
		$uit[] = 'Weet ik niet';
		return $uit;
	}

	/**
	 * @param array<string,mixed> $invoer type, titel, velden{}, website_id, bijlagen (aantal)
	 * @param object[]            $websites van de klant (id, domein)
	 * @return array{voorstellen: array<string, array{waarde:string|int, waarom:string}>, type: array{naar:string, waarom:string}|null, vragen: array<int, array{sleutel:string, tekst:string, veld:string|null, antwoord:bool}>}
	 */
	public static function analyseer( array $invoer, array $websites = array(), ?\DateTimeImmutable $nu = null ): array {
		$nu     = $nu ?? new \DateTimeImmutable( 'now', wp_timezone() );
		$type   = (string) ( $invoer['type'] ?? '' );
		$leeg   = array( 'voorstellen' => array(), 'type' => null, 'vragen' => array() );
		if ( ! isset( Tickets::VELDEN[ $type ] ) ) {
			return $leeg;
		}
		$ruw    = is_array( $invoer['velden'] ?? null ) ? $invoer['velden'] : array();
		$velden = array();
		foreach ( Tickets::VELDEN[ $type ] as $naam => $def ) {
			$w                = $ruw[ $naam ] ?? '';
			$velden[ $naam ] = is_scalar( $w ) ? trim( mb_substr( (string) $w, 0, 5000 ) ) : '';
		}
		$titel    = trim( mb_substr( (string) ( $invoer['titel'] ?? '' ), 0, 200 ) );
		$bijlagen = max( 0, (int) ( $invoer['bijlagen'] ?? 0 ) );
		$website  = (int) ( $invoer['website_id'] ?? 0 );
		$tekst    = trim( $titel . "\n" . implode( "\n", array_filter( $velden, static fn( $v, $n ) => 'tekstvak' === Tickets::VELDEN[ $type ][ $n ][2] || 'pagina' === $n, ARRAY_FILTER_USE_BOTH ) ) );
		if ( mb_strlen( $tekst ) < 8 ) {
			return $leeg;
		}
		$hoofd = (string) array_key_first( array_filter( Tickets::VELDEN[ $type ], static fn( $d ) => 'tekstvak' === $d[2] ) );
		$heeft = static fn( string $naam ) => isset( Tickets::VELDEN[ $type ][ $naam ] );
		$voor  = array();

		// Website en pagina uit een link in de tekst.
		$links = self::links( $tekst );
		if ( $links ) {
			$domeinen = array();
			foreach ( $websites as $w ) {
				$domeinen[ self::kaal( (string) $w->domein ) ] = (int) $w->id;
			}
			$eigen = null;
			foreach ( $links as $l ) {
				if ( isset( $domeinen[ $l['domein'] ] ) ) {
					$eigen = $l;
					break;
				}
			}
			if ( $eigen && ! $website && count( $websites ) > 1 ) {
				$voor['website'] = array( 'waarde' => $domeinen[ $eigen['domein'] ], 'waarom' => 'uit de link in je beschrijving' );
			}
			$pagina = $eigen ?? $links[0];
			if ( $heeft( 'pagina' ) && '' === $velden['pagina'] ) {
				$voor['pagina'] = array( 'waarde' => $pagina['domein'] . $pagina['pad'], 'waarom' => 'uit de link in je beschrijving' );
			}
		}

		if ( $heeft( 'sinds' ) && '' === $velden['sinds'] ) {
			$sinds = self::sinds( $tekst, $nu );
			if ( $sinds ) {
				$voor['sinds'] = array( 'waarde' => $sinds, 'waarom' => 'uit je beschrijving' );
			}
		}

		if ( $heeft( 'apparaat' ) && '' === $velden['apparaat'] ) {
			$m = (bool) preg_match( self::MOBIEL, $tekst );
			$c = (bool) preg_match( self::COMPUTER, $tekst );
			$a = (bool) preg_match( self::OVERAL, $tekst );
			$apparaat = $a || ( $m && $c ) ? 'alle' : ( $m ? 'mobiel' : ( $c ? 'computer' : '' ) );
			if ( '' !== $apparaat ) {
				$voor['apparaat'] = array( 'waarde' => $apparaat, 'waarom' => 'uit je beschrijving' );
			}
		}

		if ( $heeft( 'last' ) && '' === $velden['last'] ) {
			if ( preg_match( self::STIL, $tekst ) ) {
				$voor['last'] = array( 'waarde' => 'alles_stil', 'waarom' => 'het klinkt alsof alles stilligt' );
			} elseif ( preg_match( self::COSMETISCH, $tekst ) ) {
				$voor['last'] = array( 'waarde' => 'cosmetisch', 'waarom' => 'het klinkt cosmetisch' );
			}
		}

		if ( '' === $titel && mb_strlen( $velden[ $hoofd ] ?? '' ) >= 10 ) {
			$voor['titel'] = array( 'waarde' => Tickets::titel_uit( $velden[ $hoofd ] ), 'waarom' => 'de eerste zin van je beschrijving' );
		}

		if ( $heeft( 'deadline' ) && '' === $velden['deadline'] ) {
			$datum = self::deadline( $tekst, $nu );
			if ( $datum ) {
				$voor['deadline'] = array( 'waarde' => $datum, 'waarom' => 'uit je beschrijving' );
			}
		}

		return array(
			'voorstellen' => $voor,
			'type'        => self::ander_type( $type, $tekst ),
			// Vragen over wat we net voorstelden, hoeven niet meer.
			'vragen'      => array_slice( self::vragen( $type, array_merge( $velden, array_map( static fn( $v ) => (string) $v['waarde'], array_intersect_key( $voor, $velden ) ) ), $tekst, $bijlagen ), 0, self::MAX_VRAGEN ),
		);
	}

	/** @return array{naar:string, waarom:string}|null */
	private static function ander_type( string $type, string $tekst ): ?array {
		$storing = (bool) preg_match( self::STORING, $tekst );
		if ( 'storing' !== $type && $storing && ! ( 'vraag' === $type && preg_match( '/^\s*(hoe|kan ik|waar)\b/iu', $tekst ) ) ) {
			return array( 'naar' => 'storing', 'waarom' => 'Het klinkt alsof er iets stuk is. Dan vragen we gericht naar wat we nodig hebben om het snel op te lossen.' );
		}
		if ( 'storing' === $type && ! $storing && preg_match( self::WIJZIGING, $tekst ) ) {
			return array( 'naar' => 'wijziging', 'waarom' => 'Het klinkt alsof er iets aangepast moet worden, niet alsof er iets stuk is.' );
		}
		return null;
	}

	/** @return array<int, array{sleutel:string, tekst:string, veld:string|null, antwoord:bool}> */
	private static function vragen( string $type, array $velden, string $tekst, int $bijlagen ): array {
		$v   = array();
		$vrg = static function ( string $sleutel, string $vraag, ?string $veld = null, bool $antwoord = true ) use ( &$v ): void {
			$v[] = array( 'sleutel' => $sleutel, 'tekst' => $vraag, 'veld' => $veld, 'antwoord' => $antwoord );
		};
		$noemt = static fn( string $patroon ) => (bool) preg_match( $patroon, $tekst );

		if ( 'storing' === $type ) {
			if ( $noemt( '/\b(foutmelding|error|melding|waarschuwing|fout)\b/iu' ) && ! $noemt( '/["“”\'‘’].{6,}["“”\'‘’]|\b\d{3}\b/u' ) ) {
				$vrg( 'foutmelding', 'Welke foutmelding zie je precies? Neem de tekst over, of maak er een screenshot van.' );
			}
			if ( ! $bijlagen ) {
				$vrg( 'screenshot', 'Heb je een screenshot van wat je ziet? Sleep hem in het vak hieronder of plak hem met Ctrl+V. Daarmee zien we het meteen.', 'bijlagen', false );
			}
			if ( $noemt( '/\b(bestelling|bestellingen|order|orders|betaling|betalen|afrekenen|checkout|ideal|mollie|winkelwagen)\b/iu' ) ) {
				$vrg( 'bestelling', 'Gaat het om alle bestellingen of alleen sommige? Weet je een ordernummer of ongeveer het tijdstip?' );
			}
			if ( $noemt( '/\b(inloggen|login|log in|wachtwoord|account)\b/iu' ) ) {
				$vrg( 'inloggen', 'Met welk e-mailadres of welke gebruikersnaam lukt het niet? Stuur nooit je wachtwoord mee.' );
			}
			if ( $noemt( '/\b(mail|e-mail|email|formulier|contactformulier)\b/iu' ) && $noemt( '/\b(komt niet|komen niet|ontvang|krijg|niet aan|niet door)\b/iu' ) ) {
				$vrg( 'mail', 'Welk formulier of welke mail gaat het om, en op welk adres zou die moeten binnenkomen?' );
			}
			$wat = $velden['wat_gebeurt'] ?? '';
			if ( '' !== $wat && mb_strlen( $wat ) < 60 ) {
				$vrg( 'stappen', 'Wat deed je precies vlak voordat het misging? Bijvoorbeeld: product in de winkelwagen gelegd en op Afrekenen geklikt.' );
			}
		} elseif ( 'wijziging' === $type ) {
			if ( '' === ( $velden['nieuwe_tekst'] ?? '' ) && ! $bijlagen && $noemt( '/\b(tekst|teksten|foto|foto\'s|afbeelding|plaatje|logo|banner|prijs|prijzen|openingstijden|menukaart|pdf)\b/iu' ) ) {
				$vrg( 'nieuwe_inhoud', 'Heb je de nieuwe tekst of afbeelding al? Zet de tekst bij "Nieuwe tekst" of voeg het bestand toe, dan kunnen we meteen aan de slag.', 'nieuwe_tekst', false );
			}
			if ( '' === ( $velden['deadline'] ?? '' ) && $noemt( '/\b(actie|aanbieding|feestdag|feestdagen|kerst|pasen|vakantie|sale|evenement|opening)\b/iu' ) ) {
				$vrg( 'deadline', 'Moet het op een bepaalde datum online staan? Vul dan de gewenste deadline in.', 'deadline', false );
			}
		} elseif ( 'verzoek' === $type ) {
			if ( '' === ( $velden['waarom'] ?? '' ) && mb_strlen( $velden['doel'] ?? '' ) < 120 ) {
				$vrg( 'waarom', 'Wat levert het je op als dit er is? Dan kunnen we beter meedenken over de aanpak.', 'waarom', false );
			}
			if ( '' === ( $velden['voorbeelden'] ?? '' ) ) {
				$vrg( 'voorbeelden', 'Ken je een site die dit goed doet? Een link is genoeg.', 'voorbeelden', false );
			}
			if ( '' === ( $velden['deadline'] ?? '' ) ) {
				$vrg( 'deadline', 'Is er een datum waarop het klaar moet zijn?', 'deadline', false );
			}
		} elseif ( 'vraag' === $type ) {
			$vraag = $velden['vraag'] ?? '';
			if ( '' !== $vraag && mb_strlen( $vraag ) < 40 ) {
				$vrg( 'context', 'Kun je iets meer vertellen? Bijvoorbeeld op welke pagina of bij welke taak je dit tegenkwam.' );
			}
		}
		return $v;
	}

	/** @return array<int, array{domein:string, pad:string}> */
	public static function links( string $tekst ): array {
		preg_match_all( '~(?<![@\w.-])(?:https?://)?((?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,})(/[^\s,;)"\'<>]*)?~iu', $tekst, $m, PREG_SET_ORDER );
		$uit = array();
		foreach ( $m as $r ) {
			$domein = self::kaal( $r[1] );
			// Geen bestandsnamen als "logo.png" of "versie 1.2".
			if ( preg_match( '/\.(png|jpe?g|gif|pdf|docx?|xlsx?|txt|zip|mp4|mov)$/i', $domein ) ) {
				continue;
			}
			$pad   = isset( $r[2] ) ? rtrim( $r[2], '.!?' ) : '';
			$uit[] = array( 'domein' => $domein, 'pad' => '/' === $pad ? '' : $pad );
		}
		return $uit;
	}

	private static function kaal( string $domein ): string {
		return (string) preg_replace( '/^www\./', '', strtolower( trim( $domein ) ) );
	}

	private static function sinds( string $tekst, \DateTimeImmutable $nu ): string {
		$t      = mb_strtolower( $tekst );
		$opties = self::sinds_opties( $nu );
		if ( preg_match( '/\b(vandaag|vanochtend|vanmorgen|vanmiddag|vanavond|zojuist|net pas|sinds een uur|een uur geleden)\b/u', $t ) ) {
			return $opties[0];
		}
		if ( preg_match( '/\b(gisteren|gisteravond|gistermiddag|gisterochtend)\b/u', $t ) ) {
			return $opties[1];
		}
		if ( preg_match( '/\b(vorige week|vorige maand|al weken|al een week|paar weken|weken geleden|maanden|al een tijdje|al langer)\b/u', $t ) ) {
			return 'Langer dan een week';
		}
		if ( preg_match( '/\b(sinds|vanaf|afgelopen|op|vorige)\s+(zondag|maandag|dinsdag|woensdag|donderdag|vrijdag|zaterdag)\b/u', $t, $m ) ) {
			$doel  = array_search( $m[2], self::DAGEN, true );
			$terug = ( (int) $nu->format( 'w' ) - (int) $doel + 7 ) % 7;
			if ( 0 === $terug ) {
				return 'vorige' === $m[1] ? 'Langer dan een week' : $opties[0];
			}
			return $opties[ $terug ] ?? '';
		}
		return '';
	}

	/** Een datum in de toekomst na "voor", "uiterlijk", "deadline" of "klaar op". Y-m-d of ''. */
	private static function deadline( string $tekst, \DateTimeImmutable $nu ): string {
		$t      = mb_strtolower( $tekst );
		$vandaag = $nu->setTime( 0, 0 );
		$na      = '(?:voor|vóór|uiterlijk|deadline|klaar op|online op|live op|op tijd voor)\s*:?\s*';
		$maanden = implode( '|', self::MAANDEN );
		if ( preg_match( "/$na(\d{1,2})\s+($maanden)(?:\s+(\d{4}))?/u", $t, $m ) ) {
			$maand = (int) array_search( $m[2], self::MAANDEN, true );
			return self::datum( (int) $m[1], $maand, isset( $m[3] ) ? (int) $m[3] : null, $vandaag );
		}
		if ( preg_match( "/$na(\d{1,2})[-\/](\d{1,2})(?:[-\/](\d{2,4}))?\b/u", $t, $m ) ) {
			$jaar = isset( $m[3] ) ? (int) $m[3] : null;
			if ( null !== $jaar && $jaar < 100 ) {
				$jaar += 2000;
			}
			return self::datum( (int) $m[1], (int) $m[2], $jaar, $vandaag );
		}
		if ( preg_match( "/$na(morgen|overmorgen)\b/u", $t, $m ) ) {
			return $vandaag->modify( 'morgen' === $m[1] ? '+1 day' : '+2 day' )->format( 'Y-m-d' );
		}
		if ( preg_match( "/{$na}(?:aanstaande\s+)?(zondag|maandag|dinsdag|woensdag|donderdag|vrijdag|zaterdag)\b/u", $t, $m ) ) {
			$doel   = (int) array_search( $m[1], self::DAGEN, true );
			$verder = ( $doel - (int) $vandaag->format( 'w' ) + 7 ) % 7 ?: 7;
			return $vandaag->modify( "+$verder day" )->format( 'Y-m-d' );
		}
		if ( preg_match( "/{$na}(?:de\s+)?kerst\b/u", $t ) ) {
			return self::datum( 24, 12, null, $vandaag );
		}
		return '';
	}

	private static function datum( int $dag, int $maand, ?int $jaar, \DateTimeImmutable $vandaag ): string {
		if ( $maand < 1 || $maand > 12 || $dag < 1 || $dag > 31 ) {
			return '';
		}
		$gegeven = null !== $jaar;
		$jaar    = $jaar ?? (int) $vandaag->format( 'Y' );
		if ( ! $gegeven && $vandaag->setDate( $jaar, $maand, min( $dag, 28 ) ) < $vandaag->modify( '-1 day' ) ) {
			++$jaar; // "voor 3 januari" in december: volgend jaar
		}
		if ( ! checkdate( $maand, $dag, $jaar ) ) {
			return '';
		}
		$d = $vandaag->setDate( $jaar, $maand, $dag );
		return $d < $vandaag ? '' : $d->format( 'Y-m-d' );
	}
}
