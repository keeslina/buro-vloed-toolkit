# Testplan en overstap per site

## 1. Eerst op een testomgeving

Neem een kopie van een site met de meeste ACFE-velden (abn heeft ze bijna allemaal, facil heeft `acfe_taxonomy_terms`). Gebruik een staging-kopie of een lokale kopie (bijvoorbeeld met Local).

1. Installeer ACFE Vervanger terwijl ACF Extended nog aan staat.
2. Open **Gereedschap › ACFE Vervanger** en kijk of de conclusie groen is.
3. Maak van een paar pagina's met veel blokken een screenshot van de voorkant.
4. Deactiveer ACF Extended.
5. Loop onderstaande checklist af.

## 2. Checklist

**Voorkant**
- [ ] De pagina's zien er hetzelfde uit als op de screenshots.
- [ ] Kolommen (`acfe_column`) staan goed in de editor.
- [ ] Kleuren uit de color pickers komen goed door (slug/label in classes).
- [ ] Afbeeldingskeuzes (`acfe_image_selector`) geven dezelfde stijl/icoon.
- [ ] Blokken met een posttype-keuze (`acfe_post_types`) tonen de juiste berichten.
- [ ] Blokken met categorieën (`acfe_taxonomy_terms`) tonen de juiste termen.
- [ ] Links uit `acfe_advanced_link` hebben de juiste URL, tekst en target.
      Let op: controleer in het thema welke sleutels gebruikt worden (`url`, `title`, `target`, `name`). Een lege link geeft nu `false` terug.
- [ ] Het codeblok (`acfe_code_editor`) toont dezelfde HTML.

**Editor (beheer)**
- [ ] Een bestaande pagina openen: alle velden tonen de opgeslagen waarde.
- [ ] Iets wijzigen in elk ACFE-veldtype, opslaan, opnieuw openen: waarde blijft goed.
- [ ] Wysiwyg-velden hebben de ingestelde hoogte en groeien mee waar dat aan staat.
- [ ] De tekstkolom heeft de eigen knoppenbalk.
- [ ] Repeaters met gestileerde knop tonen een brede "Rij toevoegen"-knop.
- [ ] Een veldgroep openen en opslaan onder ACF › Veldgroepen: geen fouten en instellingen blijven staan.
- [ ] Geen JavaScript-fouten in de browserconsole.

## 3. Uitrol naar live

Per site:
1. Installeer ACFE Vervanger (ACF Extended nog aan).
2. Controleer de scanner. Is er iets rood, stop en meld het.
3. Deactiveer ACF Extended en controleer een paar pagina's.
4. Werkt alles, verwijder ACF Extended.

Terugdraaien kan altijd door ACF Extended weer te activeren: de opslag is gelijk gebleven.
