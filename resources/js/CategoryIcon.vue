<script setup>
defineProps({ icon: String });
</script>
<template>
    <svg
        width="46"
        height="46"
        viewBox="0 0 52 52"
        fill="none"
        stroke="#533a2b"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <ellipse
            cx="26"
            cy="45"
            rx="19"
            ry="2.3"
            fill="#694736"
            opacity=".12"
            stroke="none"
        />
        <g v-if="icon === 'coffee'">
            <path d="M36 23Q50 18 45 29Q43 34 36 34" stroke-width="3" />
            <path fill="#dd9663" d="M8 20h31q0 20-12 20h-7Q9 39 8 20Z" />
            <ellipse cx="23.5" cy="20" rx="15.5" ry="4.7" fill="#fff2d6" />
            <ellipse cx="23.5" cy="21" rx="12" ry="3" fill="#90512f" />
            <path d="M14 28q1 5 5 7M7 41q18 6 35 0" />
            <path
                d="M18 13c4-4-4-4 0-9m6 8c4-4-3-4 0-9m6 10c4-4-4-4 0-8"
                stroke="#bc7850"
            />
        </g>
        <g v-else-if="['cold', 'juice'].includes(icon)">
            <path fill="#d1ede4" d="M11 13h30l-5 31H16Z" />
            <path fill="#e5a369" d="M13 23h26l-3 21H16Z" />
            <path d="M18 30h7v7h-7zm10-10h7v7h-7z" fill="#fff1da" />
            <path d="M25 24 34 5h9" stroke-width="3" stroke="#40776e" />
            <circle cx="14" cy="15" r="8" fill="#f7ce55" />
            <path d="m9 11 10 8m-9 1 8-10" />
        </g>
        <g v-else-if="icon === 'leaf' || icon === 'fruit'">
            <path
                fill="#9ac275"
                d="M25 39Q3 39 5 14q20 3 20 25M25 29Q23 9 46 5q0 22-21 24"
            />
            <path d="M21 46Q29 24 39 14M13 24l12 15" />
            <path fill="#619765" d="M28 41q3-13 18-13-2 15-18 13Z" />
        </g>
        <g v-else-if="icon === 'tea'">
            <path
                fill="#84b39a"
                d="m14 28-11-9 6 19 12 4M36 23q18-5 10 10l-8 4"
            />
            <path fill="#98bfa2" d="M18 18Q2 32 18 43h17q14-11-1-25Z" />
            <path fill="#efb25c" d="M15 18q11-14 22 0Z" />
            <circle cx="26" cy="10" r="3" fill="#b86442" />
            <path d="M11 14q4-4 0-9M20 26q-4 5-1 9" />
        </g>
        <g v-else-if="icon === 'shake'">
            <path d="m29 22 9-17h6" stroke="#bc5f63" stroke-width="4" />
            <path fill="#eea2a7" d="M13 19h26l-5 25H18Z" />
            <path
                fill="#fff2d5"
                d="M13 20q-4-6 4-7-1-5 6-6 9-1 10 6 9 0 6 7Z"
            />
            <circle cx="25" cy="7" r="4" fill="#cc584b" />
            <path d="m21 25 2 14m8-14-2 14" />
        </g>
        <g v-else-if="icon === 'cake' || icon === 'cookie'">
            <path fill="#ffd9a1" d="m6 24 30-10 10 11v17H6Z" />
            <path fill="#a76848" d="M6 30h40v6H6Z" />
            <path fill="#f8ebcf" d="m6 24 30-10 10 10Z" />
            <circle cx="28" cy="15" r="6" fill="#d5544b" />
            <path d="M28 10q0-6 6-6" />
        </g>
        <g v-else-if="icon === 'ice'">
            <path fill="#efb575" d="M14 23h24L26 47Z" />
            <path d="m19 31 11 6m3-6-10 6" />
            <circle cx="26" cy="14" r="10" fill="#acd59d" />
            <circle cx="18" cy="22" r="8" fill="#f2a6a7" />
            <circle cx="34" cy="22" r="8" fill="#ffe5b4" />
        </g>
        <g v-else-if="icon === 'bean'" fill="#c48760">
            <ellipse cx="25" cy="26" rx="14" ry="19" />
            <path d="M25 7q-9 12 0 19t0 19" />
        </g>
        <g v-else>
            <rect
                v-for="(c, i) in ['#e9ab6e', '#91b695', '#e48770', '#f7cc81']"
                :key="i"
                :x="8 + (i % 2) * 20"
                :y="8 + Math.floor(i / 2) * 20"
                width="16"
                height="16"
                rx="5"
                :fill="c"
            />
        </g>
    </svg>
</template>
