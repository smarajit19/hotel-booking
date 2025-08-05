<template>
  <div class="landing-page">
    <!-- Header Banner -->
    <section
      class="hero-section"
      role="banner"
      aria-label="Header banner with site tagline"
    >
      <h1>Find the Best Hotels Near You</h1>
      <p>Compare prices, read reviews, and book your stay in seconds.</p>
    </section>

    <!-- Search Form -->

    <section class="search-box" aria-label="Hotel search form">
      <form @submit.prevent="searchHotels" novalidate>
        <div class="hotel-row">
          <div class="hotel-col">
            <input
              v-model.trim="query.city"
              type="text"
              placeholder="Search by City or Location"
              required
              aria-required="true"
              aria-label="City or Location"
              @input="onCityInput"
            />
            <div v-if="locationSuggestions.length" class="suggestion-list">
              <div
                class="suggestion-item"
                v-for="(loc, idx) in locationSuggestions"
                :key="idx"
                @click="selectLocation(loc)"
              >
                {{ loc.display_name }}
              </div>
            </div>
          </div>
          <div class="hotel-col">
            <input
              v-model="query.check_in"
              type="date"
              :min="minCheckInDate"
              :max="maxCheckInDate"
              @change="onCheckInChange"
              required
              aria-required="true"
              aria-label="Check-in date"
            />
          </div>
        </div>

        <input
          v-model="query.check_out"
          type="date"
          :min="query.check_in || today"
          required
          aria-required="true"
          aria-label="Check-out date"
        />
        <input
          v-model.number="query.guests"
          type="number"
          min="1"
          placeholder="Guests"
          required
          aria-required="true"
          aria-label="Number of guests"
        />
        <button type="submit" :disabled="!isFormValid">🔍 Search Hotels</button>
      </form>
    </section>

    <!-- Popular Destinations -->
    <section class="popular-section" aria-label="Popular destinations">
      <h2>🌍 Popular Destinations</h2>
      <div class="destinations">
        <div
          class="card"
          v-for="city in cities"
          :key="city.name"
          @click="goToCity(city.name)"
          role="button"
          tabindex="0"
          @keydown.enter.space.prevent="goToCity(city.name)"
          :aria-label="`Search hotels in ${city.name}`"
        >
          <img :src="city.image" :alt="`Photo of ${city.name}`" />
          <div class="city-name">{{ city.name }}</div>
        </div>
      </div>
    </section>

    <!-- Advertisement Section -->
    <section class="ads-section" aria-label="Travel deals and offers">
      <h2>🧳 Travel Deals & Offers</h2>
      <div class="ads-banner">
        <div class="ad-box" @click="goToAndamanOffer">
          🏝️ Get 30% OFF on Andaman & Nicobar Islands Bookings 🌊
        </div>
        <div class="ad-box" @click="weekendSale">
          🎉 Flat ₹1000 Discount on Weekend Trips On Kashmir
        </div>
        <div class="ad-box">🏝️ Explore Bali - Early Bird Offers</div>
      </div>
    </section>
  </div>
</template>

<script>
export default {
  data() {
    const today = new Date().toISOString().split("T")[0];
    return {
      query: {
        city: "",
        check_in: "",
        check_out: "",
        guests: 1,
      },
      cities: [
        {
          name: "Goa",
          lat: 15.2993,
          lon: 74.124,
          image:
            "https://images.pexels.com/photos/994605/pexels-photo-994605.jpeg?auto=compress&cs=tinysrgb&dpr=1&w=500",
        },
        {
          name: "Manali",
          lat: "32.2396",
          lon: "77.1887",
          image:
            "https://thumbs.dreamstime.com/b/manali-leh-road-baralacha-himachal-pradesh-india-348660610.jpg",
        },
        {
          name: "Kerala",
          lat: 10.8505,
          lon: 76.2711,
          image:
            "https://images.unsplash.com/photo-1602216056096-3b40cc0c9944?fm=jpg&q=60&w=3000&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8a2VyYWxhfGVufDB8fDB8fHww",
        },
        {
          name: "Mumbai",
          lat: 19.076,
          lon: 72.8777,
          image:
            "https://t3.ftcdn.net/jpg/03/55/64/04/360_F_355640480_FKKv2BQwqY6sMa6jmEGVPnEndX1GPtJU.jpg",
        },
      ],
      minCheckInDate: today,
      maxCheckInDate: "", // Set on mount
      locationSuggestions: [],
      debounceTimer: null,
    };
  },
  computed: {
    isFormValid() {
      const { city, check_in, check_out, guests } = this.query;
      if (!city.trim()) return false;
      if (!check_in || !check_out) return false;
      if (new Date(check_out) <= new Date(check_in)) return false;
      if (guests < 1) return false;
      return true;
    },
  },
  mounted() {
    const date = new Date();
    date.setFullYear(date.getFullYear() + 1);
    this.maxCheckInDate = date.toISOString().split("T")[0];
  },
  methods: {
    searchHotels() {
      localStorage.removeItem("andaman30Offer"); // ✅ Remove the discount flag after successful booking
      localStorage.removeItem("kashmirWeekendOffer");
      const today = new Date(this.minCheckInDate);
      const checkIn = new Date(this.query.check_in);
      const checkOut = new Date(this.query.check_out);

      if (checkIn < today) {
        alert("Check-in date cannot be in the past.");
        return;
      }

      if (checkOut <= checkIn) {
        alert("Check-out date must be after check-in.");
        return;
      }

      if (!this.isFormValid) return;

      const params = new URLSearchParams(this.query).toString();
      this.$router.push(`/hotels/results?${params}`);
    },
    onCheckInChange() {
      const today = new Date(this.minCheckInDate);
      const checkIn = new Date(this.query.check_in);

      // Reset if check-in is before today
      if (checkIn < today) {
        alert("Check-in date cannot be before today.");
        this.query.check_in = "";
        return;
      }

      // Clear invalid check-out
      if (this.query.check_out && new Date(this.query.check_out) <= checkIn) {
        this.query.check_out = "";
      }
    },
    goToCity(cityName) {
      localStorage.removeItem("andaman30Offer"); // ✅ Remove the discount flag after successful booking
      localStorage.removeItem("kashmirWeekendOffer");
      const city = this.cities.find((c) => c.name === cityName);
      if (!city) return;

      // Set query
      this.query.city = city.name;

      const today = new Date();
      const todayStr = today.toISOString().split("T")[0];

      this.query.check_in = todayStr;

      const checkOutDate = new Date(today);
      checkOutDate.setDate(checkOutDate.getDate() + 1);
      this.query.check_out = checkOutDate.toISOString().split("T")[0];

      // Save to localStorage
      localStorage.setItem(
        "selected_place",
        JSON.stringify({
          name: city.name,
          lat: city.lat,
          lon: city.lon,
        })
      );

      this.searchHotels();
    },

    onCityInput() {
      clearTimeout(this.debounceTimer);
      if (this.query.city.length < 3) {
        this.locationSuggestions = [];
        return;
      }
      this.debounceTimer = setTimeout(() => {
        this.fetchLocationSuggestions(this.query.city);
      }, 400);
    },
    async fetchLocationSuggestions(query) {
      try {
        const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(
          query
        )}&countrycodes=in&limit=10&dedupe=0`;
        const res = await fetch(url);
        const data = await res.json();
        this.locationSuggestions = data;
      } catch (error) {
        console.error("Location fetch failed", error);
        this.locationSuggestions = [];
      }
    },
    selectLocation(location) {
      this.query.city = location.display_name;
      this.locationSuggestions = [];
      localStorage.setItem(
        "selected_place",
        JSON.stringify({
          name: location.display_name,
          lat: location.lat,
          lon: location.lon,
        })
      );
    },
    goToAndamanOffer() {
      try {
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(today.getDate() + 1);

        const checkIn = today.toISOString().split("T")[0];
        const checkOut = tomorrow.toISOString().split("T")[0];

        // Store selected place details
        localStorage.setItem(
          "selected_place",
          JSON.stringify({
            name: "Andaman & Nicobar Islands",
            lat: "11.7401",
            lon: "92.6586",
          })
        );

        // Store special 30% offer flag for Andaman
        localStorage.setItem("andaman30Offer", "true");
        localStorage.removeItem("kashmirWeekendOffer");

        const baseUrl = "/hotels/results";
        const queryParams = `city=Andaman%20%26%20Nicobar&check_in=${checkIn}&check_out=${checkOut}&guests=1`;

        if (this.$router) {
          this.$router.push(`${baseUrl}?${queryParams}`);
        } else {
          window.location.href = `${baseUrl}?${queryParams}`;
        }
      } catch (error) {
        console.error("Error setting Andaman offer data:", error);
      }
    },

    weekendSale() {
      try {
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(today.getDate() + 1);

        const checkIn = today.toISOString().split("T")[0];
        const checkOut = tomorrow.toISOString().split("T")[0];

        // Store selected place details
        localStorage.setItem(
          "selected_place",
          JSON.stringify({
            name: "Kashmir",
            lat: "34.0837",
            lon: "74.7973",
          })
        );

        // Store special weekend offer flag for Kashmir
        localStorage.setItem("kashmirWeekendOffer", "true");
        localStorage.removeItem("andaman30Offer");

        const baseUrl = "/hotels/results";
        const queryParams = `city=Kashmir&check_in=${checkIn}&check_out=${checkOut}&guests=1`;

        if (this.$router) {
          this.$router.push(`${baseUrl}?${queryParams}`);
        } else {
          window.location.href = `${baseUrl}?${queryParams}`;
        }
      } catch (error) {
        console.error("Error setting Kashmir weekend offer data:", error);
      }
    },
  },
};
</script>


<style scoped>
/* --- General Layout --- */
.landing-page {
  font-family: "Segoe UI", sans-serif;
  color: #333;
  background-color: #f8f9fa;
  padding-bottom: 50px;
}

/* --- Hero Section --- */
.hero-section {
  background: linear-gradient(to right, #4f46e5, #60a5fa);
  padding: 60px 20px;
  text-align: center;
  color: white;
}
.hero-section h1 {
  font-size: 36px;
  margin-bottom: 10px;
}
.hero-section p {
  font-size: 18px;
}

/* --- Search Box --- */
.search-box {
  background: white;
  padding: 30px;
  margin: -40px auto 40px;
  max-width: 700px;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
  position: relative;
  z-index: 10;
}
.search-box form {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
}
.search-box input {
  flex: 1 1 200px;
  padding: 12px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 16px;
}
.search-box button {
  padding: 12px 18px;
  background-color: #4f46e5;
  color: white;
  border: none;
  border-radius: 8px;
  font-weight: bold;
  cursor: pointer;
  transition: background-color 0.3s ease;
}
.search-box button:disabled {
  cursor: not-allowed;
  background-color: #a5b4fc;
}
.search-box button:hover:not(:disabled) {
  background-color: #3730a3;
}

/* --- Popular Destinations --- */
.popular-section {
  max-width: 1100px;
  margin: 0 auto 60px;
  padding: 0 16px;
}
.popular-section h2 {
  margin-bottom: 20px;
  font-size: 24px;
  text-align: center;
}
.destinations {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
}
.card {
  background: white;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  cursor: pointer;
}
.card:hover,
.card:focus {
  transform: translateY(-5px);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
  outline: none;
}
.card img {
  width: 100%;
  height: 160px;
  object-fit: cover;
}
.city-name {
  padding: 12px;
  font-weight: 600;
  text-align: center;
  font-size: 18px;
}

/* --- Ads Section --- */
.ads-section {
  max-width: 1000px;
  margin: 0 auto;
  padding: 0 16px;
}
.ads-section h2 {
  font-size: 24px;
  text-align: center;
  margin-bottom: 16px;
}
.ads-banner {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
  margin: 20px 0;
  justify-content: center;
}

.ad-box {
  flex: 1 1 45%;
  background: linear-gradient(
    to right,
    #ffda44,
    #ff9f1c
  ); /* vibrant yellow-orange */
  color: #5c2c06; /* dark brown text for good contrast */
  font-weight: bold;
  font-size: 1.05rem;
  padding: 16px 20px;
  border-radius: 12px;
  text-align: center;
  cursor: pointer;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.ad-box:nth-child(1) {
  background: linear-gradient(
    to right,
    #43cea2,
    #185a9d
  ); /* Andaman: aqua gradient */
  color: #fff; /* white text */
}

.ad-box:nth-child(2) {
  background: linear-gradient(
    to right,
    #ff512f,
    #dd2476
  ); /* Kashmir: red-pink gradient */
  color: #fff;
}

.ad-box:nth-child(3) {
  flex: 1 1 95%; /* Make last one full width */
  background: linear-gradient(
    to right,
    #f7971e,
    #ffd200
  ); /* Bali: orange-yellow */
  color: #5c2c06;
}

.ad-box:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
}

.suggestion-list {
  position: absolute;
  background: white;
  border: 1px solid #ccc;
  width: 100%;
  max-height: 200px;
  overflow-y: auto;
  z-index: 50;
}
.suggestion-item {
  padding: 10px;
  cursor: pointer;
  border-bottom: 1px solid #eee;
}
.suggestion-item:hover {
  background: #f0f0f0;
}
.relative {
  position: relative;
  flex: 1 1 100%;
}
.hotel-row {
  display: flex;
  flex-wrap: wrap;
  flex-direction: row;
  width: 100%;
}
.hotel-col {
  width: 50%;
}
.hotel-col .search-box input {
  flex: 0 50%;
}
input[aria-label="City or Location"] {
  width: 87%;
}
input[aria-label="Check-in date"] {
  width: 91%;
}
</style>
