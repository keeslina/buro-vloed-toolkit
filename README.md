# Buro Vloed Toolkit

Eén plugin met de vaste uitbreidingen voor onze WordPress-sites. Elk onderdeel (module) staat apart aan of uit onder **Instellingen › Buro Vloed Toolkit**.

Voorheen heette deze plugin *ACFE Vervanger*. De map- en bestandsnaam (`acfe-vervanger/acfe-vervanger.php`) en de repository zijn bewust gelijk gebleven, zodat sites met de ACFE Vervanger deze versie als gewone update binnenkrijgen.

| Module | Wat het doet | Voorheen |
|---|---|---|
| ACF Extended-velden | Nabouw van de ACFE-veldtypes en -instellingen (zie hieronder). Vereist ACF Pro. | ACFE Vervanger 1.x |
| Editorknoppen | Knopstijlen (class), `rel="nofollow"`, linktitel en "extern in nieuw tabblad" in het linkvenster van de klassieke editor en ACF-wysiwygvelden. | plugin Advanced Buttons |
| ACF-blokken | Blokversie 3 als standaard, uitgebreide editor automatisch openen (bij klik of alleen bij een nieuw blok, met uitzonderingen per blok), blokvelden uit de zijbalk, grootte van de uitgebreide editor, eigen knoptekst. | `acf-v3-fix.php` in functions.php |

Per site kan een module ook in `wp-config.php` uitgezet worden: `define( 'BVT_DISABLE_BLOCKS', true );` (of `_BUTTONS`, `_ACFE`).

### Overstappen van de losse onderdelen

- **Advanced Buttons**: zolang die plugin actief is, wacht de module Editorknoppen en verschijnt er een melding. De instellingen (stijlen, nofollow, titel) worden automatisch overgenomen. Deactiveer en verwijder Advanced Buttons.
- **ACF-blokfix in het thema**: zolang `my_custom_function_to_bump_the_block_version` in het thema staat, laadt de module ACF-blokken geen eigen script en verschijnt er een melding. Haal de fix uit `functions.php`.

## ACF Extended-velden: wat zit erin

| Onderdeel | Soort | Opmerking |
|---|---|---|
| `acfe_column` | veldtype | uit de oorspronkelijke acf-extended.php |
| `acfe_image_selector` | veldtype | uit de oorspronkelijke acf-extended.php |
| Color picker: palet, theme.json-kleuren, return slug/label/array | instelling | uit de oorspronkelijke acf-extended.php |
| `acfe_post_types` | veldtype | select/radio/checkbox, return name of object |
| `acfe_taxonomy_terms` | veldtype | select/radio/checkbox, return id, name of object; save/load terms |
| `acfe_code_editor` | veldtype | CodeMirror van WordPress zelf; return htmlentities/nl2br |
| `acfe_advanced_link` | veldtype | URL, bericht of term; zelfde opslag als ACFE |
| Wysiwyg: hoogte, min-hoogte, meegroeien, eigen knoppenbalk | instelling | `source_code` en `wp_add_media` uit ACFE-knoppenbalken worden overgeslagen |
| Repeater: gestileerde knop | instelling | alleen opmaak |
| Bestandsveld: meerdere bestanden (`multiple`, min, max) | instelling | get_field() geeft een lijst bestanden terug, zoals ACFE |
| Gereedschap › ACFE-controle | scanner | toont per site wat er van ACFE gebruikt wordt en of het ondersteund is |

Zolang ACF Extended actief is, laadt deze module niets (alleen de controle onder Gereedschap › ACFE-controle). Na het deactiveren van ACF Extended neemt de module het direct over. De opslag in de database blijft gelijk, dus er hoeft niets gemigreerd te worden.

## Installeren

1. Download `acfe-vervanger.zip` bij de laatste [release](../../releases).
2. Plugins › Nieuwe plugin › Plugin uploaden.
3. Klaar. Updates komen vanzelf binnen via Dashboard › Updates; er is geen token nodig.

## Nieuwe versie uitbrengen

1. Verhoog `Version` en `ACFEV_VERSION` in `acfe-vervanger.php`.
2. Commit en push naar `main`.
3. Maak op GitHub een release met tag `v2.x.x`. De workflow hangt er automatisch `acfe-vervanger.zip` aan.
4. Sites zien de update binnen 12 uur bij Dashboard › Updates.

## ACF Extended vervangen per site

Zie [TESTPLAN.md](TESTPLAN.md).

## Licentie

GPL-2.0-or-later, zie [LICENSE](LICENSE). Plugin Update Checker (in `lib/`) valt onder de MIT-licentie.

Deze plugin staat los van ACF Extended en wordt niet door de makers daarvan ondersteund. Hij gebruikt dezelfde veldtype-namen (`acfe_*`) alleen zodat bestaande veldgroepen blijven werken.
