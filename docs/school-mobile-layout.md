# School search kwenye mobile

Landing pages za ACSEE, CSEE, FTNA, PSLE na SFNA zina buttons sambamba za **School search** na **Index search**. School search ndiyo default, na form moja pekee huonekana. Kubadili button hakufuti taarifa zilizoandikwa. Deep links za `#index1`/`#candidate` hufungua index form; links za shule hufungua school form. Styles na behavior zipo kwenye `exam-search-modes.css` na `exam-search-modes.js`.

ACSEE, CSEE, FTNA, PSLE na SFNA zinatumia `secondary-schools.css` na `school-mobile-layout.js` kwa layout ya mobile. Kutafuta majibu ya wanafunzi hutumia `secondary-schools.js`; orodha za shule za PSLE/SFNA huhifadhi filtering yake ya `school-search.js`.

Kwa screen hadi 700px:

- Header na cards za taarifa za shule hubaki juu.
- Majibu yanasogezwa ndani ya eneo la katikati. Kila candidate ana card yake; background haina card kubwa inayozunguka majibu yote.
- Ujumbe wa “Schools will appear here.” huonekana moja kwa moja kwenye background kabla ya kutafuta.
- Search ndogo yenye lebo “Tafuta shule” au “Tafuta namba” hubaki chini. Idadi na hali ya search zinabaki kupatikana kwa screen reader.
- JavaScript hutumia Visual Viewport kurekebisha nafasi ya search keyboard inapopunguza eneo linaloonekana. Resize na kubadili orientation pia huhesabiwa upya.

Desktop hubaki na jedwali na search ya kawaida. Kubadili ukubwa wa screen hurudisha search kwenye sehemu yake ya awali.

## Ukaguzi

PHP lint na `tests/secondary_directory.php` zimepita. Directory ya CSEE imeonekana kwenye Chrome mobile preview ikiwa na cards fixed juu, empty state kwenye background na search chini. Preview ya data ya mfano ipo `output/school-layout-preview.html`.

Jaribu Android/iPhone kabla ya deployment: fungua keyboard, andika jina/namba, scroll majibu na funga keyboard. Hakikisha search inaonekana juu ya keyboard, cards za juu hazihami na mwanafunzi wa mwisho anafikiwa. Tabia ya keyboard halisi haijathibitishwa kwa desktop preview.

Mabadiliko haya yamefanywa localhost; hayajapandishwa production.

## Selections

Form One na Form Five hutumia `selection-mobile-layout.css` pamoja na `school-mobile-layout.js` kwenye browsing yenye filter na orodha za selections. Cards za context hubaki juu, entries/wanafunzi huscroll katikati na search ndogo hubaki chini. Kila mwanafunzi ana card yake. Fomu za mwanzo zina School search kama default na Index search kama chaguo. Form Five independent index search hutegemea directory ya cycle iliyokamilika; maelekezo ya kuiandaa yapo kwenye `docs/form-five.md`.

PHP lint, JavaScript syntax na isolated parser tests za Form One/Form Five zimepita. Mwonekano mpya wa selections na keyboard kwenye simu halisi bado unahitaji ukaguzi.
