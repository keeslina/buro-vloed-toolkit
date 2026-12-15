# ACFE Vervanger

Eigen WordPress-plugin die de onderdelen van ACF Extended vervangt die op onze sites gebruikt worden. Vereist ACF Pro.

## Wat zit erin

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
| Gereedschap › ACFE Vervanger | scanner | toont per site wat er van ACFE gebruikt wordt en of het ondersteund is |

Zolang ACF Extended actief is, laadt de vervanger niets (alleen de scanner). Na het deactiveren van ACF Extended neemt de vervanger het direct over. De opslag in de database blijft gelijk, dus er hoeft niets gemigreerd te worden.

## Installeren

1. Download `acfe-vervanger.zip` bij de laatste [release](../../releases).
2. Plugins › Nieuwe plugin › Plugin uploaden.
3. Omdat de repository privé is, zet je in `wp-config.php`:
   ```php
   define( 'ACFEV_GITHUB_TOKEN', 'github_pat_...' );
   ```
   Gebruik een fine-grained token met alleen **Contents: read** op deze repository. Zonder token werkt de plugin wel, maar komen er geen updates binnen.

## Nieuwe versie uitbrengen

1. Verhoog `Version` en `ACFEV_VERSION` in `acfe-vervanger.php`.
2. Commit en push naar `main`.
3. Maak op GitHub een release met tag `v1.x.x`. De workflow hangt er automatisch `acfe-vervanger.zip` aan.
4. Sites zien de update binnen 12 uur bij Dashboard › Updates.

## Overstappen per site

Zie [TESTPLAN.md](TESTPLAN.md).
