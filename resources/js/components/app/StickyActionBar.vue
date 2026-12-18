<script setup lang="ts">
/**
 * Actions that stay at the bottom of the screen while scrolling (above the
 * phone's bottom navigation), as the last element of the page.
 */
</script>

<template>
    <div
        class="sticky bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-30 -mx-4 border-t bg-background/95 px-4 py-3 backdrop-blur supports-[backdrop-filter]:bg-background/85 md:bottom-0 md:mx-0 md:rounded-xl md:border"
    >
        <div class="flex flex-wrap items-center justify-end gap-2">
            <slot />
        </div>
    </div>
</template>
