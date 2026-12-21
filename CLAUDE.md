# CLAUDE.md – Cykla & Vandra Förstasida (plugin)

WordPress-plugin som bygger förstasidan på cyklavandra.se från ett inställningsgränssnitt,
per språk. Ersätter en handbyggd prototyp (HTML + CSS + skript i en Avada-textmodul).

Ägare: Pär (Cykla & Vandra). Skriv till honom på **svenska**, kort och konkret.
Systerplugin: **cyklavandra-ai-sok** (AI-sökningen) – följ samma struktur, regler och
release-flöde som där.

## Miljö

- WordPress, tema **Avada** (Avada Builder), **WPML** (svenska = standard, norska `no`
  → `nb`, fler språk senare), The Events Calendar, All in One SEO, WP Fastest Cache.
- AI-sökningen finns som shortcode `[cv_ai_sok]` (attribut: `platshallare`, `knapp`,
  `exempel="nej"`, `exempelfragor="a|b"`). Exempelfrågor per språk ställs in i pluginen
  AI-sök – lägg inte till egna.
- Resor är WordPress-**sidor** taggade `guidad` / `självguidad` (+ språkvarianter),
  svårighet via taggar `hike1–4` / `bike1–4`, nyheter via taggen `2027`.
  Utvald bild (featured image) finns på de flesta resesidor.

## Mål

1. Shortcode **`[cv_forstasida]`** som renderar hela förstasidan för aktuellt WPML-språk.
2. Admin: **Cykla&Vandra → Förstasida**, en flik per aktivt WPML-språk.
3. Svenska versionen ska se ut **exakt som prototypen** (se nedan) innan vi går vidare.
4. Därefter norska (samma upplägg), sedan engelska m.fl.

## Språkregel (viktig)

- **Svenska och norska**: identiska upplägg, guidade resor visas.
- **Alla andra språk** (ändrat 0.10.0, Pärs beslut): guidade resor visas **som referens** –
  bara rutan "Guidade resor", **sist** i raden, med svensk flagga + `labels.swedish`
  ("Guided in Swedish" …), länk till översikten **på språket** (WPML, annars den svenska – ändrat 0.11.2, Pärs önskan); **ingen** sektion
  "Aktuella guidade resor". (Guidningen sker på svenska; rutan visar att företaget är seriöst.)
  Inställning `guided_mode` per språk: full (sv/nb) | reference (övriga) | hidden.

## Prototypen (förlaga för design)

- Sida **"Ny förstasida"**, page ID **36205**,
  https://cyklavandra.se/information/om-oss/ny-forstasida/ – publicerad, mall "100% Width",
  sidtitelfält dolt, ingen menypunkt.
- All CSS + två `<script>` ligger i **första** Avada-textmodulen. Hämta källan via REST:
  `GET /wp-json/wp/v2/pages/36205?context=edit` → `content.raw` (inloggad, nonce).
  Klasserna heter `cvfs-*`. Flytta CSS till `assets/forstasida.css` och JS till
  `assets/forstasida.js` i pluginen.
- Rör inte prototypen förrän den nya versionen är godkänd.

### Sektioner i ordning (svenska texter som de står nu)

1. **Hero** (full bredd)
   - Bakgrundsbild slumpas per besök bland 4 bilder (ingen mörkning; textskugga på
     rubrik, svag mörk toning bakom underrubriken):
     - `2020/12/12924658334_3daa5efc52_k.jpg` (vandrare, vulkanlandskap)
     - `2020/12/44334843835_2e38fdab86_k.jpg` (vandrare, klippkust)
     - `2024/09/PXL_20240826_093340787.jpg` (cyklist på bro)
     - `2025/10/eurobike_radreisen_donauradweg_weingarten_radgruppe-21.jpg` (Donau)
     (alla under `https://cyklavandra.se/wp-content/uploads/`). Pär byter till bilder med
     bara landskap eller motivet vid sidan – gör bildlistan redigerbar per språk
     (mediaväljare).
   - Rubrik "Var vill du cykla eller vandra?"
   - Underrubrik "Beskriv din drömresa med egna ord – vi hittar resorna som passar."
   - `[cv_ai_sok platshallare="T.ex. lätt cykling med vinprovning i september, två par" knapp="Hitta resor"]`
   - Bildhöjd fast 600 px (desktop). **När sökresultat visas** krymper bilden mjukt så den
     slutar 24 px under sökformuläret; resultaten hamnar på ljus bakgrund (#F4F6F3) i en
     vit ruta; exempelfrågorna döljs. (MutationObserver på `.cvai-out`, klass
     `cvfs-has-res`, CSS-variabel `--cvfs-hero-h`.)
   - Exempelfrågor: vita, 92 % täckning (8 % genomskinliga), mörk text.
   - **Mobil (≤700 px)**: bilden täcker hela hero när ingen sökning gjorts; exempelfrågorna
     ligger på **en rad som sveps i sidled** (en rad per knapp, ellips vid lång text);
     mindre padding.
2. **Tre rutor** (ingen liten överrubrik)
   - Guidade resor – "Svensk guide, trevligt sällskap och fasta avresedatum. Vi tar hand om
     allt." – "Se alla guidade resor →" → `/vandra/guidade/` (grön #EEF3EF)
   - Cykla på egen hand – "Längs floder, vingårdar och kuster i din egen takt. Vi bokar
     hotell och flyttar bagaget." – "Se alla cykelresor →" → `/cykla/cykla-pa-egen-hand/` (persika #FBEFE4)
   - Vandra på egen hand – "Kustleder och bergsstigar med navigeringsapp, bagagetransport
     och support under resan." – "Se alla vandringsresor →" → `/vandra/pa-egen-hand/` (ljusblå #EAF1F6)
   - Hela rutan klickbar.
3. **Faktarad** (4 kolumner, sista kant i kant till höger; **dold på mobil**)
   - Cykel- och vandringsresor sedan 2009 / Erfarenhet av cykel- och vandringsresor
     (Pär kan vilja byta underraden – upprepar rubriken)
   - Tusentals nöjda resenärer / Från ett tjugotal länder
   - Support under resan / På alla resor på egen hand
   - Bagagetransport och app / Ingår i alla resor på egen hand
4. **Aktuella guidade resor** (ljusgrå bakgrund #F4F6F3, full bredd) – länk "Alla guidade resor →"
   - Andorra, La Gomera, Rioja & San Sebastián, Piemonte & Ligurien, Korfu/Paxos/Albanien
     (nuvarande SvD-kampanjresor). Kort: bild, "Guidad vandring · X dagar", namn, "från X kr".
5. **Populära resor på egen hand** (vit) – länk "Alla resor på egen hand →" `/sjalvguidade/`
   - Costa Brava, Canal du Midi, Mosel, Baskien (San Sebastián), Wachau. Kort: bild,
     "Typ · X dagar · Nivå N", namn, "från X €".
6. **Nyheter för säsongen 2027** (ljusgrå) – länk "Se alla nyheter →"
   `/information/hitta-resa/destinationer/nyheter/`. 4 kort. Endast självguidade.
7. **Nyhetsbrev** – Avadas `[fusion_blog]`, kategori `nyheter`, 3 senaste, kort stylade som
   resekorten, länk "Alla inlägg →" `/category/nyheter/`. (Avadas datumformat för svenska
   är `j F Y`.) Gör gärna egen rendering i pluginen i stället för fusion_blog.
8. **Band "Följ oss och få inspiration!"** (sandfärg #F6E6D6) – "Bilder, tips och nyheter
   från våra resor." – knappar **Nyhetsbrev** (`/information/nyhetsbrev/`, samma flik),
   **Instagram** (`instagram.com/cyklavandra.se`), **Facebook** (`facebook.com/cyklavandra/`)
   (ny flik) + 4 små kvadratiska bilder till höger.

Alla sektioner har samma innehållsbredd (1200 px wrap med 24 px inre marginal → 1152 px),
även bloggen och bandet.

## Admin-gränssnitt (förslag)

Per språkflik:
- Hero: rubrik, underrubrik, bilder (mediaväljare, flera), platshållare + knapptext till AI-sök.
- Tre rutor: rubrik, text, länktext, URL (guidade-rutan döljs om "Visa guidade resor" är av).
- Faktarad: 4 × (rubrik, underrad).
- Resesektioner: rubrik, länktext, URL, och **resväljare** (sök bland sidor taggade
  guidad/självguidad, dra för att sortera). Kortet hämtar titel, utvald bild och permalänk
  automatiskt; i andra språk via WPML (`wpml_object_id`).
- Nyheter: automatiskt från taggen (inställbar, nu `2027`) + typ självguidad, antal (4),
  eller manuellt val.
- Blogg: kategori + antal.
- Band: rubrik, text, knappar (text + URL), 4 bilder.
- "Visa guidade resor" (på/av).

## Öppna frågor till Pär

- ~~Pris och antal dagar~~ – **besvarat (0.2.0):** läses ur resesidans faktaruta
  (`<div>Längd</div><div>5 dagar / 4 nätter</div>`, `<div>Pris</div><div>från 725 €</div>`;
  norska `Lengde`/`fra`), `cvfs_trip_details()`. 109 av 136 självguidade svenska sidor har
  rutan (nov 2026); guidade sidor har den inte – där fylls metarad/pris i för hand.
  Fälten `_cvkp_days`/`_cvkp_nights` (kanalpubliceringen) finns men är ofta 0 – används inte.
- ~~Norska sidan~~ – **besvarat:** det finns en fungerande norsk startsida som ska ersättas.
  Det finns också en norsk kopia av prototypen: `/no/informasjon-om-programmet/om-oss/ny-forside/`
  (page 37430) – bra källa till norska texter.
- ~~Repo-namn~~ – repot heter `Cyklavandra-se/forstasida`; pluginmappen och zip-filen heter
  `cyklavandra-forstasida`.

## Regler (samma som AI-sök)

- Höj `Version:` och konstanten `CVFS_VERSION` vid varje ändring, och lägg en rad under
  "Versioner" i README.md.
- Nya inställningar ska ha standardvärden.
- Inga API-nycklar eller hemligheter i repot.
- Ingen inline-HTML som WordPress `wpautop` kan förstöra – rendera från PHP-mallar.
- All text ut via `esc_html` / `esc_url` / `esc_attr`.

## Testa lokalt

WordPress + SQLite Database Integration + `php` (ingen MySQL). Mocka WPML med filtren
`wpml_current_language`, `wpml_active_languages`, `wpml_object_id` och actionen
`wpml_switch_language`. Kör `php -l` och `node --check` på JS.

## Release

Som AI-sök: pusha till `main` → GitHub Release med tagg `vX.Y.Z` → workflow bygger
`cyklavandra-forstasida.zip` → Pär installerar via Tillägg → Ladda upp → "Ersätt nuvarande".
Påminn om att ladda ner pluginens zip, inte "Source code (zip)".

## Läge (0.16.1)

Första uppgiften är gjord. Arkitektur:

- `includes/settings.php` – option `cvfs_settings` = `array( lang => inställningar )`.
  `cvfs_get($lang)` slår ihop sparat med `cvfs_defaults($lang)` (assoc rekursivt, listor ersätts).
  Svenska standardvärden = prototypen, inklusive resornas sid-id och kortens texter/priser.
  Andra språk: samma, men kortens titel/meta/pris tomma (hämtas automatiskt) och
  `show_guided` bara på för sv/nb.
- `includes/trips.php` – kort = sid-id + valfria `title`, `meta`, `price`, `image`. Tomt →
  sidans titel/utvalda bild ("large"), metarad från taggar (`guidad`, `hike1–4`/`bike1–4`)
  + dagar ur faktarutan, pris ur faktarutan om sektionens `auto_price` är på.
  Wachau (33232) har kvar manuell metarad: taggen är bike2 men prototypen säger Nivå 1.
  Kort utan översättning i språket hoppas över (`cvfs_object_id`).
- Heron har två bildlistor: `hero.images` (dator/surfplatta) och `hero.images_mobile`
  (≤ 700 px, samma gräns som CSS:en). Inline-skriptet väljer lista med `matchMedia`; tom
  lista faller tillbaka på den andra.
- Pärs testsida "Cykla & Vandra v2.0" (page 37967): heron gick inte kant i kant eftersom
  sidan hade standardmall, synligt sidtitelfält och containern på "Site Width" – inget fel i
  pluginen. Se README → Installation.
- `templates/forstasida.php` – samma HTML/klasser som prototypen. `cvfs_render()` tar bort
  radbrytningar mellan taggar (skydd mot wpautop). Slumpningen av herobild är ett inline-skript
  direkt efter heron (som i prototypen, så att bilden väljs innan sidan ritas).
- `assets/forstasida.css` – del 1 = prototypens CSS oförändrad (en regel per rad, ordningen
  spelar roll), del 2 = pluginens tillägg (20 px under heron som prototypens `<p>` gav, och
  bloggkorten).
- `cyklavandra-meny.php` – gemensam adminmeny Cykla&Vandra (klass `Cyklavandra_Meny`), kopierad
  **oförändrad** från `Cyklavandra-se/bokningsformular`. Ändra den aldrig här. Kort på
  översikten via filtret `cyklavandra_verktyg`, ikon `assets/icon.svg`.
- Admin: Cykla&Vandra → Förstasida (`admin.php?page=cvfs&lang=xx`), sparas via
  `admin-post.php?action=cvfs_save`, resväljaren söker via AJAX `cvfs_search_trips`.

Verifierat lokalt: min utdata inlagd i live-sidans Avada-HTML ger exakt samma positioner och
storlekar som prototypen på 1440, 900 och 390 px. Enda avsiktliga skillnaden: bloggsektionen
har samma 24 px sidmarginal som övriga sektioner även under 1000 px (i prototypen gick den
kant i kant där).

Svenska är godkänd av Pär (testsida page 37967, nu kant i kant).

Norska (0.5.0): `cvfs_defaults_nb()` i settings.php – Pär ville utgå från den **svenska sidan**,
inte den norska prototypkopian (page 37430), så texterna är översättningar av de svenska.
Norska adresser hämtade från hreflang-länkarna. Bloggkategorin på norska heter
`nyheter-no` (namn "Nyheter"; hette `uncategorized-no` före 0.5.1). Guidade priser står i "kr"
även på de norska resesidorna. Baskien saknar "Lengde" i den norska faktarutan → manuell metarad.

Svenska som huvudsida (0.6.0), beslutat med Pär:
- `includes/follow.php` – `cvfs_effective($lang)` = språkets inställningar + standardspråkets
  struktur i sektioner där `follow[sektion]` är på (standard för alla andra språk). Struktur =
  bilder, länkar (`cvfs_translate_url` via `url_to_postid`/kategori → `wpml_object_id`, cache i
  transient med `cvfs_cache_ver`), av/på-val, resornas urval/ordning (`cvfs_follow_trips`:
  rubrik/metarad alltid språkets egna per resa-id, pris/bild språkets eller svenskans).
  Frontend och admin använder `cvfs_effective`. Texter och `date_format`, `labels`,
  `show_guided` är alltid språkets egna.
- `includes/translate.php` – knapp (Pär valde knapp, inte vid sparande). `cvfs_text_fields`
  listar texter (guidade hoppas över där `show_guided` är av; kortrubriker översätts från
  svenskan – Pärs val). Option `cvfs_translations[lang][sökväg] = {src: md5(svenska), out}`.
  Status: new/changed (förvalda), adjusted/own (handjusterade – ej förvalda), clear.
  AJAX `cvfs_translate_lang` per språk → Claude (`claude-opus-5-5`, effort low,
  `output_config.format` json_schema, `fallbacks: "default"` + beta
  `server-side-fallback-2026-07-01`, retry utan fallbacks vid 400) → förslag; sparas med
  `admin-post.php?action=cvfs_apply_translations`. Nyckel: `CVFS_API_KEY` eller AI-söks.
  Ej testat mot riktiga API:et (ingen nyckel i utvecklingsmiljön) – lokalt med mock.

0.6.1 efter Pärs norska testsida (`/no/informasjon-om-programmet/om-oss/cykla-vandra-v2-0/`):
- `cvfs_trip_facts()` läser taggar från originalsidan (`cvfs_original_id`) – norska sidor saknar
  ofta hike/bike-taggar (har `vandre`/`syklus`). URL-reserven tittar bara på sökvägen.
- `cvfs_translate_url()` slår upp sidor med `get_page_by_path` först; misslyckade uppslag cachas inte.
- `cvfs_master_trips()`: nyheter i auto-läge följer svenskans automatiska urval.
- `cvfs_plain_text()` för utdrag: strip_shortcodes tog bort hela Avada-innehållet.
- Översättningen med Claude fungerar live (norska texterna på testsidan kom därifrån).

0.6.2: Avada ger `h3` 28 px margin-top → 34 px mellan metarad och resans namn (fanns även i prototypen). Pär tyckte det var för mycket; `.cvfs .cvfs-card .cvfs-card-b h3{margin:2px 0!important}` i CSS del 2 (alla skärmar) → 8 px.

0.6.3: norska resesidor använder både "Lengde" och "Varighet" i faktarutan; `$len_l` i `cvfs_trip_details()` har nu även varighet/varighed/duration.

Nya förstasidan är i drift sedan 26 nov 2026: shortcoden ligger på de befintliga startsidorna "Hem" (sv id 118, no id 26619), inte på testsidorna.

0.7.0: karta (`[resekarta]`, iframe `cvrk-karta` från en annan Cykla&Vandra-plugin, AI-sök lägger den i `.cvai-dolj` så att den döljs vid sökning – Pär vill att den syns på förstasidan, så `cvfs_map_html()` byter klassen mot `cvfs-map-in` (0.7.1)) i `.cvfs-wrap.cvfs-map` mellan bloggen och bandet "Följ oss" (flyttad dit i 0.7.3 – bandet ska vara sist). Inställning `band.show_map` (standard 1, struktur → följer svenskan). Sedan 0.7.4 ligger kartan i ett ljusgrått band: `.cvfs-band.cvfs-mapband` (padding 56 px) runt `.cvfs-wrap.cvfs-map`; bandet "Följ oss" har sin vanliga margin-top 56.

0.7.2: Pär har aktiva men dolda WPML-språk **en, da, fi, is** (dolda språk 302:ar till / för utloggade). `cvfs_all_labels()` har inbyggda ord för sv, nb, da, fi, is, de, en (andra språk översätts med knappen). Standard-`date_format` per språk i `cvfs_defaults()`. Faktarutans etiketter utökade med isländska/finska.

0.8.0: nyheter `mode` = manual | auto | **random**. Random: `cvfs_auto_news` hämtar upp till 40 sidor, mallen skriver ut alla kort (de efter `count` med `hidden`) i `[data-cvfs-random]`, och ett inline-skript blandar och visar `count` vid varje besök (fungerar med WP Fastest Cache). Följande språk får `news.shuffle=1`. `cvfs_cards` hoppar över dubbletter.

0.9.0 (Pärs beslut): rad i sidled för guided/popular/news, `scroll_desktop`/`scroll_mobile` per sektion (standard 1, struktur → följer). Mallens `$cvfs_rail()` sätter klasserna `cvfs-rail-d`/`cvfs-rail-m`; kort efter `n` (5, nyheter `count`) får `cvfs-extra` och döljs med CSS när raden är av vid den skärmbredden; `.cvfs-morecard` ("Se alla") bara i rad. Pilar skapas i `forstasida.js` (`initRails`) i `.cvfs-headlink`. Slumpläget visar alla kort i rad, annars `count`.
- Guidade `mode` = events (standard) | manual. `includes/events.php`: avgångar (`tribe_get_events`, annars WP_Query på `tribe_events`/`_EventStartDate`) → resesida via `_EventURL` (`cvfs_url_to_page_id`), en per resa, datumordning, högst 40, transient per timme. Fågel-/naturresor under `/ovrigt/` ingår (Pär: ja), typ utan hike/bike-tagg = `labels.guided` ("Guidad resa"). Metarad + " · Nästa avresa j M" (år om > 300 dagar bort); pris: kortets → `_EventCost` (`cvfs_format_cost`) → faktaruta. Guidade.trips = egna texter per resa-id. Avgångar utan resesida visas bara där avgången finns på språket.
- Nyheter: `tag_auto` (standard 1) → `cvfs_season_year()` (år+1 från 1 september, filter `cvfs_season_month`); `{år}` i title/label/link_text via `cvfs_year_text()`. Auto-läget hämtar alltid upp till 40.

0.9.1: bloggen har också rad i sidled (`blog.scroll_desktop`/`scroll_mobile`, `rail_count` 12 hämtas när raden är på, `count` = antal utan rad), egen markup i mallen med samma klasser. Rutorna `.cvfs-path` får `transform:scale(1.03)` vid hover, bara i `@media(hover:hover) and (pointer:fine)`. 0.9.2: i samma media query lyfts `.cvfs-card` 4 px (translateY, starkare skugga) och `.cvfs-img img` skalas 1.05 inom `overflow:hidden`; `.cvfs-morecard` får bara skugga. Ingen skalning av hela kortet – den skulle klippas i raderna i sidled.

0.9.3: rutorna `.cvfs-paths` kan också vara rad i sidled: toppnivå-inställningen `paths_scroll` = {desktop: 0, mobile: 1} (följer svenskan via sektionen `paths`). Egen CSS: dator `margin:68px -8px 0; padding:16px 8px` (68 kollapsar med heronas 20 → samma 84 px som utan rad; 8 px sidluft så att hover-skalningen inte klipps), mobil `padding:64px 24px 16px; margin:0 -24px`, rutor 82 %.

0.10.0: `guided_mode` ersätter `show_guided` (som finns kvar, härledd: hidden → 0). `cvfs_guided_mode($s)`. I reference: mallen lägger guided-rutan sist och skriver ut `.cvfs-se` (SVG-flagga – inte emoji, Windows visar "SE"), `cvfs_view_data` satte rutans URL till standardspråkets (oöversatta) URL (borttaget 0.11.2), guidade kort/sektion renderas inte. Översättningen tar med rutans texter (`$gd`) men inte sektionens (`$gs`). Badge-text i `cvfs_all_labels()['swedish']` per språk.

0.11.0 (Pärs val: (b) mest bokade, inte senast bokade): `popular.mode` = manual | bookings, `count` 10, `exclude` (sid-id). `includes/popular.php`: REST `POST cvfs/v1/populara` med headern `X-Cvfs-Key` = option `cvfs_popular_key` (visas på svenska fliken), sparar `cvfs_popular` {time, weeks, items[url,name,count,year,last,page]} och tömmer WP Fastest Cache. `cvfs_popular_rows()` = listans självguidade publicerade sidor minus exclude, påfyllt med manuella listan, egna texter per id. Följande språk via `cvfs_master_trips`. Avsändaren: `apps-script/registret/Populara.gs` i repot **Cyklavandra-se/bokningar** (`skickaPopulara`, `installeraPopulara` måndag 04 Europe/Stockholm, `visaPopulara`; skriptegenskap `CVFS_POPULAR_KEY`). Räknar Inkommen senaste 12 veckor, hoppar över Avbokad/Huvudbokning, kod → "Vår hemsida" i Booking Codes. Bokningar pushas till Apps Script automatiskt från `main` – därför i egen gren. Testad på /dev 29 nov 2026: `visaPopulara` gav 19 resor (två med 2 bokningar, resten 1) – bokningsregistret är ett nytt system från hösten 2026, så underlaget är tunt och ordningen skiftar mellan veckorna. Pär valde att behålla 12 veckor. Hur det fungerar i detalj: CLAUDE.md i Bokningar, avsnittet "Populära resor till förstasidan".

0.11.1: engelska sidan visade svensk platshållare och knapp i sökrutan (fälten var oöversatta, kopior av svenskan, och skickades som attribut till `[cv_ai_sok]`, som då inte använder sina egna språktexter). `cvfs_search_box($s, $lang)` utelämnar `platshallare`/`knapp` när de är tomma eller identiska med standardspråkets – AI-sök har inbyggda texter per språk (`includes/i18n.php` där).

0.11.2: Pär ville att guided-rutan i referensläget länkar till språkets egen sida. `cvfs_view_data` skriver inte längre över `paths.guided.url` med standardspråkets adress – samma regler som övriga rutor (följer → `cvfs_translate_url`, faller tillbaka på svenska adressen om sidan saknar översättning; annars språkets eget fält).

0.12.0 (Pärs önskan): kartan flyttad upp mellan nyheterna och bloggen, egen del "7. Karta" i admin (blogg 8, band "Följ oss" 9). Inställningen heter `map.show` (förut `band.show_map`) med egen follow-sektion `map` (i `cvfs_follow_sections`). `cvfs_get` flyttar sparat `band.show_map` → `map.show` och `follow.band` → `follow.map` om de nya saknas. CSS: `.cvfs-band:not(.cvfs-mapband)+.cvfs-band.cvfs-mapband{margin-top:0;padding-top:0}` – direkt efter nyheternas gråa band blir kartan samma gråa yta (annars egen grå band med 56 px padding som förut).

0.13.0: Pär lägger till **de, es, ca** i WPML. Guidade resor som finska (reference – standard för allt utom sv/nb, inget extra behövdes). `cvfs_all_labels()` har nu es och ca (de fanns), `date_format` es/ca `j \d\e F \d\e Y`, faktarutan: duración/durada/reisedauer, precio/preu, desde/des de/a partir de, días/dies. `cvfs_tr_lang_desc` har ca och is. AI-sök har egna texter för de/es/ca (i18n.php där), så sökrutan blir rätt utan översättning.

0.14.0 (borttagen i 0.15.0) (Pärs specifikation): slogan under herobilden som förklarar namnet. Fasta texter i `cvfs_slogan_texts()` (settings.php) för sv, en, fi, es, ca, de – **får inte ändras eller översättas om**. no/nb, da, is och nya språk har ingen rad. Inställning `slogan` = {show: 1, text: ''} per språk (följer inte svenskan, tas inte med i översättningen). Tom text = `cvfs_slogan_builtin($lang)` (via `cvfs_norm_lang`, så `no` → nb → ingen rad). `cvfs_slogan_html()` escapar och sätter `<strong>` runt "Cykla &amp; Vandra". Mallen: `div.cvfs-slogan` direkt efter heron (och bildskriptet), före rutorna – utanför heron, ingen `cvai-dolj`, syns alltid. CSS sist i filen: 14 px under bilden (margin-top −6 mot heronas 20), 16 px (mobil 14), #5B6B62, fetstil #1C2620; rutorna under får padding-top 40 (rail-d: margin 24 + padding 16), så avståndet bild→rutor blir 78 px (förut 84). Testat genom att lägga in raden i live-sidan (1440 och 390 px). Inte släppt förrän Pär säger "släpp".

0.14.1: efter 0.14.0 skickade WP Fastest Cache den nya HTML:en med en gammal sammanslagen CSS-fil (`wpfc-minified/…`, utan `.cvfs-slogan`) till vanliga webbläsare, så raden låg till vänster utan stil (curl utan webbläsar-UA får den omslagna `forstasida.css?ver=…` och såg rätt ut – testa med Chrome-UA/Playwright). Huvudfilen: på `init`, om optionen `cvfs_version` ≠ `CVFS_VERSION` → spara och `wpfc_clear_all_cache( true )` (true = även minifierade filer).

0.15.0 (Pärs specifikation): pratbubbla vid logotypen, `includes/bubble.php`. Fasta texter i `cvfs_bubble_texts()` för en, fi, es, ca, de (sv/no/da/is/nya språk: ingen bubbla). Inställning `bubble` = {show: 1, text: ''} per språk (egen, följer inte svenskan, översätts inte), fälten ligger under Hero i admin. `wp_footer` skriver ut inline `<style>` + `<script>` på **alla sidor** (inte bara förstasidan); inte för inloggade utom med `?visa_namnbubbla=1` (som också struntar i localStorage). Skriptet: 1,5 s efter `load` → första synliga `.fusion-logo` (annars ingen bubbla), absolut placerad 12 px under logotypens bild (mobil ≤ 700 px: under headern, vänster 12, max 260 px), z-index 10010 (under Avadas header 10011, så menyerna ligger över), pil mot logotypen, studs-in, flyttas vid `resize`, `prefers-reduced-motion` utan animation. **Ingen automatisk stängning** (Pärs beslut): den ligger kvar tills besökaren stänger den (klick / × / Esc), och först då sätts `localStorage` `cv_namnbubbla_visad` (try/catch, ingen cookie) – stängs den inte kommer den tillbaka på nästa sida. Testat genom att lägga in utdata på live-sidan (1440, 1100, Pixel 7).

**Sloganraden från 0.14.0 är borttagen i 0.15.0** (Pär: "vi behåller BARA pratbubblan"): mall, CSS, inställning `slogan`, adminfält och `cvfs_slogan_*` är borta. Sparade `slogan`-värden ignoreras och försvinner vid nästa sparning. Inte släppt förrän Pär säger "släpp".

0.15.1: bubblan placeras 16 px under överkanten av `.cvfs-hero` (andra sidor: `#main`), minst under headern – alltså på bilden, inte vid headerkanten. Texterna på två rader med versaler på orden (Pärs önskan): "Cykla & Vandra?\nThat's Swedish for Cycle & Hike! 🙂" m.fl. i `cvfs_bubble_texts()`; `cvfs_bubble_html` delar på radbrytning eller `|` (egen text) och sätter `<br>`. Obs vid test på live-sidan: den installerade bubblan finns redan där – ta bort `.cvnb` innan egen utdata läggs in.

0.15.2 (Pärs iPad-skärmbild: på undersidor hamnade bubblan på innehållet, långt under logotypen): `place()` har två lägen. **Bredvid** (`cvnb-sd`, z-index 10012 över headern, pil åt vänster): inte mobil, `.fusion-main-menu` ligger under logotypen (iPad ≤ ~1080 px, Avada bryter menyn till egen rad, header 168 px) och det finns plats till höger om logotypen. **Under**: herosidor 16 px under `.cvfs-hero`, andra sidor 12 px under headern; på dator flyttas den till höger om texten i `.fusion-page-title-bar h1/h2` om den annars skulle täcka rubriken. Mobil max `min(300px, 100vw − 24px)`. Menyn: Pär bytte "Information" → "Info" i den engelska menyn (WordPress, inte pluginen); då ryms menyn på en rad vid 1024–1180 px. Stående iPad (810–834 px) får två rader oavsett teckenstorlek (logotypen tar platsen) – Pär valde att låta det vara (ingen ändrad Avada-brytpunkt).

0.16.0: resesidorna börjar använda kortkoden `[pris belopp="11900" valuta="SEK"]` från pluginen **Valutaomvandlaren** (repo `Cyklavandra-se/cv-valuta`, läs dess CLAUDE.md) i faktarutans pris. `cvfs_price_text($price, $lang)` i trips.php ersätter kortkoden med text via cv-valutas `cv_valuta_build()` (samma valuta-/språkkarta, kurser och talformat som `[pris]`): "pris (≈ omräkning)" när besökarens valuta skiljer sig, annars bara priset. Saknas cv-valuta: "11 900 SEK". Används i `cvfs_card_price` (alla kort), guidade kort (events.php) och adminens förhandsvisningar. Obs: cv-valuta tömmer inte WP Fastest Cache när kurserna uppdateras, så omräkningen på den cachade förstasidan uppdateras först när cachen töms.

0.16.1 (Pär valde alternativ A): på sidor utan hero placeras bubblan på dator 12 px under logotypens bild (vänsterkant = logotypens), över början av sidrubriken. Regeln från 0.15.2 som flyttade den till höger om rubriken är borttagen – med långa rubriker hamnade den mitt på sidan. Mobil utan hero: 12 px under headern som förut. Bredvid-läget (iPad) och herosidor oförändrade.

Nästa steg: Pär kör "Spara och översätt" för en/da/fi/is/de/es/ca, kontrollerar flikarna och gör startsidan per språk (WPML-översättning av "Hem" med `[cv_forstasida]`).

## Första uppgiften i Claude Code

1. Skapa pluginskelett (huvudfil, `includes/`, `assets/`, `templates/`, README, workflow).
2. Hämta prototypens HTML/CSS/JS (page 36205) och flytta in den i mallar och assets.
3. Bygg inställningssidan med svenska standardvärden = texterna ovan.
4. Testa lokalt att `[cv_forstasida]` ger samma resultat som prototypen.
5. Fråga Pär om de öppna frågorna innan resekorten görs automatiska.
