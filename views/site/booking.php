<?php
/** @var callable $setting */
/** @var array $bookingData */
?>
<section class="section booking" id="agenda" aria-labelledby="agenda-title">
  <div class="wrap">
    <header class="section__head">
      <h2 class="section__title" id="agenda-title">Reserva tu hora</h2>
      <p class="section__lead"><?= e($setting('booking_note')) ?></p>
    </header>

    <div class="booking__grid" id="booking">
      <form class="booking__form" id="booking-form" novalidate>
        <ol class="steps">
          <li class="step" id="step-service">
            <h3 class="step__title">Servicio</h3>
            <div class="step__body step__row">
              <div class="field">
                <label for="bk-category">Categoría</label>
                <select id="bk-category"></select>
              </div>
              <div class="field">
                <label for="bk-service">Tratamiento</label>
                <select id="bk-service" name="service_id" required></select>
              </div>
            </div>
          </li>

          <li class="step is-locked" id="step-pro">
            <h3 class="step__title">Profesional</h3>
            <div class="step__body">
              <p class="step__hint">Elige primero el tratamiento.</p>
              <div class="pro-picks" id="bk-pros" role="radiogroup" aria-label="Profesional"></div>
            </div>
          </li>

          <li class="step is-locked" id="step-date">
            <h3 class="step__title">Fecha</h3>
            <div class="step__body">
              <p class="step__hint">Elige primero la profesional.</p>
              <div class="cal" id="bk-cal" hidden>
                <div class="cal__bar">
                  <button class="icon-btn" type="button" id="cal-prev" aria-label="Mes anterior">‹</button>
                  <strong class="cal__month" id="cal-title" aria-live="polite"></strong>
                  <button class="icon-btn" type="button" id="cal-next" aria-label="Mes siguiente">›</button>
                </div>
                <div class="cal__week" aria-hidden="true">
                  <span>L</span><span>M</span><span>M</span><span>J</span><span>V</span><span>S</span><span>D</span>
                </div>
                <div class="cal__days" id="cal-days"></div>
                <p class="slots__empty" id="cal-note" role="status" aria-live="polite"></p>
              </div>
            </div>
          </li>

          <li class="step is-locked" id="step-time">
            <h3 class="step__title">Hora</h3>
            <div class="step__body">
              <p class="step__hint">Elige primero la fecha.</p>
              <div class="slots" id="bk-slots" role="radiogroup" aria-label="Hora disponible"></div>
            </div>
          </li>

          <li class="step is-locked" id="step-data">
            <h3 class="step__title">Tus datos</h3>
            <div class="step__body">
              <p class="step__hint">Elige primero la hora.</p>
              <div class="step__row">
                <div class="field">
                  <label for="bk-name">Nombre</label>
                  <input id="bk-name" name="name" type="text" autocomplete="name" maxlength="80" required>
                </div>
                <div class="field">
                  <label for="bk-phone">Teléfono</label>
                  <input id="bk-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+56 9 1234 5678" required>
                </div>
              </div>
              <div class="field">
                <label for="bk-email">Correo</label>
                <input id="bk-email" name="email" type="email" autocomplete="email" maxlength="150" required>
              </div>
              <div class="field">
                <label for="bk-notes">Observaciones <span class="field__opt">(opcional)</span></label>
                <textarea id="bk-notes" name="notes" rows="3" maxlength="500"></textarea>
              </div>
              <div class="hp" aria-hidden="true">
                <label>No llenar este campo <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
              </div>
              <p class="form-msg" id="bk-msg" role="status" aria-live="polite"></p>
              <button class="btn" type="submit" id="bk-submit">Solicitar esta hora</button>
            </div>
          </li>
        </ol>
      </form>

      <aside class="summary" id="bk-summary" aria-label="Resumen de tu reserva">
        <h3 class="summary__title">Tu reserva</h3>
        <dl class="summary__list">
          <div><dt>Tratamiento</dt><dd id="sum-service">Sin elegir</dd></div>
          <div><dt>Duración</dt><dd id="sum-duration">—</dd></div>
          <div><dt>Valor</dt><dd id="sum-price">—</dd></div>
          <div><dt>Profesional</dt><dd id="sum-pro">Sin elegir</dd></div>
          <div><dt>Día y hora</dt><dd id="sum-when">Sin elegir</dd></div>
        </dl>
      </aside>

      <div class="done" id="bk-done" hidden tabindex="-1">
        <h3 class="done__title">Recibimos tu solicitud</h3>
        <p class="done__text">Quedó como <strong>pendiente</strong> hasta que la confirmemos. Guarda tu código:</p>
        <p class="done__code" id="done-code"></p>
        <p class="done__detail" id="done-detail"></p>
        <div class="done__actions">
          <a class="btn" id="done-wa" href="#" target="_blank" rel="noopener">Avisar por WhatsApp</a>
          <button class="btn btn--ghost" type="button" id="done-again">Hacer otra reserva</button>
        </div>
      </div>
    </div>
  </div>
</section>

<script type="application/json" id="booking-data"><?= json_encode($bookingData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
