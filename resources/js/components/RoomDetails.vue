<template>
  <div class="layout-wrapper">
    <Nav />

    <div class="main-content-area">
      <Header />

      <main class="content">
        <div class="property-form-container">
          <h2>Add New Rooms</h2>

          <form @submit.prevent="submitProperty" class="matrix-form">
            <div class="matrix-header">
              <div>Room</div>
              <div>Name</div>
              <div>Bed Type</div>
              <div>Max Guests</div>
              <div>Room No</div>
              <div>Price / Night</div>
              <div>Available</div>
              <div>Actions</div>
            </div>

            <div v-for="(room, index) in rooms" :key="index" class="matrix-row">
              <div>Room {{ index + 1 }}</div>

              <div class="form-group">
                <select v-model="selectedPropertyId" required>
                  <option disabled value="">-- Select a Property --</option>
                  <option
                    v-for="property in properties"
                    :key="property.id"
                    :value="property.id"
                  >
                    {{ property.name }}
                  </option>
                </select>
              </div>

              <div>
                <select v-model="room.bedType" required>
                  <option value="">Select</option>
                  <option value="SG">Single</option>
                  <option value="DB">Double</option>
                  <option value="DX">Delux</option>
                  <option value="KC">Kitchen</option>
                  <option value="DR">Dormetory</option>
                </select>
              </div>

              <div>
                <input
                  v-model.number="room.maxGuests"
                  type="number"
                  min="1"
                  placeholder="Guests"
                  required
                />
              </div>

              <div>
                <input
                  v-model.number="room.roomNo"
                  type="number"
                  min="1"
                  placeholder="No"
                  required
                />
              </div>
              <div>
                <input
                  v-model.number="room.price"
                  type="number"
                  min="1"
                  placeholder="Price"
                  required
                />
              </div>

              <div class="toggle-group">
                <button
                  type="button"
                  :class="{ active: room.available === false }"
                  @click="room.available = false"
                >
                  No
                </button>
                <button
                  type="button"
                  :class="{ active: room.available === true }"
                  @click="room.available = true"
                >
                  Yes
                </button>
              </div>

              <div class="action-group">
                <button
                  v-if="index === rooms.length - 1"
                  type="button"
                  class="add-btn"
                  @click="addRoom"
                >
                  ➕
                </button>
                <button
                  v-if="rooms.length > 1"
                  type="button"
                  class="remove-btn"
                  @click="removeRoom(index)"
                >
                  ❌
                </button>
              </div>
            </div>

            <button type="submit" class="submit-btn">Submit Rooms</button>
          </form>
        </div>
      </main>

      <Footer />
    </div>
  </div>
</template>

<script>
import axios from "axios";
import Header from "@/components/layout/Header.vue";
import Nav from "@/components/layout/Nav.vue";
import Footer from "@/components/layout/Footer.vue";

axios.defaults.baseURL = "http://localhost:8000/api";

export default {
  name: "AddProperty",
  components: { Header, Nav, Footer },
  data() {
    return {
      rooms: [
        {
          name: "",
          bedType: "",
          maxGuests: null,
          roomNo: null,
          available: null,
          price: null,      },
      ],
      selectedPropertyId: "",
      properties: [],
    };
  },
  mounted() {
    this.fetchProperties();
  },
  methods: {
    async fetchProperties() {
      try {
        const token = localStorage.getItem("token");
        axios.defaults.headers.common.Authorization = `Bearer ${token}`;
        const res = await axios.get("/properties"); // Adjust API path if needed
        this.properties = res.data.data || res.data; // handle if wrapped in `data`
      } catch (err) {
        console.error(
          "Failed to fetch properties:",
          err.response?.data || err.message
        );
        alert("Unable to load property list.");
      }
    },
    addRoom() {
      this.rooms.push({
        name: "",
        bedType: "",
        maxGuests: null,
        roomNo: null,
        available: null,
        price:null,
      });
    },
    removeRoom(index) {
      if (this.rooms.length > 1) {
        this.rooms.splice(index, 1);
      }
    },
    async submitProperty() {
      try {
        const token = localStorage.getItem("token");
        if (!token) {
          alert("You must log in first");
          this.$router.push("/login");
          return;
        }
        if (!this.selectedPropertyId) {
          alert("Please select a property.");
          return;
        }

        axios.defaults.headers.common.Authorization = `Bearer ${token}`;
        await axios.post("/room", {
          property_id: this.selectedPropertyId,
          rooms: this.rooms,
        });

        alert("Rooms added successfully!");
        this.$router.push("/properties");
      } catch (err) {
        console.error(err.response?.data || err.message);
        alert("Failed to add rooms.");
      }
    },
  },
};
</script>


<style scoped>
.layout-wrapper {
  display: flex;
  min-height: 100vh;
}

.main-content-area {
  flex: 1;
  display: flex;
  flex-direction: column;
  margin-left: 220px;
  width: calc(100% - 220px);
}

@media (max-width: 768px) {
  .matrix-header,
  .matrix-row {
    grid-template-columns: 1fr 1fr; /* Stack 2 per row */
    grid-row-gap: 16px;
  }

  .matrix-header {
    display: none; /* Hide header on small screens */
  }

  .matrix-row > div {
    grid-column: span 2;
  }
}


.content {
  flex: 1;
  padding: 24px;
}

.property-form-container {
  max-width: 1000px;
  margin: 0 auto;
  background: #f0f4ff;
  padding: 32px;
  border-radius: 12px;
}

.matrix-form {
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
}

.matrix-header,
.matrix-row {
  display: grid;
  grid-template-columns: 1fr 2fr 2fr 1.5fr 1.5fr 1.5fr 1.5fr 1fr; /* 8 columns */
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid #e5e7eb;
}


.matrix-header {
  background: #f9fafb;
  font-weight: 600;
}

.input-with-icon {
  position: relative;
}

.input-with-icon input {
  width: 100%;
  padding: 8px 32px 8px 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  background-color: #f3f6fc;
}

.calendar-icon {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  font-size: 16px;
  color: #555;
}

select,
input[type="number"] {
  width: 100%;
  padding: 8px 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  background-color: #f3f6fc;
}

.toggle-group {
  display: flex;
  gap: 8px;
}

.toggle-group button {
  flex: 1;
  padding: 8px 0;
  border: none;
  border-radius: 20px;
  background-color: #e5e7eb;
  cursor: pointer;
  font-weight: 500;
}

.toggle-group button.active {
  background-color: #60a5fa;
  color: white;
}

.action-group {
  display: flex;
  gap: 6px;
  justify-content: center;
}

.add-btn,
.remove-btn {
  background: #4f46e5;
  color: white;
  font-size: 16px;
  border: none;
  padding: 6px 10px;
  border-radius: 6px;
  cursor: pointer;
}

.submit-btn {
  margin-top: 20px;
  background-color: #4f46e5;
  color: white;
  border: none;
  padding: 12px 20px;
  font-size: 16px;
  border-radius: 8px;
  cursor: pointer;
  float: right;
}

.submit-btn:hover,
.add-btn:hover,
.remove-btn:hover {
  background-color: #3730a3;
}
</style>
