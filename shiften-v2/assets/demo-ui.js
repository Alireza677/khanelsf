const STORAGE_KEY = "shiften_saved_articles_v2";
    let savedArticleIds = [];

    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed)) savedArticleIds = [...new Set(parsed.filter(id => ARTICLES_DB.some(a => a.id === id)))];
      }
    } catch (e) {
      savedArticleIds = [];
    }

    function persistBookmarks() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(savedArticleIds));
      } catch (e) {}
      syncBookmarkUI();
    }

    function toggleBookmark(articleId) {
      const idx = savedArticleIds.indexOf(articleId);
      if (idx > -1) {
        savedArticleIds.splice(idx, 1);
      } else {
        savedArticleIds.push(articleId);
      }
      persistBookmarks();
    }

    function syncBookmarkUI() {
      const badge = document.getElementById("savedCountBadge");
      if (badge) badge.textContent = savedArticleIds.length;

      document.querySelectorAll("[data-bookmark]").forEach((btn) => {
        const id = btn.getAttribute("data-bookmark");
        const isSaved = savedArticleIds.includes(id);
        btn.classList.toggle("is-saved", isSaved);
        btn.setAttribute("aria-pressed", isSaved ? "true" : "false");
      });

      renderSavedDrawer();
    }

    /* ==========================================================================
       MEGA MENU & MOBILE DRAWER
       ========================================================================== */
    const megaPanel = document.getElementById("megaMenuPanel");
    const megaContent = document.getElementById("megaMenuContent");
    let activeMegaKey = null;

    function openMegaMenu(key) {
      const data = NAV_TAXONOMY[key];
      if (!data) return;

      if (activeMegaKey === key && megaPanel.classList.contains("is-active")) {
        closeMegaMenu();
        return;
      }

      activeMegaKey = key;
      document.querySelectorAll("[data-mega]").forEach((el) => {
        const open = el.getAttribute("data-mega") === key;
        el.classList.toggle("is-open", open);
        const btn = el.querySelector("button");
        if (btn) btn.setAttribute("aria-expanded", open ? "true" : "false");
      });

      const featured = ARTICLES_DB.find((a) => a.id === data.featuredId) || ARTICLES_DB[0];

      megaContent.innerHTML = `
        <div class="mega-intro">
          <div>
            <span class="kicker" style="margin-bottom:0.4rem;">بخش تخصصی</span>
            <h3>${data.title}</h3>
            <p>${data.description}</p>
          </div>
          <a href="${data.ctaHref}" class="btn btn-primary" onclick="closeMegaMenu()" style="margin-top:1rem;">${data.ctaLabel}</a>
        </div>

        <div class="mega-sublinks">
          ${data.links
            .map(
              (sub) => `
            <a href="#latest-heading" class="mega-sublink" onclick="filterLatestFromNav('${data.title}')">
              <span>${sub}</span>
              <span class="mono" style="font-size:0.75rem; color:var(--ink-muted);">←</span>
            </a>`
            )
            .join("")}
        </div>

        <div class="mega-featured">
          <span class="kicker kicker--cobalt">پرونده برگزیده</span>
          <h4 style="font-size:1.02rem; font-weight:800; line-height:1.45;">
            <button type="button" class="article-link-trigger" onclick="closeMegaMenu(); openArticleModal('${featured.id}')">
              ${featured.title}
            </button>
          </h4>
          <p style="font-size:0.83rem; color:var(--ink-secondary); line-height:1.7;">${featured.summary}</p>
        </div>
      `;

      megaPanel.classList.add("is-active");
    }

    function closeMegaMenu() {
      activeMegaKey = null;
      megaPanel.classList.remove("is-active");
      document.querySelectorAll("[data-mega]").forEach((el) => {
        el.classList.remove("is-open");
        const btn = el.querySelector("button");
        if (btn) btn.setAttribute("aria-expanded", "false");
      });
    }

    function filterLatestFromNav(category) {
      closeMegaMenu();
      closeMobileDrawer();
      setLatestFilter(category);
    }

    function buildMobileDrawer() {
      const container = document.getElementById("mobileDrawerContent");
      const sectionsHtml = Object.entries(NAV_TAXONOMY)
        .map(
          ([key, sec]) => `
        <div class="mobile-acc-item">
          <button type="button" class="mobile-acc-trigger" aria-expanded="false">
            <span>${sec.title}</span>
            <span class="mono">+</span>
          </button>
          <div class="mobile-acc-panel">
            ${sec.links
              .map(
                (sub) => `
              <a href="#latest-heading" onclick="filterLatestFromNav('${sec.title}')" style="font-size:0.9rem; padding:0.4rem 0; color:var(--ink-secondary);">
                ▪ ${sub}
              </a>`
              )
              .join("")}
          </div>
        </div>`
        )
        .join("");

      container.innerHTML = `
        <div style="display:flex; flex-direction:column;">
          <a href="#top" onclick="closeMobileDrawer()" style="padding:0.9rem 0.25rem; font-weight:700; border-bottom:1px solid var(--hairline);">خانه</a>
          ${sectionsHtml}
          <a href="#buying-guides" onclick="closeMobileDrawer()" style="padding:0.9rem 0.25rem; font-weight:700; border-bottom:1px solid var(--hairline);">راهنمای خرید</a>
          <a href="#calculators" onclick="closeMobileDrawer()" style="padding:0.9rem 0.25rem; font-weight:700; border-bottom:1px solid var(--hairline);">ابزارها و محاسبه‌گرها</a>
          <a href="#advertising" onclick="closeMobileDrawer()" style="padding:0.9rem 0.25rem; font-weight:700; color:var(--accent-amber);">همکاری تبلیغاتی</a>
        </div>
      `;

      container.querySelectorAll(".mobile-acc-trigger").forEach((btn) => {
        btn.addEventListener("click", () => {
          const item = btn.parentElement;
          const isOpen = item.classList.toggle("is-open");
          btn.setAttribute("aria-expanded", isOpen ? "true" : "false");
          btn.querySelector(".mono").textContent = isOpen ? "−" : "+";
        });
      });
    }

    function openMobileDrawer() {
      document.getElementById("mobileDrawerBackdrop").classList.add("is-open");
    }
    function closeMobileDrawer() {
      document.getElementById("mobileDrawerBackdrop").classList.remove("is-open");
    }

    /* ==========================================================================
       DECISION-BASED CONTENT DISCOVERY
       ========================================================================== */
    function renderDecisionStage(stageKey) {
      const stage = DECISION_STAGES[stageKey];
      if (!stage) return;

      document.querySelectorAll(".stage-tab").forEach((tab) => {
        const active = tab.getAttribute("data-stage") === stageKey;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-selected", active ? "true" : "false");
      });

      const articles = stage.articleIds
        .map((id) => ARTICLES_DB.find((a) => a.id === id))
        .filter(Boolean);

      const output = document.getElementById("decisionOutputPanel");
      output.innerHTML = `
        <div class="decision-schematic">
          <div>
            <span style="font-size:0.78rem; color:#F59E0B; font-weight:700;">${stage.step}</span>
            <h3 style="font-size:1.1rem; font-weight:800; margin-top:0.35rem; margin-bottom:1rem;">اولویت‌های مهندسی این مرحله</h3>
            <ul style="list-style:none; display:flex; flex-direction:column; gap:0.75rem; font-size:0.86rem;">
              ${stage.checklist
                .map(
                  (item, i) => `
                <li style="display:flex; gap:0.6rem; align-items:flex-start;">
                  <span class="mono" style="color:#F59E0B; font-weight:700;">0${i + 1}</span>
                  <span>${item}</span>
                </li>`
                )
                .join("")}
            </ul>
          </div>
        </div>

        <div class="decision-results">
          ${articles
            .map(
              (art) => `
            <article class="decision-card">
              <div style="display:flex; flex-direction:column; gap:0.6rem;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                  <span class="kicker">${art.category}</span>
                  <button type="button" class="bookmark-btn" data-bookmark="${art.id}" aria-label="ذخیره مقاله">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                  </button>
                </div>
                <h4 style="font-size:1.05rem; font-weight:800; line-height:1.45;">
                  <button type="button" class="article-link-trigger" data-article-id="${art.id}">${art.title}</button>
                </h4>
                <p style="font-size:0.84rem; color:var(--ink-secondary); line-height:1.7;">${art.summary}</p>
              </div>
              <div style="padding-top:0.65rem; border-top:1px solid var(--hairline); font-size:0.78rem; color:var(--ink-muted);">
                ${art.readTime}
              </div>
            </article>`
            )
            .join("")}

          <div class="decision-card decision-card--tool">
            <div style="display:flex; flex-direction:column; gap:0.6rem;">
              <span class="kicker kicker--cobalt">محاسبه‌گر پیشنهادی</span>
              <h4 style="font-size:1.08rem; font-weight:800;">${stage.recommendedTool.title}</h4>
              <p style="font-size:0.84rem; color:var(--ink-secondary); line-height:1.7;">${stage.recommendedTool.desc}</p>
            </div>
            <a href="#calculators" onclick="renderCalculator('${stage.recommendedTool.calcKey}')" class="btn btn-primary" style="width:100%;">
              اجرای محاسبه‌گر
            </a>
          </div>
        </div>
      `;
      syncBookmarkUI();
    }

    /* ==========================================================================
       ENGINEERING CALCULATORS WORKBENCH
       ========================================================================== */
    function formatFaNumber(num) {
      if (!isFinite(num) || isNaN(num)) return "0";
      return Math.round(num).toLocaleString("fa-IR");
    }

    function renderCalculator(calcKey) {
      document.querySelectorAll(".calc-tool-btn").forEach((btn) => {
        const active = btn.getAttribute("data-calc") === calcKey;
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-selected", active ? "true" : "false");
      });

      const wb = document.getElementById("calcWorkbench");

      if (calcKey === "shed-cost") {
        wb.innerHTML = `
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <h3 style="font-size:1.3rem; font-weight:800; color:#FFFFFF;">محاسبه‌گر هزینه ساخت سوله</h3>
            <span style="font-size:0.8rem; color:#94A3B8;">مقادیر و نرخ‌ها بر پایه ورودی شما محاسبه می‌شوند</span>
          </div>

          <div class="calc-form-grid">
            <div class="field-group">
              <label class="field-label" for="shedArea">زیربنای مفید سوله <span class="field-unit">m²</span></label>
              <input type="number" id="shedArea" class="calc-input" value="1000" min="50" step="10" />
            </div>

            <div class="field-group">
              <label class="field-label" for="shedDensity">سرانه وزن اسکلت فلزی <span class="field-unit">kg/m²</span></label>
              <input type="number" id="shedDensity" class="calc-input" value="38" min="15" max="120" step="1" />
            </div>

            <div class="field-group">
              <label class="field-label" for="steelUnitCost">نرخ ساخت و نصب اسکلت فلزی <span class="field-unit">تومان/kg</span></label>
              <input type="number" id="steelUnitCost" class="calc-input" value="65000" min="0" step="1000" />
            </div>

            <div class="field-group">
              <label class="field-label" for="civilUnitCost">نرخ فونداسیون، پوشش سقف و کف‌سازی <span class="field-unit">تومان/m²</span></label>
              <input type="number" id="civilUnitCost" class="calc-input" value="4200000" min="0" step="100000" />
            </div>
          </div>

          <div class="calc-results-panel" id="shedCostOutput"></div>
        `;

        const updateShedCalc = () => {
          const area = Math.max(0, parseFloat(document.getElementById("shedArea").value) || 0);
          const density = Math.max(0, parseFloat(document.getElementById("shedDensity").value) || 0);
          const steelRate = Math.max(0, parseFloat(document.getElementById("steelUnitCost").value) || 0);
          const civilRate = Math.max(0, parseFloat(document.getElementById("civilUnitCost").value) || 0);

          const totalSteelKg = area * density;
          const totalSteelTons = totalSteelKg / 1000;
          const structureCost = totalSteelKg * steelRate;
          const civilCost = area * civilRate;
          const grandTotal = structureCost + civilCost;

          document.getElementById("shedCostOutput").innerHTML = `
            <div class="calc-metrics">
              <div class="metric-box">
                <span class="metric-label">وزن کل فولاد مصرفی</span>
                <span class="metric-value">${totalSteelTons.toLocaleString("fa-IR", { maximumFractionDigits: 2 })} تن</span>
              </div>
              <div class="metric-box">
                <span class="metric-label">هزینه اسکلت فلزی</span>
                <span class="metric-value">${formatFaNumber(structureCost)} تومان</span>
              </div>
              <div class="metric-box">
                <span class="metric-label">برآورد کل (بدون زمین و انشعابات)</span>
                <span class="metric-value">${formatFaNumber(grandTotal)} تومان</span>
              </div>
            </div>
            <div class="formula-box">
              <span class="mono" style="color:#F59E0B;">Total = (Area × Steel_kg_m2 × Steel_Rate) + (Area × Civil_Rate)</span><br/>
              هزینه هر مترمربع تمام‌شده: ${area > 0 ? formatFaNumber(grandTotal / area) : "0"} تومان (نرخ‌های پیش‌فرض صرفاً نمونه هستند)
            </div>
          `;
        };

        ["shedArea", "shedDensity", "steelUnitCost", "civilUnitCost"].forEach((id) => {
          document.getElementById(id).addEventListener("input", updateShedCalc);
        });
        updateShedCalc();
        return;
      }

      if (calcKey === "hall-heating") {
        wb.innerHTML = `
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <h3 style="font-size:1.3rem; font-weight:800; color:#FFFFFF;">محاسبه‌گر ظرفیت گرمایش سالن</h3>
            <span class="mono" style="font-size:0.8rem; color:#F59E0B;">Q = V × ΔT × K</span>
          </div>

          <div class="calc-form-grid">
            <div class="field-group">
              <label class="field-label" for="hallLength">طول سالن <span class="field-unit">m</span></label>
              <input type="number" id="hallLength" class="calc-input" value="40" min="1" />
            </div>
            <div class="field-group">
              <label class="field-label" for="hallWidth">عرض سالن <span class="field-unit">m</span></label>
              <input type="number" id="hallWidth" class="calc-input" value="25" min="1" />
            </div>
            <div class="field-group">
              <label class="field-label" for="hallHeight">ارتفاع مفید <span class="field-unit">m</span></label>
              <input type="number" id="hallHeight" class="calc-input" value="8" min="2" />
            </div>
            <div class="field-group">
              <label class="field-label" for="hallInsulation">ضریب عایق پوسته سوله <span class="field-unit">K</span></label>
              <select id="hallInsulation" class="calc-select">
                <option value="1.2">عایق مطلوب — ساندویچ پانل (K=1.2)</option>
                <option value="1.8" selected>عایق متوسط — ورق و عایق پشم شیشه (K=1.8)</option>
                <option value="2.6">عایق ضعیف — ورق تک‌جداره (K=2.6)</option>
              </select>
            </div>
            <div class="field-group">
              <label class="field-label" for="deltaT">اختلاف دمای مطلوب داخل و بیرون (ΔT) <span class="field-unit">°C</span></label>
              <input type="number" id="deltaT" class="calc-input" value="22" min="5" max="50" />
            </div>
          </div>

          <div class="calc-results-panel" id="heatingCalcOutput"></div>
        `;

        const updateHeatingCalc = () => {
          const l = Math.max(0, parseFloat(document.getElementById("hallLength").value) || 0);
          const w = Math.max(0, parseFloat(document.getElementById("hallWidth").value) || 0);
          const h = Math.max(0, parseFloat(document.getElementById("hallHeight").value) || 0);
          const k = parseFloat(document.getElementById("hallInsulation").value) || 1.8;
          const dt = Math.max(0, parseFloat(document.getElementById("deltaT").value) || 0);

          const volume = l * w * h;
          const kcalPerHour = volume * dt * k;
          const kilowatts = kcalPerHour * 0.001163;

          document.getElementById("heatingCalcOutput").innerHTML = `
            <div class="calc-metrics">
              <div class="metric-box">
                <span class="metric-label">حجم فضای سالن</span>
                <span class="metric-value">${formatFaNumber(volume)} m³</span>
              </div>
              <div class="metric-box">
                <span class="metric-label">ظرفیت حرارتی مورد نیاز</span>
                <span class="metric-value">${formatFaNumber(kcalPerHour)} kcal/h</span>
              </div>
              <div class="metric-box">
                <span class="metric-label">معادل توان حرارتی</span>
                <span class="metric-value">${kilowatts.toLocaleString("fa-IR", { maximumFractionDigits: 1 })} kW</span>
              </div>
            </div>
            <div class="formula-box">
              <span class="mono" style="color:#F59E0B;">Q (kcal/h) = Volume (m³) × ΔT (°C) × K</span>
            </div>
          `;
        };

        ["hallLength", "hallWidth", "hallHeight", "hallInsulation", "deltaT"].forEach((id) => {
          document.getElementById(id).addEventListener("input", updateHeatingCalc);
        });
        updateHeatingCalc();
        return;
      }

      if (calcKey === "steel-weight") {
        wb.innerHTML = `
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <h3 style="font-size:1.3rem; font-weight:800; color:#FFFFFF;">محاسبه‌گر وزن آهن‌آلات</h3>
            <span class="mono" style="font-size:0.8rem; color:#F59E0B;">ρ = 7.85 g/cm³</span>
          </div>

          <div class="calc-form-grid">
            <div class="field-group">
              <label class="field-label" for="plateLength">طول ورق <span class="field-unit">m</span></label>
              <input type="number" id="plateLength" class="calc-input" value="6" min="0.1" step="0.1" />
            </div>
            <div class="field-group">
              <label class="field-label" for="plateWidth">عرض ورق <span class="field-unit">m</span></label>
              <input type="number" id="plateWidth" class="calc-input" value="1.5" min="0.1" step="0.1" />
            </div>
            <div class="field-group">
              <label class="field-label" for="plateThickness">ضخامت ورق <span class="field-unit">mm</span></label>
              <input type="number" id="plateThickness" class="calc-input" value="10" min="0.5" step="0.5" />
            </div>
            <div class="field-group">
              <label class="field-label" for="plateQty">تعداد برگ <span class="field-unit">عدد</span></label>
              <input type="number" id="plateQty" class="calc-input" value="12" min="1" step="1" />
            </div>
          </div>

          <div class="calc-results-panel" id="steelCalcOutput"></div>
        `;

        const updateSteelCalc = () => {
          const l = Math.max(0, parseFloat(document.getElementById("plateLength").value) || 0);
          const w = Math.max(0, parseFloat(document.getElementById("plateWidth").value) || 0);
          const t = Math.max(0, parseFloat(document.getElementById("plateThickness").value) || 0);
          const qty = Math.max(0, parseFloat(document.getElementById("plateQty").value) || 0);

          const singleWeight = l * w * t * 7.85;
          const totalWeight = singleWeight * qty;

          document.getElementById("steelCalcOutput").innerHTML = `
            <div class="calc-metrics">
              <div class="metric-box">
                <span class="metric-label">وزن هر برگ ورق</span>
                <span class="metric-value">${singleWeight.toLocaleString("fa-IR", { maximumFractionDigits: 1 })} کیلوگرم</span>
              </div>
              <div class="metric-box">
                <span class="metric-label">وزن کل (کیلوگرم)</span>
                <span class="metric-value">${formatFaNumber(totalWeight)} kg</span>
              </div>
              <div class="metric-box">
                <span class="metric-label">وزن کل (تن)</span>
                <span class="metric-value">${(totalWeight / 1000).toLocaleString("fa-IR", { maximumFractionDigits: 2 })} تن</span>
              </div>
            </div>
            <div class="formula-box">
              <span class="mono" style="color:#F59E0B;">Weight (kg) = Length(m) × Width(m) × Thickness(mm) × 7.85</span>
            </div>
          `;
        };

        ["plateLength", "plateWidth", "plateThickness", "plateQty"].forEach((id) => {
          document.getElementById(id).addEventListener("input", updateSteelCalc);
        });
        updateSteelCalc();
      }
    }

    /* ==========================================================================
       TECHNICAL COMPARISON MATRIX (DESKTOP TABLE + MOBILE STACKED CARDS)
       ========================================================================== */
    function renderComparisonMatrix(matrixKey) {
      const data = COMPARISON_MATRICES[matrixKey];
      if (!data) return;

      document.querySelectorAll(".comp-tab").forEach((tab) => {
        const active = tab.getAttribute("data-matrix") === matrixKey;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-selected", active ? "true" : "false");
      });

      const out = document.getElementById("matrixOutput");
      out.innerHTML = `
        <div class="matrix-header">
          <h3 style="font-size:1.15rem; font-weight:800;">${data.title}</h3>
          <button type="button" class="btn btn-outline" data-article-id="${data.guideArticleId}">مطالعه راهنمای کامل</button>
        </div>

        <table class="spec-table">
          <thead>
            <tr>
              <th>شاخص ارزیابی</th>
              <th>${data.colA}</th>
              <th>${data.colB}</th>
            </tr>
          </thead>
          <tbody>
            ${data.rows
              .map(
                (r) => `
              <tr>
                <td>${r[0]}</td>
                <td>${r[1]}</td>
                <td>${r[2]}</td>
              </tr>`
              )
              .join("")}
          </tbody>
        </table>

        <div class="mobile-spec-cards">
          ${data.rows
            .map(
              (r) => `
            <div class="mobile-spec-item">
              <div style="font-weight:800; color:var(--accent-amber); font-size:0.86rem;">${r[0]}</div>
              <div style="font-size:0.85rem;"><strong>${data.colA}:</strong> ${r[1]}</div>
              <div style="font-size:0.85rem; border-top:1px solid var(--hairline); padding-top:0.5rem;"><strong>${data.colB}:</strong> ${r[2]}</div>
            </div>`
            )
            .join("")}
        </div>
      `;
    }

    /* ==========================================================================
       LATEST ARTICLES STREAM (INITIAL 5 ITEMS + FUNCTIONAL LOAD MORE)
       ========================================================================== */
    let currentLatestFilter = "all";
    let visibleStreamLimit = 5;

    function setLatestFilter(filter) {
      currentLatestFilter = filter;
      visibleStreamLimit = 5;
      document.querySelectorAll(".filter-pill").forEach((pill) => {
        pill.classList.toggle("is-active", pill.getAttribute("data-filter") === filter);
      });
      renderLatestStream();
    }

    function renderLatestStream() {
      const list = document.getElementById("latestStreamList");
      const loadMoreBtn = document.getElementById("loadMoreBtn");
      const countLabel = document.getElementById("streamCountLabel");

      const filteredItems = ARTICLES_DB.filter((art) => {
        if (currentLatestFilter === "all") return true;
        return art.category === currentLatestFilter;
      });

      const shownItems = filteredItems.slice(0, visibleStreamLimit);

      list.innerHTML = shownItems
        .map(
          (art) => `
        <article class="stream-item">
          <div class="stream-meta-col">
            <span>${art.date}</span>
            <span>${art.readTime}</span>
          </div>

          <div style="display:flex; flex-direction:column; gap:0.35rem;">
            <div>
              ${
                art.sponsored
                  ? `<span class="sponsored-pill">محتوای حمایت‌شده</span>`
                  : `<span class="kicker">${art.category} • ${art.subCategory}</span>`
              }
            </div>
            <h3 style="font-size:1.08rem; font-weight:800; line-height:1.45;">
              <button type="button" class="article-link-trigger" data-article-id="${art.id}">${art.title}</button>
            </h3>
            <p style="font-size:0.85rem; color:var(--ink-secondary);">${art.summary}</p>
          </div>

          <button type="button" class="bookmark-btn" data-bookmark="${art.id}" aria-label="ذخیره مقاله">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
          </button>
        </article>`
        )
        .join("");

      countLabel.textContent = `نمایش ${shownItems.length.toLocaleString("fa-IR")} از ${filteredItems.length.toLocaleString("fa-IR")} مطلب`;

      if (shownItems.length >= filteredItems.length) {
        loadMoreBtn.style.display = "none";
      } else {
        loadMoreBtn.style.display = "inline-flex";
      }

      syncBookmarkUI();
    }

    /* ==========================================================================
       LIVE SEARCH OVERLAY & MODALS
       ========================================================================== */
    function openSearchOverlay() {
      const overlay = document.getElementById("searchOverlay");
      overlay.classList.add("is-open");
      const input = document.getElementById("liveSearchInput");
      input.value = "";
      renderSearchResults("");
      setTimeout(() => input.focus(), 50);
    }

    function renderSearchResults(query) {
      const q = query.trim();
      const box = document.getElementById("liveSearchResults");
      const matches = ARTICLES_DB.filter((art) => {
        if (!q) return true;
        return (
          art.title.includes(q) ||
          art.summary.includes(q) ||
          art.category.includes(q) ||
          art.subCategory.includes(q)
        );
      }).slice(0, 6);

      if (matches.length === 0) {
        const msg = document.createElement('p');
        msg.textContent = `نتیجه‌ای برای «${q}» یافت نشد.`;
        box.replaceChildren(msg);
        return;
      }

      box.innerHTML = matches
        .map(
          (art) => `
        <div style="padding:1rem; border:1px solid var(--hairline); background:#FAF9F5; display:flex; justify-content:space-between; align-items:center; gap:1rem;">
          <div>
            <div style="font-size:0.76rem; color:var(--accent-amber); font-weight:700;">${art.category} — ${art.subCategory}</div>
            <button type="button" class="article-link-trigger" style="font-weight:800; font-size:0.98rem;" onclick="closeModal('searchOverlay'); openArticleModal('${art.id}')">
              ${art.title}
            </button>
          </div>
          <span style="font-size:0.76rem; color:var(--ink-muted); flex-shrink:0;">${art.readTime}</span>
        </div>`
        )
        .join("");
    }

    function openArticleModal(articleId) {
      const art = ARTICLES_DB.find((a) => a.id === articleId);
      if (!art) return;

      document.getElementById("readerFileCode").textContent = `${art.category} • ${art.subCategory}`;
      const isSaved = savedArticleIds.includes(art.id);

      document.getElementById("readerModalBody").innerHTML = `
        <div style="display:flex; flex-direction:column; gap:1.25rem;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            ${
              art.sponsored
                ? `<span class="sponsored-pill">محتوای حمایت‌شده • گزارش تجاری</span>`
                : `<span class="kicker">${art.type}</span>`
            }
            <span style="font-size:0.82rem; color:var(--ink-muted);">${art.date} • زمان مطالعه: ${art.readTime}</span>
          </div>

          <h2 style="font-size:clamp(1.4rem, 2.6vw, 1.95rem); font-weight:900; line-height:1.38;">${art.title}</h2>
          <p style="font-size:1.02rem; font-weight:600; color:var(--ink-secondary); line-height:1.85;">${art.summary}</p>

          <div style="background:var(--bg-paper); border:1px solid var(--hairline-strong); border-right:4px solid var(--accent-amber); padding:1.25rem;">
            <div style="font-weight:800; font-size:0.92rem; margin-bottom:0.55rem;">نکات کلیدی برای تصمیم‌گیرندگان:</div>
            <ul style="padding-right:1.25rem; display:flex; flex-direction:column; gap:0.5rem; font-size:0.9rem; color:var(--ink-secondary);">
              ${art.takeaways.map((t) => `<li>${t}</li>`).join("")}
            </ul>
          </div>

          <div style="display:flex; flex-direction:column; gap:1rem; font-size:0.98rem; line-height:1.9; color:var(--ink-primary);">
            ${art.body.map((p) => `<p>${p}</p>`).join("")}
          </div>

          <div style="padding-top:1.15rem; border-top:1px solid var(--hairline); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
            <button type="button" class="btn ${isSaved ? "btn-amber" : "btn-outline"}" onclick="toggleBookmark('${art.id}'); openArticleModal('${art.id}')">
              ${isSaved ? "ذخیره شده در فهرست مطالعه ✓" : "ذخیره این پرونده برای مطالعه بعدی"}
            </button>
            <button type="button" class="btn btn-primary" onclick="closeModal('readerOverlay')">بازگشت به صفحه اصلی</button>
          </div>
        </div>
      `;

      document.getElementById("readerOverlay").classList.add("is-open");
    }

    function openPolicyModal(key) {
      const doc = POLICY_DOCS[key];
      if (!doc) return;
      document.getElementById("policyModalTitle").textContent = doc.title;
      document.getElementById("policyModalBody").innerHTML = doc.content;
      document.getElementById("policyOverlay").classList.add("is-open");

      const form = document.getElementById("mediaKitForm");
      if (form) {
        form.addEventListener("submit", (e) => {
          e.preventDefault();
          document.getElementById("mediaKitFeedback").textContent =
            "فرم نمایشی است. هیچ درخواستی ثبت یا ارسال نشد.";
        });
      }
    }

    function closeModal(id) {
      document.getElementById(id).classList.remove("is-open");
    }

    function renderSavedDrawer() {
      const box = document.getElementById("savedDrawerContent");
      if (!box) return;

      if (savedArticleIds.length === 0) {
        box.innerHTML = `
          <div style="padding:2rem 1rem; text-align:center; color:var(--ink-muted); border:1px dashed var(--hairline);">
            هنوز مطلبی را ذخیره نکرده‌اید.<br/>
            <span style="font-size:0.82rem;">روی آیکون نشانک کنار هر مقاله کلیک کنید تا در اینجا نگهداری شود.</span>
          </div>
        `;
        return;
      }

      const items = savedArticleIds
        .map((id) => ARTICLES_DB.find((a) => a.id === id))
        .filter(Boolean);

      box.innerHTML = `
        <div style="display:flex; flex-direction:column; gap:0.85rem;">
          ${items
            .map(
              (art) => `
            <div style="padding:1rem; border:1px solid var(--hairline); background:var(--bg-paper); display:flex; flex-direction:column; gap:0.45rem;">
              <span class="kicker">${art.category}</span>
              <button type="button" class="article-link-trigger" style="font-weight:800; font-size:0.95rem;" onclick="closeSavedDrawer(); openArticleModal('${art.id}')">
                ${art.title}
              </button>
              <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.78rem; color:var(--ink-muted); margin-top:0.25rem;">
                <span>${art.readTime}</span>
                <button type="button" style="color:var(--accent-amber); font-weight:700;" onclick="toggleBookmark('${art.id}')">حذف</button>
              </div>
            </div>`
            )
            .join("")}
        </div>
      `;
    }

    function openSavedDrawer() {
      renderSavedDrawer();
      document.getElementById("savedDrawerBackdrop").classList.add("is-open");
    }

    function closeSavedDrawer() {
      document.getElementById("savedDrawerBackdrop").classList.remove("is-open");
    }

    /* ==========================================================================
       INITIALIZATION & EVENT LISTENERS
       ========================================================================== */
    document.addEventListener("DOMContentLoaded", () => {
      renderDecisionStage("build");
      renderCalculator("shed-cost");
      renderComparisonMatrix("shed-types");
      renderLatestStream();
      buildMobileDrawer();
      syncBookmarkUI();

      // Collapse footer accordions automatically on narrow mobile screens
      if (window.innerWidth <= 767) {
        document.querySelectorAll(".footer-details").forEach((d) => d.removeAttribute("open"));
      }

      document.querySelectorAll("[data-mega]").forEach((item) => {
        const key = item.getAttribute("data-mega");
        item.querySelector("button").addEventListener("click", (e) => {
          e.stopPropagation();
          openMegaMenu(key);
        });
      });

      document.addEventListener("click", (e) => {
        if (!e.target.closest("#siteHeader")) {
          closeMegaMenu();
        }
      });

      document.addEventListener("click", (e) => {
        const articleTrigger = e.target.closest("[data-article-id]");
        if (articleTrigger) {
          openArticleModal(articleTrigger.getAttribute("data-article-id"));
          return;
        }

        const bookmarkTrigger = e.target.closest("[data-bookmark]");
        if (bookmarkTrigger) {
          toggleBookmark(bookmarkTrigger.getAttribute("data-bookmark"));
          return;
        }

        const policyTrigger = e.target.closest("[data-policy]");
        if (policyTrigger) {
          openPolicyModal(policyTrigger.getAttribute("data-policy"));
          return;
        }

        const stageTrigger = e.target.closest("[data-stage]");
        if (stageTrigger) {
          renderDecisionStage(stageTrigger.getAttribute("data-stage"));
          return;
        }

        const calcTrigger = e.target.closest("[data-calc]");
        if (calcTrigger) {
          renderCalculator(calcTrigger.getAttribute("data-calc"));
          return;
        }

        const matrixTrigger = e.target.closest("[data-matrix]");
        if (matrixTrigger) {
          renderComparisonMatrix(matrixTrigger.getAttribute("data-matrix"));
          return;
        }

        const filterTrigger = e.target.closest("[data-filter]");
        if (filterTrigger) {
          setLatestFilter(filterTrigger.getAttribute("data-filter"));
          return;
        }

        const closeModalTrigger = e.target.closest("[data-close-modal]");
        if (closeModalTrigger) {
          closeModal(closeModalTrigger.getAttribute("data-close-modal"));
          return;
        }

        if (e.target.classList.contains("overlay-backdrop")) {
          e.target.classList.remove("is-open");
        }
      });

      document.getElementById("loadMoreBtn").addEventListener("click", () => {
        visibleStreamLimit += 5;
        renderLatestStream();
      });

      document.getElementById("openSearchBtn").addEventListener("click", openSearchOverlay);
      document.getElementById("mobileThumbSearchBtn").addEventListener("click", openSearchOverlay);
      document.getElementById("liveSearchInput").addEventListener("input", (e) => {
        renderSearchResults(e.target.value);
      });

      document.getElementById("openSavedBtn").addEventListener("click", openSavedDrawer);
      document.getElementById("closeSavedDrawerBtn").addEventListener("click", closeSavedDrawer);
      document.getElementById("savedDrawerBackdrop").addEventListener("click", (e) => {
        if (e.target.id === "savedDrawerBackdrop") closeSavedDrawer();
      });

      document.getElementById("openMobileMenuBtn").addEventListener("click", openMobileDrawer);
      document.getElementById("closeMobileDrawerBtn").addEventListener("click", closeMobileDrawer);
      document.getElementById("mobileDrawerBackdrop").addEventListener("click", (e) => {
        if (e.target.id === "mobileDrawerBackdrop") closeMobileDrawer();
      });

      document.getElementById("openMediaKitBtn").addEventListener("click", () => {
        openPolicyModal("mediakit");
      });

      document.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
          e.preventDefault();
          openSearchOverlay();
        }
        if (e.key === "Escape") {
          closeMegaMenu();
          closeSavedDrawer();
          closeMobileDrawer();
          document.querySelectorAll(".overlay-backdrop.is-open").forEach((el) => el.classList.remove("is-open"));
        }
      });
    });
