<template>
  <div>
    <PageHero image="https://goteborg-kraftsportklubb.web.app/img/mark-min.jpg" eyebrow="Sedan 1933" title="Om GKK">
      Göteborg Kraftsportklubb bildades 1933 och har idag omkring 100 medlemmar.
    </PageHero>

    <!-- Intro och kontakt -->
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
      <div class="grid gap-12 lg:grid-cols-5 lg:gap-16">
        <div class="lg:col-span-3">
          <SectionHeading eyebrow="Välkommen" title="En klubb för alla som vill bli starkare" />
          <p class="mt-6 text-lg leading-relaxed text-gray-600">
            Vi har vår egna klubb- och träningslokal hos
            <a
              class="font-medium text-gkk underline decoration-gkk/30 underline-offset-4 transition-colors hover:decoration-gkk"
              href="https://www.friskissvettis.se/goteborg/harfinnsvi/majorna"
              target="_blank"
              >Friskis & Svettis Majorna</a
            >
            i Göteborg. I föreningen finns allt från motionärer till elitaktiva på högsta nivå.
          </p>
          <div class="mt-8 flex items-center gap-4 rounded-2xl bg-gkk/5 p-5 ring-1 ring-gkk/10">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gkk text-white">
              <i class="fa fa-hand-peace-o"></i>
            </div>
            <p class="text-lg font-medium text-gkk">Varmt välkommen att hälsa på och träna ett pass med oss!</p>
          </div>
        </div>

        <div class="lg:col-span-2">
          <div class="rounded-3xl bg-gkk p-6 text-white shadow-xl shadow-gkk/20 sm:p-8">
            <h2 class="text-lg font-bold">Kontaktuppgifter</h2>
            <dl class="mt-6 space-y-5">
              <div v-for="[icon, label, value, href, detail] in contactDetails" :key="icon" class="flex gap-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10">
                  <i :class="`fa ${icon}`"></i>
                </div>
                <div>
                  <dt class="text-xs font-semibold uppercase tracking-wider text-white/60">{{ label }}</dt>
                  <dd class="mt-0.5">
                    <a v-if="href" :href="href" class="hover:underline">{{ value }}</a
                    ><template v-else>{{ value }}</template>
                    <div v-if="detail" class="text-white/70">{{ detail }}</div>
                  </dd>
                </div>
              </div>
            </dl>
          </div>
        </div>
      </div>
    </section>

    <!-- Betalning -->
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
      <SectionHeading eyebrow="Betalning" title="Swish och bankgiro" />
      <div class="mt-8 grid gap-6 md:grid-cols-2">
        <div
          class="flex items-center gap-6 rounded-2xl bg-white p-6 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5 sm:p-8"
        >
          <img
            width="110"
            height="109"
            loading="lazy"
            class="rounded-xl ring-1 ring-gray-900/5"
            alt="QR-kod för Swish"
            src="https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/static%2Fqr.png?alt=media&token=1692752d-65b1-4723-b36e-2f9065ade3d5"
          />
          <div>
            <div class="text-sm font-semibold uppercase tracking-wider text-gray-500">Swish</div>
            <p class="mt-1 text-2xl font-extrabold tracking-tight text-gkk sm:text-3xl">123-581 34 56</p>
            <a
              href="https://app.swish.nu/1/p/sw/?sw=1235813456"
              class="mt-4 inline-flex items-center gap-2 rounded-full bg-gkk px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-gkk-light"
            >
              <i class="fa fa-mobile"></i> Öppna Swish
            </a>
          </div>
        </div>
        <div
          class="flex flex-col justify-center rounded-2xl bg-white p-6 shadow-lg shadow-gkk/5 ring-1 ring-gray-900/5 sm:p-8"
        >
          <div class="text-sm font-semibold uppercase tracking-wider text-gray-500">Bankgiro</div>
          <p class="mt-1 text-2xl font-extrabold tracking-tight text-gkk sm:text-3xl">846-0891</p>
        </div>
      </div>
    </section>

    <!-- Förtroendevalda -->
    <section v-if="board.length" class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
      <SectionHeading eyebrow="Styrelsen" title="Förtroendevalda 2026" />
      <ul role="list" class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-5">
        <li
          v-for="member in board"
          :key="member.id"
          class="group flex flex-col rounded-2xl bg-white p-5 text-center shadow-md shadow-gkk/5 ring-1 ring-gray-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
        >
          <div
            class="mx-auto h-20 w-20 overflow-hidden rounded-full ring-4 ring-gkk/10 transition group-hover:ring-gkk/25 sm:h-24 sm:w-24"
          >
            <img
              v-if="member.photo_url"
              class="h-full w-full object-cover"
              :src="member.photo_url"
              :alt="member.name"
              loading="lazy"
            />
            <div
              v-else
              class="flex h-full w-full items-center justify-center bg-gkk text-xl font-bold text-white sm:text-2xl"
              aria-hidden="true"
            >
              {{ member.initials }}
            </div>
          </div>
          <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ member.name }}</h3>
          <p :class="`mt-1 text-xs font-semibold ${member.role === 'Suppleant' ? 'text-gray-500' : 'text-gkk-light'}`">
            {{ member.role }}
          </p>
          <p v-if="member.areas?.length" class="mt-3 text-xs leading-relaxed text-gray-600">
            {{ member.areas.join(' · ') }}
          </p>
          <a
            v-if="member.email"
            :href="`mailto:${member.email}`"
            class="mt-auto inline-flex items-center justify-center gap-1.5 break-all pt-3 text-xs font-medium text-gkk hover:text-gkk-light"
            :title="member.email"
          >
            <i class="fa fa-envelope" aria-hidden="true"></i>{{ member.email }}
          </a>
        </li>
      </ul>

      <div v-if="contacts.length" class="mt-12 rounded-3xl bg-gkk/5 p-6 ring-1 ring-gkk/10 sm:p-8">
        <h3 class="text-lg font-bold text-gkk">Vem kontaktar jag om …?</h3>
        <p class="mt-1 text-sm text-gray-600">
          Hittar du inte det du söker? Skriv till
          <a
            href="mailto:info@gkk-styrkelyft.se"
            class="font-medium text-gkk underline decoration-gkk/30 underline-offset-4 hover:decoration-gkk"
            >info@gkk-styrkelyft.se</a
          >.
        </p>
        <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
          <div
            v-for="contact in contacts"
            :key="`${contact.area}-${contact.name}`"
            class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-900/5"
          >
            <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ contact.area }}</dt>
            <dd class="mt-1">
              <span class="font-semibold text-gray-900">{{ contact.name }}</span>
              <a
                v-if="contact.email"
                :href="`mailto:${contact.email}`"
                class="block break-all text-sm text-gkk hover:text-gkk-light"
                >{{ contact.email }}</a
              >
            </dd>
          </div>
        </dl>
      </div>
    </section>

    <!-- Historia -->
    <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
      <div class="grid gap-10 lg:grid-cols-3 lg:gap-16">
        <div class="lg:sticky lg:top-28 lg:self-start">
          <SectionHeading eyebrow="Historia" title="Över 90 år av kraftsport" />
          <div class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200">
            <i class="fa fa-info-circle mr-1"></i>
            Denna text är tagen i sin helhet från vår tidigare hemsida. Beslut om den ska ligga kvar och i vilken form
            är inte taget.
          </div>
        </div>

        <div class="prose prose-lg max-w-none text-gray-600 prose-headings:text-gkk lg:col-span-2">
          <p>
            Göteborgs Kraftsportklubb startade 1933 med tyngdlyftning på programmet d.v.s stöt, press och ryck. I slutet
            av 70-talet startade numera framlidne Åke Bohlin upp en styrkelyftssektion d.v.s Knäböjning, Bänkpress och
            Marklyft. Man höll till i Tuve och där fostrades under Åkes hårda drillning många fina lyftare. Stefan
            Nentis var den största stjärnan under 70 och 80-talen med många ädla medaljer på VM, EM, SM. Även numera
            framlidne Zlatko Radojkovic var med i yppersta eliten. Under den här perioden har det passerat många lyftare
            som har hållit god SM-klass. I slutet av 80-talet anslöt sig bl.a Dennis Andersson, Bertil Sundvall och de
            har under 90-talet hållit god SM-klass.Vi får inte glömma den starke dragkamparen Erik Johansson som även
            han hade en del internationella uppdrag med viss framgång.
          </p>

          <p>
            I början av 90-talet anslöt sig så Sveriges bäste lyftare genom tiderna( i skrivande stund )Kenneth Mattsson
            till klubben. Kenneth har tidigare tävlat för andra göteborgsklubbar och även gjort avstickare utanför
            stadsgränsen. Började redan under tidigt 70-tal slipa formen för framtida uppdrag. Började nå lite god
            SM-status i mitten på 70-talet och började lukta lite internationell krutrök under senare halvan av
            70-talet.Även om Kenneth inte tillhörde klubben under 80-talet så lade han säkert lite av grunden till sina
            framgångar tillsammans med bl a Stefan Nentis där man peppade varandra och tränade hårt. Detta ledde till 2
            guldmedaljer i Styrkelyft 82-83.Stefan fick guld 82. Även andra ädla medaljer har erövrats.
          </p>

          <p>
            Under andra halvan av 90-talet lämnade styrkelyften tyngdlyftningsfamiljen och bildade Svenska Styrkelyfts
            förbundet. Inte långt senare startade en ny tävlingsform iform av bänkpress helt bortkopplad från
            styrkelyftens bänk och med egna rekord.Även här har Kenneth varit den stora stjärnan med flera ädla medaljer
            på stora mästerskap.Även Lars Ahlqvist har visat god kapacitet i denna gren och går stadigt framåt genom
            hård och målmedveten träning.Lars har under många år tillhört klubben och har även varit en duktig
            styrkelyftare med SM-deltagande.
          </p>

          <h3 class="text-xl font-bold text-gkk mt-8 mb-4">Klubbens pionjärer</h3>
          <p class="text-sm text-gray-500 italic mb-4">Ur Rolan Jerneryds bok "Hur idrotten kom till stan"</p>

          <p>
            Alltsedan urminnes tider och genom seklerna har alltid styrkan beundrats. I sägen och myt förtäljes om
            kraftprestationer som ofta har övernaturliga inslag. I mitten av 1800-talet fick tyngdlyftningen ökad
            popularitet i Tyskland och Frankrike. År 1860 bildades i Österrike "Erster Wiener Athleten Club". I Sverige
            bildades år 1887 den första specialklubben för tyngdlyftning, Östermalms Atletklubb.
          </p>

          <p>
            I Göteborg började tävlingar i tyngdlyftning på 1880-talet inom de då nybildade idrottsklubbarna. Sålunda
            hade Idrottssällskapet LS stiftats år 1883 och ÖIS 1887, båda atletik på sina program. Vid denna tid
            räknades tyngdlyftning till de fria idrotterna och ÖIS hade från sina första tävlingar år 1888 och under
            många år framåt viktlyftning som en gren vid sina årliga friidrottstävlingar. I programmet kunde förekomma
            "vigtlyftning, sjelfvalda rörelser med vigter från 17-85 kg", "uppkastning av tyngsta vigt" eller "pressning
            av 70 kg kulstång".
          </p>

          <p>
            Vid Svenska Idrottsförbundets första SM-tävlingar i Helsingborg fanns även tyngdlyftning på programmet. Från
            detta första mästerskap 1896 och fram till och med år 1913 ägde tävlingarna rum utan viktklassindelning. I
            viktlyftning, press, segrade vid första SM-tävlingen CL Wikström, Stockholms Atletförening som pressade 70kg
            13 gånger och i uppkastning av tyngsta vikt vann Erik Lindström, Stockholms Allmänna Atletklubb genom att
            stöta 125kg. När mästerskapen 1897 ägde rum i Göteborg blev det Göteborgsplaceringar i prislistan. I
            viktlyftning där Erik Lindström SAK segrade med 12 pressningar belade Albin Tingdahl Göteborgs Atletklubb
            tredje plats med 10 gånger press av 70kg. I uppkastning av tyngsta vikt vann Erik Lindström Stockhols
            Allmänna Atletklubb genom att stöta 125kg.
          </p>

          <p>
            Tyngdlyftning och brottning tillhörde Svenska Idrottsförbundet från dess start 1896 och fram till 1909.
            Detta år bildades Svenska Atletikförbundet som fram till 1920 då Svenska Brottningsförbundet bildades
            administrerade de båda kraftsporterna. Tyngdlyftningen sorterade därefter i två år under det kvarvarande
            Atletikförbundet. Den 26 mars 1922 bildades Svenska Tyngdlyftningsförbundet. Jubileumsåret 1923 fick
            Göteborg i samband med Svenska Idrottsspelen uppleva det största tyngdlyftningsevanemang som dittils ägt rum
            i Sverige. Praktiskt taget hela den dåvarande världseliten var församlad på Cirkus vid dessa tävlingar och
            de följdes med stort intresse av Göteborgspubliken. I fyra av de fem viktklasserna hade segraren en
            världsmästartitel. Estländarna erövrade lagpriset och klassegrarna var följande: Fjädervikt Andreas Stadler
            Österrike, 230kg, lättvikt Alfred Neuland Estland 250kg, mellantungvikt Karl Freiberger Österrike 272,5kg,
            lätt tungvikt Henric Lang Tyskland 265kg, tungvikt Harald Tammer Estland 265kg.
          </p>

          <p>
            Tyngdlyftningen bedrivs vid denna tid i brottarklubbarna ÖIS och GAK som styrketräning för brottarna. Som en
            "vid sidan om" gren nådde man inga mästerskap i en så svårlärd disciplin som tyngdlyftning. Det saknades en
            specialklubb. I början av 30-talet väcktes intresset för tyngdlyftningen åter till liv. Frisksportarrörelsen
            som utvecklats kraftigt vid denna tidpunkt propagerade för olika slag av kraftsporter. Tidningen Frisksport,
            som började utgivas i Göteborg 1932 av Edvin Ahlqvist och Agne Swalander gav impulsen. Ahlqvist och
            Swalander arrangerade även i propagandasyfte kraftsportgalor på Cirkus med brottning, boxning, dragkamp,
            armbrytning och fingerkrok. Även uppvisning i tyngdlyftning förekom. Det var därför en naturlig utveckling
            att de båda kraftsportarrangörerna som låg bakom det sammanträde som ägde rum i februari 1933 på Brobergs
            Sportgymnasium där avsikten var att bilda en tyngdlyftningsklubb.
          </p>

          <p>
            Mötet var talrikt besökt och man beslöt enhälligt att en klubb skulle bildas. Den stiftades strax efter, den
            7 mars 1933 och fick som sin förste ordförande Nils Lidman. Namnet på klubben blev Göteborg Kraftsportklubb.
          </p>

          <p>
            Den första provisoriska träningsplatsen fick man sommaren 1933 inom Vallens område söder om idrottsplatsen.
            Medelst medlemsavgifter och tiggarlistor lyckades klubben på avbetalning anskaffa lyftredskap. Första
            vintern höll man till i ett blåsigt magasin på Oscarsgatan. Klubben startade under synnerligen karga
            förhållanden men en entusiasmen var stor bland medlemmarna.Genom propagandauppvisningar i och utanför
            Göteborg kunde man även tillföra klubbkassan pengar för verksamheten.En av stiftarna som mycket snart kom
            med i klubbstyrelsen var Sven Nilsson (bilden). Han hade redan tidigare med framgång tävlat i brottning för
            ÖIS där han under några år var distriktmästare i tungvikt.Nilsson blev klubbens entusiastiske eldsjäl och
            var under åren 1933-45 sekreterare, kassör och ordförande. Under de första årens DM-tävlingar 1934-37 tog
            han fyra mästerskap och 1936 blev han svensk juniormästare i tungvikt. Men det administriva arbetet tog mer
            och mer överhand för Nilsson både i klubben och på riksplanet. Det gjorde att han fick lämna över
            tävlingslyftningen till den nya generationen som startat med grenen som första idrott och fått lära sig den
            svåra tekniken från grunden.
          </p>

          <p>
            Året efter det att Kraftklubben hade bildats tillkom Mölndals Atletklubb. Detta betydde att man fick
            stimulerande lokalkonkurens. Man kunde nu börja tävla om distiktmästerskapstitlarna. Dessa tävlingar gällde
            i första hand tvåarmsgrenarna, men från 1936-45 fanns även enarmsgrenarna på programmet. Resultaten var väl
            till att börja med inte jämnförbara med den svenska eliten, men man närmade sig steg för steg. Tränare
            utifrån som Svend Olsen Danmark och Olympiamästaren 1936 Joseph Manger Tyskland samt svenska mästare som Ove
            Lövdal Västerås, "Hyresgäst" Andersson Stockholm, Sture Karlsson och Reinhold Pettersson Kalmar, instruerade
            göteborgarna genom åren i den tekniskt svåra tyngdlyftningen. Intresset var stort bland göteborgsatleterna
            och göteborgsrekorden blev allt bättre. Kraftsportklubben kunde snart mönstra ett lag som med framgång mötte
            utombys lyftare.
          </p>

          <p>
            Den första framgången nådde man när Landskrona besegrades i en stadsmatch 1936. Tyngdlyftningsförbundet
            placerade redan 1936 ett junior-SM i Göteborg. Tävlingarna i Ex-huset blev fin propaganda för sporten.
            Klubben fick en svensk mästare genom Sven Nilsson och det kunde ha blivit ytterligare ett mästerskap om inte
            Gunnar Wikström vägt över i fjädervikt.Vid kraftklubbens femårsjubileum 1938 fick man äran att arrangera SM
            i tvåarmslyften.Folkteatern i Lorensbergsparken fick tjänstgöra som arena.Året 1939 blev Göteborg åter
            platsen för junior-SM i tvåarmslyften.Något mästerskap stannade dock inte i Göteborg den hät gången.Erland
            Lövdahl som var favorit ledde efter press och ryck men blev trots detta bara fyra.
          </p>

          <p>
            Ytterligare ett junior-SM fick göteborgarna ta hand om 1946. Den stora livaktigheten inom kraftsporten förde
            med sig allt fler utövare och i slutet av 30-talet var göteborgsklubben Sveriges största.Det nyinstiftade
            tyngdlyftarmärket var en fin propaganda och göteborgarna toppade i flera år listan över mest avlagda prov i
            Sverige.Lovande ungdomar visade snart mästartakter.John Boström var en av de första som började bolla med
            rekorden.Under 30-talet tog han 7 DM i lättvikt och mellanvikt och fram till 1946 höll han göteborgsrekordet
            i lättvikt i press av stång med två armar 80kg (1934) och stöt av stång med två armar 110kg (1937).Boström
            erövrade 1938 ett svenskt junior-SM i lättvikt .I tungvikt dominerade Erland Lövdahl under senare delen av
            30-talet och tog hand om 14 DM-titlar fram till 1949,men under 40-talet fick han jämnbördig konkurrens av
            klubbkamraten Tor Lindberg som fram till 1950 tog 13 titlar.
          </p>

          <p>
            Det var emellertid i de lättare klasserna som GKK upplevde de största framgångarna.Först var det Arne
            Wallander i fjädervikt som satte svenska rekord i enarmsryck 60kg,i enarmsstöt 67,5kg och sammanlagt
            225kg.Även i tvåarmsstöt med 110kg och sammanlagt 270kg satte han svenskt rekord .Han blev svensk
            juniormästare i fjädervikt 1942 med 222,5kg,men något svenskt seniormästerskap lyckades Wallander dock inte
            hemföra trots sina rekord.Arne Östergren som efterträdde Wallander som fjäderviktsmästaren i Göteborg blev
            den som erövrade de första senior-SM-titlarna till Göteborg sedan 1910.Han besegrade svenska eliten i
            bantamvikt och tog 1946 titeln i enarmslyft med 227,5kg. Östergren upprepade segern 1947 då han vann på
            220kg.Samma år tog han även SM-titeln i tvåarmslyft i bantamvikt med resultatet 257,5kg.Roland Helgesson i
            lättvikt var även under senare delen av 40-talet en framstående lyftare som åren 1944-50 lade beslag på 13
            DM-titlar och under 1950 innehade samtliga 8 distriktsrekord i lättvikt.
          </p>

          <p>
            Tyngdlyftningen utvecklade en livlig aktivitet på 40-talet.För att öka konkurrensen på lokalplanet beslöt
            ÖIS att även starta en tyngdlyftningssektion 1945 och lyckades värva över flera av GKK:s bästa lyftare,bland
            dem Arne Wallander.Även Polisens IF tävlade under några år.Tyngdlyftningen blev aldrig den stora
            publiksporten och därför hade kraftsportarna ständiga svårigheter med ekonomin.Kraftsportklubbens problem
            med ständiga byten av träningslokaler ger en bild av detta.Det gällde att få billiga och därmed också
            tillfälliga träningsutrymmen.Från 1933 fram till 1950 hade klubben tolv olika lokaler.Förhoppningen att få
            en egen lokal som kunde disponeras helt efter medlemmarnas varierande önskemål kunde tyvärr aldrig infrias
            under dessa år.Fördelningen av distriktmästerskap under åren 1934-50 var följande:Seniorer GKK 102 titlar,
            MAK 27 titlar och ÖIS (1945-46)8 titlar.Juniorer:GKK 36 titlar,MAK 23 titlar,Polisens IF (1944-47) 3
            titlar,ÖIS (1946) 2 titlar och Friska Viljor (1950) 1 titel.
          </p>

          <h3 class="text-xl font-bold text-gkk mt-8 mb-4">Historia 50- och 60-tal</h3>

          <p>
            Under rubriken "klubbens pionjärer" har vi avverkat tiden från det att Göteborgs Kraftsportklubb startades
            1933 fram till I början av 50-talet. Under rubriken "historia" har vi sammanfattat tiden då styrkelyften
            gjorde entré rejält. Med hjälp av Göran Andersson som har tänkt tillbaka 40- 50 år. Göran själv mycket
            kapabel lyftare under mellantiden alltså efter pionjärerna och styrkelyftarna.Tack! "GKK bildades alltså 7
            april 1933 I stadsdelen Gråberget.Undertecknad försöker minnas och tänker tillbaka på när jag var aktiv
            under tiden 56-66.Från 1956-60 så fanns det 4 tyngdlyftningsklubbar I Göteborgsömrådet.:Mölndals AK,Friska
            Viljor (Hisingen), Kortedala och GKK.Mossebergs AK bildades 1962 av Harry Hertzberg.
          </p>

          <p>Tyngdlyftning utövades nästan alltid I källare under 50-talet:</p>
          <ul class="list-disc ml-6 space-y-1">
            <li>1956: Sjömanskyrkan Stigbergstorget (källare)</li>
            <li>1956-57: Tvättinrättning Dr Westrings gata Guldheden (källare)</li>
            <li>1957-58: Valhallabadet (källare)</li>
            <li>1959-59: Slottsskogsvallen (2 omklädningsrum)</li>
            <li>1959-: Nya Ullevi (källarlokal vid löpargången)</li>
          </ul>

          <p>
            Sommartid bedrevs utomhusträning på Slottskogsvallen, Smittska Udden och Saltholmens nakenbad. I
            tyngdlyftningsklubbarna tränades det press, ryck och stöt. Styrkelyft kom till staniI slutet av 60-talet.
            När GKK 1959 fick en egen fast lokal vid Nya Ullevi så kom också framgångarna. På 60-talet så fanns det
            säkert 40-60 aktiva tyngdlyftningsklubbar i Sverige. (Hur många finns det idag?).
          </p>

          <h4 class="text-lg font-bold text-gkk mt-6 mb-3">GKK:s placeringar i lag-SM under 60-talet</h4>
          <div class="bg-gray-50 rounded-lg p-4 inline-block">
            <ul class="space-y-1 text-gray-700">
              <li><strong>1962:</strong> 3:a</li>
              <li><strong>1963:</strong> 2:a</li>
              <li><strong>1964:</strong> 1:a</li>
              <li><strong>1965:</strong> 1:a</li>
              <li><strong>1966:</strong> 1:a</li>
            </ul>
          </div>
          <p>
            Dessutom svenska rekordhållare I lag. Tyvärr slutade alla lagmedlemmar samtidigt och tyngdlyftningen i GKK
            dog sakta ut. Nytt liv fick GKK när styrkelyften tog fart på 70-talet. Lite historik: 1956-58 så fanns det
            2st små gym I Göteborg, Jordhyttegatan Sandarna ( Stig Hasselgren) 6-8 st.Andra Långgatan ( Harry Hertzberg
            ) 6-8st. I GKK fick några byggare träna på nåder 10st. I Göteborg fanns det max 30st muskelbyggare, hur
            många idag? Första riktiga gymmet öppnades 1959 på Nya Ullevi (Samo Kalon Henry Bergsström). Sven Slobo
            öppnade som nr två ungefär 1960. Lite statistik:1958-59 så knäböjde ingen göteborgare 220kg, i marklyft så
            gjorde ingen 240, ingen bänkpressade 160."
          </p>
        </div>
      </div>
    </section>

    <PhotoGallery />
  </div>
</template>

<script setup>
import PageHero from '@/components/site/PageHero.vue'
import SectionHeading from '@/components/site/SectionHeading.vue'
import PhotoGallery from '@/components/site/PhotoGallery.vue'

defineProps({
  board: { type: Array, required: true },
  // Who to ask about what, one row per area.
  contacts: { type: Array, required: true },
})

const contactDetails = [
  ['fa-map-marker', 'Adress', 'Karl Johansgatan 152', null, '414 51 Göteborg'],
  ['fa-envelope', 'Kontakt', 'info@gkk-styrkelyft.se', 'mailto:info@gkk-styrkelyft.se', null],
  ['fa-building', 'Organisationsnummer', '802456-7672', null, null],
]
</script>
