<?php
/**
 * Pratbubbla vid logotypen som förklarar namnet Cykla & Vandra (0.15.0).
 *
 * Visas på alla sidor (wp_footer) på språk där namnet inte förstås, en gång per besökare
 * (localStorage `cv_namnbubbla_visad`, ingen cookie). Dyker upp 1,5 s efter att sidan laddats och
 * ligger kvar tills besökaren stänger den (klick/×/Esc) – först då sparas att den är visad, så den
 * kommer tillbaka på nästa sida om den inte stängts (Pärs beslut 0.15.0). Placeras under logotypen (.fusion-logo); på mobil
 * under headern. Hittas ingen synlig logotyp visas inget. Inloggade ser den inte, utom med
 * ?visa_namnbubbla=1 (som också struntar i localStorage – för test).
 *
 * Texterna är fasta och översätts aldrig. De kan skrivas över per språk (inställningen
 * `bubble` på språkets flik, tomt = den inbyggda).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Inbyggda texter. sv, no, da: ingen bubbla. is och nya språk: ingen förrän texten är bestämd. */
function cvfs_bubble_texts() {
	return array(
		'en' => "Cykla & Vandra?\nThat's Swedish for Cycle & Hike! 🙂",
		'fi' => "Cykla & Vandra?\nSe on ruotsia ja tarkoittaa Pyöräile & Vaella! 🙂",
		'es' => "¿Cykla & Vandra?\n¡Es sueco: Pedalear y Hacer senderismo! 🙂",
		'ca' => "Cykla & Vandra?\nÉs suec: Pedalar i Fer senderisme! 🙂",
		'de' => "Cykla & Vandra?\nDas ist Schwedisch für Radfahren & Wandern! 🙂",
	);
}

/** Den inbyggda texten för ett språk (WPML-kod, no → nb). Tom = ingen bubbla. */
function cvfs_bubble_builtin( $lang ) {
	return (string) ( cvfs_bubble_texts()[ cvfs_norm_lang( $lang ) ] ?? '' );
}

/** Texten som HTML (escapad, "Cykla & Vandra" i fetstil), eller tom sträng om ingen bubbla. */
function cvfs_bubble_html( $s, $lang ) {
	if ( empty( $s['bubble']['show'] ) ) {
		return '';
	}
	$text = trim( (string) ( $s['bubble']['text'] ?? '' ) );
	if ( '' === $text ) {
		$text = cvfs_bubble_builtin( $lang );
	}
	if ( '' === $text ) {
		return '';
	}
	// Radbrytning: radbrytning i den inbyggda texten, " | " i en egen text (fältet är en rad).
	$lines = array_filter( array_map( 'trim', preg_split( '/\R|\|/u', $text ) ), 'strlen' );
	$html  = implode( '<br>', array_map( 'esc_html', $lines ) );
	return str_replace( 'Cykla &amp; Vandra', '<strong>Cykla &amp; Vandra</strong>', $html );
}

/** "Stäng" för skärmläsare. */
function cvfs_bubble_close_label( $lang ) {
	$l = array(
		'en' => 'Close',
		'fi' => 'Sulje',
		'es' => 'Cerrar',
		'ca' => 'Tanca',
		'de' => 'Schließen',
		'is' => 'Loka',
		'sv' => 'Stäng',
		'nb' => 'Lukk',
		'da' => 'Luk',
	);
	return $l[ cvfs_norm_lang( $lang ) ] ?? 'Close';
}

add_action( 'wp_footer', 'cvfs_bubble_footer', 50 );

function cvfs_bubble_footer() {
	if ( is_admin() || is_feed() || wp_doing_ajax() || is_customize_preview() || isset( $_GET['fb-edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$force = isset( $_GET['visa_namnbubbla'] ) && '1' === (string) $_GET['visa_namnbubbla']; // phpcs:ignore WordPress.Security.NonceVerification
	if ( is_user_logged_in() && ! $force ) {
		return; // Personalen ska inte störas; testa med ?visa_namnbubbla=1.
	}
	$lang = cvfs_current_lang();
	$html = cvfs_bubble_html( cvfs_get( $lang ), $lang );
	if ( '' === $html ) {
		return;
	}
	$css = '.cvnb{position:absolute;z-index:10010;box-sizing:border-box;max-width:420px;background:#fff;color:#1C2620;font-family:inherit;font-size:15px;line-height:1.45;text-align:left;padding:12px 38px 12px 16px;border:1px solid #E3E6E1;border-radius:14px;box-shadow:0 8px 24px rgba(28,38,32,.14),0 1px 3px rgba(28,38,32,.08);cursor:pointer;opacity:0;transform:translateY(-8px) scale(.96);transform-origin:var(--cvnb-o,24px 0);transition:opacity .35s ease,transform .5s cubic-bezier(.34,1.56,.64,1)}'
		. '.cvnb.cvnb-in{opacity:1;transform:none}'
		. '.cvnb.cvnb-out{opacity:0;transform:translateY(-4px);transition:opacity .3s ease,transform .3s ease}'
		. '.cvnb strong{font-weight:700;color:#1F4D3A}'
		. '.cvnb-p{position:absolute;top:-7px;width:12px;height:12px;margin-left:-6px;background:#fff;border-left:1px solid #E3E6E1;border-top:1px solid #E3E6E1;transform:rotate(45deg);border-radius:2px 0 0 0}'
		. '.cvnb.cvnb-sd{z-index:10012;transform:translateX(-8px) scale(.96)}.cvnb.cvnb-sd.cvnb-in{transform:none}.cvnb.cvnb-sd.cvnb-out{transform:translateX(-4px)}'
		. '.cvnb-sd .cvnb-p{left:-7px;margin:-6px 0 0;border-top:0;border-bottom:1px solid #E3E6E1}'
		. '.cvnb .cvnb-x{position:absolute!important;top:5px!important;right:5px!important;width:28px!important;height:28px!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;border-radius:50%!important;background:transparent!important;box-shadow:none!important;color:#4A554E!important;font:400 20px/28px Arial,sans-serif!important;cursor:pointer;text-align:center}'
		. '.cvnb .cvnb-x:hover,.cvnb .cvnb-x:focus-visible{background:#F4F6F3!important}'
		. '@media(max-width:700px){.cvnb{max-width:min(300px,calc(100vw - 24px));font-size:14px}}'
		. '@media(prefers-reduced-motion:reduce){.cvnb,.cvnb.cvnb-in,.cvnb.cvnb-out{transition:none;transform:none}}';

	$js = '(function(){var K="cv_namnbubbla_visad",F=' . ( $force ? 'true' : 'false' ) . '||/[?&]visa_namnbubbla=1/.test(location.search),T=' . wp_json_encode( $html ) . ',X=' . wp_json_encode( cvfs_bubble_close_label( $lang ) ) . ';'
		. 'try{if(!F&&localStorage.getItem(K))return}catch(e){}'
		. 'function vis(e){var r=e.getBoundingClientRect();return e.offsetParent!==null&&r.width>0&&r.height>0}'
		. 'var b,d=0;'
		. 'function place(){var L=[].filter.call(document.querySelectorAll(".fusion-logo"),vis)[0];if(!L){b.style.display="none";return}b.style.display="";'
		. 'var im=[].filter.call(L.querySelectorAll("img"),vis)[0]||L,r=im.getBoundingClientRect(),m=window.matchMedia&&matchMedia("(max-width:700px)").matches,h=L.closest(".fusion-header,.fusion-header-wrapper,header"),'
		. 'vw=document.documentElement.clientWidth,w=b.offsetWidth,bh=b.offsetHeight,p=b.querySelector(".cvnb-p"),'
		. 'mn=[].filter.call(document.querySelectorAll(".fusion-main-menu"),vis)[0],mr=mn&&mn.getBoundingClientRect(),'
		. 'sd=!m&&(!mr||mr.top>=r.bottom-2||mr.left>=r.right+w+40)&&vw-12-(r.right+16)>=w,left,top,c;'
		. 'if(sd){left=r.right+16;top=Math.max(8,r.top+r.height/2-bh/2);c=Math.max(14,Math.min(bh-14,r.top+r.height/2-top));b.classList.add("cvnb-sd");p.style.left="";p.style.top=c+"px"}'
		. 'else{var g=document.querySelector(".cvfs-hero"),hb=h?h.getBoundingClientRect().bottom:r.bottom;top=(g?Math.max(hb,g.getBoundingClientRect().top)+16:hb+12);left=m?12:Math.max(12,Math.min(r.left,vw-w-12));if(!g&&!m){var tt=[].filter.call(document.querySelectorAll(".fusion-page-title-bar h1,.fusion-page-title-bar h2"),vis)[0];if(tt){var q=tt.getBoundingClientRect(),rg=document.createRange();rg.selectNodeContents(tt);var tx=rg.getBoundingClientRect();if(tx.width&&tx.right+24+w<=vw-12&&top<q.bottom&&top+bh>q.top)left=tx.right+24}}c=Math.max(20,Math.min(w-20,r.left+Math.min(r.width/2,90)-left));b.classList.remove("cvnb-sd");p.style.top="";p.style.left=c+"px"}'
		. 'b.style.left=(left+scrollX)+"px";b.style.top=(top+scrollY)+"px";b.style.setProperty("--cvnb-o",sd?"0 "+c+"px":c+"px 0")}'
		. 'function hide(){if(d)return;d=1;try{localStorage.setItem(K,"1")}catch(e){}b.classList.remove("cvnb-in");b.classList.add("cvnb-out");setTimeout(function(){b.parentNode&&b.parentNode.removeChild(b)},400);document.removeEventListener("keydown",esc);removeEventListener("resize",place)}'
		. 'function esc(e){if(e.key==="Escape")hide()}'
		. 'function go(){var L=[].filter.call(document.querySelectorAll(".fusion-logo"),vis)[0];if(!L)return;var r=L.getBoundingClientRect();if(r.bottom<=0||r.top>=innerHeight)return;'
		. 'b=document.createElement("div");b.className="cvnb";b.setAttribute("role","status");b.setAttribute("aria-live","polite");'
		. 'b.innerHTML="<span class=\"cvnb-t\">"+T+"</span><button type=\"button\" class=\"cvnb-x\" aria-label=\""+X+"\">\u00d7</button><span class=\"cvnb-p\" aria-hidden=\"true\"></span>";'
		. 'document.body.appendChild(b);place();b.addEventListener("click",hide);document.addEventListener("keydown",esc);addEventListener("resize",place);'
		. 'requestAnimationFrame(function(){requestAnimationFrame(function(){b.classList.add("cvnb-in")})})}'
		. 'function start(){setTimeout(go,1500)}'
		. 'if(document.readyState==="complete")start();else window.addEventListener("load",start)})();';

	echo "\n<style id=\"cvfs-namnbubbla-css\">" . $css . "</style>\n<script id=\"cvfs-namnbubbla\">" . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- fast CSS/JS, texten via wp_json_encode av escapad HTML.
}
