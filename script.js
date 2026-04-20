/* ============================
   BUSGO — MAIN SCRIPT (script.js)
   All pages use this single file.
   ============================ */

// ===================== GLOBAL STATE =====================
const STATE = {
  buses: [],
  filteredBuses: [],
  selectedBus: null,
  searchParams: {},
  selectedSeats: [],
  passengerDetails: [],
  bookingTotal: 0,
  discount: 0,
};

// ===================== BUS DATA =====================
const BUS_DATA = [
  { id: 1, name: "KPN Travels", type: "AC Sleeper", departure: "21:00", arrival: "06:00", duration: "9h", price: 750, rating: 4.5, reviews: 1240, seats: 40, booked: [3,7,12,15,22,28,35], ladies: [5,6], from:"Chennai", to:"Coimbatore", amenities:["WiFi","AC","Charging Port","Blanket","Water Bottle"], boarding:[{point:"Koyambedu Bus Stand",time:"21:00"},{point:"Tambaram",time:"21:45"}], dropping:[{point:"Gandhipuram",time:"05:45"},{point:"Ukkadam",time:"06:00"}] },
  { id: 2, name: "TNSTC Express", type: "Non-AC Sleeper", departure: "22:30", arrival: "07:30", duration: "9h", price: 350, rating: 3.8, reviews: 890, seats: 48, booked: [1,2,8,11,20,31], ladies: [3,4], from:"Chennai", to:"Coimbatore", amenities:["AC","Charging Port"], boarding:[{point:"CMBT",time:"22:30"}], dropping:[{point:"Gandhipuram",time:"07:30"}] },
  { id: 3, name: "SRM Travels", type: "Volvo", departure: "20:00", arrival: "04:30", duration: "8.5h", price: 950, rating: 4.7, reviews: 2100, seats: 36, booked: [2,5,9,14,18,25,30], ladies: [1,2], from:"Chennai", to:"Coimbatore", amenities:["WiFi","AC","Charging Port","Blanket","Pillow","Snacks","Entertainment"], boarding:[{point:"Koyambedu",time:"20:00"},{point:"Guindy",time:"20:30"}], dropping:[{point:"Singanallur",time:"04:15"},{point:"Gandhipuram",time:"04:30"}] },
  { id: 4, name: "Parveen Travels", type: "AC Seater", departure: "07:00", arrival: "13:30", duration: "6.5h", price: 500, rating: 4.2, reviews: 670, seats: 44, booked: [4,8,13,21,27], ladies: [7,8], from:"Chennai", to:"Coimbatore", amenities:["AC","Charging Port","Water Bottle"], boarding:[{point:"CMBT",time:"07:00"}], dropping:[{point:"Gandhipuram",time:"13:30"}] },
  { id: 5, name: "Orange Travels", type: "AC Sleeper", departure: "23:00", arrival: "08:00", duration: "9h", price: 850, rating: 4.6, reviews: 1580, seats: 40, booked: [6,10,16,23,29,34,38], ladies: [9,10], from:"Chennai", to:"Coimbatore", amenities:["WiFi","AC","Charging Port","Blanket","Entertainment"], boarding:[{point:"Koyambedu",time:"23:00"}], dropping:[{point:"Gandhipuram",time:"08:00"}] },
  { id: 6, name: "IntrCity SmartBus", type: "Volvo", departure: "08:30", arrival: "15:00", duration: "6.5h", price: 1100, rating: 4.8, reviews: 3200, seats: 30, booked: [3,7,11,17,22], ladies: [1,2], from:"Chennai", to:"Coimbatore", amenities:["WiFi","AC","Charging Port","Blanket","Pillow","Snacks","Entertainment","Track My Bus"], boarding:[{point:"Chennai Airport",time:"08:30"},{point:"Tambaram",time:"09:00"}], dropping:[{point:"Coimbatore Airport",time:"14:45"},{point:"Gandhipuram",time:"15:00"}] },
  { id: 7, name: "VRL Travels", type: "Non-AC Sleeper", departure: "19:30", arrival: "04:30", duration: "9h", price: 380, rating: 3.5, reviews: 550, seats: 48, booked: [2,6,9,15,28,40], ladies: [5,6], from:"Bangalore", to:"Chennai", amenities:["Charging Port"], boarding:[{point:"Majestic",time:"19:30"}], dropping:[{point:"CMBT",time:"04:30"}] },
  { id: 8, name: "Mandovi Motors", type: "AC Seater", departure: "06:00", arrival: "18:00", duration: "12h", price: 800, rating: 4.1, reviews: 420, seats: 40, booked: [1,5,12,18,24,32], ladies: [3,4], from:"Mumbai", to:"Pune", amenities:["WiFi","AC","Charging Port"], boarding:[{point:"Dadar",time:"06:00"}], dropping:[{point:"Swargate",time:"18:00"}] },
];

const POPULAR_ROUTES = [
  { from:"Chennai", to:"Coimbatore", price:"₹350", freq:"62 buses/day" },
  { from:"Bangalore", to:"Chennai", price:"₹450", freq:"48 buses/day" },
  { from:"Mumbai", to:"Pune", price:"₹220", freq:"30 buses/day" },
  { from:"Delhi", to:"Agra", price:"₹180", freq:"25 buses/day" },
  { from:"Hyderabad", to:"Bangalore", price:"₹550", freq:"35 buses/day" },
  { from:"Coimbatore", to:"Madurai", price:"₹220", freq:"20 buses/day" },
  { from:"Chennai", to:"Bangalore", price:"₹400", freq:"40 buses/day" },
  { from:"Kochi", to:"Trivandrum", price:"₹200", freq:"18 buses/day" },
];

// ===================== UTILITY FUNCTIONS =====================

/**
 * Show a toast notification
 * @param {string} msg - Message text
 * @param {string} type - 'success' | 'error' | 'info'
 */
function showToast(msg, type = "info") {
  const toast = document.getElementById("toast");
  if (!toast) return;
  toast.textContent = msg;
  toast.className = `toast ${type} show`;
  clearTimeout(toast._t);
  toast._t = setTimeout(() => { toast.className = "toast"; }, 3200);
}

/** Toggle password visibility */
function togglePw(inputId, btn) {
  const inp = document.getElementById(inputId);
  if (!inp) return;
  const isHidden = inp.type === "password";
  inp.type = isHidden ? "text" : "password";
  btn.innerHTML = isHidden ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
}

/** Generate random booking ID */
function genBookingId() {
  return "BG-" + Math.random().toString(36).substring(2,8).toUpperCase();
}

/** Format date nicely */
function formatDate(dateStr) {
  if (!dateStr) return "—";
  const d = new Date(dateStr);
  return d.toLocaleDateString("en-IN", { weekday:"short", day:"numeric", month:"short", year:"numeric" });
}

/** Get today's date string (YYYY-MM-DD) */
function todayStr() {
  return new Date().toISOString().split("T")[0];
}

/** Swap two input values */
function swapInputs(idA, idB) {
  const a = document.getElementById(idA), b = document.getElementById(idB);
  if (!a || !b) return;
  [a.value, b.value] = [b.value, a.value];
}

/** Show/hide spinner */
function setSpinner(show) {
  const s = document.getElementById("spinner");
  if (s) s.className = show ? "spinner-overlay active" : "spinner-overlay";
}

// ===================== NAVBAR =====================
function initNavbar() {
  const navbar = document.getElementById("navbar");
  const hamburger = document.getElementById("hamburger");
  const navLinks = document.getElementById("navLinks");
  const darkToggle = document.getElementById("darkToggle");

  // Scroll shadow
  if (navbar) {
    window.addEventListener("scroll", () => {
      navbar.classList.toggle("scrolled", window.scrollY > 20);
    });
  }

  // Hamburger menu
  if (hamburger && navLinks) {
    hamburger.addEventListener("click", () => navLinks.classList.toggle("open"));
  }

  // Dark mode
  const isDark = localStorage.getItem("busgo-dark") === "1";
  if (isDark) document.body.classList.add("dark");
  updateDarkIcon();

  if (darkToggle) {
    darkToggle.addEventListener("click", () => {
      document.body.classList.toggle("dark");
      localStorage.setItem("busgo-dark", document.body.classList.contains("dark") ? "1" : "0");
      updateDarkIcon();
    });
  }
}

function updateDarkIcon() {
  const btn = document.getElementById("darkToggle");
  if (!btn) return;
  const dark = document.body.classList.contains("dark");
  btn.innerHTML = dark ? '<i class="fa-solid fa-sun"></i>' : '<i class="fa-solid fa-moon"></i>';
}

// ===================== HOME PAGE =====================
function initHome() {
  // Set default date
  const heroDate = document.getElementById("heroDate");
  if (heroDate) heroDate.value = todayStr();

  // Animate stats counters
  document.querySelectorAll(".stat-num").forEach(el => {
    const target = parseInt(el.dataset.target);
    let current = 0;
    const step = Math.ceil(target / 60);
    const timer = setInterval(() => {
      current = Math.min(current + step, target);
      el.textContent = current >= 1000000
        ? (current/1000000).toFixed(1)+"M"
        : current >= 1000
        ? (current/1000).toFixed(0)+"K"
        : current;
      if (current >= target) clearInterval(timer);
    }, 30);
  });

  // Popular routes
  renderPopularRoutes("routesGrid", true);
}

function heroSearch() {
  const from = document.getElementById("heroFrom")?.value.trim();
  const to = document.getElementById("heroTo")?.value.trim();
  const date = document.getElementById("heroDate")?.value;
  if (!from) { showToast("Please enter departure city", "error"); return; }
  if (!to) { showToast("Please enter destination city", "error"); return; }
  if (!date) { showToast("Please select travel date", "error"); return; }
  saveSearch(from, to, date);
  setSpinner(true);
  setTimeout(() => { window.location.href = "buses.html"; }, 600);
}

function swapCities() { swapInputs("heroFrom", "heroTo"); }
function swapSearchCities() { swapInputs("searchFrom", "searchTo"); }

function saveSearch(from, to, date, passengers = 1) {
  const params = { from, to, date, passengers };
  localStorage.setItem("busgo-search", JSON.stringify(params));
  STATE.searchParams = params;
}

function getSearch() {
  try {
    const s = localStorage.getItem("busgo-search");
    return s ? JSON.parse(s) : {};
  } catch { return {}; }
}

// ===================== POPULAR ROUTES =====================
function renderPopularRoutes(containerId, homeMode = false) {
  const container = document.getElementById(containerId);
  if (!container) return;
  container.innerHTML = POPULAR_ROUTES.map(r => `
    <div class="route-card" onclick="quickRoute('${r.from}','${r.to}')">
      <div class="route-cities">
        <span>${r.from}</span>
        <i class="fa-solid fa-arrow-right route-arrow"></i>
        <span>${r.to}</span>
      </div>
      <div class="route-info">
        <div class="route-price">From ${r.price}</div>
        <div class="route-freq">${r.freq}</div>
      </div>
    </div>
  `).join("");
}

function quickRoute(from, to) {
  const date = todayStr();
  saveSearch(from, to, date);
  // If on search page, fill inputs
  const sf = document.getElementById("searchFrom");
  const st = document.getElementById("searchTo");
  if (sf) sf.value = from;
  if (st) st.value = to;
  if (!sf) {
    setSpinner(true);
    setTimeout(() => { window.location.href = "buses.html"; }, 500);
  }
}

// ===================== SEARCH PAGE =====================
function initSearch() {
  const params = getSearch();
  const sf = document.getElementById("searchFrom");
  const st = document.getElementById("searchTo");
  const sd = document.getElementById("searchDate");
  if (sf && params.from) sf.value = params.from;
  if (st && params.to) st.value = params.to;
  if (sd) sd.value = params.date || todayStr();
  renderPopularRoutes("routesGrid");
}

function doSearch() {
  const from = document.getElementById("searchFrom")?.value.trim();
  const to = document.getElementById("searchTo")?.value.trim();
  const date = document.getElementById("searchDate")?.value;
  const passengers = document.getElementById("searchPassengers")?.value || 1;
  if (!from) { showToast("Please enter departure city", "error"); return; }
  if (!to) { showToast("Please enter destination city", "error"); return; }
  if (!date) { showToast("Please select travel date", "error"); return; }
  saveSearch(from, to, date, passengers);
  setSpinner(true);
  setTimeout(() => { window.location.href = "buses.html"; }, 600);
}

// ===================== BUS LISTING =====================
function initBusListing() {
  const params = getSearch();
  STATE.searchParams = params;

  // Update title
  const title = document.getElementById("listingTitle");
  const sub = document.getElementById("listingSubtitle");
  if (title && params.from && params.to) {
    title.textContent = `${params.from} → ${params.to}`;
    if (sub) sub.textContent = `${formatDate(params.date)} · ${params.passengers || 1} Passenger(s)`;
  }

  // Filter buses by route (show all if no match)
  STATE.buses = BUS_DATA.filter(b =>
    !params.from || !params.to ||
    (b.from.toLowerCase() === params.from.toLowerCase() &&
     b.to.toLowerCase() === params.to.toLowerCase())
  );
  // If no exact match, show all buses for demo
  if (STATE.buses.length === 0) STATE.buses = BUS_DATA;
  STATE.filteredBuses = [...STATE.buses];

  setTimeout(() => renderBusCards(), 600);
}

function renderBusCards() {
  const container = document.getElementById("busList");
  if (!container) return;
  if (STATE.filteredBuses.length === 0) {
    container.innerHTML = `<div class="no-results"><i class="fa-solid fa-bus-simple"></i><h3>No buses found</h3><p>Try adjusting your filters or search again.</p><a href="search.html" class="btn-primary" style="margin-top:1rem;">Search Again</a></div>`;
    return;
  }
  container.innerHTML = STATE.filteredBuses.map((bus, i) => `
    <div class="bus-card" style="animation-delay:${i*0.07}s" onclick="goToBusDetail(${bus.id})">
      <div class="bus-card-header">
        <div>
          <div class="bus-name">${bus.name}</div>
          <div style="margin-top:0.3rem;color:var(--text-sub);font-size:0.85rem;">${bus.from} → ${bus.to}</div>
        </div>
        <span class="bus-type-badge">${bus.type}</span>
      </div>
      <div class="bus-card-meta">
        <div class="bus-time">
          <div class="bus-time-block">
            <span>${bus.departure}</span>
            <small>${bus.from}</small>
          </div>
          <div class="bus-duration">
            <div class="duration-line"></div>
            <span>${bus.duration}</span>
          </div>
          <div class="bus-time-block">
            <span>${bus.arrival}</span>
            <small>${bus.to}</small>
          </div>
        </div>
        <div class="bus-rating"><i class="fa-solid fa-star"></i> ${bus.rating} <span style="color:var(--text-sub);font-weight:400;">(${bus.reviews})</span></div>
        <div class="bus-seats"><span>${bus.seats - bus.booked.length}</span> seats left</div>
      </div>
      <div class="bus-card-footer">
        <div class="bus-price">₹${bus.price} <small>per seat</small></div>
        <div class="bus-card-actions">
          <button class="btn-outline" onclick="event.stopPropagation(); goToBusDetail(${bus.id})">View Details</button>
          <button class="btn-primary" onclick="event.stopPropagation(); goToSeats(${bus.id})">Select Seats</button>
        </div>
      </div>
    </div>
  `).join("");
}

function applyFilters() {
  const selectedTypes = [...document.querySelectorAll(".filter-type:checked")].map(c => c.value);
  const selectedTimes = [...document.querySelectorAll(".filter-time:checked")].map(c => c.value);
  const maxPrice = parseInt(document.getElementById("priceFilter")?.value || 2000);
  const minRating = parseFloat(document.getElementById("ratingFilter")?.value || 0);

  STATE.filteredBuses = STATE.buses.filter(bus => {
    if (selectedTypes.length && !selectedTypes.includes(bus.type)) return false;
    if (bus.price > maxPrice) return false;
    if (bus.rating < minRating) return false;
    if (selectedTimes.length) {
      const hour = parseInt(bus.departure.split(":")[0]);
      const inMorning = hour >= 6 && hour < 12;
      const inAfternoon = hour >= 12 && hour < 18;
      const inNight = hour >= 18;
      const match = (selectedTimes.includes("morning") && inMorning) ||
                    (selectedTimes.includes("afternoon") && inAfternoon) ||
                    (selectedTimes.includes("night") && inNight);
      if (!match) return false;
    }
    return true;
  });
  renderBusCards();
}

function clearFilters() {
  document.querySelectorAll(".filter-type, .filter-time").forEach(c => c.checked = false);
  const pf = document.getElementById("priceFilter");
  if (pf) { pf.value = 2000; document.getElementById("priceVal").textContent = "2000"; }
  const rf = document.getElementById("ratingFilter");
  if (rf) rf.value = 0;
  STATE.filteredBuses = [...STATE.buses];
  renderBusCards();
}

function goToBusDetail(id) {
  localStorage.setItem("busgo-bus-id", id);
  window.location.href = "bus-details.html";
}

function goToSeats(id) {
  localStorage.setItem("busgo-bus-id", id);
  window.location.href = "seats.html";
}

// ===================== BUS DETAILS PAGE =====================
function initBusDetail() {
  const busId = parseInt(localStorage.getItem("busgo-bus-id"));
  const bus = BUS_DATA.find(b => b.id === busId) || BUS_DATA[0];
  STATE.selectedBus = bus;

  const container = document.getElementById("busDetailContent");
  if (!container) return;

  const params = getSearch();
  const amenityIcons = {
    "WiFi": "fa-wifi", "AC": "fa-snowflake", "Charging Port": "fa-plug",
    "Blanket": "fa-bed", "Pillow": "fa-bed", "Snacks": "fa-utensils",
    "Entertainment": "fa-tv", "Water Bottle": "fa-bottle-water",
    "Track My Bus": "fa-location-dot"
  };

  container.innerHTML = `
    <div class="bus-detail-card">
      <div class="bus-detail-hero">
        <span class="detail-badge">${bus.type}</span>
        <h2>${bus.name}</h2>
        <div style="display:flex;align-items:center;gap:0.75rem;margin-top:0.5rem;">
          <span style="color:#ffd700;"><i class="fa-solid fa-star"></i> ${bus.rating}</span>
          <span style="opacity:0.7;">(${bus.reviews} reviews)</span>
        </div>
        <div class="detail-route-bar">
          <div class="detail-time-block">
            <span>${bus.departure}</span>
            <small>${bus.from}</small>
          </div>
          <div class="detail-duration">
            <div class="detail-dur-line"></div>
            <span>${bus.duration}</span>
          </div>
          <div class="detail-time-block" style="text-align:right;">
            <span>${bus.arrival}</span>
            <small>${bus.to}</small>
          </div>
        </div>
      </div>
      <div class="bus-detail-body">
        <div class="detail-grid">
          <div class="detail-stat"><i class="fa-solid fa-couch"></i><span>${bus.seats - bus.booked.length}</span><small>Seats Available</small></div>
          <div class="detail-stat"><i class="fa-regular fa-clock"></i><span>${bus.duration}</span><small>Journey Time</small></div>
          <div class="detail-stat"><i class="fa-solid fa-indian-rupee-sign"></i><span>₹${bus.price}</span><small>Per Seat</small></div>
          <div class="detail-stat"><i class="fa-solid fa-star" style="color:#ffd700;"></i><span>${bus.rating}/5</span><small>Rating</small></div>
        </div>
        <div class="amenities-section">
          <h3>Amenities</h3>
          <div class="amenities-grid">
            ${bus.amenities.map(a => `<span class="amenity-chip"><i class="fa-solid ${amenityIcons[a]||'fa-check'}"></i> ${a}</span>`).join("")}
          </div>
        </div>
        <div class="boarding-section">
          <h3>Boarding Points</h3>
          <div class="boarding-points">
            ${bus.boarding.map(b => `
              <div class="boarding-point">
                <i class="fa-solid fa-location-dot"></i>
                <div><span>${b.point}</span><small>${b.time}</small></div>
              </div>
            `).join("")}
          </div>
        </div>
        <div class="boarding-section" style="margin-top:1.5rem;">
          <h3>Dropping Points</h3>
          <div class="boarding-points">
            ${bus.dropping.map(d => `
              <div class="boarding-point">
                <i class="fa-solid fa-flag-checkered"></i>
                <div><span>${d.point}</span><small>${d.time}</small></div>
              </div>
            `).join("")}
          </div>
        </div>
      </div>
      <div class="detail-book-bar">
        <div>
          <div class="detail-price">₹${bus.price} <small>per seat</small></div>
          <div style="color:var(--text-sub);font-size:0.85rem;">${formatDate(params.date)}</div>
        </div>
        <button class="btn-primary" onclick="goToSeats(${bus.id})"><i class="fa-solid fa-couch"></i> Select Seats</button>
      </div>
    </div>
  `;
}

// ===================== SEAT SELECTION =====================
function initSeats() {
  const busId = parseInt(localStorage.getItem("busgo-bus-id"));
  const bus = BUS_DATA.find(b => b.id === busId) || BUS_DATA[0];
  STATE.selectedBus = bus;
  STATE.selectedSeats = [];

  const params = getSearch();
  const info = document.getElementById("seatBusInfo");
  if (info) {
    info.innerHTML = `
      <span><i class="fa-solid fa-bus"></i> <strong>${bus.name}</strong></span>
      <span><i class="fa-solid fa-route"></i> <strong>${bus.from} → ${bus.to}</strong></span>
      <span><i class="fa-regular fa-clock"></i> <strong>${bus.departure} → ${bus.arrival}</strong></span>
      <span><i class="fa-regular fa-calendar"></i> <strong>${formatDate(params.date)}</strong></span>
    `;
  }

  const summaryRoute = document.getElementById("summaryRoute");
  if (summaryRoute) summaryRoute.textContent = `${bus.from} → ${bus.to}`;

  document.getElementById("farePerSeat").textContent = `₹${bus.price}`;
  renderSeatMap(bus);
}

function renderSeatMap(bus) {
  const grid = document.getElementById("seatMap");
  if (!grid) return;

  // 10 rows × 4 seats + aisle (seats 1-40)
  const ROWS = 10;
  let seatNum = 1;
  let html = "";

  for (let row = 1; row <= ROWS; row++) {
    html += `<div class="seat-row">
      <span class="seat-row-label">${row}</span>`;
    // Left side (A, B)
    for (let col = 0; col < 2; col++) {
      const n = seatNum++;
      const cls = getSeatClass(n, bus);
      html += `<button class="seat ${cls}" id="seat-${n}" onclick="toggleSeat(${n}, ${bus.id})" title="Seat ${n}">${n}</button>`;
    }
    // Aisle
    html += `<div class="aisle"></div>`;
    // Right side (C, D)
    for (let col = 0; col < 2; col++) {
      const n = seatNum++;
      const cls = getSeatClass(n, bus);
      html += `<button class="seat ${cls}" id="seat-${n}" onclick="toggleSeat(${n}, ${bus.id})" title="Seat ${n}">${n}</button>`;
    }
    html += `</div>`;
  }
  grid.innerHTML = html;
}

function getSeatClass(n, bus) {
  if (bus.booked.includes(n)) return "booked";
  if (bus.ladies.includes(n)) return "ladies";
  return "available";
}

function toggleSeat(n, busId) {
  const bus = BUS_DATA.find(b => b.id === busId);
  const btn = document.getElementById(`seat-${n}`);
  if (!btn || bus.booked.includes(n)) return;

  if (STATE.selectedSeats.includes(n)) {
    STATE.selectedSeats = STATE.selectedSeats.filter(s => s !== n);
    btn.classList.remove("selected");
    btn.classList.add(bus.ladies.includes(n) ? "ladies" : "available");
  } else {
    if (STATE.selectedSeats.length >= 6) {
      showToast("Maximum 6 seats per booking", "error");
      return;
    }
    STATE.selectedSeats.push(n);
    btn.className = "seat selected";
  }
  updateSeatSummary(bus);
}

function updateSeatSummary(bus) {
  const count = STATE.selectedSeats.length;
  const total = count * bus.price;
  STATE.bookingTotal = total;

  document.getElementById("selectedSeatsDisplay").textContent = count ? STATE.selectedSeats.sort((a,b)=>a-b).join(", ") : "None";
  document.getElementById("seatCount").textContent = count;
  document.getElementById("totalFare").textContent = `₹${total}`;
}

function proceedToPassenger() {
  if (STATE.selectedSeats.length === 0) {
    showToast("Please select at least one seat", "error");
    return;
  }
  localStorage.setItem("busgo-seats", JSON.stringify(STATE.selectedSeats));
  localStorage.setItem("busgo-total", STATE.bookingTotal);
  window.location.href = "passenger.html";
}

// ===================== PASSENGER DETAILS =====================
function initPassenger() {
  const busId = parseInt(localStorage.getItem("busgo-bus-id"));
  const bus = BUS_DATA.find(b => b.id === busId) || BUS_DATA[0];
  const seats = JSON.parse(localStorage.getItem("busgo-seats") || "[]");
  const total = parseInt(localStorage.getItem("busgo-total") || 0);
  STATE.selectedBus = bus;
  STATE.selectedSeats = seats;
  STATE.bookingTotal = total;
  STATE.discount = 0;

  const params = getSearch();
  const formsEl = document.getElementById("passengerForms");
  if (!formsEl) return;

  // Render one form per seat
  formsEl.innerHTML = seats.map((seat, i) => `
    <div class="passenger-form-card">
      <h4><i class="fa-solid fa-user"></i> Passenger ${i+1} — Seat ${seat}</h4>
      <div class="form-group">
        <label>Full Name *</label>
        <div class="input-icon">
          <i class="fa-solid fa-user"></i>
          <input type="text" id="pName${i}" placeholder="Enter full name"/>
        </div>
        <span class="error-msg" id="pNameErr${i}"></span>
      </div>
      <div class="form-row-2">
        <div class="form-group">
          <label>Age *</label>
          <input type="number" id="pAge${i}" placeholder="Age" min="1" max="120"/>
          <span class="error-msg" id="pAgeErr${i}"></span>
        </div>
        <div class="form-group">
          <label>Gender *</label>
          <div class="gender-group">
            <div class="gender-option"><input type="radio" name="gender${i}" id="gM${i}" value="Male"/><label for="gM${i}">Male</label></div>
            <div class="gender-option"><input type="radio" name="gender${i}" id="gF${i}" value="Female"/><label for="gF${i}">Female</label></div>
            <div class="gender-option"><input type="radio" name="gender${i}" id="gO${i}" value="Other"/><label for="gO${i}">Other</label></div>
          </div>
          <span class="error-msg" id="pGenderErr${i}"></span>
        </div>
      </div>
      ${i === 0 ? `
      <div class="form-row-2">
        <div class="form-group">
          <label>Phone Number *</label>
          <div class="input-icon">
            <i class="fa-solid fa-phone"></i>
            <input type="tel" id="pPhone${i}" placeholder="10-digit number"/>
          </div>
          <span class="error-msg" id="pPhoneErr${i}"></span>
        </div>
        <div class="form-group">
          <label>Email *</label>
          <div class="input-icon">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" id="pEmail${i}" placeholder="your@email.com"/>
          </div>
          <span class="error-msg" id="pEmailErr${i}"></span>
        </div>
      </div>` : ""}
    </div>
  `).join("");

  // Summary
  const summaryEl = document.getElementById("passengerSummaryContent");
  if (summaryEl) {
    summaryEl.innerHTML = `
      <div class="summary-row"><span>Route:</span><span>${bus.from} → ${bus.to}</span></div>
      <div class="summary-row"><span>Date:</span><span>${formatDate(params.date)}</span></div>
      <div class="summary-row"><span>Bus:</span><span>${bus.name}</span></div>
      <div class="summary-row"><span>Seats:</span><span>${seats.join(", ")}</span></div>
      <div class="summary-row"><span>Fare × ${seats.length}:</span><span>₹${total}</span></div>
    `;
  }
  document.getElementById("passengerTotal").textContent = `₹${total}`;
}

function applyPromo() {
  const code = document.getElementById("promoCode")?.value.trim().toUpperCase();
  const msgEl = document.getElementById("promoMsg");
  const promos = { "BUSGO10": 10, "TRAVEL20": 20, "FIRST50": 50 };
  if (promos[code]) {
    const disc = Math.floor(STATE.bookingTotal * promos[code] / 100);
    STATE.discount = disc;
    const newTotal = STATE.bookingTotal - disc;
    if (msgEl) msgEl.textContent = `✓ ${promos[code]}% off applied! Saved ₹${disc}`;
    document.getElementById("passengerTotal").textContent = `₹${newTotal}`;
    localStorage.setItem("busgo-total", newTotal);
    showToast(`Promo applied! You saved ₹${disc}`, "success");
  } else {
    if (msgEl) msgEl.textContent = "";
    showToast("Invalid promo code", "error");
  }
}

function proceedToPayment() {
  const seats = STATE.selectedSeats;
  let valid = true;

  seats.forEach((seat, i) => {
    const name = document.getElementById(`pName${i}`)?.value.trim();
    const age = document.getElementById(`pAge${i}`)?.value;
    const gender = document.querySelector(`input[name="gender${i}"]:checked`)?.value;

    if (!name) { setErr(`pNameErr${i}`, "Name is required"); valid = false; }
    else clearErr(`pNameErr${i}`);
    if (!age || age < 1 || age > 120) { setErr(`pAgeErr${i}`, "Valid age required"); valid = false; }
    else clearErr(`pAgeErr${i}`);
    if (!gender) { setErr(`pGenderErr${i}`, "Select gender"); valid = false; }
    else clearErr(`pGenderErr${i}`);

    if (i === 0) {
      const phone = document.getElementById(`pPhone${i}`)?.value.trim();
      const email = document.getElementById(`pEmail${i}`)?.value.trim();
      if (!phone || !/^\d{10}$/.test(phone)) { setErr(`pPhoneErr${i}`, "Valid 10-digit number required"); valid = false; }
      else clearErr(`pPhoneErr${i}`);
      if (!email || !email.includes("@")) { setErr(`pEmailErr${i}`, "Valid email required"); valid = false; }
      else clearErr(`pEmailErr${i}`);
    }

    STATE.passengerDetails[i] = {
      name: name || "",
      age: age || "",
      gender: gender || "",
      phone: i === 0 ? document.getElementById(`pPhone${i}`)?.value.trim() : "",
      email: i === 0 ? document.getElementById(`pEmail${i}`)?.value.trim() : "",
      seat
    };
  });

  if (!valid) { showToast("Please fill in all required fields", "error"); return; }
  localStorage.setItem("busgo-passengers", JSON.stringify(STATE.passengerDetails));
  window.location.href = "payment.html";
}

// ===================== PAYMENT PAGE =====================

/** Currently active payment tab */
let activePayTab = "card";

function initPayment() {
  const total      = parseInt(localStorage.getItem("busgo-total") || 0);
  const busId      = parseInt(localStorage.getItem("busgo-bus-id"));
  const bus        = BUS_DATA.find(b => b.id === busId) || BUS_DATA[0];
  const seats      = JSON.parse(localStorage.getItem("busgo-seats")      || "[]");
  const passengers = JSON.parse(localStorage.getItem("busgo-passengers") || "[]");
  const params     = getSearch();

  // Set pay button amount
  const payBtn = document.getElementById("payBtnAmount");
  if (payBtn) payBtn.textContent = `₹${total}`;
  const payTotal = document.getElementById("payTotal");
  if (payTotal) payTotal.textContent = `₹${total}`;

  // Populate order summary
  const summaryEl = document.getElementById("paymentSummaryContent");
  if (summaryEl) {
    summaryEl.innerHTML = `
      <div class="os-route-pill">
        <i class="fa-solid fa-location-dot"></i> ${bus.from}
        <span class="os-arrow">→</span>
        <i class="fa-solid fa-flag-checkered"></i> ${bus.to}
      </div>
      <div class="summary-row"><span><i class="fa-regular fa-calendar"></i> Date</span><span>${formatDate(params.date)}</span></div>
      <div class="summary-row"><span><i class="fa-solid fa-bus"></i> Bus</span><span>${bus.name}</span></div>
      <div class="summary-row"><span><i class="fa-regular fa-clock"></i> Departure</span><span>${bus.departure}</span></div>
      <div class="summary-row"><span><i class="fa-solid fa-couch"></i> Seats</span><span>${seats.join(", ")}</span></div>
      <div class="summary-row"><span><i class="fa-solid fa-users"></i> Passengers</span><span>${passengers.length}</span></div>
      <div class="summary-row"><span><i class="fa-solid fa-tag"></i> Fare × ${seats.length}</span><span>₹${total}</span></div>
    `;
  }
}

/** Switch between Card / UPI / Net Banking / Wallet tabs */
function switchPayTab(tab, btn) {
  activePayTab = tab;
  document.querySelectorAll(".pay-tab").forEach(t => t.classList.remove("active"));
  document.querySelectorAll(".pay-panel").forEach(p => p.classList.remove("active"));
  btn.classList.add("active");
  document.getElementById(`tab-${tab}`).classList.add("active");
  // Clear all errors on tab switch
  ["cardNumberErr","cardNameErr","cardExpiryErr","cardCVVErr",
   "upiSelectionErr","upiIdErr","bankErr","walletErr"].forEach(clearErr);
}

/* ─── Live formatting ─── */

function formatCard(input) {
  let v = input.value.replace(/\D/g, "").substring(0, 16);
  v = v.replace(/(.{4})/g, "$1 ").trim();
  input.value = v;
  const display = document.getElementById("cardNumDisplay");
  if (display) {
    const padded = (v.replace(/\s/g,"") + "................").substring(0,16);
    display.innerHTML = [0,4,8,12].map(i => padded.substring(i,i+4).replace(/\./g,"•")).join(" &nbsp;");
  }
}

function formatExpiry(input) {
  let v = input.value.replace(/\D/g, "").substring(0, 4);
  if (v.length >= 3) v = v.substring(0,2) + "/" + v.substring(2);
  input.value = v;
  const display = document.getElementById("cardExpDisplay");
  if (display) display.textContent = v || "MM/YY";
}

/* ─── Real-time validation helpers ─── */

/** Sets input border green (valid) or red (invalid) */
function setFieldState(inputId, isValid, errId, msg) {
  const inp = document.getElementById(inputId);
  if (inp) {
    inp.style.borderColor = isValid ? "var(--accent)" : "var(--danger)";
    inp.style.boxShadow   = isValid
      ? "0 0 0 3px rgba(0,210,160,0.15)"
      : "0 0 0 3px rgba(255,59,48,0.15)";
  }
  if (isValid) clearErr(errId);
  else setErr(errId, msg);
}

function liveValidateCard() {
  const v = document.getElementById("cardNumber").value.replace(/\s/g,"");
  setFieldState("cardNumber", v.length === 16, "cardNumberErr", "Card number must be exactly 16 digits");
}
function liveValidateCardName() {
  const v = document.getElementById("cardName").value.trim();
  const ok = /^[A-Za-z\s]{2,}$/.test(v);
  setFieldState("cardName", ok, "cardNameErr", "Enter valid name (letters only, min 2 chars)");
}
function liveValidateExpiry() {
  const v = document.getElementById("cardExpiry").value;
  const match = /^(\d{2})\/(\d{2})$/.exec(v);
  if (!match) { setFieldState("cardExpiry", false, "cardExpiryErr", "Enter expiry in MM/YY format"); return; }
  const month = parseInt(match[1]), year = parseInt("20" + match[2]);
  const now = new Date();
  const expDate = new Date(year, month - 1, 1);
  const firstOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
  const ok = month >= 1 && month <= 12 && expDate >= firstOfMonth;
  setFieldState("cardExpiry", ok, "cardExpiryErr", ok ? "" : "Card has expired or invalid month");
}
function liveValidateCVV() {
  const v = document.getElementById("cardCVV").value;
  setFieldState("cardCVV", /^\d{3}$/.test(v), "cardCVVErr", "CVV must be exactly 3 digits");
}
function liveValidateUpi() {
  const v = document.getElementById("upiId").value.trim();
  if (!v) { clearErr("upiIdErr"); document.getElementById("upiId").style.borderColor=""; return; }
  const ok = /^[\w.\-_+]+@[a-zA-Z0-9]+$/.test(v);
  setFieldState("upiId", ok, "upiIdErr", "Enter valid UPI ID (e.g. name@okaxis)");
}

/* ─── Full validation before payment ─── */

function validatePaymentForm() {
  let valid = true;

  if (activePayTab === "card") {
    // Card number
    const cn = document.getElementById("cardNumber")?.value.replace(/\s/g,"") || "";
    if (cn.length !== 16) { setErr("cardNumberErr","Card number must be exactly 16 digits"); setFieldState("cardNumber",false,"cardNumberErr",""); valid=false; }
    else clearErr("cardNumberErr");

    // Cardholder name
    const nm = document.getElementById("cardName")?.value.trim() || "";
    if (!/^[A-Za-z\s]{2,}$/.test(nm)) { setErr("cardNameErr","Enter valid name (letters only)"); setFieldState("cardName",false,"cardNameErr",""); valid=false; }
    else clearErr("cardNameErr");

    // Expiry
    const ex = document.getElementById("cardExpiry")?.value || "";
    const exMatch = /^(\d{2})\/(\d{2})$/.exec(ex);
    if (!exMatch) { setErr("cardExpiryErr","Enter expiry as MM/YY"); setFieldState("cardExpiry",false,"cardExpiryErr",""); valid=false; }
    else {
      const m = parseInt(exMatch[1]), y = parseInt("20"+exMatch[2]);
      const now = new Date();
      const expired = new Date(y, m-1, 1) < new Date(now.getFullYear(), now.getMonth(), 1);
      if (m < 1 || m > 12 || expired) { setErr("cardExpiryErr","Card has expired or invalid month"); setFieldState("cardExpiry",false,"cardExpiryErr",""); valid=false; }
      else clearErr("cardExpiryErr");
    }

    // CVV
    const cv = document.getElementById("cardCVV")?.value || "";
    if (!/^\d{3}$/.test(cv)) { setErr("cardCVVErr","CVV must be exactly 3 digits"); setFieldState("cardCVV",false,"cardCVVErr",""); valid=false; }
    else clearErr("cardCVVErr");

  } else if (activePayTab === "upi") {
    const selectedUpi = document.querySelector('input[name="upi"]:checked')?.value;
    const typedUpi    = document.getElementById("upiId")?.value.trim() || "";

    if (!selectedUpi && !typedUpi) {
      setErr("upiSelectionErr", "Please select a UPI app or enter your UPI ID"); valid=false;
    } else {
      clearErr("upiSelectionErr");
    }
    if (typedUpi && !/^[\w.\-_+]+@[a-zA-Z0-9]+$/.test(typedUpi)) {
      setErr("upiIdErr","Enter valid UPI ID (e.g. name@okaxis)"); valid=false;
    } else {
      clearErr("upiIdErr");
    }

  } else if (activePayTab === "netbank") {
    const bank = document.querySelector('input[name="bank"]:checked')?.value;
    if (!bank) { setErr("bankErr","Please select a bank to continue"); valid=false; }
    else clearErr("bankErr");

  } else if (activePayTab === "wallet") {
    const wallet = document.querySelector('input[name="wallet"]:checked')?.value;
    if (!wallet) { setErr("walletErr","Please select a wallet to continue"); valid=false; }
    else clearErr("walletErr");
  }

  return valid;
}

/** Process payment — validates first, then simulates with animated steps */
function processPayment() {
  if (!validatePaymentForm()) {
    showToast("Please fix the errors before proceeding", "error");
    return;
  }

  const overlay = document.getElementById("processingOverlay");
  if (overlay) overlay.classList.add("active");

  // Animate the 3 processing steps
  const steps = ["pStep1","pStep2","pStep3"];
  steps.forEach(id => {
    const el = document.getElementById(id);
    if (el) el.classList.remove("active","done");
  });

  let stepIdx = 0;
  const stepTimer = setInterval(() => {
    if (stepIdx > 0) {
      const prev = document.getElementById(steps[stepIdx - 1]);
      if (prev) {
        prev.classList.remove("active");
        prev.classList.add("done");
        prev.querySelector("i").className = "fa-solid fa-circle-check";
      }
    }
    if (stepIdx < steps.length) {
      const cur = document.getElementById(steps[stepIdx]);
      if (cur) {
        cur.classList.add("active");
        cur.querySelector("i").className = "fa-solid fa-circle-notch fa-spin";
      }
      stepIdx++;
    } else {
      clearInterval(stepTimer);
    }
  }, 900);

  // After all steps done, redirect
  setTimeout(() => {
    clearInterval(stepTimer);
    if (overlay) overlay.classList.remove("active");
    saveBookingToHistory();
    window.location.href = "confirmation.html";
  }, 3200);
}

// ===================== BOOKING CONFIRMATION =====================
function initConfirmation() {
  const busId = parseInt(localStorage.getItem("busgo-bus-id"));
  const bus = BUS_DATA.find(b => b.id === busId) || BUS_DATA[0];
  const seats = JSON.parse(localStorage.getItem("busgo-seats") || "[]");
  const passengers = JSON.parse(localStorage.getItem("busgo-passengers") || "[]");
  const total = parseInt(localStorage.getItem("busgo-total") || 0);
  const params = getSearch();
  const bookingId = localStorage.getItem("busgo-last-booking-id") || genBookingId();

  /** Returns the first 3 letters of a city name, uppercased (e.g. "Chennai" → "CHE") */
  function cityCode(name) {
    return (name || "---").substring(0, 3).toUpperCase();
  }

  // ── Header ──
  setText("confBookingId",  bookingId);
  setText("confBookingId3", bookingId);
  setText("confBookingId4", bookingId);

  // ── Route section ──
  setText("confFromCode",  cityCode(bus.from));
  setText("confFrom",      bus.from);
  setText("confToCode",    cityCode(bus.to));
  setText("confTo",        bus.to);
  setText("confDuration",  bus.duration + " Journey");

  // ── Details grid ──
  setText("confBus",       bus.name);
  setText("confDate",      formatDate(params.date));
  setText("confDep",       bus.departure);
  setText("confSeats",     seats.join(", ") || "—");
  setText("confPassenger", passengers[0]?.name || "—");
  setText("confTotal",     `₹${total}`);

  // ── Boarding stub ──
  setText("confStubRoute",    `${bus.from} → ${bus.to}`);
  setText("confStubDate",     formatDate(params.date));
  setText("confStubPax",      passengers[0]?.name || "—");
  setText("confStubSeats",    seats.join(", ") || "—");
  setText("confStubBoarding", `Dep: ${bus.departure}`);

  // ── Generated timestamp ──
  const now = new Date();
  setText("confGenTime", now.toLocaleString("en-IN", {
    day: "numeric", month: "short", year: "numeric",
    hour: "2-digit", minute: "2-digit"
  }));

  // ── Animate confirmation circle ──
  const circle = document.querySelector(".confirm-circle");
  if (circle) {
    circle.style.animation = "none";
    setTimeout(() => {
      circle.style.animation = "popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275)";
    }, 10);
  }
}

function saveBookingToHistory() {
  const busId = parseInt(localStorage.getItem("busgo-bus-id"));
  const bus = BUS_DATA.find(b => b.id === busId) || BUS_DATA[0];
  const seats = JSON.parse(localStorage.getItem("busgo-seats") || "[]");
  const passengers = JSON.parse(localStorage.getItem("busgo-passengers") || "[]");
  const total = parseInt(localStorage.getItem("busgo-total") || 0);
  const params = getSearch();
  const bookingId = genBookingId();

  localStorage.setItem("busgo-last-booking-id", bookingId);

  const booking = {
    id: bookingId,
    busId, busName: bus.name, busType: bus.type,
    from: bus.from, to: bus.to,
    departure: bus.departure, arrival: bus.arrival,
    date: params.date,
    seats, passengers, total,
    status: "confirmed",
    bookedAt: new Date().toISOString(),
  };

  const history = getBookingHistory();
  history.unshift(booking);
  localStorage.setItem("busgo-bookings", JSON.stringify(history));
}

function printTicket() {
  window.print();
}

/**
 * downloadTicket — captures .pro-ticket with html2canvas
 * and saves a properly formatted A4 PDF using jsPDF.
 */
function downloadTicket() {
  const ticketEl = document.querySelector(".pro-ticket");
  if (!ticketEl) { showToast("Ticket not found", "error"); return; }

  if (typeof html2canvas === "undefined" || typeof window.jspdf === "undefined") {
    showToast("PDF libraries still loading — try again in a moment.", "info");
    return;
  }

  const btn = document.getElementById("downloadBtn");
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generating…';
  }
  showToast("Generating your ticket PDF…", "info");

  const origBg = document.body.style.background;
  document.body.style.background = "#fff";

  html2canvas(ticketEl, {
    scale: 2,
    useCORS: true,
    allowTaint: true,
    backgroundColor: "#ffffff",
    logging: false,
  }).then(canvas => {
    document.body.style.background = origBg;

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF({ orientation: "portrait", unit: "mm", format: "a4" });
    const pageW = pdf.internal.pageSize.getWidth();
    const pageH = pdf.internal.pageSize.getHeight();
    const margin = 12;
    const imgW  = pageW - margin * 2;
    const imgH  = imgW * (canvas.height / canvas.width);

    // Title
    pdf.setFont("helvetica", "bold");
    pdf.setFontSize(14);
    pdf.setTextColor(10, 36, 99);
    pdf.text("BusGo E-Ticket", margin, margin - 1);
    pdf.setFont("helvetica", "normal");
    pdf.setFontSize(8);
    pdf.setTextColor(100, 120, 160);
    pdf.text("Official Bus Booking Confirmation", margin, margin + 4);

    // Ticket screenshot
    const imgY = margin + 8;
    pdf.addImage(canvas.toDataURL("image/png"), "PNG", margin, imgY, imgW, imgH);

    // Footer
    const footerY = imgY + imgH + 6;
    if (footerY < pageH - 6) {
      pdf.setFont("helvetica", "italic");
      pdf.setFontSize(7);
      pdf.setTextColor(150, 170, 200);
      pdf.text(
        "This is a computer-generated ticket. No physical signature required.",
        pageW / 2, footerY, { align: "center" }
      );
    }

    const bookingId = document.getElementById("confBookingId")?.textContent || "BusGo-Ticket";
    pdf.save(`BusGo-Ticket-${bookingId}.pdf`);

    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-download"></i> Download PDF';
    }
    showToast("✅ Ticket downloaded successfully!", "success");

  }).catch(err => {
    document.body.style.background = origBg;
    console.error("PDF generation error:", err);
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-download"></i> Download PDF';
    }
    showToast("PDF generation failed. Try Print instead.", "error");
  });
}

// ===================== MY BOOKINGS PAGE =====================
let currentCancelId = null;
let currentFilter = "all";

function initMyBookings() {
  renderBookings("all");
}

function getBookingHistory() {
  try {
    return JSON.parse(localStorage.getItem("busgo-bookings") || "[]");
  } catch { return []; }
}

function renderBookings(filter = "all") {
  currentFilter = filter;
  let bookings = getBookingHistory();
  if (filter !== "all") bookings = bookings.filter(b => b.status === filter);

  const container = document.getElementById("bookingsList");
  if (!container) return;

  if (bookings.length === 0) {
    container.innerHTML = `
      <div class="no-bookings">
        <i class="fa-solid fa-ticket"></i>
        <h3>No bookings found</h3>
        <p>${filter !== "all" ? "No " + filter + " bookings." : "You haven't booked any buses yet."}</p>
        <a href="search.html" class="btn-primary" style="margin-top:1.5rem;display:inline-flex;">Search Buses</a>
      </div>
    `;
    return;
  }

  container.innerHTML = bookings.map(b => `
    <div class="booking-card ${b.status === "cancelled" ? "cancelled" : ""}">
      <div class="booking-card-left">
        <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.5rem;">
          <span class="status-badge ${b.status === "confirmed" ? "success" : "cancelled"}">${b.status.toUpperCase()}</span>
          <span style="font-size:0.8rem;color:var(--text-sub);">${b.id}</span>
        </div>
        <h4>${b.busName} · <span style="color:var(--text-sub);font-weight:400;">${b.busType}</span></h4>
        <div class="booking-route">${b.from} → ${b.to}</div>
        <div class="booking-meta">
          <span><i class="fa-regular fa-calendar"></i> ${formatDate(b.date)}</span>
          <span><i class="fa-regular fa-clock"></i> ${b.departure}</span>
          <span><i class="fa-solid fa-couch"></i> Seats: ${b.seats?.join(", ")}</span>
          <span><i class="fa-solid fa-user"></i> ${b.passengers?.[0]?.name || "—"}</span>
        </div>
      </div>
      <div class="booking-card-right">
        <div class="price">₹${b.total}</div>
        ${b.status === "confirmed" ? `<button class="btn-danger" onclick="openCancelModal('${b.id}')">Cancel</button>` : ""}
        <button class="btn-outline" onclick="viewTicket('${b.id}')" style="font-size:0.8rem;padding:0.5rem 0.9rem;">View Ticket</button>
      </div>
    </div>
  `).join("");
}

function filterBookings(filter, btn) {
  document.querySelectorAll(".filter-pill").forEach(p => p.classList.remove("active"));
  btn.classList.add("active");
  renderBookings(filter);
}

function openCancelModal(bookingId) {
  currentCancelId = bookingId;
  document.getElementById("cancelBookingId").textContent = bookingId;
  document.getElementById("cancelModal").classList.add("active");
}

function closeModal() {
  document.getElementById("cancelModal").classList.remove("active");
  currentCancelId = null;
}

function confirmCancel() {
  if (!currentCancelId) return;
  const history = getBookingHistory();
  const idx = history.findIndex(b => b.id === currentCancelId);
  if (idx !== -1) {
    history[idx].status = "cancelled";
    localStorage.setItem("busgo-bookings", JSON.stringify(history));
    showToast("Booking cancelled. Refund will be processed in 3–5 days.", "info");
  }
  closeModal();
  renderBookings(currentFilter);
}

function clearAllBookings() {
  if (!confirm("Clear all booking history?")) return;
  localStorage.removeItem("busgo-bookings");
  renderBookings("all");
  showToast("Booking history cleared", "info");
}

function viewTicket(bookingId) {
  showToast(`Viewing ticket ${bookingId}`, "info");
}

// ===================== FORM VALIDATION HELPERS =====================
function setErr(id, msg) {
  const el = document.getElementById(id);
  if (el) el.textContent = msg;
}
function clearErr(id) {
  const el = document.getElementById(id);
  if (el) el.textContent = "";
}
function setText(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

// ===================== LOGIN FORM =====================
function initLogin() {
  const form = document.getElementById("loginForm");
  if (!form) return;
  form.addEventListener("submit", e => {
    e.preventDefault();
    let valid = true;
    const email = document.getElementById("loginEmail").value.trim();
    const password = document.getElementById("loginPassword").value;
    if (!email || !email.includes("@")) { setErr("loginEmailErr", "Valid email required"); valid = false; }
    else clearErr("loginEmailErr");
    if (!password || password.length < 6) { setErr("loginPwErr", "Min 6 characters"); valid = false; }
    else clearErr("loginPwErr");
    if (!valid) return;

    // Store login state
    localStorage.setItem("busgo-user", JSON.stringify({ email, name: email.split("@")[0] }));
    showToast("Login successful! Welcome back.", "success");
    setTimeout(() => { window.location.href = "index.html"; }, 1200);
  });
}

// ===================== SIGNUP FORM =====================
function initSignup() {
  const form = document.getElementById("signupForm");
  if (!form) return;
  form.addEventListener("submit", e => {
    e.preventDefault();
    let valid = true;
    const name = document.getElementById("signupName").value.trim();
    const email = document.getElementById("signupEmail").value.trim();
    const phone = document.getElementById("signupPhone").value.trim();
    const password = document.getElementById("signupPassword").value;
    const confirm = document.getElementById("signupConfirm").value;
    const terms = document.getElementById("agreeTerms").checked;

    if (!name || name.length < 2) { setErr("signupNameErr", "Full name required"); valid = false; } else clearErr("signupNameErr");
    if (!email || !email.includes("@")) { setErr("signupEmailErr", "Valid email required"); valid = false; } else clearErr("signupEmailErr");
    if (!phone || !/^\d{10}$/.test(phone)) { setErr("signupPhoneErr", "10-digit phone required"); valid = false; } else clearErr("signupPhoneErr");
    if (!password || password.length < 8) { setErr("signupPwErr", "Min 8 characters required"); valid = false; } else clearErr("signupPwErr");
    if (password !== confirm) { setErr("signupConfirmErr", "Passwords don't match"); valid = false; } else clearErr("signupConfirmErr");
    if (!terms) { setErr("termsErr", "You must agree to terms"); valid = false; } else clearErr("termsErr");

    if (!valid) return;
    localStorage.setItem("busgo-user", JSON.stringify({ name, email, phone }));
    showToast("Account created! Welcome to BusGo.", "success");
    setTimeout(() => { window.location.href = "index.html"; }, 1200);
  });
}

// ===================== ROUTE DETECTION & INIT =====================
document.addEventListener("DOMContentLoaded", () => {
  initNavbar();

  const path = window.location.pathname.split("/").pop() || "index.html";

  if (path === "index.html" || path === "") initHome();
  else if (path === "search.html") initSearch();
  else if (path === "buses.html") initBusListing();
  else if (path === "bus-details.html") initBusDetail();
  else if (path === "seats.html") initSeats();
  else if (path === "passenger.html") initPassenger();
  else if (path === "payment.html") initPayment();
  else if (path === "confirmation.html") initConfirmation();
  else if (path === "my-bookings.html") initMyBookings();
  else if (path === "login.html") initLogin();
  else if (path === "signup.html") initSignup();
});
