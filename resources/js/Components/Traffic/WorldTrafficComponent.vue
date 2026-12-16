<script setup>
import { AdvancedMarker, GoogleMap } from 'vue3-google-map';

defineProps({
    locations: { type: Array, default: () => [] },
});

const pinOptions = { background: '#fe2c55', borderColor: '#ffffff', glyphColor: '#ffffff' };
const googleMapsApiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY;
</script>

<template>
    <GoogleMap
        style="width: 100%; height: 380px"
        :api-key="googleMapsApiKey"
        map-id="DEMO_MAP_ID"
        :disable-default-ui="true"
        :zoom="2"
        :center="{ lat: 25, lng: 10 }"
    >
        <AdvancedMarker
            v-for="location in locations"
            :key="location.id"
            :pin-options="pinOptions"
            :options="{
                position: { lat: parseFloat(location.latitude), lng: parseFloat(location.longitude) },
                title: location.country_name,
            }"
        />
    </GoogleMap>
</template>
