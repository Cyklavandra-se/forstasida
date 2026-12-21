# Cykla & Vandra – Förstasida

WordPress-plugin som bygger förstasidan på cyklavandra.se från ett inställningsgränssnitt,
ett per språk (WPML). Ersätter den handbyggda prototypen "Ny förstasida" (page 36205).

## Funktioner

- **Shortcode `[cv_forstasida]`** renderar hela förstasidan för sidans WPML-språk:
  hero med AI-sökning, tre rutor, faktarad, aktuella guidade resor, populära resor på egen
  hand, nyheter, kartan över resorna (`[resekarta]`), senaste blogginläggen och bandet "Följ oss".
- **Cykla&Vandra → Förstasida**, en flik per aktivt språk. Svenska standardvärden =
  prototypens texter och resor.
- **Språkregel:** guidade resor visas fullt på svenska och norska. Övriga språk visar dem
  "som referens": bara rutan, sist, med svensk flagga och "Guidning på svenska" på språket,
  länk till översikten på språket (den svenska om den inte är översatt). Kan också döljas helt. Väljs per språk under Allmänt.
- **Resekort:** välj resor bland sidor taggade `guidad` / `självguidad`, dra för att sortera.
  Titel, utvald bild och länk hämtas från sidan (i andra språk via WPML). Kortrubrik,
  metarad, pris och bild kan skrivas över per kort. Saknas en översättning visas inte kortet
  på det språket.
- **Dagar och pris automatiskt** ur resesidans faktaruta ("Längd 5 dagar / 4 nätter",
  "Pris från 725 €", även norska "Lengde"/"fra"). Tom metarad byggs av taggarna och
  faktarutan, t.ex. "Vandring · 5 dagar · Nivå 1". Guidade resor saknar faktaruta – där
  skrivs metarad och pris in för hand. Det som skrivs in per kort går alltid före.
- **Nyheter:** manuellt valda resor eller automatiskt (tagg, t.ex. `2027`, + självguidad), nyast först eller i slumpmässig ordning (blandas i webbläsaren vid varje besök).
- **Blogg:** senaste inläggen i en kategori, renderade av pluginen (inte Avadas `fusion_blog`).
- **Svenska är huvudsidan.** Övriga språk *följer svenska* per sektion (standard): resor och
  deras ordning, bilder, länkar och av/på-val hämtas direkt från den svenska fliken. Länkar
  till sidor och kategorier byts automatiskt mot samma sida på språket (WPML).
- **"Spara och översätt ändringarna till alla språk"** på svenska fliken: Claude översätter de
  svenska texter som ändrats sedan förra gången. Förslagen visas per språk och sparas först när
  du godkänner dem. Texter du har justerat för hand på ett språk skrivs inte över (de visas som
  förslag utan kryss). Använder samma API-nyckel som AI-sök (`CVAI_API_KEY`), eller `CVFS_API_KEY`.
- **Uppdateringar** direkt från GitHub-releaser (som AI-sök).

Kräver pluginen **cyklavandra-ai-sok** för sökrutan i heron (utan den visas heron utan sökruta).

## Installation

1. Ladda ner senaste `cyklavandra-forstasida.zip` under **Releases** – *inte* "Source code (zip)".
2. WordPress → Tillägg → Lägg till nytt → Ladda upp tillägg → Aktivera
   (vid uppdatering: "Ersätt nuvarande").
3. Lägg `[cv_forstasida]` i en Avada-textmodul (eller kodblock) på en sida med mallen
   **"100% Width"** och dolt sidtitelfält, i en container med **Interior Content Width =
   100% Width** och 0 i padding/marginal. Enklast: klona prototypsidan, ta bort alla
   containrar utom den första och ersätt textmodulens innehåll med shortcoden.
   Med standardmall eller "Site Width" blir heron och banden inte kant i kant.
4. Ställ in texter, bilder och resor under **Cykla&Vandra → Förstasida**.

Shortcode-attribut: `lang="sv"` visar ett visst språks inställningar (för test).

## Filer

| Fil | Innehåll |
|---|---|
| `cyklavandra-forstasida.php` | Huvudfil, konstanter |
| `cyklavandra-meny.php` | Gemensam meny Cykla&Vandra – kopieras oförändrad från `bokningsformular` |
| `includes/lang.php` | WPML-hjälpare (språk, översatta sidor och taggar) |
| `includes/settings.php` | Standardvärden per språk, läsning, tvättning och sparning |
| `includes/trips.php` | Resekort, automatisk metarad, automatiska nyheter, sökning |
| `includes/events.php` | Guidade resor från The Events Calendar (avgångar → resesidor, sorterat på nästa avresa) |
| `includes/popular.php` | Populära resor från Bokningsregistret (REST `POST /wp-json/cvfs/v1/populara`, nyckel) |
| `includes/follow.php` | "Följ svenska": resor, bilder och länkar från standardspråket |
| `includes/translate.php` | Översättning av ändrade texter med Claude, förslagssidan |
| `includes/render.php` | Shortcoden, blogginlägg, rendering |
| `includes/admin.php` | Inställningssidan |
| `includes/updater.php` | Uppdateringar från GitHub-releaser |
| `templates/forstasida.php` | HTML-mallen (samma klasser `cvfs-*` som prototypen) |
| `assets/forstasida.css` / `forstasida.js` | Prototypens CSS och JS |
| `assets/admin.css` / `admin.js` | Resväljare, bildväljare |
| `assets/icon.svg`, `icon-*.png` | Ikon (översikten och uppdateringar) |

## Ny version

1. Höj `Version:` och `CVFS_VERSION` i `cyklavandra-forstasida.php` och lägg en rad under
   *Versioner* nedan (den blir releasetexten).
2. Committa och pusha till `main`.
3. På GitHub: **Actions → Bygg release → Run workflow** (gren `main`), eller pusha taggen
   `vX.Y.Z`. Zip-filen `cyklavandra-forstasida.zip` byggs och bifogas releasen.

**Lägg aldrig API-nycklar eller lösenord i repot.**

## Versioner

- **0.14.1** – När en ny version av pluginen installeras tömmer den WP Fastest Cache, även de sammanslagna CSS- och JS-filerna. Efter 0.14.0 fick besökare utan inloggning den nya sidan med förra versionens stilar, så sloganraden hamnade till vänster utan sin stil.
- **0.15.0** – Pratbubbla vid logotypen som förklarar namnet (en, fi, es, ca, de), på alla sidor. Den dyker upp 1,5 s efter sidladdning och ligger kvar tills besökaren stänger den (klick, × eller Esc); därefter visas den inte igen för den besökaren. Inloggade ser den inte (testa med `?visa_namnbubbla=1`). Av/på och egen text per språk under Hero. Sloganraden under herobilden (0.14.0) är borttagen – bubblan ersätter den (Pärs beslut).
- **0.15.1** – Pratbubblan ligger på herobilden (16 px under bildens överkant) i stället för vid headerkanten, och texten står på två rader med versaler: "Cykla & Vandra? / That's Swedish for Cycle & Hike! 🙂" (motsvarande på fi, es, ca, de). I en egen text bryts raden med " | ".
- **0.15.2** – Pratbubblan på iPad och undersidor: när menyn ligger på en egen rad under logotypen (iPad) visas bubblan till höger om logotypen med pilen åt vänster. På sidor utan herobild hamnar den strax under headern och flyttas förbi sidrubriken så att rubriken inte döljs (dator). Mobil: max 300 px bred.
- **0.16.0** – Priser med Valutaomvandlarens kortkod `[pris belopp="…" valuta="SEK"]` i resesidans faktaruta (eller i ett prisfält) visas rätt på korten: resans pris i resans valuta och, när besökarens valuta är en annan, en ungefärlig omräkning inom parentes, t.ex. "des de 11.900 SEK (≈ 1.090 €)". Utan Valutaomvandlaren visas bara beloppet och valutan. Förut stod kortkoden som text.
- **0.16.1** – Pratbubblan på datorns undersidor ligger direkt under logotypen (pilen upp mot loggan) i stället för till höger om sidrubriken, där den med långa rubriker hamnade mitt på sidan. Den täcker början av rubriken tills den stängs (Pärs val).
- **0.14.0** – En kort rad under sökbilden förklarar namnet: "Hitta resa för att **Cykla & Vandra**" på svenska, "**Cykla & Vandra** – Swedish for cycle & hike" på engelska, och motsvarande på finska, spanska, katalanska och tyska. Raden syns även när kunden söker. Norska, danska och isländska har ingen rad. Texterna är fasta och översätts aldrig. De kan skrivas över per språk under "1. Hero" (tomt fält = den inbyggda texten), och raden kan slås av där (standard på).
- **0.13.0** – Förberett för tyska, spanska och katalanska: inbyggda ord i metaraderna ("Senderismo · 8 días · Nivel 2", "Senderisme · 8 dies" …), "Guiado en sueco"/"Guiat en suec" på rutan Guidade resor, datumformat (20 de diciembre de 2026) och faktarutan läses på spanska och katalanska (Duración/Durada, Precio/Preu, desde/des de). Guidade resor visas som referens, som på finska.
- **0.12.0** – Kartan ligger nu mellan nyheterna och blogginläggen, i en egen del "7. Karta" i inställningarna (med "Följ svenska"). Efter nyheterna blir den en del av samma ljusgrå yta. Blogginläggen är del 8 och bandet "Följ oss" del 9. Kartans av/på-val följer med från tidigare versioner.
- **0.11.2** – Rutan "Guidade resor" på språk där guidade resor visas som referens (engelska, danska, finska, isländska) länkar nu till översikten på språket, som de andra rutorna – den svenska bara om sidan inte är översatt i WPML. Märket "Guided in Swedish" med flaggan är kvar.
- **0.11.1** – Sökrutan på andra språk: är platshållaren eller knapptexten tom eller samma som på svenska (inte översatt) används AI-söks egna texter på språket i stället för de svenska ("E.g. We are 6 people …", "Find trips").
- **0.11.0** – Populära resor kan fyllas automatiskt från bokningarna: "Automatiskt från bokningar" visar de mest bokade resorna på egen hand de senaste veckorna (standard 10, uppdateras varje måndag från Bokningsregistret, skriptet `Populara.gs` i projektet Bokningar), påfyllt med den egna listan. Guidade och opublicerade resor sorteras bort, och resor kan markeras "Visa aldrig". Bara resornas adresser och antal skickas – inga personuppgifter.
- **0.10.0** – Guidade resor har tre lägen per språk: Fullt (svenska och norska), Som referens (standard för övriga språk: bara rutan, sist i raden, med svensk flagga och "Guided in Swedish" o.s.v., länk till den svenska översikten) och Dold. Ersätter kryssrutan "Visa guidade resor".
- **0.9.3** – De tre rutorna (Guidade resor, Cykla, Vandra) kan också ligga i en rad i sidled, med av/på för dator och mobil under "2. Tre rutor". Standard: av på dator (alla får plats) och på på mobil (svep).
- **0.9.2** – Hovereffekt på rese- och bloggkorten: kortet lyfts 4 px med tydligare skugga och bilden zoomar in lite (5 %). "Se alla"-korten får bara skuggan. Ingen effekt på mobil eller pekskärm.
- **0.9.1** – Blogginläggen kan också visas i rad i sidled (av/på för dator och mobil; upp till 12 inlägg, inställbart). De tre rutorna (Guidade resor, Cykla, Vandra) växer lite när muspekaren är över dem. På mobil och surfplatta med pekskärm händer inget.
- **0.9.0** – Rad i sidled för guidade, populära och nyheter, med av/på per sektion för dator (pilar ‹ ›) och mobil (svep). Raden har ett "Se alla"-kort sist. När raden är av visas högst 5 kort (för nyheter det angivna antalet). Guidade resor fylls automatiskt från The Events Calendar: alla resor med kommande avgång, sorterade efter nästa avresa, med "Nästa avresa …" i metaraden och pris från avgångens "Kostnad". Nyheternas tagg kan vara "nästa säsong" automatiskt (byts 1 september), och `{år}` i rubrik och etikett byts mot säsongens år.
- **0.8.0** – Nyheter kan visas i slumpmässig ordning: "Automatiskt: … slumpmässig ordning". Webbläsaren väljer vid varje besök ut antalet kort (standard 4) bland alla resor med taggen, så det fungerar även med sidcache. Övriga språk följer. Samma resa kan aldrig visas två gånger i en sektion.
- **0.7.4** – Kartan ligger på ett ljusgrått band i full bredd (#F4F6F3), som Aktuella guidade resor och Nyheter.
- **0.7.3** – Kartan ligger nu ovanför bandet "Följ oss", som åter är sist på sidan.
- **0.7.2** – Förberett för engelska, danska, finska och isländska. Inbyggda ord för metaraderna finns på finska och isländska ("Vaellus", "Gönguferð" …). Datumformat per språk (danska och isländska `j. F Y`, finska `j.n.Y`). Faktarutan läses också på isländska och finska (Lengd, Tímalengd, Verð, frá, alk.).
- **0.7.1** – Kartan på förstasidan döljs inte längre när kunden gör en AI-sökning. På andra sidor döljs den som förut.
- **0.7.0** – Kartan över resorna (`[resekarta]`) längst ner, under bandet "Följ oss", i samma bredd som övriga sektioner. Kryssrutan "Karta" under Band "Följ oss" och karta stänger av och på den. Den är på från början och följer svenskan på andra språk.
- **0.6.3** – Antal dagar läses också när faktarutan säger "Varighet" (norska resesidor) i stället för "Lengde", liksom danska "Varighed" och engelska "Duration".
- **0.6.2** – Mindre avstånd mellan metaraden (typ · dagar · nivå) och resans namn på resekorten: 8 px i stället för 34 px. Avada gav rubriken 28 px marginal ovanför.
- **0.6.1** – Rättat: kortens typ och nivå läses från den svenska originalsidans taggar, eftersom översatta sidor ofta saknar hike/bike-taggarna. Tidigare blev resor utan nivåtagg "Cykling" eftersom domänen cyklavandra.se innehåller "/cykla". Länkar som följer svenskan hittas nu via sidans sökväg (till exempel /vandra/guidade/ på norska). Nyheter i automatiskt läge visar samma resor på alla språk som på svenska. Blogginlägg byggda med Avada får utdrag igen.
- **0.6.0** – Svenska är huvudsidan: övriga språk följer svenskans resor, bilder och länkar (kryssrutan "Följ svenska" per sektion, länkar översätts via WPML). Ny knapp "Spara och översätt ändringarna till alla språk": Claude översätter ändrade texter, förslagen granskas innan de sparas, och handjusterade texter skrivs inte över.
- **0.5.1** – Norska standardvärdet för bloggkategorin är nu `nyheter-no` (kategorin har bytt namn till Nyheter), länken "Alle innlegg →" går till `/no/category/nyheter-no/`.
- **0.5.0** – Norska standardvärden: samma upplägg, resor och bilder som den svenska sidan med norska texter, norska adresser, norska kortrubriker och bloggkategorin `uncategorized-no`. Ord i automatiska metarader på norska: Vandring/Sykling, Guidet vandring, dager. Har den norska fliken sparats tidigare: tryck "Återställ fliken till standardvärden" för att få de nya texterna.
- **0.4.0** – Egna bakgrundsbilder i heron för mobil (skärmar upp till 700 px, gärna stående bilder). Tom lista = samma bilder som för dator och surfplatta.
- **0.3.0** – Inställningarna ligger under menyn Cykla&Vandra → Förstasida (samma meny som Bokningsformulär, AI-sök och Kanalpublicering), med ett kort och en ikon på översiktssidan.
- **0.2.0** – Antal dagar och pris läses automatiskt ur resesidans faktaruta (Längd/Pris, även på norska). Inställningen "Pris från resesidan" per sektion (av för nyheterna, som i prototypen). Samma resa kan inte väljas två gånger i en sektion.
- **0.1.0** – Första versionen: shortcoden `[cv_forstasida]` med prototypens utseende, inställningar per språk (Cykla&Vandra → Förstasida), resväljare, språkregeln för guidade resor, egen rendering av blogginläggen och uppdateringar från GitHub.
