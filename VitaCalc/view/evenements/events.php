<div class="event-module">
<header class="pagehero">
 <div class="shell">
  <div class="crumb">
   <a href="index.php?page=accueil">
    Accueil
   </a>
   / Événements
  </div>
  <div class="pagehead">
   <div class="headtitle">
    <span class="headicon">
     <?= icon('calendar', 25) ?>
    </span>
    <span>
     <h1 class="page-title">
      Événements
     </h1>
     <p>
      D&eacute;couvrez les activit&eacute;s propos&eacute;es par VitaCalc et r&eacute;servez votre place.
     </p>
    </span>
   </div>
   <div class="hero-actions">
    <?php if (siteClientId() !== null): ?>
     <a class="btn-outline" href="index.php?page=mes-billets">🎟 Mes billets</a>
    <?php endif; ?>
    <a class="btn" href="index.php?page=evenement-inscription">
     ＋ &nbsp;S&rsquo;inscrire &agrave; un &eacute;v&eacute;nement
    </a>
   </div>
  </div>
  <div class="stats" id="eventStats">
  </div>
 </div>
</header>
<div class="shell">
 <div id="eventHero" class="event-hero-host" hidden></div>
 <section class="map-section" id="carte" aria-labelledby="mapHeading">
  <div class="map-intro">
   <span class="eyebrow">ÉVÉNEMENTS PRÈS DE CHEZ VOUS</span>
   <h2 class="section-title" id="mapHeading">Explorez Tunis sur la carte</h2>
   <p>Choisissez une zone pour voir les événements disponibles et leurs informations.</p>
  </div>
  <div class="map-zone-filters" id="mapZoneFilters" aria-label="Filtrer par zone"></div>
  <div class="map-layout">
   <div id="eventMap" class="event-map" role="application" aria-label="Carte interactive des événements à Tunis"></div>
   <aside class="map-sidepanel">
    <h3>Zones avec événements</h3>
    <p id="mapHelp">Cliquez sur un repère ou une zone pour afficher les activités.</p>
    <div id="mapZoneList" class="map-zone-list"></div>
    <div class="map-note">La carte regroupe les événements par zone. Les événements en ligne sont listés séparément.</div>
   </aside>
  </div>
  <div class="map-attribution-note">Carte © OpenStreetMap contributors</div>
 </section>
 <section class="toolbar">
  <div class="toolrow">
   <div class="pills" id="categoryPills">
   </div>
   <div class="toolrow event-search-tools">
    <div class="view-switch" id="viewSwitch" role="group" aria-label="Mode d’affichage">
     <button type="button" class="active" data-view="grid" aria-pressed="true">▦ Grille</button>
     <button type="button" data-view="list" aria-pressed="false">☰ Liste</button>
     <button type="button" data-view="calendar" aria-pressed="false">▤ Calendrier</button>
    </div>
    <label class="search-field">
     <?= icon('search', 18) ?>
     <input id="eventSearch" aria-label="Rechercher un événement" placeholder="Rechercher un événement…" type="search"/>
    </label>
    <button class="button button-secondary" id="filtersButton" type="button">
     <span aria-hidden="true">☷</span> Filtres
    </button>
   </div>
  </div>
  <div class="filterpanel" id="filterPanel">
   <div class="form-field">
    <label for="modeFilter">Format</label>
    <select id="modeFilter">
     <option value="all">
      Tous
     </option>
     <option value="presentiel">
      Pr&eacute;sentiel
     </option>
     <option value="online">
      En ligne
     </option>
    </select>
   </div>
   <div class="form-field">
    <label for="availabilityFilter">Places</label>
    <select id="availabilityFilter">
     <option value="all">
      Toutes
     </option>
     <option value="available">
      Places disponibles
     </option>
     <option value="full">
      Complets
     </option>
    </select>
   </div>
   <div class="form-field">
    <label for="priceFilter">Prix</label>
    <select id="priceFilter">
     <option value="all">
      Tous les tarifs
     </option>
     <option value="free">
      Gratuit
     </option>
     <option value="paid">
      Payant
     </option>
    </select>
   </div>
   <div class="form-field">
    <label for="sortFilter">Trier</label>
    <select id="sortFilter">
     <option value="date">
      Date prochaine
     </option>
     <option value="price">
      Prix croissant
     </option>
     <option value="title">
      Titre A-Z
     </option>
    </select>
   </div>
  </div>
 </section>
 <div class="resultcount" id="resultCount">
 </div>
 <noscript><p class="notice">Activez JavaScript pour afficher le catalogue et ses filtres.</p></noscript>
 <section class="eventgrid" id="eventGrid" aria-live="polite">
  <?php for ($i = 0; $i < 3; $i++): ?>
   <div class="eventcard skeleton" aria-hidden="true"><div class="sk-photo"></div><div class="sk-line"></div><div class="sk-line short"></div><div class="sk-line"></div></div>
  <?php endfor; ?>
 </section>
 <section class="event-calendar" id="eventCalendar" aria-label="Calendrier des événements" hidden></section>
</div>

</div>
