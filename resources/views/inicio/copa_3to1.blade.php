<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e2a47">
  <meta name="description" content="Reglamento de la Copa 3 to 1, copa de split de la Spanish BeyBattle League para Beyblade X.">
  <title>Copa 3 to 1 | Reglamento SBBL</title>
  <style>
    :root {
      color-scheme: dark;
      --page: #252750;
      --panel: #202747;
      --panel-dark: #171d36;
      --masthead: #1e2a47;
      --ink: #f7f8ff;
      --muted: #c3c9e0;
      --edge: #101426;
      --line: #485276;
      --yellow: #ffc107;
      --mint: #50e6d2;
      --display: "Arial Black", "Segoe UI Black", system-ui, sans-serif;
      --heading: "Bahnschrift SemiCondensed", "Arial Narrow", system-ui, sans-serif;
    }

    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      background: radial-gradient(circle, #ffffff13 1.3px, transparent 1.6px) center top / 20px 20px, var(--page);
      color: var(--ink);
      font: 1rem / 1.6 system-ui, sans-serif;
    }
    h1, h2, h3, p { margin: 0; }
    a { color: var(--mint); text-underline-offset: .2em; }
    a:hover { color: var(--yellow); }
    :focus-visible { outline: 3px solid var(--mint); outline-offset: 4px; }
    .wrap { width: min(1120px, calc(100% - 48px)); margin-inline: auto; }
    .masthead { background: var(--masthead); border-bottom: 3px solid var(--yellow); }
    .masthead .wrap, footer .wrap {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: .8rem 1.5rem;
      flex-wrap: wrap;
    }
    .masthead .wrap { min-height: 64px; padding-block: .65rem; }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: .8rem;
      color: var(--ink);
      text-decoration: none;
    }
    .brand-wordmark {
      color: var(--mint);
      font: 900 italic 1.3rem / 1 var(--display);
    }
    .brand-name { font-size: .85rem; font-weight: 700; }
    .masthead-label { color: var(--yellow); font-size: .8rem; font-weight: 800; }

    main { padding-block: clamp(1.5rem, 4vw, 3.25rem) 3.5rem; }
    .hero {
      position: relative;
      isolation: isolate;
      overflow: hidden;
      border: 2px solid var(--edge);
      border-top: 4px solid var(--yellow);
      border-radius: 0 20px 0 20px;
      background: linear-gradient(115deg, #171d36 38%, #28396b 100%);
      box-shadow: 7px 7px 0 var(--edge);
      padding: clamp(1.5rem, 5vw, 3.5rem);
    }
    .hero::before, .hero::after {
      position: absolute;
      z-index: -1;
      content: "";
      transform: skewX(-22deg);
      pointer-events: none;
    }
    .hero::before {
      inset: -12% -18% -15% 66%;
      border: 1px solid #50e6d25e;
      background: repeating-linear-gradient(135deg, transparent 0 9px, #73aaff17 9px 10px);
    }
    .hero::after {
      inset: -12% 4% -15% 76%;
      border-inline: 2px solid #50e6d240;
      background: #50e6d20e;
    }
    .hero-kicker {
      color: var(--mint);
      font-size: .85rem;
      letter-spacing: .11em;
      font-weight: 800;
      text-transform: uppercase;
    }
    h1 {
      margin: .45rem 0 .8rem;
      font: 900 clamp(2.05rem, 7.8vw, 5.4rem) / 1.04 var(--display);
      letter-spacing: -.055em;
      text-transform: uppercase;
    }
    h1 span { color: var(--yellow); white-space: nowrap; }
    .hero p:last-child { max-width: 54ch; color: var(--muted); font-size: clamp(1rem, 2vw, 1.15rem); }

    .contents { display: flex; gap: .75rem; flex-wrap: wrap; margin: 1.65rem 0 2.5rem; }
    .contents a {
      padding: .55rem .95rem;
      border: 1px solid var(--yellow);
      background: var(--panel-dark);
      box-shadow: 3px 3px 0 var(--edge);
      color: var(--yellow);
      text-decoration: none;
      font: 800 .95rem / 1.4 var(--heading);
      transition: color .15s, background-color .15s;
    }
    .contents a:hover { background: var(--yellow); color: var(--edge); }
    .rule-section { scroll-margin-top: 1rem; }
    .rule-section + .rule-section { margin-top: 3rem; }
    .section-title {
      padding-bottom: .65rem;
      margin-bottom: 1.1rem;
      border-bottom: 2px solid var(--yellow);
      font: 900 clamp(1.35rem, 3.6vw, 2rem) / 1.2 var(--heading);
      text-transform: uppercase;
    }
    .section-title span { color: var(--yellow); margin-right: .2em; }
    h3 { font: 800 1.26rem / 1.25 var(--heading); text-transform: uppercase; }

    .steps, .points, .opponents { list-style: none; margin: 0; padding: 0; }
    .steps {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: .85rem;
      margin-bottom: 1.35rem;
    }
    .steps li {
      background: var(--panel-dark);
      border: 1px solid var(--line);
      border-top: 2px solid var(--mint);
      padding: .9rem 1rem;
    }
    .step-number { display: block; color: var(--mint); font: 900 1.35rem / 1 var(--display); margin-bottom: .5rem; }
    .steps strong { display: block; margin-bottom: .25rem; line-height: 1.3; }
    .steps p { color: var(--muted); font-size: .93rem; }

    .rules-grid, .sim-decks { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem; }
    .panel {
      border: 2px solid var(--edge);
      border-radius: 0 13px 0 13px;
      background: var(--panel);
      box-shadow: 5px 5px 0 var(--edge);
      padding: clamp(1rem, 3vw, 1.5rem);
    }
    .panel h3 { margin-bottom: .8rem; }
    .rules { margin: 0; padding-left: 1.2rem; }
    .rules li + li { margin-top: .55rem; }
    .rules li::marker { color: var(--yellow); }
    .note {
      border-left: 3px solid var(--mint);
      background: var(--panel-dark);
      padding: .8rem 1rem;
      color: var(--muted);
      font-size: .93rem;
    }
    .note strong { color: var(--ink); }
    .exception { margin-top: 1rem; }
    .exception strong:first-child { display: block; margin-bottom: .2rem; }
    .history { margin-top: 1.15rem; }
    .history p + p { margin-top: .35rem; }
    .points {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: .65rem;
      margin-top: 1rem;
    }
    .points li {
      display: flex;
      flex-wrap: wrap;
      gap: .2rem .6rem;
      align-items: baseline;
      padding: .55rem .7rem;
      border: 1px solid var(--line);
      background: var(--panel-dark);
      font-size: .88rem;
    }
    .points strong { color: var(--yellow); white-space: nowrap; }

    .table-wrap { margin-bottom: 1.3rem; padding: 0; overflow: hidden; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th, td {
      padding: .75rem clamp(.45rem, 2vw, 1rem);
      text-align: left;
      vertical-align: top;
      overflow-wrap: anywhere;
    }
    th:first-child { width: 25%; }
    thead th { background: var(--panel-dark); border-bottom: 2px solid var(--line); font-family: var(--heading); }
    thead th:last-child { color: var(--yellow); border-bottom-color: var(--yellow); }
    tbody tr + tr { border-top: 1px solid var(--line); }
    tbody tr:nth-child(even) { background: #171d365c; }
    tbody tr:hover { background: #8ba1ff16; }
    tbody td { color: var(--muted); }
    tbody td:last-child strong { color: var(--ink); }

    .simulator > p { color: var(--muted); }
    .sim-decks { margin-top: 1.15rem; }
    .deck-label {
      display: block;
      margin-bottom: .55rem;
      padding: 0;
      color: var(--yellow);
      font: 800 1rem / 1.3 var(--heading);
      text-transform: uppercase;
    }
    .opponents {
      background: var(--panel-dark);
      border: 1px solid var(--line);
      padding: .15rem .9rem;
    }
    .opponents li { padding: .55rem 0; }
    .opponents li + li { border-top: 1px solid var(--line); }
    .opponents small, .choice-label small { display: block; color: var(--muted); font-size: .84rem; }
    fieldset { min-width: 0; padding: 0; margin: 0; border: 0; }
    .choice-label {
      display: flex;
      gap: .75rem;
      align-items: center;
      margin-bottom: .45rem;
      border: 1px solid var(--line);
      padding: .55rem .75rem;
      background: var(--panel-dark);
      cursor: pointer;
    }
    .choice-label:last-child { margin-bottom: 0; }
    .choice-label:hover, .choice-label:has(input:checked) { border-color: var(--mint); background: #233c50; }
    .choice-label input { accent-color: var(--mint); flex: none; width: 1.05rem; height: 1.05rem; margin: 0; }
    .choice-label b { display: block; }
    .sim-result:not(:empty) {
      margin-top: 1rem;
      border-left: 3px solid var(--mint);
      padding: .8rem 1rem;
      color: var(--muted);
      background: var(--panel-dark);
    }
    .sim-result strong { display: block; margin-bottom: .25rem; color: var(--mint); }

    footer {
      padding-block: 1.15rem;
      border-top: 2px solid var(--yellow);
      background: var(--masthead);
      color: var(--muted);
      font-size: .85rem;
    }

    @media (max-width: 760px) {
      .steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .rules-grid, .sim-decks { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 480px) {
      .wrap { width: calc(100% - 32px); }
      .brand-name { font-size: .73rem; }
      .masthead-label { font-size: .73rem; }
      .contents { gap: .55rem; margin-bottom: 1.8rem; }
      .contents a { font-size: .85rem; padding-inline: .65rem; }
      .steps { gap: .6rem; }
      .steps li { padding: .75rem; }
      .steps p { font-size: .87rem; }
      th, td { font-size: .83rem; line-height: 1.45; }
      th:first-child { width: 27%; }
    }
    @media (prefers-reduced-motion: reduce) {
      .contents a { transition: none; }
    }
    @media print {
      :root {
        color-scheme: light;
        --page: #fff;
        --panel: #fff;
        --panel-dark: #f5f6fa;
        --masthead: #fff;
        --ink: #101426;
        --muted: #29384a;
        --line: #a8b2c1;
        --yellow: #805300;
        --mint: #00665c;
      }
      .wrap { width: 100%; }
      main { padding: 1rem 0; }
      .hero { padding: 1rem; background: #fff; }
      .hero::before, .hero::after, .contents { display: none; }
      .panel, .hero { box-shadow: none; }
      .section-title { margin-top: 1rem; break-after: avoid; }
      .steps li, .note, tr, .choice-label { break-inside: avoid; }
    }
  </style>
</head>
<body>
  <header class="masthead">
    <div class="wrap">
      <a class="brand" href="{{ url('/') }}">
        <span class="brand-wordmark" aria-hidden="true">SBBL</span>
        <span class="brand-name">Spanish BeyBattle League</span>
      </a>
      <span class="masthead-label">Beyblade X</span>
    </div>
  </header>

  <main class="wrap">
    <div class="hero">
      <p class="hero-kicker">Reglamento · Copa de split SBBL</p>
      <h1>Copa <span>3 to 1</span></h1>
      <p>Presenta hasta tres Beys, elige uno en secreto y juega con él toda la partida. Gana quien llegue primero a 4 puntos.</p>
    </div>

    <nav class="contents" aria-label="Secciones del reglamento">
      <a href="#oficial">1. Reglamento de la copa</a>
      <a href="#comparativa">2. Comparativa y simulador</a>
    </nav>

    <section id="oficial" class="rule-section" aria-labelledby="rules-title">
      <h2 id="rules-title" class="section-title"><span>1.</span> Reglamento de la copa</h2>

      <ol class="steps" aria-label="Pasos de la partida">
        <li>
          <span class="step-number" aria-hidden="true">01</span>
          <strong>Prepara tu deck</strong>
          <p>Presenta hasta tres Beys sin repetir piezas para el Bey Check.</p>
        </li>
        <li>
          <span class="step-number" aria-hidden="true">02</span>
          <strong>Mostrad los decks</strong>
          <p>Antes de jugar, cada participante muestra al rival todos los Beys de su deck.</p>
        </li>
        <li>
          <span class="step-number" aria-hidden="true">03</span>
          <strong>Elegid en secreto</strong>
          <p>Cada participante elige un solo Bey en secreto. La elección es simultánea.</p>
        </li>
        <li>
          <span class="step-number" aria-hidden="true">04</span>
          <strong>Jugad a 4 puntos</strong>
          <p>Usad los Beys elegidos durante toda la partida hasta que alguien llegue a 4 puntos.</p>
        </li>
      </ol>

      <div class="rules-grid">
        <div class="panel">
          <h3>Construcción del deck</h3>
          <ul class="rules">
            <li><strong>Cantidad.</strong> Presenta de uno a tres Beys en el <em>Deck Case</em>.</li>
            <li><strong>Piezas únicas.</strong> No se pueden repetir piezas entre los Beys del deck, incluidas las auxiliares. Los acabados y colores distintos cuentan como la misma pieza.</li>
            <li><strong>Bey Check.</strong> Una vez superada la revisión, solo se pueden cambiar piezas o combinaciones con autorización expresa del juez.</li>
          </ul>
          <aside class="note exception">
            <strong>Excepción de la Custom Line (CX)</strong>
            Se pueden repetir los <em>Lock Chips</em> de la línea CX. Los chips <em>Valkyrie</em> y <em>Emperor</em> están limitados a una unidad de cada tipo por deck.
          </aside>
        </div>

        <div class="panel">
          <h3>Mecánica y puntuación</h3>
          <p>En la Copa 3 to 1, el Bey elegido se mantiene en todas las batallas de la partida. Gana quien alcance primero 4 puntos.</p>
          <ul class="points" aria-label="Puntuación por tipo de finalización">
            <li><strong>1 punto</strong> Spin Finish</li>
            <li><strong>2 puntos</strong> Over Finish</li>
            <li><strong>2 puntos</strong> Burst Finish</li>
            <li><strong>3 puntos</strong> Xtreme Finish</li>
          </ul>
        </div>
      </div>

      <aside class="note history" aria-label="Origen del formato">
        <p><strong>Origen del formato.</strong> Takara Tomy introdujo el 3to1 en competición en la <em>X-TREME CUP G2 2026 AUTUMN</em>, celebrada el 15 de noviembre de 2026 en Tokio. Allí se jugó a 3to1 hasta decidir el Top 4 y se pasó a 3on3 en semifinales y final.</p>
        <p><a href="https://beyblade.takaratomy.co.jp/beyblade-x/event/g2_2026_autumn.html" target="_blank" rel="noopener">Anuncio de Takara Tomy</a></p>
      </aside>
    </section>

    <section id="comparativa" class="rule-section" aria-labelledby="comparison-title">
      <h2 id="comparison-title" class="section-title"><span>2.</span> Comparativa y simulador</h2>

      <div class="table-wrap panel">
        <table aria-label="Comparativa del 3on3 habitual y la Copa 3 to 1 de la SBBL">
          <thead>
            <tr>
              <th scope="col">Aspecto</th>
              <th scope="col">3on3 habitual</th>
              <th scope="col">Copa 3 to 1</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th scope="row">Deck</th>
              <td>3 Beys obligatorios, sin repetir piezas.</td>
              <td>Hasta 3 Beys, sin repetir piezas salvo la excepción CX.</td>
            </tr>
            <tr>
              <th scope="row">Qué se muestra</th>
              <td>Solo se muestra el Bey de la siguiente batalla. El orden del deck es secreto.</td>
              <td>Ambos muestran <strong>todo su deck</strong> antes de elegir en secreto.</td>
            </tr>
            <tr>
              <th scope="row">Beys en juego</th>
              <td>Se sigue el orden fijado. Si tras tres batallas nadie llega a 4 puntos, se reorganiza el deck.</td>
              <td><strong>Un único Bey</strong> durante toda la partida.</td>
            </tr>
            <tr>
              <th scope="row">Estrategia</th>
              <td>Orden de salida y cobertura del deck.</td>
              <td>Anticipar la elección rival y elegir un Bey para ese cruce.</td>
            </tr>
            <tr>
              <th scope="row">Victoria</th>
              <td>Primero en llegar a 4 puntos.</td>
              <td>Primero en llegar a 4 puntos.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="simulator panel">
        <h3>Simulador de selección</h3>
        <p>Acabas de ver el deck rival. Elige qué Bey usarías para jugar tu partida de Copa 3 to 1 y explora un posible cruce.</p>

        <div class="sim-decks">
          <div>
            <p class="deck-label" id="opponents-label">Deck revelado del rival</p>
            <ul class="opponents" aria-labelledby="opponents-label">
              <li><strong>Wizard Rod 9-60B</strong><small>Resistencia</small></li>
              <li><strong>Phoenix Wing 3-60R</strong><small>Ataque pesado</small></li>
              <li><strong>Cobalt Dragoon 5-60E</strong><small>Giro izquierdo y ecualización</small></li>
            </ul>
          </div>

          <fieldset id="sim-deck">
            <legend class="deck-label">Tu deck · Elige un Bey</legend>
            <label class="choice-label">
              <input type="radio" name="bey" value="aero">
              <span><b>Aero Pegasus 1-60LR</b><small>Ataque explosivo</small></span>
            </label>
            <label class="choice-label">
              <input type="radio" name="bey" value="wolf">
              <span><b>Silver Wolf 9-60FB</b><small>Defensa y contraataque</small></span>
            </label>
            <label class="choice-label">
              <input type="radio" name="bey" value="shark">
              <span><b>Shark Edge 4-55LF</b><small>Ataque bajo</small></span>
            </label>
          </fieldset>
        </div>

        <div id="sim-result" class="sim-result" role="status"></div>
        <noscript><p>Activa JavaScript para ver el análisis de cada elección.</p></noscript>
      </div>
    </section>
  </main>

  <footer>
    <div class="wrap">
      <span>Spanish BeyBattle League · Copa 3 to 1</span>
      <a href="https://sbbl.es/rules">Reglamento general de la SBBL</a>
    </div>
  </footer>

  <script>
    const scenarios = {
      aero: {
        title: 'Aero Pegasus contra Cobalt Dragoon',
        detail: 'El rival podría elegir Cobalt Dragoon para ecualizar el giro con Silver Wolf. Con Aero Pegasus puedes buscar un Over Finish (2 puntos) o un Xtreme Finish (3 puntos) antes de que Dragoon se estabilice.'
      },
      wolf: {
        title: 'Silver Wolf contra Phoenix Wing',
        detail: 'Si el rival elige Phoenix Wing para intentar un KO rápido, el anillo libre de Silver Wolf puede ayudarte a resistir los primeros golpes y buscar un Spin Finish (1 punto).'
      },
      shark: {
        title: 'Shark Edge contra Wizard Rod',
        detail: 'Si esperas que el rival apueste por la resistencia de Wizard Rod, con Shark Edge puedes buscar un golpe bajo al Ratchet para forzar un Burst Finish (2 puntos) o intentar un Xtreme Finish (3 puntos). La elección es más arriesgada si sale Phoenix Wing.'
      }
    };

    const deck = document.getElementById('sim-deck');
    const result = document.getElementById('sim-result');

    function showScenario() {
      const choice = deck.querySelector('input:checked');
      if (!choice) return;

      const scenario = scenarios[choice.value];
      const title = document.createElement('strong');
      title.textContent = scenario.title;
      result.replaceChildren(title, scenario.detail);
    }

    deck.addEventListener('change', showScenario);
    window.addEventListener('pageshow', showScenario);
  </script>
</body>
</html>
