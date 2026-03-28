<template>
  <div v-if="show" class="overlay">
    <div class="loader-bar"></div>
  </div>
</template>

<script>
export default {
  props: {
    show: Boolean
  }
}
</script>

<style>
.overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(255, 255, 255, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.loader-bar {
  width: 150px;
  height: 6px;
  background: #ddd;
  border-radius: 3px;
  overflow: hidden;
  position: relative;
}

.loader-bar::after {
  content: "";
  position: absolute;
  width: 40%;
  height: 100%;
  background: #42b883;
  animation: load 1s infinite;
}

@keyframes load {
  0%   { left: -40%; }
  100% { left: 100%; }
}
</style>
