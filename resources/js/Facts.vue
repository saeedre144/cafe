<script setup>
import { fa } from "./shared";
import { near, expired } from "./sales";
defineProps({ p: Object });
</script>
<template>
  <div
    v-if="p.intensity"
    class="strength"
    :title="'شدت طعم ' + fa(p.intensity) + ' از ۵'"
  >
    <span>شدت طعم</span>
    <div
      class="beans"
      dir="ltr"
      role="img"
      :aria-label="fa(p.intensity) + ' از ۵'"
    >
      <span v-for="n in 5" :key="n">
        <svg
          viewBox="0 0 20 20"
          v-for="layer in 2"
          :key="layer"
          :style="
            layer === 2
              ? {
                  clipPath:
                    'inset(0 ' +
                    (100 -
                      Math.max(0, Math.min(1, p.intensity - n + 1)) * 100) +
                    '% 0 0)',
                }
              : {}
          "
        >
          <g transform="rotate(38 10 10)">
            <ellipse cx="10" cy="10" rx="7" ry="9" fill="currentColor" />
            <path
              d="M10 1C4 10 16 10 10 19"
              fill="none"
              stroke="#fff"
              stroke-width="1.4"
            />
          </g>
        </svg>
      </span>
    </div>
  </div>
  <div v-if="p.produced_on || p.expires_on" class="dates">
    <span v-if="p.produced_on"
      >تولید <bdi dir="ltr">{{ p.produced_on }}</bdi></span
    >
    <span v-if="p.expires_on" :class="{ soon: near(p) || expired(p) }"
      >{{ expired(p) ? "منقضی شده" : near(p) ? "نزدیک به انقضا" : "انقضا" }}
      <bdi dir="ltr">{{ p.expires_on }}</bdi></span
    >
  </div>
</template>
