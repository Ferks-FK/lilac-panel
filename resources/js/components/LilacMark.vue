<!-- A lilac flower has four petals in a cross, like a crosshair. -->
<template>
    <svg viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
        <path
            v-for="angle in [0, 90, 180, 270]"
            :key="angle"
            d="M32 26C27.5 23 19.5 14.5 23.5 6.5c1.6-3.2 5.6-3.6 8.5-5 2.9 1.4 6.9 1.8 8.5 5C44.5 14.5 36.5 23 32 26Z"
            :transform="`rotate(${angle} 32 32)`"
        />
        <circle cx="32" cy="32" r="2.5" />
    </svg>
</template>
