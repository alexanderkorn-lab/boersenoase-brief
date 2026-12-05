<?php
/**
 * Grafiken und Darstellungsmodule (ab 1.4.0). Alles Inline-SVG, keine externen Dateien.
 * Shortcodes: [bo_grafik typ="stages|trichter|ampel|swing"], [bo_kennzahlen], [bo_treffer]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bo_svg_wrap( $title, $viewbox, $inner, $caption = '' ) {
	$o  = '<figure class="bo-fig"><svg viewBox="' . esc_attr( $viewbox ) . '" role="img" aria-label="' . esc_attr( $title ) . '" xmlns="http://www.w3.org/2000/svg">';
	$o .= '<title>' . esc_html( $title ) . '</title>' . $inner . '</svg>';
	if ( $caption ) {
		$o .= '<figcaption>' . esc_html( $caption ) . '</figcaption>';
	}
	return $o . '</figure>';
}

function bo_grafik_stages() {
	$i  = '<defs><linearGradient id="bo-g2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4ade80" stop-opacity=".22"/><stop offset="1" stop-color="#4ade80" stop-opacity="0"/></linearGradient></defs>';
	$i .= '<rect x="20" y="20" width="170" height="240" rx="10" fill="#ffffff" fill-opacity=".04"/>';
	$i .= '<rect x="190" y="20" width="240" height="240" rx="10" fill="url(#bo-g2)" stroke="#4ade80" stroke-opacity=".35"/>';
	$i .= '<rect x="430" y="20" width="120" height="240" rx="10" fill="#f2c14e" fill-opacity=".08"/>';
	$i .= '<rect x="550" y="20" width="190" height="240" rx="10" fill="#f0645a" fill-opacity=".1"/>';
	$i .= '<path d="M20,215 C60,228 90,196 120,214 S170,206 190,200 C230,190 250,150 290,140 S330,110 360,95 S410,70 430,62 C455,55 470,78 490,62 S525,72 550,84 C585,112 605,150 645,172 S705,214 740,236" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linejoin="round"/>';
	$i .= '<path d="M20,216 C100,215 160,213 200,209 C260,191 320,152 380,117 C430,90 470,74 520,80 C570,96 620,140 680,190 L740,226" fill="none" stroke="#93979a" stroke-width="2" stroke-dasharray="6 5"/>';
	$i .= '<g font-family="system-ui,sans-serif" font-size="13" fill="#ffffff">';
	$i .= '<text x="105" y="46" text-anchor="middle" font-weight="700">STAGE 1</text><text x="105" y="64" text-anchor="middle" fill="#93979a">Basisbildung</text>';
	$i .= '<text x="310" y="46" text-anchor="middle" font-weight="700" fill="#4ade80">STAGE 2</text><text x="310" y="64" text-anchor="middle" fill="#cfe9d8">Aufwärtstrend: Kaufzone</text>';
	$i .= '<text x="490" y="46" text-anchor="middle" font-weight="700" fill="#f2c14e">STAGE 3</text><text x="490" y="64" text-anchor="middle" fill="#93979a">Topbildung</text>';
	$i .= '<text x="645" y="46" text-anchor="middle" font-weight="700" fill="#f0645a">STAGE 4</text><text x="645" y="64" text-anchor="middle" fill="#93979a">Abwärtstrend</text>';
	$i .= '<text x="40" y="252" fill="#93979a" font-size="12">— Kurs</text><text x="100" y="252" fill="#93979a" font-size="12">- - 30-Wochen-Durchschnitt</text>';
	$i .= '</g>';
	return bo_svg_wrap( 'Die vier Stages nach Weinstein', '0 0 760 280', $i, 'Schematische Darstellung. Gekauft wird in Stage 2, über dem steigenden 30-Wochen-Durchschnitt.' );
}

function bo_grafik_trichter() {
	$rows = array(
		array( 'MARKT', 'Marktampel und Drei-Trend-Matrix', 'Darf ich überhaupt kaufen?', 720, '#4ade80' ),
		array( 'BRANCHE', 'Relative Stärke der Branche', 'Wo ist die Stärke?', 580, '#a3e635' ),
		array( 'EINZELWERT', 'Stage 2, Ausbruch, Volumen, Widerstand', 'Welche Aktie erfüllt alle Kriterien?', 440, '#f2c14e' ),
		array( 'ENTSCHEIDUNG', 'Kaufplan und Stop vor der Order', 'Nur hier entsteht eine Order.', 300, '#ffffff' ),
	);
	$i = '<g font-family="system-ui,sans-serif">';
	$y = 10;
	foreach ( $rows as $r ) {
		$x  = ( 760 - $r[3] ) / 2;
		$i .= '<rect x="' . $x . '" y="' . $y . '" width="' . $r[3] . '" height="62" rx="14" fill="#ffffff" fill-opacity=".05" stroke="' . $r[4] . '" stroke-opacity=".55"/>';
		$i .= '<text x="380" y="' . ( $y + 25 ) . '" text-anchor="middle" font-size="12" letter-spacing="2" fill="' . $r[4] . '" font-weight="700">' . esc_html( $r[0] ) . '</text>';
		$i .= '<text x="380" y="' . ( $y + 44 ) . '" text-anchor="middle" font-size="14" fill="#ffffff">' . esc_html( $r[1] ) . '</text>';
		$y += 76;
	}
	$i .= '</g>';
	return bo_svg_wrap( 'Der Entscheidungstrichter', '0 0 760 318', $i, 'Von oben nach unten: Jede Stufe kann einen Kauf sperren, nur die letzte löst eine Order aus.' );
}

function bo_grafik_ampel() {
	$st = array(
		array( 'Positiv', '#4ade80', 'Kandidaten gehen in den Einzelcheck' ),
		array( 'Moderat positiv', '#a3e635', 'wie positiv, mit Augenmaß' ),
		array( 'Neutral', '#f2c14e', 'höchstens Teilpositionen' ),
		array( 'Moderat negativ', '#fb923c', 'Beobachten, kaum Neukäufe' ),
		array( 'Negativ', '#f0645a', 'Keine Neukäufe' ),
	);
	$i = '<g font-family="system-ui,sans-serif">';
	foreach ( $st as $n => $s ) {
		$x  = 10 + $n * 148;
		$i .= '<rect x="' . $x . '" y="10" width="138" height="120" rx="14" fill="#ffffff" fill-opacity=".05" stroke="#ffffff" stroke-opacity=".12"/>';
		$i .= '<circle cx="' . ( $x + 69 ) . '" cy="44" r="14" fill="' . $s[1] . '"/><circle cx="' . ( $x + 69 ) . '" cy="44" r="22" fill="' . $s[1] . '" fill-opacity=".18"/>';
		$i .= '<text x="' . ( $x + 69 ) . '" y="86" text-anchor="middle" font-size="14" font-weight="700" fill="#ffffff">' . esc_html( $s[0] ) . '</text>';
		$words = explode( ' ', $s[2] );
		$l1 = implode( ' ', array_slice( $words, 0, 3 ) );
		$l2 = implode( ' ', array_slice( $words, 3 ) );
		$i .= '<text x="' . ( $x + 69 ) . '" y="106" text-anchor="middle" font-size="11" fill="#93979a">' . esc_html( $l1 ) . '</text>';
		if ( $l2 ) {
			$i .= '<text x="' . ( $x + 69 ) . '" y="120" text-anchor="middle" font-size="11" fill="#93979a">' . esc_html( $l2 ) . '</text>';
		}
	}
	$i .= '</g>';
	return bo_svg_wrap( 'Die fünf Stufen der Marktampel', '0 0 750 140', $i, 'Die Drei-Trend-Matrix bewertet den langfristigen, mittelfristigen und kurzfristigen Trend jeweils mit einer dieser Stufen.' );
}

function bo_grafik_swing() {
	$i  = '<path d="M20,70 C80,80 130,120 190,170 S260,220 300,230 L318,215 C350,185 380,160 420,150 S500,135 540,100 L560,62" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linejoin="round"/>';
	$i .= '<line x1="20" y1="60" x2="740" y2="60" stroke="#93979a" stroke-dasharray="6 5"/><text x="740" y="52" text-anchor="end" font-size="12" fill="#93979a" font-family="system-ui,sans-serif">Nächste Linie (50- oder 200-Tage): Rest verkaufen</text>';
	$i .= '<line x1="300" y1="232" x2="740" y2="232" stroke="#f0645a" stroke-dasharray="4 4"/><text x="740" y="250" text-anchor="end" font-size="12" fill="#f0645a" font-family="system-ui,sans-serif">Stop unter dem Tief des Umkehrtags</text>';
	$i .= '<line x1="318" y1="166" x2="740" y2="166" stroke="#a3e635" stroke-dasharray="4 4" stroke-opacity=".8"/><text x="740" y="160" text-anchor="end" font-size="12" fill="#a3e635" font-family="system-ui,sans-serif">2 × Risiko: Hälfte verkaufen, Stop auf Einstand</text>';
	$i .= '<circle cx="300" cy="230" r="6" fill="#f2c14e"/><text x="300" y="262" text-anchor="middle" font-size="12" fill="#f2c14e" font-family="system-ui,sans-serif">Umkehrtag</text>';
	$i .= '<circle cx="318" cy="215" r="6" fill="#4ade80"/><text x="340" y="206" font-size="12" fill="#4ade80" font-family="system-ui,sans-serif">Einstieg</text>';
	$i .= '<text x="20" y="30" font-size="12" fill="#93979a" font-family="system-ui,sans-serif">Überverkauft, deutlich unter der 200-Tage-Linie</text>';
	return bo_svg_wrap( 'Schema eines Swing-Trades', '0 0 760 280', $i, 'Schematisch, kein realer Trade. Zeitstopp: Der Trade wird nach spätestens 15 Handelstagen beendet.' );
}

add_shortcode( 'bo_grafik', function ( $atts ) {
	$a = shortcode_atts( array( 'typ' => 'stages' ), $atts );
	switch ( $a['typ'] ) {
		case 'trichter':
			return bo_grafik_trichter();
		case 'ampel':
			return bo_grafik_ampel();
		case 'swing':
			return bo_grafik_swing();
		default:
			return bo_grafik_stages();
	}
} );

add_shortcode( 'bo_kennzahlen', function () {
	$k = array(
		array( '4', 'Stages: nur Stage 2 wird gekauft' ),
		array( '3', 'Trends: lang, mittel, kurz' ),
		array( '5', 'Ampelstufen für den Markt' ),
		array( '1', 'Stop vor jeder Order' ),
	);
	$o = '<div class="bo-kpis">';
	foreach ( $k as $x ) {
		$o .= '<div class="bo-kpi"><strong>' . esc_html( $x[0] ) . '</strong><span>' . esc_html( $x[1] ) . '</span></div>';
	}
	return $o . '</div>';
} );

/* ------------------------------------------------------------------
 * Prognose-Highlights: Daten S&P 500 (TradingView, Wochenschlusskurse)
 * ------------------------------------------------------------------ */

function bo_treffer_faelle() {
	return array(
		array(
			'titel'  => 'Corona-Crash, März 2020',
			'datum'  => '15.03.2020',
			'bericht' => 1388,
			'aussage' => 'Der US-Markt ist prädestiniert für Short-Positionen, mit gestaffelten Stop-Orders unter den Wochentiefs.',
			'ergebnis' => 'In der Folgewoche verlor der S&P 500 15,0 Prozent (Wochenschluss 2.711,02 auf 2.304,92).',
			'start'  => '2020-02-10',
			'werte'  => array( 3380.16, 3337.75, 2954.22, 2972.37, 2711.02, 2304.92, 2541.47, 2488.65, 2789.82, 2874.56, 2836.74, 2830.71, 2929.8, 2863.7, 2955.45, 3044.31, 3193.93, 3041.31, 3097.74, 3009.05 ),
			'marken' => array( array( 4, 'Bericht' ) ),
			'linien' => array(),
		),
		array(
			'titel'  => 'Kursziel und Unterstützung, Dezember 2020',
			'datum'  => '27.12.2020',
			'bericht' => 2655,
			'aussage' => 'Hält der S&P 500 über 3.584 Punkten, ist das Kursziel 3.918 Punkte.',
			'ergebnis' => 'Die Unterstützung hielt (tiefster Stand danach 3.662,71). In der Woche ab 08.02.2021 wurde das Ziel übertroffen (Wochenhoch 3.937,23).',
			'start'  => '2020-12-14',
			'werte'  => array( 3709.41, 3703.06, 3756.08, 3824.69, 3768.26, 3841.48, 3714.25, 3886.84, 3934.84, 3906.72 ),
			'marken' => array( array( 1, 'Bericht' ) ),
			'linien' => array( array( 3584, 'Unterstützung' ), array( 3918, 'Ziel' ) ),
		),
		array(
			'titel'  => 'Kein Crash, Herbst 2022',
			'datum'  => '01.10.2022',
			'bericht' => 5198,
			'aussage' => 'Ich rechne nicht mit einem Börsencrash wie 2000 oder 2008; das Szenario wird beim S&P 500 ausführlich begründet.',
			'ergebnis' => 'Das Jahrestief lag nur 2,6 Prozent unter dem Wochenschluss vom 30.09.2022 (3.585,61 auf 3.491,58). Bis Ende 2023 stieg der Index um 33,0 Prozent (4.769,82).',
			'start'  => '2022-09-19',
			'werte'  => array( 3693.22, 3585.61, 3639.67, 3583.08, 3752.76, 3901.07, 3770.56, 3992.92, 3965.33, 4026.11, 4071.71, 3934.39, 3852.35, 3844.81, 3839.49, 3895.07 ),
			'marken' => array( array( 1, 'Bericht' ) ),
			'linien' => array(),
		),
		array(
			'titel'  => 'Jahresendrally, Herbst 2023',
			'datum'  => '05.11.2023',
			'bericht' => 6613,
			'aussage' => 'Die Chancen auf eine Jahresendrally sind gestiegen; Aktien des Nasdaq 100 werden attraktiv.',
			'ergebnis' => 'Vom Wochenschluss am 03.11.2023 (4.358,35) bis zum Jahresende (4.769,82) stieg der S&P 500 um 9,4 Prozent.',
			'start'  => '2023-10-16',
			'werte'  => array( 4224.15, 4117.36, 4358.35, 4415.23, 4514.03, 4559.33, 4594.64, 4604.36, 4719.18, 4754.64, 4769.82, 4697.23, 4783.84 ),
			'marken' => array( array( 2, 'Bericht' ) ),
			'linien' => array(),
		),
		array(
			'titel'  => 'Zollschock, April 2025',
			'datum'  => '06.04.2025',
			'bericht' => 8295,
			'aussage' => 'Die entscheidende Stabilisierungszone des S&P 500 liegt zwischen 4.850 und 4.500 Punkten.',
			'ergebnis' => 'Das Tief der Folgewoche lag bei 4.835,04, also in der Zone. Danach stieg der Index bis zum Wochenschluss Anfang Juli um 29,9 Prozent (6.279,36).',
			'start'  => '2025-03-24',
			'werte'  => array( 5580.95, 5074.09, 5363.35, 5282.69, 5525.22, 5686.66, 5659.9, 5958.37, 5802.83, 5911.68, 6000.37, 5976.96, 5967.85, 6173.08, 6279.36 ),
			'marken' => array( array( 1, 'Bericht' ) ),
			'linien' => array( array( 4850, 'Zone' ), array( 4500, 'Zone' ) ),
		),
		array(
			'titel'  => 'Boden und Ziel, Frühjahr 2026',
			'datum'  => '28.03. und 03.04.2026',
			'bericht' => 9389,
			'aussage' => 'Am 28.03.: Der Boden ist noch nicht erreicht, ein Paniktief ist realistisch, ein Vorgriff auf die Bodenbildung ist nicht vertretbar. Am 03.04.: Wahrscheinlicher ist ein Anstieg bis 6.800 Punkte.',
			'ergebnis' => 'Das Jahrestief (6.316,91) folgte in der Woche ab 30.03., knapp unter dem Vorwochentief. In der Woche ab 06.04. wurde das Ziel erreicht (Wochenhoch 6.845,77).',
			'start'  => '2026-02-23',
			'werte'  => array( 6878.89, 6740.01, 6632.2, 6506.49, 6368.86, 6582.68, 6816.9, 7126.05, 7165.07, 7230.11, 7398.92 ),
			'marken' => array( array( 4, 'Bericht 1' ), array( 5, 'Bericht 2' ) ),
			'linien' => array( array( 6800, 'Ziel' ) ),
		),
	);
}

function bo_spark( $f ) {
	$w = 560; $h = 150; $px = 14; $py = 18;
	$vals = $f['werte'];
	$all  = $vals;
	foreach ( $f['linien'] as $l ) {
		$all[] = $l[0];
	}
	$min = min( $all ); $max = max( $all );
	$rng = ( $max - $min ) ?: 1;
	$n   = count( $vals );
	$xs  = function ( $i ) use ( $w, $px, $n ) {
		return $px + $i * ( $w - 2 * $px ) / max( 1, $n - 1 );
	};
	$ys  = function ( $v ) use ( $h, $py, $min, $rng ) {
		return $h - $py - ( $v - $min ) / $rng * ( $h - 2 * $py );
	};
	$o = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Wochenschlusskurse S&amp;P 500" xmlns="http://www.w3.org/2000/svg">';
	foreach ( $f['linien'] as $l ) {
		$y  = round( $ys( $l[0] ), 1 );
		$o .= '<line x1="' . $px . '" x2="' . ( $w - $px ) . '" y1="' . $y . '" y2="' . $y . '" stroke="#f2c14e" stroke-opacity=".7" stroke-dasharray="5 4"/>';
		$o .= '<text x="' . ( $w - $px ) . '" y="' . ( $y - 4 ) . '" text-anchor="end" font-size="11" fill="#f2c14e" font-family="system-ui,sans-serif">' . esc_html( $l[1] . ' ' . number_format( $l[0], 0, ',', '.' ) ) . '</text>';
	}
	$pts = array();
	foreach ( $vals as $i => $v ) {
		$pts[] = round( $xs( $i ), 1 ) . ',' . round( $ys( $v ), 1 );
	}
	$o .= '<polyline points="' . implode( ' ', $pts ) . '" fill="none" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>';
	foreach ( $f['marken'] as $m ) {
		$x  = round( $xs( $m[0] ), 1 );
		$y  = round( $ys( $vals[ $m[0] ] ), 1 );
		$o .= '<line x1="' . $x . '" x2="' . $x . '" y1="' . $py . '" y2="' . ( $h - $py ) . '" stroke="#4ade80" stroke-opacity=".6"/>';
		$o .= '<circle cx="' . $x . '" cy="' . $y . '" r="4.5" fill="#4ade80"/>';
		$o .= '<text x="' . ( $x + 6 ) . '" y="' . ( $py + 4 ) . '" font-size="11" fill="#4ade80" font-family="system-ui,sans-serif">' . esc_html( $m[1] ) . '</text>';
	}
	return $o . '</svg>';
}

add_shortcode( 'bo_treffer', function () {
	$o = '<div class="bo-hits">';
	foreach ( bo_treffer_faelle() as $f ) {
		$link = '';
		if ( is_user_logged_in() && get_post_status( $f['bericht'] ) ) {
			$link = '<a class="bo-link" href="' . esc_url( get_permalink( $f['bericht'] ) ) . '">Zum Originalbericht</a>';
		}
		$o .= '<article class="bo-hit"><p class="bo-eyebrow2">' . esc_html( $f['datum'] ) . '</p><h3>' . esc_html( $f['titel'] ) . '</h3>';
		$o .= '<div class="bo-spark">' . bo_spark( $f ) . '</div>';
		$o .= '<p class="bo-hit-q"><span>Meine Einschätzung</span>' . esc_html( $f['aussage'] ) . '</p>';
		$o .= '<p class="bo-hit-r"><span>Was dann geschah</span>' . esc_html( $f['ergebnis'] ) . '</p>';
		$o .= '<p class="bo-hit-s">' . $link . '</p></article>';
	}
	$o .= '</div>';
	$o .= '<div class="bo-hit-miss"><h3>Auch das gehört dazu</h3><p>Nicht jede Einschätzung traf. Am 22.03.2020 hielt ich ein Kursziel von 1.700 bis 1.800 Punkten im S&amp;P 500 für das wahrscheinlichere. Das Tief lag am 23.03.2020 bei 2.191,86, und die Märkte erholten sich. Das Archiv zeigt Treffer und Fehler gleichermaßen, denn nur so lässt sich ein Prozess prüfen.</p></div>';
	$o .= '<p class="bo-muted">Auswahl aus den Wochenberichten, nicht repräsentativ für alle Einschätzungen. Kursdaten: S&amp;P 500, Wochenschlusskurse (TradingView). Die Wertentwicklung der Vergangenheit ist kein verlässlicher Indikator für die Zukunft. Keine Anlageberatung.</p>';
	return $o;
} );
