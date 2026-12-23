// Bouwt handleiding.html en de PDF. Gebruik: node bouw.js
const fs=require('fs'),path=require('path');const {chromium}=require('playwright');
const img=(n,c='',k='')=>`<figure class="shot ${k}"><img src="img/${n}.jpg"><figcaption><b class="echt">Screenshot website</b> ${c}</figcaption></figure>`;
const n=i=>`<i class="n">${i}</i>`;
const side=(act,sub)=>{const S=['Home','Bestellingen','Producten','Klanten','Marketing','Kortingen','Content','Analytics'];
 const subs={Content:['Bestanden',"Menu's",'Blogposts'],Producten:['Collecties','Voorraad']};
 return `<nav>${S.map(s=>`<div class="${s==act&&!sub?'on':''}">${s}</div>${s==act&&subs[s]?subs[s].map(x=>`<div class="sub ${x==sub?'on':''}">${x}${x==sub?n(1):''}</div>`).join(''):''}`).join('')}<p>Verkoopkanalen</p><div>Webshop</div></nav>`};
const adm=(body,cap,nav='')=>`<figure class="adm"><div class="win"><div class="bar"><span>Shopify</span><em>Zoeken</em><span>Head-Boards</span></div><div class="row">${nav}<main>${body}</main></div></div><figcaption><b class="teken">Nagetekend scherm</b> ${cap}</figcaption></figure>`;
const f=(l,v,k='')=>`<div class="fld ${k}"><label>${l}</label><div class="inp">${v}</div></div>`;
const card=(t,b,k='')=>`<div class="card ${k}"><h6>${t}</h6>${b}</div>`;
const tag=(...t)=>t.map(x=>`<span class="tag">${x} ×</span>`).join('');
const steps=a=>`<ol class="steps">${a.map(x=>`<li>${x}</li>`).join('')}</ol>`;
const tip=(t,b,k='')=>`<div class="tip ${k}"><strong>${t}</strong> ${b}</div>`;
const table=(h,r)=>`<table><thead><tr>${h.map(x=>`<th>${x}</th>`).join('')}</tr></thead><tbody>${r.map(q=>`<tr>${q.map(x=>`<td>${x}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
const ch=(no,t,intro,b)=>`<section class="ch"><h1><span>${no}</span>${t}</h1><p class="intro">${intro}</p>${b}</section>`;

const chapters=[
['Waar vind je wat?','Alles beheer je in Shopify. Log in op <b>admin.shopify.com</b> met je eigen account en kies de winkel Head-Boards.',
 table(['Ik wil…','Ga naar','Hoofdstuk'],[
 ['Een project toevoegen','Content › Blogposts, blog <b>Projecten</b>','2'],
 ['Een blog schrijven','Content › Blogposts, blog <b>Blogs</b>','3'],
 ['Een product, prijs of foto wijzigen','Producten','4'],
 ['Kiezen tussen kopen of offerte','Producten, veld <b>Tags</b>','5'],
 ['Een product in een categorie zetten','Producten, veld <b>Tags</b> of <b>Collecties</b>','6'],
 ['Een bestelling bekijken','Bestellingen','7'],
 ["Tekst of foto's op een pagina wijzigen","Webshop › Thema's",'8'],
 ['Een vraag in de FAQ of een partner op de kaart zetten',"Webshop › Thema's",'9'],
 ['Het menu of de footer wijzigen',"Content › Menu's",'10']])
 +tip('Twee soorten afbeeldingen.',"De beelden van de website zijn echte screenshots van de nieuwe site. De schermen van Shopify zijn nagetekend met jullie eigen gegevens. Shopify kan er op jouw scherm iets anders uitzien, maar de namen van de velden helpen je op weg.")
 +tip('Eerst oefenen?','Zet een nieuw product op <b>Concept</b> of een nieuw project op <b>Verborgen</b>. Dan ziet niemand het, tot jij het zichtbaar maakt.','ok')],

['Een project toevoegen','Projecten werken net als blogberichten. Je maakt een bericht in de blog <b>Projecten</b> en geeft het een tag. De website zet het project daarna zelf op de juiste pagina.',
 img('projecten',`De pagina Onze projecten. ${n(1)} Filterknoppen, op basis van de tags. ${n(2)} Een project: uitgelichte afbeelding met titel.`)
 +`<h2>Stap voor stap</h2>`+steps([
 'Ga naar <b>Content › Blogposts</b> en klik op <b>Blogpost toevoegen</b>.',
 'Vul de <b>titel</b> in, bijvoorbeeld “Appartement Amsterdam”. Schrijf bij <b>Content</b> een korte tekst over het project.',
 'Voeg bij <b>Afbeelding</b> de mooiste foto toe. Zonder deze foto komt het project niet in de projectenslider op de andere pagina’s.',
 'Kies bij <b>Blog</b> voor <b>Projecten</b>.',
 'Vul bij <b>Tags</b> een of meer tags in. Welke je nodig hebt, staat in de tabel onder het voorbeeldscherm.',
 'Zet <b>Zichtbaarheid</b> op <b>Zichtbaar</b> en klik op <b>Opslaan</b>.'])
 +adm(`<h5>Appartement Amsterdam</h5><div class="cols"><div>${card('',f('Titel '+n(2),'Appartement Amsterdam','hl')+f('Content','Magisch en luxueus, dat is de juiste omschrijving voor deze prachtkamer.<br><br>Het was voor ons als Head-Boards een onvergetelijke ervaring om samen met Anne Vedder te werken…','tall'))}</div><div>${card('Zichtbaarheid '+n(6),'<p class="rad on">Zichtbaar</p><p class="rad">Verborgen</p>')}${card('Afbeelding '+n(3),'<img class="th" src="img/t1.jpg">')}${card('Organisatie',f('Auteur','Head-Boards')+f('Blog '+n(4),'Projecten','hl')+f('Tags '+n(5),tag('Slaapkamers','Hoofdborden'),'hl'))}</div></div>`,'Een project bewerken. De nummers horen bij de stappen hierboven.',side('Content','Blogposts').replace('<i class="n">1</i>',n(1)))
 +`<h2>Welke tag hoort bij welke pagina?</h2>`+table(['Tag','Project verschijnt op','Filterknop bij Onze projecten'],[
 ['<code>Slaapkamers</code>','Slaapkamer','Ja'],['<code>Hotelsuites</code>','Hotellerie','Ja'],['<code>Eetkamerbanken</code>','Eetkamerbanken','Ja'],
 ['<code>Hoofdborden</code>','Hoofdborden','Nee'],['<code>Bedden</code>','Bedden','Nee'],['<code>Matrassen</code>','Matrassen','Nee']])
 +`<ul><li>Schrijf de tag precies zoals in de tabel. <code>Slaapkamer</code> zonder s werkt niet.</li><li>Een project mag meerdere tags hebben. Het staat dan op meerdere pagina’s.</li><li>Alle projecten staan altijd op de pagina Onze projecten, ook zonder tag. De homepage toont een selectie uit alle projecten.</li><li>Bij <b>Bedden</b> en <b>Matrassen</b> staan nu nog vaste foto’s. Zodra je daar het eerste project met die tag plaatst, vervangt dat de vaste foto’s.</li></ul>`
 +img('slider',`De projectenslider op de pagina Slaapkamer. ${n(1)} Het label is de tag van het project.`,'klein')
 +`<h2>Extra foto’s en teksten bij een project</h2><p>Onder aan het bewerkscherm staan de <b>metavelden</b>. Dat zijn extra vakken voor het project. Alles is optioneel: wat je leeg laat, verschijnt niet op de website.</p>`
 +table(['Veld','Wat zie je op de website?'],[
 ['Highlights – kop','De titel boven de fotoslider, bijvoorbeeld “Impressie van dit project”'],
 ["Highlights – foto's",'De foto’s in de slider. Je kunt er meerdere kiezen.'],
 ['Highlights – tekst, knoptekst en knoplink','Een tekst en knop bij de slider'],
 ['Materialen – kop, tekst, video en poster / foto','Een blok over de gebruikte materialen, met een MP4-video of foto'],
 ['Conclusie – kop, tekst, subtekst, foto, knoptekst en knoplink','Een afsluitend blok met foto en knop']])
 +img('project2','Het resultaat van Highlights – kop en Highlights – foto’s.','klein')
 +tip('Projecten staan niet meer bij Producten.','Op de oude website waren projecten een soort product. Voeg nieuwe projecten alleen nog toe via Blogposts.','warn')],

['Een blog schrijven','Een blog maak je op dezelfde manier als een project. Alleen de keuze bij <b>Blog</b> is anders.',
 steps(['Ga naar <b>Content › Blogposts</b> en klik op <b>Blogpost toevoegen</b>.','Vul de <b>titel</b> en de <b>content</b> in en voeg een <b>afbeelding</b> toe.','Kies bij <b>Blog</b> voor <b>Blogs</b>.','Zet het bericht op <b>Zichtbaar</b>, of klik op het kalenderpictogram om het later automatisch te plaatsen.','Klik op <b>Opslaan</b>.'])
 +tip('Goed gevonden worden in Google.','Klik onderaan bij <b>Zoekmachinevermelding</b> op bewerken. Schrijf daar een duidelijke titel en een korte omschrijving van het artikel.','ok')],

['Een product wijzigen of toevoegen','Prijzen, foto’s en teksten pas je aan bij het product zelf. Na het opslaan staat de wijziging direct op de website.',
 `<h2>Een product wijzigen</h2>`+steps(['Ga naar <b>Producten</b> en klik op het product.','Pas de titel, omschrijving, foto’s of prijs aan. De eerste foto is de hoofdfoto. Versleep foto’s om de volgorde te wijzigen.','Klik op <b>Opslaan</b>.'])
 +`<h2>Een product toevoegen</h2><p>Begin met een kopie van een product dat erop lijkt. Dan staan de juiste indeling en tags al goed.</p>`+steps(['Open een vergelijkbaar product, klik op <b>Meer acties</b> en daarna op <b>Product dupliceren</b>.','Geef het een nieuwe titel en kies <b>Instellen als concept</b>. Klik op <b>Product dupliceren</b>.','Vervang de foto’s, omschrijving en prijs. Controleer de <b>tags</b> (hoofdstuk 5 en 6).','Zet de status op <b>Actief</b> en klik op <b>Opslaan</b>.'])
 +adm(`<h5>Bank met plint</h5><div class="cols"><div>${card('',f('Titel','Bank met plint')+f('Omschrijving','De tekst onder “Productbeschrijving” op de website.','tall2'))}${card('Media','<img class="th s" src="img/t2.jpg">')}${card('Prijs',f('Prijs','€ 0,00'))}${card('Metavelden',f("USP's (vinkjes onder de prijs)",'&nbsp;')+f('Specificaties','&nbsp;'))}</div><div>${card('Status '+n(1),f('','Actief','hl'))}${card('Productorganisatie',f('Collecties','Eetkamerbanken')+f('Tags '+n(2),tag('banken','offerte aanvragen','hide-price','hide-qty-btn'),'hl'))}${card('Thema-template '+n(3),f('','banken','hl'))}</div></div>`,`${n(1)} Is het product zichtbaar? ${n(2)} Kopen of offerte, en de categorie. ${n(3)} De indeling van de pagina.`,side('Producten'))
 +table(['Veld','Uitleg'],[['Status','<b>Actief</b> = zichtbaar op de website. <b>Concept</b> = verborgen, handig als je nog bezig bent.'],
 ["USP's (vinkjes onder de prijs)",'De korte regels met een vinkje. Laat je dit leeg, dan staan er standaardregels.'],
 ['Specificaties','Verschijnt als uitklapbaar blok Specificaties. Leeg = het blok is niet te zien.'],
 ['Thema-template','Bepaalt de indeling van de productpagina. Neem dezelfde als bij een vergelijkbaar product.']])
 +tip('Verwijder een product niet zomaar.','Zet het liever op <b>Concept</b>. Dan kun je het later zo weer terugzetten.','warn')],

['Kopen of offerte aanvragen','Met een tag bepaal je per product of klanten het direct kunnen kopen of een offerte aanvragen.',
 `<div class="two">${img('koop2',`Zonder tag: ${n(1)} prijs en ${n(2)} In winkelwagen.`)}${img('offerte2',`Met tag: ${n(1)} Offerte aanvragen.`)}</div>`
 +table(['Tag','Wat gebeurt er?'],[['<code>offerte aanvragen</code>','De knop wordt <b>Offerte aanvragen</b>. Het aantal kiest de klant in het formulier.'],['<code>hide-price</code>','De prijs is verborgen. In overzichten staat <b>Prijs op aanvraag</b>.'],['<code>hide-qty-btn</code>','Het vakje om een aantal te kiezen verdwijnt.']])
 +`<h2>Van koop naar offerte</h2>`+steps(['Open het product en ga naar <b>Tags</b>.','Voeg <code>offerte aanvragen</code> en <code>hide-price</code> toe. Typ ze precies zo, in kleine letters.','Klik op <b>Opslaan</b> en bekijk het product op de website.'])
 +`<p>Andersom werkt ook: haal de tags weg met het kruisje en vul een prijs in.</p>`
 +tip('Let op bij prijs € 0,00.','Haal de tag <code>offerte aanvragen</code> alleen weg als er een echte prijs is ingevuld. Anders kunnen klanten het product voor € 0,00 in de winkelwagen leggen.','warn')
 +`<h2>Wat vult de klant in?</h2>`+img('popup','Het offerteformulier bij een eetkamerbank.')
 +`<p>De klant kan direct een offerte aanvragen, of meerdere producten verzamelen in de offertelijst. De vragen passen zich aan het soort product aan:</p>`
 +table(['Soort product','Vraag in het formulier'],[['Eetkamerbank','Gewenste breedte in cm'],['Bed','Formaat bed'],['Hoofdbord','Formaat bed en eventueel het formaat van het hoofdbord'],['Matras','Formaat matras'],['Overig','Alleen aantal en opmerking']])
 +`<p>De website herkent het soort product aan de collectie of de titel. Zet een nieuwe bank dus in de collectie Eetkamerbanken. Offerteaanvragen staan niet bij <b>Bestellingen</b> in Shopify: ze worden automatisch doorgestuurd.</p>`],

['Een product in een categorie zetten','Categorieën heten in Shopify <b>collecties</b>. Bij sommige collecties kies je de producten zelf, andere vullen zich vanzelf met een tag of de titel.',
 table(['Categorie op de website','Zo komt een product erin'],[
 ['Eetkamerbanken, Nachtkastjes, Lampen, Dekbedovertrekken, Bedspreien, Poefen &amp; Bedbankje, Hotel Bedden','Kies de collectie bij het product, in het veld <b>Collecties</b>'],
 ['Design stoelen','Tag <code>Design stoel</code>'],['Sierkussens','Tag <code>Kussens</code>'],['Hoofdkussens','Tag <code>Hoofdkussen</code>'],['Dekbedden','Tag <code>Dekbedden</code>'],
 ['Wandlampen, Hanglampen, Leeslampen','Tag <code>Wandlamp</code>, <code>Hanglamp</code> of <code>Leeslamp</code>. Kies daarnaast zelf de collectie <b>Lampen</b>.'],
 ['Boxsprings','Tag <code>boxsprings</code>'],['Maatwerk bedden','Tag <code>maatwerk-bedden</code>'],['Dutch Design collection','Tag <code>Design bedden</code>'],['Stoffen','Tag <code>Stoffen</code>'],
 ['Matrassen','Vanzelf, als het woord “matras” in de titel staat'],
 ['Meubilair','Vanzelf: alles uit Design stoelen, Nachtkastjes en Poefen &amp; Bedbankje'],
 ['Maatwerk Hoofdborden','Een vaste lijst met titels. Voeg voor een nieuw hoofdbord de titel toe bij de voorwaarden van deze collectie, of vraag 2Escape om hulp.']])
 +`<h2>De volgorde wijzigen</h2>`+steps(['Ga naar <b>Producten › Collecties</b> en open de collectie.','Kies bij <b>Sorteren</b> voor <b>Handmatig</b>.','Sleep de producten in de gewenste volgorde en klik op <b>Opslaan</b>.'])
 +tip('Verander de titel van een hoofdbord of matras niet zomaar.','De website gebruikt die titel om het product in de juiste categorie te zetten. Verdwijnt een product na een wijziging, controleer dan eerst de titel.','warn')],

['Bestellingen','Producten met een prijs kunnen klanten direct afrekenen. Die bestellingen vind je bij <b>Bestellingen</b>.',
 steps(['Ga naar <b>Bestellingen</b> en klik op het bestelnummer.','Controleer de producten, het adres en of de bestelling <b>betaald</b> is.','Maak het pakket klaar en verwerk de bestelling. Vul de track-en-tracecode in als je die hebt.','De klant krijgt automatisch bericht als je de optie voor een verzendmelding aan laat staan.'])
 +tip('Terugbetalen of annuleren?','Dat doe je ook in de bestelling zelf. Controleer het bedrag goed: een terugbetaling kun je niet ongedaan maken.','warn')],

['Tekst en foto’s op pagina’s wijzigen','De homepage en de andere pagina’s zijn opgebouwd uit blokken, ook wel <b>secties</b>. Die pas je aan in de thema-editor. Links staan de secties, in het midden zie je de pagina.',
 img('home','De homepage. De grote foto met tekst bovenaan is de sectie HB Hero Banner.','half')
 +steps(['Ga naar <b>Webshop › Thema’s</b>. Klik bij het <b>huidige thema</b> op <b>Aanpassen</b> of <b>Thema bewerken</b>.','Kies bovenaan in het midden de pagina die je wilt wijzigen.','Klik in het voorbeeld op de tekst of foto. Links of rechts verschijnen de instellingen.','Pas de tekst aan of kies een andere foto.','Bekijk het ook op mobiel, met het telefoonpictogram bovenaan.','Klik op <b>Opslaan</b>. De wijziging staat dan direct live.'])
 +`<h2>Veelgebruikte secties</h2>`+table(['Naam in de editor','Wat is het?'],[['HB Hero Banner','Grote foto met titel bovenaan de homepage'],['HB Image with Text','Foto met tekst ernaast'],['HB Project Slider','Projectenslider. Vult zich vanzelf, zie hoofdstuk 2'],['HB Testimonial Slider','Reviews onder “Tevreden klanten”'],['HB FAQ','Veelgestelde vragen op een product- of categoriepagina']])
 +tip('Dezelfde indeling, meerdere pagina’s.','Een productpagina deelt haar indeling met vergelijkbare producten. Wijzig je daar een sectie, dan verandert die bij al die producten. De titel, prijs, foto’s en omschrijving wijzig je bij het product zelf.','warn')
 +tip('Mooie, snelle foto’s.','Gebruik voor grote foto’s ongeveer 2000 pixels breed, als JPG. Geef het bestand een duidelijke naam, zoals eetkamerbank-velvet.jpg.','ok')],

['FAQ en partnerkaart bijwerken','Deze twee pagina’s wijzig je ook in de thema-editor. Open de editor en kies bovenaan de pagina <b>FAQ</b> of <b>Partners</b>.',
 `<h2>Een vraag toevoegen</h2>`+img('faq','De FAQ-pagina met de categorieën als knoppen.','top')
 +steps(['Open links de sectie <b>HB FAQ Tabs</b> en klik op <b>FAQ item toevoegen</b>.','Vul bij <b>Category</b> een van deze namen in: Algemeen, Hoofdborden, Materialen of Levering. Schrijf de naam precies zo.','Vul bij <b>Question</b> de vraag in en bij <b>Answer</b> het antwoord.','Sleep de vraag naar de juiste plek en klik op <b>Opslaan</b>.'])
 +adm(`<div class="ed"><div><h6>HB FAQ Tabs ${n(1)}</h6><div class="li">▸ FAQ item</div><div class="li">▸ FAQ item</div><div class="li">▸ FAQ item</div><div class="li add">＋ FAQ item toevoegen</div></div><div class="vb">Voorbeeld van de pagina</div><div><h6>FAQ item ${n(2)}</h6>${f('Category','Levering','hl')}${f('Question','De vraag','hl')}${f('Answer','Het antwoord','hl tall2')}</div></div>`,'Links de blokken, in het midden het voorbeeld, rechts de velden van het gekozen blok.')
 +`<h2>Een partner op de kaart zetten</h2>`+img('partners',`De partnerkaart. ${n(1)} Elke partner is een eigen blok in de editor.`)
 +steps(['Open links de sectie <b>HB Partnerkaart</b> en klik op <b>Partner toevoegen</b>.','Vul <b>Naam</b>, <b>Soort</b>, <b>Straat en huisnummer</b> en <b>Postcode en plaats</b> in.','Zoek het adres op in Google Maps. Klik er met de rechtermuisknop op en klik op de getallen bovenaan. Ze zijn dan gekopieerd.','Plak de getallen bij <b>Coördinaten</b>, bijvoorbeeld 51.6978, 5.3037. Zo komt het puntje op de juiste plek.','Klik op <b>Opslaan</b>.'])
 +adm(`<div class="ed"><div><h6>HB Partnerkaart ${n(1)}</h6><div class="li">▸ Voorbeeld showroom</div><div class="li">▸ Partner</div><div class="li">▸ Partner</div><div class="li add">＋ Partner toevoegen</div></div><div class="vb">Voorbeeld van de pagina</div><div><h6>Partner ${n(2)}</h6>${f('Naam','Voorbeeld showroom','hl')}${f('Soort','Dealer')}${f('Straat en huisnummer','&nbsp;')}${f('Postcode en plaats','&nbsp;')}${f('Coördinaten','51.6978, 5.3037','hl')}</div></div>`,'De velden van een partner, met voorbeeldgegevens.')
],

['Menu en footer wijzigen','De links in het menu en onderaan de website beheer je op één plek.',
 img('menu','Het menu met het uitklapmenu onder Over ons.')
 +steps(["Ga naar <b>Content › Menu's</b> en klik op het menu dat je wilt wijzigen.",'Klik op <b>Menuoptie toevoegen</b>, of op <b>Bewerken</b> naast een bestaande link.','Vul bij <b>Label</b> de naam in. Kies bij <b>Link</b> de pagina of collectie uit de lijst.','Versleep de links om de volgorde te wijzigen. Klik op <b>Opslaan</b>.'])
+adm(`<h5>Hoofdmenu (concept theme)</h5>${card('Menuopties',['Slaapkamers','Hotelsuites','Bedden','Eetkamerbanken'].map(x=>`<div class="li">⠿ ${x}<u>Bewerken</u></div>`).join('')+`<div class="li add">＋ Menuoptie toevoegen ${n(2)}</div>`)}<div class="card"><h6>Menuoptie toevoegen ${n(3)}</h6>${f('Label','Nachtkastjes','hl')}${f('Link','Collecties › Nachtkastjes','hl')}</div>`,`De volgorde van boven naar beneden is de volgorde op de website. De nummers horen bij de stappen.`,side('Content',"Menu's"))
 +table(['Menu in Shopify','Waar op de website?'],[['Hoofdmenu (concept theme)','Het menu bovenaan'],['Footer concept - Head-Boards','Footer, kolom Head-Boards'],['Footer concept - Collecties','Footer, kolom Collecties'],['Footer concept - Shop','Footer, onder Shop'],['Footer concept - Klantenservice','Footer, kolom Klantenservice'],['Footer concept - Juridisch','De links helemaal onderaan']])
 +tip('Kies een pagina uit de lijst.','Plak geen webadres als de pagina op de eigen website staat. Zo voorkom je links die niet werken.','ok')],

['Wat laat je liever met rust?','Je kunt veel zelf aanpassen zonder iets stuk te maken. Met deze onderdelen kun je beter wachten tot je 2Escape gesproken hebt.',
 `<ul class="stop"><li><b>Code bewerken</b> van het thema.</li><li><b>Thema-instellingen › Conversies &amp; webhooks</b>. Deze zorgen dat offerteaanvragen aankomen.</li><li>Een <b>ander thema publiceren</b>. De oude thema’s staan er nog als back-up.</li><li><b>Apps verwijderen</b>. Sommige apps regelen betalingen, verzending of de boekhouding.</li><li>Een <b>collectie, blog of menu verwijderen</b>. Andere pagina’s verwijzen ernaar.</li></ul>`
 +`<h2>Gaat er iets mis?</h2>`+table(['Wat zie je?','Controleer dit eerst'],[
 ['Mijn project staat niet op de pagina','Is het zichtbaar, staat de blog op Projecten, klopt de tag en is er een uitgelichte afbeelding?'],
 ['Mijn product is niet te vinden','Staat het op Actief? Heeft het de juiste tag of collectie?'],
 ['Er staat Prijs op aanvraag','Verwijder de tag <code>hide-price</code> en vul een prijs in.'],
 ['Ik zie mijn wijziging niet','Heb je op Opslaan geklikt? Ververs de pagina of open hem in een privévenster.']])
 +`<h2>Checklist na elke wijziging</h2><ul class="check"><li>Opgeslagen</li><li>Bekeken op de website, op computer en telefoon</li><li>Links en knoppen getest</li><li>Spelling gecontroleerd</li></ul>`
 +tip('Hulp nodig?','Stuur 2Escape een bericht met de link naar de pagina, een screenshot en wat je wilde doen.','ok')],
];
const css=`@page{size:A4;margin:17mm 17mm 18mm}*{box-sizing:border-box}body{font:10.2pt/1.5 Inter,Arial,sans-serif;color:#2b2723;margin:0}
.cover{height:258mm;display:flex;flex-direction:column;break-after:page}.cover img{width:100%;height:120mm;object-fit:cover;object-position:top;border-radius:6px}.cover small{letter-spacing:.16em;text-transform:uppercase;color:#7c4f14;font-weight:600;margin:14mm 0 4mm}.cover h1{font:600 33pt/1.12 "Inter Display",Inter;margin:0 0 5mm;letter-spacing:-.02em}.cover p{font-size:12pt;max-width:135mm;margin:0}.cover footer{margin-top:auto;color:#776f66;font-size:9.5pt}
.toc{break-after:page}.toc h1{font:600 22pt "Inter Display",Inter}.toc a{display:flex;gap:6mm;padding:3mm 0;border-bottom:1px solid #e4dfd5;color:inherit;text-decoration:none;font-size:11.5pt}.toc a b{color:#7c4f14;width:8mm}
.ch{break-before:page}.ch.door{break-before:auto;padding-top:7mm}.shot.klein img{width:76%}.two .shot img{height:82mm;object-fit:cover;object-position:top}.shot.half img{height:52mm;object-fit:cover;object-position:50% 88%}.shot.top img{height:72mm;object-fit:cover;object-position:top}.ch>h1{font:600 21pt/1.2 "Inter Display",Inter;margin:0 0 3mm;letter-spacing:-.01em}.ch>h1 span{color:#7c4f14;margin-right:4mm}.intro{font-size:11.2pt;margin:0 0 5mm}h2{font:600 13.5pt/1.3 "Inter Display",Inter;margin:6mm 0 2mm;break-after:avoid}p{margin:0 0 3mm}
figure{margin:4mm 0 5mm;break-inside:avoid}figcaption{font-size:8.6pt;color:#5f5850;margin-top:1.6mm}figcaption b{font-weight:600;margin-right:1mm}.echt{color:#2f6b45}.teken{color:#7c4f14}.shot img{width:100%;border:1px solid #ddd6ca;border-radius:5px;display:block}.two{display:grid;grid-template-columns:1fr 1fr;gap:5mm}
.n{display:inline-block;width:15px;height:15px;border-radius:8px;background:#e5322d;color:#fff;font:700 9px/15px Arial;text-align:center;margin:0 2px;vertical-align:1px}
ol.steps{list-style:none;counter-reset:s;padding:0;margin:0 0 4mm}ol.steps li{counter-increment:s;position:relative;padding:0 0 2.4mm 9mm;break-inside:avoid}ol.steps li:before{content:counter(s);position:absolute;left:0;top:.3mm;width:5.6mm;height:5.6mm;border-radius:3mm;background:#2b2723;color:#fff;font:600 8.5pt/5.6mm Inter;text-align:center}
ul{padding-left:5mm;margin:0 0 4mm}li{margin-bottom:1.2mm}
table{width:100%;border-collapse:collapse;margin:2mm 0 5mm;font-size:9.5pt}tr{break-inside:avoid}th{text-align:left;font-weight:600;border-bottom:1.5px solid #2b2723;padding:1.6mm 3mm 1.6mm 0}td{border-bottom:1px solid #e4dfd5;padding:1.9mm 3mm 1.9mm 0;vertical-align:top}code{font:9pt "DejaVu Sans Mono",monospace;background:#f0ece4;border-radius:3px;padding:.3mm 1.2mm;white-space:nowrap}
.tip{background:#f4f1eb;border-radius:5px;padding:3mm 4mm;margin:3mm 0;break-inside:avoid}.warn{background:#fdeeea}.ok{background:#eaf3ec}
.win{border:1px solid #cfcac2;border-radius:7px;overflow:hidden;background:#f1f1f1;font-size:7.6pt;line-height:1.4}.bar{background:#1a1a1a;color:#fff;display:flex;justify-content:space-between;align-items:center;padding:2mm 3mm}.bar em{background:#333;border-radius:4px;padding:.8mm 20mm;font-style:normal;color:#aaa}.row{display:flex}nav{width:30mm;padding:3mm 2mm;background:#ebebeb;font-weight:500}nav div{padding:1mm 2mm;border-radius:4px}nav .sub{padding-left:5mm;color:#555}nav .on{background:#fff;color:#111;font-weight:600}nav p{margin:2mm 2mm 0;color:#777;font-size:6.8pt}main{flex:1;padding:3mm}main h5{font-size:9.5pt;margin:0 0 2mm}.cols{display:grid;grid-template-columns:1.7fr 1fr;gap:3mm}.card{background:#fff;border-radius:6px;padding:2.4mm;margin-bottom:2.4mm;box-shadow:0 0 0 .3px #bbb;position:relative}.card h6{margin:0 0 1mm;font-size:7.8pt}.card h6:empty{display:none}.fld{margin-bottom:1.6mm}.fld label{display:block;color:#444}.fld label:empty{display:none}.inp{border:1px solid #b5b5b5;border-radius:4px;padding:1mm 1.6mm;background:#fff;min-height:5.4mm}.hl .inp{border:1.6px solid #e5322d}.tall .inp{min-height:34mm}.tall2 .inp{min-height:12mm}.tag{display:inline-block;background:#e8e8e8;border-radius:4px;padding:.3mm 1.4mm;margin:.3mm .8mm .3mm 0}.th{width:100%;height:22mm;object-fit:cover;border-radius:4px;display:block}.th.s{width:22mm;height:17mm}.rad{margin:0 0 .6mm}.rad:before{content:"○ "}.rad.on:before{content:"◉ "}
.stop,.check{list-style:none;padding:0}.stop li,.check li{padding-left:7mm;position:relative;margin-bottom:2mm}.stop li:before{content:"✕";color:#c0392b;position:absolute;left:0;font-weight:700}.check li:before{content:"☐";position:absolute;left:0}.li{border:1px solid #ddd;border-radius:4px;padding:1.2mm 2mm;margin-bottom:1mm;background:#fff}.li u{float:right;color:#555}.add{color:#1a5fb4;font-weight:600}.ed{display:grid;grid-template-columns:1fr 1.2fr 1.2fr;gap:3mm}.ed h6{font-size:8pt;margin:0 0 1.5mm}.vb{background:#f2f0eb;border-radius:4px;display:grid;place-items:center;color:#8a8278}`;
const html=`<!DOCTYPE html><html lang="nl"><head><meta charset="utf-8"><title>Handleiding website Head-Boards</title><style>${css}</style></head><body>
<div class="cover"><img src="img/home.jpg"><small>Head-Boards</small><h1>Zelf je website beheren</h1><p>Projecten, producten, offertes, pagina’s en menu’s: in korte stappen, met voorbeelden uit jullie eigen website.</p><footer>Handleiding bij de livegang · december 2026</footer></div>
<div class="toc"><h1>Inhoud</h1>${chapters.map((c,i)=>`<a href="#h${i+1}"><b>${i+1}</b>${c[0]}</a>`).join('')}</div>
${chapters.map((c,i)=>ch(i+1,c[0],c[1],c[2]).replace('<section class="ch"',`<section id="h${i+1}" class="ch${[2,6].includes(i)?' door':''}"`)).join('\n')}</body></html>`;
fs.writeFileSync('handleiding.html',html);
(async()=>{const b=await chromium.launch();const p=await b.newPage();await p.goto('file://'+path.resolve('handleiding.html'));
await p.pdf({path:'Handleiding-Head-Boards-website.pdf',format:'A4',printBackground:true,preferCSSPageSize:true,outline:true,tagged:true,displayHeaderFooter:true,headerTemplate:'<span></span>',footerTemplate:'<div style="font:8px Arial;color:#8a8278;width:100%;text-align:center">Head-Boards · Zelf je website beheren · <span class="pageNumber"></span></div>'});await b.close()})();
